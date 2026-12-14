(function(){
 'use strict';
 const boot=()=>window.queuePartialActions?.({
  root:'account-workspace',route:'account',regions:['account-security'],focusRegion:true
 });
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
