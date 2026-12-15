#!/usr/bin/env node
'use strict';
const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..');
const source=fs.readFileSync(path.join(root,'docs/PROJECT_ACCEPTANCE_EVIDENCE.fa.md'),'utf8');
const valid=new Set(['verified','partial','pending','blocked']);
const rows=source.split(/\r?\n/).filter(s=>/^\| AC-\d{3} \|/.test(s)).map(line=>{
 const cells=line.split('|').slice(1,-1).map(s=>s.trim());
 assert.equal(cells.length,6,'Acceptance matrix must contain exactly six columns');
 const [id,module,title,status,rawEvidence,blocker]=cells;
 assert.match(id,/^AC-\d{3}$/);
 assert.match(module,/^M(?:0[1-9]|1\d|2[01])$/);
 assert.ok(title&&blocker, id+' requires a description and blocker/review note');
 assert.ok(valid.has(status),id+' has invalid status: '+status);
 const evidence=rawEvidence.replace(/^\x60|\x60$/g,'');
 assert.ok(evidence.startsWith('tests/')||evidence.startsWith('docs/'),id+' requires project-local evidence path');
 assert.ok(fs.existsSync(path.join(root,evidence)),id+' evidence path missing: '+evidence);
 if(status==='verified'){
  assert.ok(evidence.startsWith('tests/'),id+' verified requires executable test evidence');
  assert.match(blocker,/SHA:[0-9a-f]{40}/i,id+' verified must cite a specific tested SHA');
  assert.match(blocker,/CI:\d+/,id+' verified must cite successful CI run');
 }
 return {id,module,title,status,evidence,blocker};
});
assert.equal(rows.length,21,'Each of the 21 modules must have its baseline acceptance criterion');
assert.equal(new Set(rows.map(x=>x.id)).size,rows.length,'Acceptance criterion IDs must be unique');
for(let i=1;i<=21;i++)assert.equal(rows.filter(x=>x.module==='M'+String(i).padStart(2,'0')).length,1,'Missing or duplicate M'+i);
const verified=rows.filter(x=>x.status==='verified').length;
const byModule=rows.map(x=>({module:x.module,criteria:1,verified:Number(x.status==='verified'),coverage:Number(x.status==='verified')*100,status:x.status,blocker:x.blocker}));
const result={schema_version:1,metric:'listed_acceptance_evidence_coverage_not_product_completion',criteria:rows.length,verified,coverage_percent:Number((verified*100/rows.length).toFixed(2)),modules:byModule};
if(process.argv.includes('--json'))process.stdout.write(JSON.stringify(result,null,2)+'\n');
else{
 console.log('Acceptance evidence: '+verified+'/'+rows.length+' verified = '+result.coverage_percent+'%');
 for(const item of byModule)console.log(item.module+': '+item.coverage+'% evidence; '+item.status+' — '+item.blocker);
 console.log('This is NOT overall product completion. See docs/PROJECT_PROGRESS_SCORECARD.fa.md for provisional planning estimates.');
}
