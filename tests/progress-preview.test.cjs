'use strict';
const assert = require('node:assert/strict');
const { preview, markdown } = require('./progress-preview.cjs');
const tasks = { schema_version: 1, modules: [] };
for (let i=1;i<=21;i++) {
  const id='M'+String(i).padStart(2,'0');
  tasks.modules.push({id,tasks:[{id:id+'-T01',title:'Task '+id,weight:10,progress:10,status:'in_progress',evidence:{reference:'PR #1'}}]});
}
const baseline={schema_version:1,modules:Array.from({length:21},(_,i)=>({id:'M'+String(i+1).padStart(2,'0'),name:'Module',baseline_percent:50})),architecture:{module:'M15',initial_migration_review:90,cleanup_weight_points:20}};
const ownership={schema_version:1,entries:[]};
const acceptance=Array.from({length:21},(_,i)=>'| AC-'+String(i+1).padStart(3,'0')+' | M'+String(i+1).padStart(2,'0')+' | Criterion | pending | tests/placeholder.cjs | pending evidence |').join('\n');
const files={
 'docs/PROGRESS_BASELINE.json':JSON.stringify(baseline),
 'docs/M15_FILE_OWNERSHIP.json':JSON.stringify(ownership),
 'docs/PROJECT_ACCEPTANCE_EVIDENCE.fa.md':acceptance,
 'docs/PROGRESS_TASKS.json':JSON.stringify(tasks)
};
const result=preview('<!-- queue-progress\nM01-T01=30\n--> ',files);
assert.equal(result.rows.length,1);
assert.equal(result.rows[0].current,10);
assert.equal(result.rows[0].projected,30);
assert.equal(result.addedPoints,2);
assert.equal(result.projected,50.095);
assert.equal(preview('<!-- queue-progress: none -->',files).rows.length,0);
assert.throws(()=>preview('<!-- queue-progress\nM99-T01=30\n-->',files),/Unknown progress task/);
assert.match(markdown(result),/پیش‌نمایش زنده/);
console.log('Live PR progress preview and non-mutating projection tests passed.');
