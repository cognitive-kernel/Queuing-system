(function(){
'use strict';
function boot(){
 window.queuePartialActions?.({root:'reception-workspace',route:'reception',regions:['reception-date','walkin-create','discount-requests','payment-reconciliation','reception-operations'],actionRegions:{reception_payment_reconcile_closed_unpaid:['payment-reconciliation','walkin-create','reception-operations']},focusRegion:true});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
else boot();
})();
