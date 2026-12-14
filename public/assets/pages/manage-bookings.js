'use strict';
document.addEventListener('DOMContentLoaded',()=>{
 const workspace=document.getElementById('manager-workspace');
 if(!workspace)return;
 const partialHeader='X-Queue-Partial';
 let busy=false;
 let lastSubmitter=null;
 const notices=()=>{
  let el=document.getElementById('manager-ajax-status');
  if(!el){
   el=document.createElement('div');
   el.id='manager-ajax-status';
   el.setAttribute('role','status');
   el.setAttribute('aria-live','polite');
   workspace.parentNode.insertBefore(el,workspace);
  }
  return el;
 };
 const notify=(message,error=false)=>{
  const el=notices();
  el.textContent=message||'';
  el.className=error?'notice error':'notice';
 };
 const urlForForm=(form)=>{
  const target=new URL(form.getAttribute('action')||window.location.href,window.location.href);
  if(target.origin!==window.location.origin)return null;
  if(target.searchParams.get('route')!=='manage-bookings')return null;
  return target;
 };
 const capture=(form,submitter)=>{
  const data=new FormData(form);
  if(submitter&&submitter.name)data.set(submitter.name,submitter.value);
  return data;
 };
 async function getFragment(url){
  if(url.origin!==window.location.origin||url.searchParams.get('route')!=='manage-bookings')
    throw new Error('آدرس به‌روزرسانی معتبر نیست.');
  const response=await fetch(url.toString(),{
   method:'GET',headers:{[partialHeader]:'manager-workspace','Accept':'application/json'},
   credentials:'same-origin',cache:'no-store'
  });
  const result=await response.json();
  if(!response.ok||result.error)throw new Error(result.error||'بارگذاری بخش مدیریت ناموفق بود.');
  if(typeof result.html!=='string')throw new Error('پاسخ بخش مدیریت معتبر نیست.');
  const doc=new DOMParser().parseFromString(result.html,'text/html');
  const next=doc.querySelector('#manager-workspace');
  if(!next)throw new Error('قسمت مدیریت در پاسخ سرور یافت نشد.');
  workspace.innerHTML=next.innerHTML;
  if(window.queueEnhance)window.queueEnhance(workspace);
  if(window.queueDatepickerEnhance)window.queueDatepickerEnhance(workspace);
  initializeCalendar();
  return result;
 }
 async function submitPartial(form,submitter){
  if(busy)return;
  const target=urlForForm(form);
  if(!target)return;
  busy=true;
  const original=submitter;
  if(original)original.disabled=true;
  notify('در حال ثبت و به‌روزرسانی قسمت مرتبط…');
  try{
   const method=(form.getAttribute('method')||'get').toUpperCase();
   const data=capture(form,submitter);
   let requestUrl=target;
   let response;
   if(method==='GET'){
    requestUrl=new URL(target);
    for(const [key,value] of data.entries())if(typeof value==='string')requestUrl.searchParams.set(key,value);
    response=await fetch(requestUrl.toString(),{
     method:'GET',headers:{[partialHeader]:'manager-workspace','Accept':'application/json'},
     credentials:'same-origin',cache:'no-store'
    });
   }else{
    response=await fetch(target.toString(),{
     method:'POST',headers:{[partialHeader]:'manager-workspace','Accept':'application/json'},
     body:data,credentials:'same-origin',cache:'no-store'
    });
   }
   const result=await response.json();
   if(!response.ok||result.error)throw new Error(result.error||'ثبت عملیات ناموفق بود.');
   if(result.redirect){
    const redirect=new URL(result.redirect,window.location.href);
    const finalResult=await getFragment(redirect);
    history.replaceState(null,'',redirect.pathname+redirect.search);
    notify(finalResult.notice||result.notice||'تغییرات ثبت شد.');
   }else if(result.html){
    const doc=new DOMParser().parseFromString(result.html,'text/html');
    const next=doc.querySelector('#manager-workspace');
    if(!next)throw new Error('بخش مدیریت در پاسخ سرور پیدا نشد.');
    workspace.innerHTML=next.innerHTML;
    if(window.queueEnhance)window.queueEnhance(workspace);
    if(window.queueDatepickerEnhance)window.queueDatepickerEnhance(workspace);
    initializeCalendar();
    if(method==='GET')history.replaceState(null,'',requestUrl.pathname+requestUrl.search);
    notify(result.notice||'اطلاعات به‌روز شد.');
   }else throw new Error('پاسخ سرور قابل استفاده نیست.');
  }catch(error){
   notify(error.message||'خطای ارتباط با سرور؛ قبل از تلاش دوباره وضعیت ثبت را بررسی کنید.',true);
  }finally{
   busy=false;
   if(original&&original.isConnected)original.disabled=false;
  }
 }
 workspace.addEventListener('click',event=>{
  const button=event.target.closest('button');
  if(button&&button.form)lastSubmitter=button;
 });
 workspace.addEventListener('submit',event=>{
  const form=event.target;
  if(!(form instanceof HTMLFormElement)||form.target||form.dataset.fullNavigation==='true')return;
  const submitter=event.submitter||((lastSubmitter&&lastSubmitter.form===form)?lastSubmitter:null);
  lastSubmitter=null;
  if(event.defaultPrevented)return;
  if(!urlForForm(form))return;
  event.preventDefault();
  submitPartial(form,submitter);
 });
 function initializeCalendar(){
  const root=workspace.querySelector('#manager-calendar');
  if(!root)return;
  const form=workspace.querySelector('#calendar-move-form'),status=workspace.querySelector('#calendar-status');
  let selected=null;
  if(!form||!status)return;
  function select(button){
   if(busy)return;
   selected=button;
   root.querySelectorAll('.calendar-booking').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));
   status.textContent='زمان آزاد مقصد را انتخاب کنید.';
  }
  function move(target){
   if(!selected||busy)return;
   if(!window.confirm('نوبت انتخابی به تاریخ '+target.dataset.date+' ساعت '+target.dataset.time+' منتقل شود؟'))return;
   form.elements.namedItem('id').value=selected.dataset.booking;
   form.elements.namedItem('date').value=target.dataset.date;
   form.elements.namedItem('time').value=target.dataset.time;
   status.textContent='در حال ثبت جابه‌جایی…';
   submitPartial(form,null);
  }
  root.querySelectorAll('.calendar-booking').forEach(button=>{
   button.setAttribute('aria-pressed','false');
   button.addEventListener('click',()=>select(button));
   button.addEventListener('dragstart',e=>{
    select(button);e.dataTransfer.setData('text/plain',button.dataset.booking);
    e.dataTransfer.effectAllowed='move';
   });
  });
  root.querySelectorAll('.calendar-target').forEach(target=>{
   target.addEventListener('click',()=>move(target));
   target.addEventListener('dragover',e=>{
    if(selected&&!busy){e.preventDefault();e.dataTransfer.dropEffect='move';target.classList.add('drag-over');}
   });
   target.addEventListener('dragleave',()=>target.classList.remove('drag-over'));
   target.addEventListener('drop',e=>{
    e.preventDefault();target.classList.remove('drag-over');
    if(selected&&e.dataTransfer.getData('text/plain')===selected.dataset.booking)move(target);
   });
  });
 }
 initializeCalendar();
});
