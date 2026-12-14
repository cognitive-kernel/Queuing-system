(function(){
 'use strict';
 const boot=()=>window.queuePartialActions?.({
  root:'book-workspace',route:'book',
  regions:['booking-date','booking-slots'],
  onlyGet:true,historyPush:true,focusRegion:true
 });
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
