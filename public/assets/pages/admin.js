(function(){
 'use strict';
 const actionRegions={
  org:['admin-onboarding','admin-org-list','admin-validity'],
  manager:['admin-onboarding'],
  toggle:['admin-org-list','admin-validity'],
  validity:['admin-validity'],
  subscription_plan:['admin-subscription-plans'],
  subscription_refund:['subscription-revenue'],
  subscription_attach_authority:['subscription-revenue'],
  subscription_retry:['subscription-revenue']
 };
 const boot=()=>window.queuePartialActions?.({
  root:'admin-workspace',route:'admin',
  regions:['subscription-revenue'],actionRegions,
  blockedQueryKeys:['export','receipt','refund_receipt'],
  filterFocusKey:'subscriptions-filter',historyPush:true,focusRegion:true
 });
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
