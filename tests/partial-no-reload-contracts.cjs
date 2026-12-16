'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

const modules=['admin','manage','reports','reception','users','account','auth','dashboard','book','manage-bookings'];
for(const name of modules){
 const asset='public/assets/modules/'+name+'/js/'+name+'.js';
 const contents=read(asset);
 new vm.Script(contents,{filename:asset});
 assert.doesNotMatch(contents,/\b(?:window\.)?location\.reload\s*\(/,'Full document reload prohibited: '+name);
}
const booking=read('public/assets/modules/book/js/book.js');
assert.match(booking,/const scrollX=window\.scrollX,scrollY=window\.scrollY/,'free booking date/slots refresh must capture viewport');
assert.match(booking,/window\.scrollTo\(scrollX,scrollY\)/,'free booking date/slots refresh must restore viewport');
assert.equal((booking.match(/redirect:'error'/g)||[]).length,2,'Free booking POST/GET must not follow 3xx (PSP, login or tenant redirect)');
assert.match(booking,/uncertain=true;throw new Error/,'Unknown booking POST outcome must not retry automatically');
const identity=read('public/assets/modules/identity/js/identity.js');
assert.match(identity,/window\.scrollTo\(scrollX,scrollY\)/,'recovery SMS must preserve page position after scoped form replacement');
const shared=read('public/assets/shared/js/partial-actions.js');
new vm.Script(shared);
assert.match(shared,/document\.importNode\(fresh,true\)/,'Only scoped server regions are installed');
assert.match(shared,/const scrollX=window\.scrollX,scrollY=window\.scrollY/,'Record viewport before region replacement');
assert.match(shared,/window\.scrollTo\(scrollX,scrollY\)/,'Restore viewport after scoped updates');
assert.match(shared,/roots\.length!==1/,'Malformed HTML or duplicate roots must be rejected');
assert.match(shared,/new Set\(regions\)/,'Duplicate target regions must not update DOM');
assert.match(shared,/next\.dataset\.org!==root\.dataset\.org/,'Never update wrong tenant');
assert.match(shared,/redirect:'error'/,'Never follow cross-route redirects automatically');
assert.match(shared,/hash!==location\.hash/,'Intentional anchor navigation must work');
assert.match(shared,/config\.actionRegions\?\.\[mutation\]/,'Unknown management POST must not cause full-page fallback');
assert.match(shared,/getRegionsForGet\(link\)/,'Manager links must use nearest validated region');
assert.match(shared,/getRegionsForGet\(form\)/,'Manager GET forms must use nearest validated region');
assert.match(shared,/root\.querySelectorAll\('\[data-ajax-region="'\+region\+'"\]'\)\.length!==1/,'Manager GET target must be unique');
assert.match(shared,/link\.dataset\.fullNavigation==='true'/,'Deliberate full navigation must require an explicit opt-in');
assert.match(shared,/if\(link\?\.dataset\.fullNavigation==='true'\)return;/,'Explicit same-route link must bypass AJAX');
assert.match(shared,/form\.dataset\.fullNavigation==='true'\)return;/,'Explicit form must bypass AJAX');

assert.match(shared,/const rawAction=form\.getAttribute/,'Same-route mismatched tenant GET action cannot reload');
assert.match(shared,/const sameTenant=target\.origin===location\.origin/,'Tampered GET/download tenant must be rejected');
assert.match(shared,/if\(isDownload\)\{/,'Explicit downloads retain native GET behavior');
assert.match(shared,/if\(active\)\{event\.preventDefault\(\);return;\}/,'In-flight second submission must never trigger a native document reload');
assert.doesNotMatch(shared,/\b(?:window\.)?location\.reload\s*\(/);
const policy=read('docs/UI_ASYNC_CONTRACT.fa.md');
assert.ok(policy.includes('AJAX')&&policy.includes('manage'),'No-full-reload rule must stay documented');
console.log('10 module interaction scripts, shared AJAX atomic region/tenant contract and no-reload guard passed');
