(function(){
'use strict';
function enhance(root=document){
 root.querySelectorAll('input[name=closed]').forEach(box=>{
  if(box.dataset.closedBound==='1')return;
  box.dataset.closedBound='1';
  const sync=()=>{
   for(const name of ['start','end','minutes','capacity','price']){
    const field=box.form?.elements.namedItem(name);
    if(field)field.disabled=box.checked;
   }
  };
  box.addEventListener('change',sync);sync();
 });
}
window.queueManageEnhance=enhance;
enhance();
})();
