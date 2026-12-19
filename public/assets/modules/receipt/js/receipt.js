(function(){
'use strict';
function boot(){
 const control=document.querySelector('[data-receipt-paper]');
 const printButton=document.querySelector('[data-receipt-print]');
 if(!control&&!printButton)return;
 if(control&&control.dataset.bound!=='1'){
  control.dataset.bound='1';
  const apply=()=>{
   const allowed=['58','80','a4','a5'];
   document.body.dataset.receiptPaper=allowed.includes(control.value)?control.value:'a4';
  };
  control.addEventListener('change',apply);
  apply();
 }
 if(printButton&&printButton.dataset.bound!=='1'){
  printButton.dataset.bound='1';
  printButton.addEventListener('click',()=>window.print());
 }
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
else boot();
})();
