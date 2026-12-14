(function(){
'use strict';
const digits=s=>String(s).replace(/[0-9]/g,x=>'۰۱۲۳۴۵۶۷۸۹'[+x]);
const iso=a=>a[0]+'-'+String(a[1]).padStart(2,'0')+'-'+String(a[2]).padStart(2,'0');
const fmt=x=>{try{const j=Jalali.toJalali(...x.split('-').map(Number));return digits(j[0]+'/'+String(j[1]).padStart(2,'0')+'/'+String(j[2]).padStart(2,'0'))}catch(e){return x}};
function enhance(root=document){
 root.querySelectorAll('[data-jdate]').forEach(x=>x.textContent=fmt(x.dataset.jdate));
 root.querySelectorAll('[data-confirm]').forEach(b=>{
  if(b.dataset.confirmBound==='1')return;
  b.dataset.confirmBound='1';
  b.addEventListener('click',e=>{if(!confirm(b.dataset.confirm))e.preventDefault();});
 });
}
window.queueEnhance=enhance;
enhance();
})();
