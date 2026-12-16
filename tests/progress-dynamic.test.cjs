'use strict';
const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..');
const {calculate,parseAcceptance,markdown,updateDocument}=require('./progress-dynamic.cjs');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');
const baseline=JSON.parse(read('docs/PROGRESS_BASELINE.json'));
const inventory=JSON.parse(read('docs/M15_FILE_OWNERSHIP.json'));
const acceptance=read('docs/PROJECT_ACCEPTANCE_EVIDENCE.fa.md');
const original=calculate(baseline,inventory,acceptance);
assert.equal(original.modules.length,21);
assert.equal(original.architecture.audited_initial_review,90);
assert.equal(original.architecture.current_review,inventory.entries.filter(e=>e.state==='migration-review').length);
assert.ok(original.overall_percent>=original.baseline_percent);
assert.equal(original.accepted_modules,original.modules.filter(m=>m.acceptance==='verified').length,'Acceptance must only come from verified rows');
const fake=JSON.parse(JSON.stringify(inventory));
const candidate=fake.entries.find(e=>e.state==='migration-review');
if(candidate){
 candidate.state='supported';
 const improved=calculate(baseline,fake,acceptance);
 assert.equal(improved.architecture.current_review,original.architecture.current_review-1);
 assert.ok(improved.overall_percent>original.overall_percent,'Less outstanding work must increase dynamic progress');
 assert.ok(improved.modules.find(m=>m.id==='M15').percent>original.modules.find(m=>m.id==='M15').percent);
 for(const m of original.modules.filter(m=>m.id!=='M15'))
  assert.equal(m.percent,improved.modules.find(x=>x.id===m.id).percent,'Unrelated module changed');
}
const candidateRow=acceptance.split('\n').find(line=>/^\| AC-\d{3} \|/.test(line)&&!line.includes('| verified |'));
if(candidateRow){
 const cells=candidateRow.split('|').slice(1,-1).map(s=>s.trim());
 const approved=acceptance.replace(candidateRow,candidateRow.replace('| '+cells[3]+' |','| verified |')
  .replace(/ \|[^|]* \|$/, ' | SHA:'+'a'.repeat(40)+' CI:12345 |'));
 const accepted=calculate(baseline,inventory,approved);
 assert.equal(accepted.accepted_modules,original.accepted_modules+1);
 assert.equal(accepted.modules.find(m=>m.id===cells[1]).percent,100);
 assert.ok(accepted.overall_percent>original.overall_percent);
}
const firstLine=acceptance.split('\n').find(line=>line.startsWith('| AC-001 |'));
const duplicated=acceptance+'\n'+firstLine+'\n';
assert.throws(()=>parseAcceptance(duplicated),/Duplicate acceptance/);
const invalid={...baseline,architecture:{...baseline.architecture,initial_migration_review:1}};
const overflow=JSON.parse(JSON.stringify(inventory));
for(let i=0;i<2;i++)overflow.entries.push({path:'src/services/test-new-review-'+i+'.php',owner:'M07',layer:'legacy-service',state:'migration-review'});
assert.throws(()=>calculate(invalid,overflow,acceptance),/rebaseline/);
const table=markdown(original),doc=read('docs/PROJECT_PROGRESS_SCORECARD.fa.md');
assert.equal(updateDocument(updateDocument(doc,table),table),updateDocument(doc,table),
 'Generated report must be byte-for-byte idempotent');
console.log('Dynamic progress baseline, monotonic improvement, accepted gate and document contracts passed');
