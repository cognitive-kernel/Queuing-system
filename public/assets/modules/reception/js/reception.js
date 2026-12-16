(function(){
'use strict';
function boot(){
 window.queuePartialActions?.({root:'reception-workspace',route:'reception',regions:['reception-date','walkin-create','discount-requests','reception-operations'],focusRegion:true});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
else boot();
})();
