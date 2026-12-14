const assert=require('node:assert/strict');global.window={};require('../public/assets/shared/js/jalali.js');const j=window.Jalali;
assert.deepEqual(j.toJalali(2026,9,23),[1405,7,1]);
assert.deepEqual(j.toGregorian(1405,7,1),[2026,9,23]);
assert.throws(()=>j.toGregorian(1405,12,31));
for(let t=Date.UTC(2024,0,1);t<Date.UTC(2028,0,1);t+=86400000){const d=new Date(t),g=[d.getUTCFullYear(),d.getUTCMonth()+1,d.getUTCDate()];assert.deepEqual(j.toGregorian(...j.toJalali(...g)),g);}
console.log('Calendar round-trip checks passed');
