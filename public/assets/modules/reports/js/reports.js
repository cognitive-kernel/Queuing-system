(function(){
 const boot=()=>window.queuePartialActions?.({root:'reports-workspace',route:'reports',regions:['report-filter','report-results'],blockedQueryKeys:['format'],filterFocusKey:'report-submit',onlyGet:true,historyPush:true});
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
