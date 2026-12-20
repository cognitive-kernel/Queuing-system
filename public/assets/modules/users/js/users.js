(function(){
 'use strict';
 const boot=()=>window.queuePartialActions?.({
  root:'users-workspace',route:'users',regions:['user-directory'],focusRegion:true
 });
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
