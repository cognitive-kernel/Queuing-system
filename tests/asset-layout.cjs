'use strict';
const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');
const modules='public/assets/modules';
const shared='public/assets/shared';
const rootFiles=fs.readdirSync(path.join(root,modules),{withFileTypes:true}).filter(x=>x.isDirectory()).map(x=>x.name);
assert(rootFiles.length>=10,'module assets must be separated');
const found=new Set();
for(const name of rootFiles){
 assert(/^[a-z0-9-]+$/.test(name),'invalid module name '+name);
 for(const kind of ['css','js']){
  const dir=path.join(root,modules,name,kind);
  if(!fs.existsSync(dir))continue;
  const files=fs.readdirSync(dir);
  assert.deepEqual(files,[name+'.'+kind],'one scoped module asset per type: '+name);
  found.add(name+'.'+kind);
 }
}
for(const kind of ['css','js']){
 const dir=path.join(root,shared,kind);
 assert(fs.statSync(dir).isDirectory());
 for(const file of fs.readdirSync(dir))assert(file.endsWith('.'+kind),'wrong shared asset category '+file);
}
const managerAsync=read('public/assets/modules/manage-bookings/js/manage-bookings.js');
assert.match(managerAsync,/if\(busy\)\{event\.preventDefault\(\);return;\}/,'manager bookings duplicate submits cannot fall through to native reload');
assert.match(managerAsync,/requestUrl\.searchParams\.get\('org'\)!==workspace\.dataset\.org/,'manager GET filters must be revalidated after FormData');
assert.match(managerAsync,/attempted\.searchParams\.get\('route'\)==='manage-bookings'/,'invalid same-route tenant action must not navigate');

assert.equal((managerAsync.match(/redirect:'error'/g)||[]).length,3,'manager local GET/POST/refresh must refuse HTTP redirects');
const layout=read('src/views/layout.php');
assert.match(layout,/assets\/modules\//);
assert.match(layout,/assets\/shared\/css\/base\.css/);
assert.match(layout,/assets\/shared\/js\/partial-actions\.js/);
assert.ok(layout.includes('/assets/modules/identity/js/identity.js'),'Identity-only scripts must be module-owned');
assert.ok(fs.existsSync(path.join(root,'public/assets/modules/identity/js/identity.js')),'Identity module JS missing');
assert.ok(!fs.existsSync(path.join(root,'public/assets/shared/js/'+'identity-forms.js')),'Identity-only JS must not be shared');
const tv=read('src/views/queue-display.php');
assert.match(tv,/assets\/modules\/queue-display\/css\/queue-display\.css/);
assert.match(tv,/assets\/modules\/queue-display\/js\/queue-display\.js/);
const allPaths=[];
function walk(dir){for(const x of fs.readdirSync(dir,{withFileTypes:true})){const p=path.join(dir,x.name);if(x.isDirectory())walk(p);else allPaths.push(p);}}
for(const d of ['src','public','tests','.github'])walk(path.join(root,d));
let old=[];
for(const abs of allPaths){
 if(!/\.(php|js|cjs|css|yml|yaml|html)$/.test(abs))continue;
 const rel=path.relative(root,abs).replaceAll(path.sep,'/');
 if(rel.startsWith(modules+'/')||rel.startsWith(shared+'/'))continue;
 const content=fs.readFileSync(abs,'utf8');
 if(/assets\/pages\/|assets\/shared\/(?!css\/|js\/)/.test(content))old.push(rel);
 if(rel.startsWith('tests/')||rel.startsWith('src/')||rel.startsWith('.github/')){
  for(const match of content.matchAll(/assets\/(?:modules\/[a-z0-9-]+\/(?:css|js)\/[a-z0-9-]+\.(?:css|js)|shared\/(?:css|js)\/[a-z0-9-]+\.(?:css|js))/g)){
   const asset='public/'+match[0];assert(fs.existsSync(path.join(root,asset)),rel+' points to absent '+asset);
  }
 }
}
assert.deepEqual(old,[],'legacy asset paths found');
const jsDirs=[path.join(root,modules),path.join(root,shared,'js')];
const jsFiles=[];function addJs(dir){for(const x of fs.readdirSync(dir,{withFileTypes:true})){const p=path.join(dir,x.name);if(x.isDirectory())addJs(p);else if(p.endsWith('.js'))jsFiles.push(p);}}
for(const d of jsDirs)addJs(d);
// M15/P2-01: every module keeps local interactions in the current document.
// Reject common alternative whole-page navigation shortcuts in module scripts;
// explicit external PSP/navigation/download flows remain outside this rule.
for(const file of jsFiles){
 const relative=path.relative(root,file).replaceAll(path.sep,'/');
 const code=read(relative);
 assert.doesNotMatch(code,/\blocation\.reload\s*\(/,'full reload in '+relative);
 if(relative.startsWith('public/assets/modules/')){
  assert.doesNotMatch(code,/\b(?:window\.|document\.)?location\.(?:assign|replace)\s*\(\s*(?:location\.(?:href|toString\(\))|window\.location\.href)\s*\)/,
    'Module cannot navigate to the current document to simulate a reload: '+relative);
 }
}

const displayJs=read('public/assets/modules/queue-display/js/queue-display.js');
assert.match(displayJs,/endpoint\.origin!==location\.origin/,'display token stays on same origin');
assert.match(displayJs,/endpoint\.searchParams\.get\('route'\)!=='queue-snapshot'/,'display token sent only to snapshot route');
assert.match(displayJs,/credentials:'same-origin'/,'display polling has explicit credential scope');
assert.match(displayJs,/redirect:'error'/,'display polling cannot forward credential-bearing requests via redirects');
const bookingJs=read('public/assets/modules/book/js/book.js');
assert.equal((bookingJs.match(/redirect:'error'/g)||[]).length,2,'free booking POST and the subsequent GET must reject HTTP redirects');
assert.match(bookingJs,/workspaces\.length!==1/,'book refresh rejects duplicate workspaces');
assert.match(bookingJs,/oldSlots\.length!==1\|\|newSlots\.length!==1/,'book refresh rejects duplicate or missing slots');
assert.match(bookingJs,/oldSlots\[0\]\.replaceWith\(replacement\)/,'book refresh replaces only validated slot panel');

const receiptCss=read('public/assets/modules/receipt/css/receipt.css');
const receiptView=read('src/views/receipt.php');
assert.match(receiptCss,/@media print\s*\{/,'receipt chrome is hidden only for print');
assert.match(receiptCss,/\.page-receipt \.receipt-print-control\s*\{display:none!important\}/,'receipt print action is hidden only when printing');
assert.doesNotMatch(receiptCss.slice(0,receiptCss.indexOf('@media print')),/display\s*:\s*none\s*!important/i,'receipt button must not be hidden on screen');
assert.match(receiptView,/class="receipt-print-control"/,'receipt print action is a named module control');
assert.match(receiptView,/data-receipt-paper/,'receipt exposes a local print profile selector');
assert.match(receiptView,/data-receipt-print/,'receipt print action is a non-submitting button');
const receiptJs=read('public/assets/modules/receipt/js/receipt.js');
assert.match(receiptJs,/document\.body\.dataset\.receiptPaper/,'print profile changes locally without navigation');
assert.match(receiptJs,/window\.print\(\)/,'receipt printing uses the explicit print action');
for(const profile of ['58','80','a4','a5'])assert.match(receiptCss,new RegExp('@page receipt-'+profile+'\\s*\\{'),'receipt print profile '+profile+' is defined');
console.log('Modular assets, receipt print-only visibility, missing paths and no-full-reload contracts passed ('+found.size+' module files; '+jsFiles.length+' scripts)');
