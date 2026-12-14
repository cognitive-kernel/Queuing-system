(function(){
 const boot=()=>window.queuePartialActions?.({root:'admin-workspace',route:'admin',regions:['subscription-revenue'],blockedQueryKeys:['export','receipt','refund_receipt'],filterFocusKey:'subscriptions-filter',onlyGet:true,historyPush:true});
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
