#!/usr/bin/env node
'use strict';
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..'),read=p=>fs.readFileSync(path.join(root,p),'utf8'),round=n=>Number(n.toFixed(2)),round3=n=>Number(n.toFixed(3));
const START='<!-- DYNAMIC_PROGRESS_START -->',END='<!-- DYNAMIC_PROGRESS_END -->';\nconst SUMMARY_START='<!-- DYNAMIC_PROGRESS_SUMMARY_START -->',SUMMARY_END='<!-- DYNAMIC_PROGRESS_SUMMARY_END -->';
function parseAcceptance(source){
 const rows=source.split(/\r?\n/).filter(s=>/^\| AC-\d{3} \|/.test(s)),byModule=new Map();
 for(const line of rows){const [id,module,,status,,note]=line.split('|').slice(1,-1).map(s=>s.trim());
  assert.match(id,/^AC-\d{3}$/);assert.match(module,/^M(?:0[1-9]|1\d|2[01])$/);
  assert.ok(['verified','partial','pending','blocked'].includes(status),'Bad status '+id);
  assert.ok(!byModule.has(module),'Duplicate acceptance '+module);
  if(status==='verified'){assert.match(note,/SHA:[0-9a-f]{40}/i,'Accepted work needs tested SHA '+id);assert.match(note,/CI:\d+/,'Accepted work needs CI run '+id);}
  byModule.set(module,{status,criterion:id});
 }return byModule;
}
function validateTasks(data,starting){
 assert.equal(data.schema_version,1);assert.equal(data.modules.length,21,'Exactly 21 task modules expected');
 assert.equal(new Set(data.modules.map(m=>m.id)).size,21,'Duplicate task module');const map=new Map();
 for(const m of data.modules){assert.match(m.id,/^M(?:0[1-9]|1\d|2[01])$/);assert.ok(Array.isArray(m.tasks)&&m.tasks.length>=3,'Each module needs granular tasks: '+m.id);
  const ids=new Set();let weight=0;
  for(const t of m.tasks){assert.match(t.id,new RegExp('^'+m.id+'-T[0-9]{2}$'));assert.ok(!ids.has(t.id),'Duplicate task '+t.id);ids.add(t.id);
   assert.ok(typeof t.title==='string'&&t.title.trim().length>=5,'Task title required '+t.id);assert.ok(Number.isFinite(t.weight)&&t.weight>0,'Positive task weight required '+t.id);
   assert.ok(Number.isFinite(t.progress)&&t.progress>=0&&t.progress<=100,'Progress must be 0..100 '+t.id);
   assert.ok(['pending','in_progress','verified','blocked'].includes(t.status),'Invalid task status '+t.id);
   if(t.status==='pending'||t.status==='blocked')assert.equal(t.progress,0,'Pending/blocked task cannot earn progress '+t.id);
   if(t.status==='in_progress'){assert.ok(t.progress>0&&t.progress<100,'In-progress task must be 1..99 '+t.id);assert.ok(t.evidence?.reference?.trim(),'In-progress task needs PR/commit evidence '+t.id);}
   if(t.status==='verified'){assert.equal(t.progress,100,'Verified task must be 100% '+t.id);assert.match(t.evidence?.sha||'',/^[0-9a-f]{40}$/i,'Verified task needs SHA '+t.id);assert.ok(Number.isInteger(t.evidence?.ci_run)&&t.evidence.ci_run>0,'Verified task needs green CI run '+t.id);assert.ok(t.evidence?.reference?.trim(),'Verified task needs PR reference '+t.id);}
   weight+=t.weight;
  }
  const expected=round(100-starting.get(m.id));assert.ok(Math.abs(round(weight)-expected)<=0.02,'Task weights must cover remaining '+m.id+': expected '+expected+', got '+round(weight));map.set(m.id,m.tasks);
 }assert.equal(map.size,21,'All 21 modules need tasks');return map;
}
function calculate(baseline,ownership,acceptanceText,taskData){
 assert.equal(baseline.schema_version,1);assert.equal(ownership.schema_version,1);assert.equal(baseline.modules.length,21);assert.equal(new Set(baseline.modules.map(m=>m.id)).size,21);
 const acceptance=parseAcceptance(acceptanceText);assert.equal(acceptance.size,21,'All acceptance rows required');const config=baseline.architecture;
 assert.equal(config.module,'M15');assert.ok(Number.isInteger(config.initial_migration_review)&&config.initial_migration_review>0);assert.ok(config.cleanup_weight_points>0&&config.cleanup_weight_points<=30);
 const current=ownership.entries.filter(e=>e.state==='migration-review').length;assert.ok(current<=config.initial_migration_review,'M15 review increased; explicitly rebaseline');
 const resolved=config.initial_migration_review-current,credit=config.cleanup_weight_points*resolved/config.initial_migration_review;
 const starting=new Map(baseline.modules.map(m=>[m.id,round(m.baseline_percent+(m.id==='M15'?credit:0))])),taskMap=validateTasks(taskData,starting);
 const modules=baseline.modules.map(m=>{assert.match(m.id,/^M(?:0[1-9]|1\d|2[01])$/);assert.ok(Number.isInteger(m.baseline_percent)&&m.baseline_percent>=0&&m.baseline_percent<=100);
  const a=acceptance.get(m.id);assert.ok(a,'Missing acceptance '+m.id);const structural=m.id==='M15'?credit:0,ts=taskMap.get(m.id),earned=ts.reduce((s,t)=>s+t.weight*t.progress/100,0),percent=round(Math.min(100,m.baseline_percent+structural+earned));
  return {id:m.id,name:m.name,baseline_percent:m.baseline_percent,percent,remaining_percent:round(100-percent),acceptance:a.status,measured_migration_credit:round(structural),task_progress_points:round(earned),task_weight_points:round(ts.reduce((s,t)=>s+t.weight,0)),tasks:ts};
 });
 const baselineAverage=round(baseline.modules.reduce((n,m)=>n+m.baseline_percent,0)/21),overall=round3(modules.reduce((n,m)=>n+m.percent,0)/21);
 const total=modules.reduce((n,m)=>n+m.tasks.length,0),verified=modules.reduce((n,m)=>n+m.tasks.filter(t=>t.status==='verified').length,0),inProgress=modules.reduce((n,m)=>n+m.tasks.filter(t=>t.status==='in_progress').length,0);
 return {schema_version:2,metric:'dynamic_weighted_task_progress_not_release_readiness',baseline_percent:baselineAverage,overall_percent:overall,remaining_percent:round3(100-overall),delta_from_baseline:round3(overall-baselineAverage),accepted_modules:modules.filter(m=>m.acceptance==='verified').length,total_modules:21,tasks:{total,verified,in_progress:inProgress,pending:total-verified-inProgress},architecture:{audited_initial_review:config.initial_migration_review,current_review:current,resolved,resolved_percent:round(100*resolved/config.initial_migration_review),max_score_credit:config.cleanup_weight_points,current_score_credit:round(credit)},modules};
}
function markdown(r){const a=r.architecture;return [START,'## درصد پیشرفت پویا — مبتنی بر کارهای وزن‌دار و شواهد','',
 '**پیشرفت مهندسی تخمینی: '+r.overall_percent.toFixed(3)+'٪** | باقی‌مانده: **'+r.remaining_percent.toFixed(3)+'٪** | خط پایه: '+r.baseline_percent.toFixed(2)+'٪ | افزایش: **+'+r.delta_from_baseline.toFixed(3)+' واحد درصد**.','',
 '**وضعیت کارها:** '+r.tasks.verified+' از '+r.tasks.total+' کار تکمیل و تأییدشده؛ '+r.tasks.in_progress+' در حال انجام؛ '+r.tasks.pending+' شروع‌نشده/مسدود. پیشرفت نیمه‌تمام نیز متناسب با درصد ثبت‌شده و مرجع PR/commit محاسبه می‌شود. پیش‌نمایش هر PR در workflow مستقل هنگام بازشدن، ویرایش یا push به‌روزرسانی می‌شود؛ فقط merge و CI موفق registry رسمی main را تغییر می‌دهد.','',
 'این شاخص تخمین مهندسی است، نه آمادگی انتشار. پیشرفت میانی از marker استاندارد <!-- queue-progress --> در توضیحات PR پس از merge به main به‌صورت خودکار در docs/PROGRESS_TASKS.json ثبت می‌شود؛ مقدار فقط افزایشی است. کار تأییدشده علاوه بر آن به SHA چهل‌رقمی، CI موفق و پذیرش صریح نیاز دارد. شمار commit یا خطوط کد به‌تنهایی امتیاز نمی‌سازد.','',
 '**معماری M15:** '+a.resolved+' مورد حل‌شده از '+a.audited_initial_review+' مورد اولیه ('+a.resolved_percent.toFixed(2)+'٪)، '+a.current_review+' مورد باز؛ اعتبار معماری '+a.current_score_credit.toFixed(2)+' از '+a.max_score_credit+' واحد. **پذیرش نهایی:** '+r.accepted_modules+'/21 ماژول.','',
 '| ماژول | پیشرفت | باقی‌مانده | کار تأییدشده | درحال انجام | پذیرش نهایی |','|---|---:|---:|---:|---:|---|',
 ...r.modules.map(m=>'| '+m.id+' — '+m.name+' | '+m.percent.toFixed(2)+'٪ | '+m.remaining_percent.toFixed(2)+'٪ | '+m.tasks.filter(t=>t.status==='verified').length+'/'+m.tasks.length+' | '+m.tasks.filter(t=>t.status==='in_progress').length+' | '+m.acceptance+' |'),'',
 '### ریزکارهای وزن‌دار و وضعیت جاری','| شناسه | کار | وزن از ماژول | پیشرفت | امتیاز کسب‌شده | وضعیت | مرجع |','|---|---|---:|---:|---:|---|---|',
 ...r.modules.flatMap(m=>m.tasks.map(t=>'| '+t.id+' | '+t.title+' | '+t.weight.toFixed(2)+' | '+t.progress+'٪ | '+(t.weight*t.progress/100).toFixed(2)+' | '+t.status+' | '+(t.evidence?.reference||'—')+' |')),'',
 'برای ثبت پیشرفت، marker `queue-progress` را در توضیحات PR درج کنید؛ پس از merge workflow task registry و گزارش را به‌روز می‌کند. کار verified نیازمند SHA، CI موفق و معیار پذیرش تکمیل‌شده است.','',
 'دستورها: node tests/progress-dynamic.cjs --json، --write-docs و --check-docs.',END].join('\n');}
function summaryMarkdown(r){return [SUMMARY_START,
'### وضعیت پویا و معتبر پروژه',
'',
'**پیشرفت مهندسی: '+r.overall_percent.toFixed(3)+'٪** | باقی‌مانده: **'+r.remaining_percent.toFixed(3)+'٪** | تغییر نسبت به خط پایه: **+'+r.delta_from_baseline.toFixed(3)+' واحد درصد**.',
'',
'**کارها:** '+r.tasks.verified+'/'+r.tasks.total+' تأییدشده؛ '+r.tasks.in_progress+' در حال انجام؛ '+r.tasks.pending+' شروع‌نشده/مسدود. **پذیرش نهایی:** '+r.accepted_modules+'/'+r.total_modules+' ماژول.',
'',
'**معماری M15:** '+r.modules.find(m=>m.id==='M15').percent.toFixed(2)+'٪. این شاخص تخمین مهندسی است و معادل آمادگی انتشار نیست.',
'',
'منبع یگانه درصد و جزئیات هر ۲۱ ماژول: `docs/PROJECT_PROGRESS_SCORECARD.fa.md`. این بخش در هر اجرای موفق workflow پیشرفت، به‌صورت خودکار بازتولید می‌شود.',
SUMMARY_END].join('\\n');}
function updateDocument(source,table,startMarker=START,endMarker=END){const start=source.indexOf(startMarker),end=source.indexOf(endMarker);if(start>=0||end>=0){assert.ok(start>=0&&end>start,'Malformed dynamic progress markers');return source.slice(0,start)+table+source.slice(end+endMarker.length);}const first=source.indexOf('\n');assert.ok(first>0,'Missing document heading');return source.slice(0,first+1)+'\n'+table+'\n'+source.slice(first+1);}
function main(){const result=calculate(JSON.parse(read('docs/PROGRESS_BASELINE.json')),JSON.parse(read('docs/M15_FILE_OWNERSHIP.json')),read('docs/PROJECT_ACCEPTANCE_EVIDENCE.fa.md'),JSON.parse(read('docs/PROGRESS_TASKS.json')));const summary=summaryMarkdown(result),targets=[['docs/PROJECT_PROGRESS_SCORECARD.fa.md',markdown(result),START,END],['docs/PROJECT_STATUS_CURRENT.fa.md',summary,SUMMARY_START,SUMMARY_END],['docs/REMAINING_WORK.fa.md',summary,SUMMARY_START,SUMMARY_END]];for(const [file,block,start,end] of targets){const old=read(file),generated=updateDocument(old,block,start,end);if(process.argv.includes('--write-docs'))fs.writeFileSync(path.join(root,file),generated);if(process.argv.includes('--check-docs'))assert.equal(old,generated,'Stale progress report '+file+': run node tests/progress-dynamic.cjs --write-docs');}if(process.env.GITHUB_STEP_SUMMARY)fs.appendFileSync(process.env.GITHUB_STEP_SUMMARY,markdown(result).replace(START,'').replace(END,'')+'\\n');if(process.argv.includes('--json'))console.log(JSON.stringify(result,null,2));else console.log('Dynamic weighted progress '+result.overall_percent.toFixed(3)+'%; remaining '+result.remaining_percent.toFixed(3)+'%; tasks '+result.tasks.verified+'/'+result.tasks.total+' verified, '+result.tasks.in_progress+' in progress; final acceptance '+result.accepted_modules+'/21.');}
if(require.main===module)main();
module.exports={calculate,parseAcceptance,validateTasks,markdown,summaryMarkdown,updateDocument};
