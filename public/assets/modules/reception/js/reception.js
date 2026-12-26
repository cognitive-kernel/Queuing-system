(function(){
'use strict';
function boot(){
 const regions=['reception-date','walkin-create','discount-requests','reception-operations'];
 const hasPaymentReconciliation=!!document.querySelector('#reception-workspace [data-ajax-region="payment-reconciliation"]');
 const actionRegions={};
 if(hasPaymentReconciliation){
  regions.splice(3,0,'payment-reconciliation');
  actionRegions.reception_payment_reconcile_closed_unpaid=['payment-reconciliation','walkin-create','reception-operations'];
 }
 window.queuePartialActions?.({root:'reception-workspace',route:'reception',regions,actionRegions,focusRegion:true});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
else boot();
})();
