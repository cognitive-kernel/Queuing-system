#!/usr/bin/env node
'use strict';
// Dynamic engineering estimate; not release readiness and not a test pass rate.
const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');
const round=n=>Number(n.toFixed(2));
const START='<!-- DYNAMIC_PROGRESS_START -->';
const END='<!-- DYNAMIC_PROGRESS_END -->';

function parseAcceptance(source){
 const rows=source.split(/\r?\n/).filter(s=>/^\| AC-\d{3} \|/.test(s));
 const byModule=new Map();
 for(const line of rows){
  const [id,module,,status,,note]=line.split('|').slice(1,-1).map(s=>s.trim());
  assert.match(id,/^AC-\d{3}$/);
  assert.match(module,/^M(?:0[1-9]|1\d|2[01])$/);
  assert.ok(['verified','partial','pending','blocked'].includes(status),'Bad status '+id);
  assert.ok(!byModule.has(module),'Duplicate acceptance '+module);
  if(status==='verified'){
   assert.match(note,/SHA:[0-9a-f]{40}/i,'Accepted work needs tested SHA '+id);
   assert.match(note,/CI:\d+/,'Accepted work needs CI run '+id);
  }
  byModule.set(module,{status,criterion:id});
 }
 return byModule;
}

function calculate(baseline,ownership,acceptanceText){
 assert.equal(baseline.schema_version,1);
 assert.equal(ownership.schema_version,1);
 assert.equal(baseline.modules.length,21,'Exactly 21 modules expected');
 assert.equal(new Set(baseline.modules.map(m=>m.id)).size,21,'Duplicate module');
 const acceptance=parseAcceptance(acceptanceText);
 assert.equal(acceptance.size,21,'All acceptance rows required');
 const config=baseline.architecture;
 assert.equal(config.module,'M15');
 assert.ok(Number.isInteger(config.initial_migration_review)&&config.initial_migration_review>0);
 assert.ok(config.cleanup_weight_points>0&&config.cleanup_weight_points<=30);
 const current=ownership.entries.filter(e=>e.state==='migration-review').length;
 assert.ok(current<=config.initial_migration_review,'M15 review increased; explicitly rebaseline, do not silently cap');
 const resolved=config.initial_migration_review-current;
 const credit=config.cleanup_weight_points*resolved/config.initial_migration_review;
 const modules=baseline.modules.map(m=>{
  assert.match(m.id,/^M(?:0[1-9]|1\d|2[01])$/);
  assert.ok(Number.isInteger(m.baseline_percent)&&m.baseline_percent>=0&&m.baseline_percent<=100);
  const a=acceptance.get(m.id);
  assert.ok(a,'Missing acceptance '+m.id);
  const structural=m.id==='M15'?credit:0;
  assert.ok(m.baseline_percent+structural<=100,'Architecture weight exceeds 100');
  const percent=a.status==='verified'?100:round(m.baseline_percent+structural);
  return {id:m.id,name:m.name,baseline_percent:m.baseline_percent,percent,
   remaining_percent:round(100-percent),acceptance:a.status,measured_migration_credit:round(structural)};
 });
 const baselineAverage=round(baseline.modules.reduce((n,m)=>n+m.baseline_percent,0)/21);
 const overall=round(modules.reduce((n,m)=>n+m.percent,0)/21);
 return {schema_version:1,metric:'dynamic_estimated_engineering_progress_not_release_readiness',
  baseline_percent:baselineAverage,overall_percent:overall,remaining_percent:round(100-overall),
  delta_from_baseline:round(overall-baselineAverage),
  accepted_modules:modules.filter(m=>m.acceptance==='verified').length,total_modules:21,
  architecture:{audited_initial_review:config.initial_migration_review,current_review:current,
   resolved,resolved_percent:round(100*resolved/config.initial_migration_review),
   max_score_credit:config.cleanup_weight_points,current_score_credit:round(credit)},modules};
}

function markdown(result){
 const a=result.architecture;
 return [
  START,
  '## درصد پویا — محاسبه‌شده از وضعیت فعلی مخزن',
  '',
  '**پیشرفت مهندسی تخمینی: '+result.overall_percent.toFixed(2)+'٪** | باقی‌مانده: **'+result.remaining_percent.toFixed(2)+'٪** | خط پایه تاریخی: '+result.baseline_percent.toFixed(2)+'٪ | افزایش مستند: **+'+result.delta_from_baseline.toFixed(2)+' واحد درصد**.',
  '',
  'این رقم تأیید آمادگی انتشار نیست. پایه ۲۱ ماژول از ارزیابی اولیه ثابت مانده و پیشرفت جدید تنها از شمار فایل‌های migration-review و وضعیت verified در ماتریس پذیرش به دست می‌آید. کاهش فایل‌های نیازمند بازبینی سقف '+a.max_score_credit+' امتیاز در M15 دارد؛ تعداد commit یا خطوط کد امتیاز تولید نمی‌کند.',
  '',
  '**پیشرفت قابل شمارش معماری:** '+a.resolved+' مورد حل‌شده از '+a.audited_initial_review+' مورد اولیه ('+a.resolved_percent.toFixed(2)+'٪)؛ '+a.current_review+' مورد باز. **تأیید نهایی:** '+result.accepted_modules+' ماژول از ۲۱ ماژول.',
  '',
  '| ماژول | پیشرفت پویا | باقیمانده | وضعیت پذیرش |',
  '|---|---:|---:|---|',
  ...result.modules.map(m=>'| '+m.id+' — '+m.name+' | '+m.percent.toFixed(2)+'٪ | '+m.remaining_percent.toFixed(2)+'٪ | '+m.acceptance+' |'),
  '',
  'دستور محاسبه خودکار: node tests/progress-dynamic.cjs --json. دستور بازسازی گزارش: node tests/progress-dynamic.cjs --write-docs. دستور CI برای منع آمار قدیمی: node tests/progress-dynamic.cjs --check-docs. شاخص پذیرش نهایی و تست محیط واقعی جداگانه محاسبه می‌شوند.',
  '',
  '### توجه به تاریخچه',
  'جدول پنج‌ستونی پایین تصویر اولیه امتیازهای ۱۵ دسامبر است. برای مقدار جاری فقط جدول پویا بالا معتبر است؛ تغییر وزن یا خط پایه بدون ثبت علت و تست ممنوع است.',
  END
 ].join('\n');
}

function updateDocument(source,table){
 const start=source.indexOf(START),end=source.indexOf(END);
 if(start>=0||end>=0){
  assert.ok(start>=0&&end>start,'Malformed dynamic progress markers');
  return source.slice(0,start)+table+source.slice(end+END.length);
 }
 const first=source.indexOf('\n');
 assert.ok(first>0,'Missing scorecard heading');
 return source.slice(0,first+1)+'\n'+table+'\n'+source.slice(first+1);
}

function main(){
 const result=calculate(JSON.parse(read('docs/PROGRESS_BASELINE.json')),
  JSON.parse(read('docs/M15_FILE_OWNERSHIP.json')),
  read('docs/PROJECT_ACCEPTANCE_EVIDENCE.fa.md'));
 const report=markdown(result);
 const dest='docs/PROJECT_PROGRESS_SCORECARD.fa.md';
 const old=read(dest);
 const generated=updateDocument(old,report);
 if(process.argv.includes('--write-docs'))fs.writeFileSync(path.join(root,dest),generated);
 if(process.argv.includes('--check-docs'))
  assert.equal(old,generated,'Stale progress report: run node tests/progress-dynamic.cjs --write-docs');
 if(process.env.GITHUB_STEP_SUMMARY)
  fs.appendFileSync(process.env.GITHUB_STEP_SUMMARY,report.replace(START,'').replace(END,'')+'\n');
 if(process.argv.includes('--json'))console.log(JSON.stringify(result,null,2));
 else console.log('Dynamic engineering estimate '+result.overall_percent.toFixed(2)+'%; remaining '+
  result.remaining_percent.toFixed(2)+'%; M15 legacy review '+result.architecture.current_review+
  '/'+result.architecture.audited_initial_review+'; final acceptance '+result.accepted_modules+'/21.');
}
if(require.main===module)main();
module.exports={calculate,parseAcceptance,markdown,updateDocument};
