(function(){
 'use strict';
 const boot=()=>window.queuePartialActions?.({
  root:'users-workspace',route:'users',regions:['user-directory']
 });
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
