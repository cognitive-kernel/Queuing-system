(function(){
'use strict';
function bootSystemDashboard(root){
 const button=root.querySelector('[data-system-metrics-refresh]');
 const status=root.querySelector('[data-system-metrics-status]');
 const region=root.querySelectorAll('[data-ajax-region="system-dashboard-metrics"]');
 if(!button||!status||region.length!==1)return;
 let busy=false;
 const refresh=async manual=>{
  if(busy)return;
  busy=true;
  const wasDisabled=button.disabled;
  button.disabled=true;
  if(manual)status.textContent='در حال دریافت آمار سامانه…';
  try{
   const url=new URL(location.href);
   if(url.origin!==location.origin)throw new Error('آدرس داشبورد نامعتبر است.');
   url.searchParams.set('route','dashboard');
   url.searchParams.delete('org');
   const response=await fetch(url,{
    method:'GET',credentials:'same-origin',redirect:'error',cache:'no-store',
    headers:{'X-Queue-Partial':'dashboard-workspace','Accept':'application/json'}
   });
   if(!(response.headers.get('content-type')||'').includes('application/json'))
    throw new Error('پاسخ سرور نامعتبر است.');
   const data=await response.json();
   if(!response.ok||data.error||typeof data.html!=='string')
    throw new Error(data.error||'آمار سامانه دریافت نشد.');
   const doc=new DOMParser().parseFromString(data.html,'text/html');
   const roots=doc.querySelectorAll('#system-dashboard-workspace');
   if(roots.length!==1)throw new Error('ساختار داشبورد در پاسخ سرور معتبر نیست.');
   const fresh=roots[0].querySelectorAll('[data-ajax-region="system-dashboard-metrics"]');
   const current=root.querySelectorAll('[data-ajax-region="system-dashboard-metrics"]');
   if(fresh.length!==1||current.length!==1)
    throw new Error('ناحیه آمار در پاسخ سرور ناقص یا تکراری است.');
   const replacement=document.importNode(fresh[0],true);
   const scrollX=window.scrollX,scrollY=window.scrollY;
   current[0].replaceWith(replacement);
   window.scrollTo(scrollX,scrollY);
   if(manual){
    replacement.focus({preventScroll:true});
    status.textContent='آمار سامانه به‌روزرسانی شد.';
   }else if(status.className==='error'){
    status.textContent='';
    status.className='';
   }
  }catch(error){
   status.textContent=error.message||'خطا در دریافت آمار سامانه.';
   status.className='error';
  }finally{
   button.disabled=wasDisabled;
   busy=false;
  }
 };
 button.addEventListener('click',event=>{
  event.preventDefault();
  void refresh(true);
 });
 // Keep system-wide counters current without requiring an administrator to
 // remember to press refresh. Pause background traffic while the tab is hidden.
 window.setInterval(()=>{
  if(document.visibilityState==='visible')void refresh(false);
 },60000);
 document.addEventListener('visibilitychange',()=>{
  if(document.visibilityState==='visible')void refresh(false);
 });
}
function boot(){
 const systemRoot=document.getElementById('system-dashboard-workspace');
 if(systemRoot){bootSystemDashboard(systemRoot);return;}
 const root=document.getElementById('dashboard-workspace');
 if(!root)return;
 const status=document.createElement('p');
 status.setAttribute('role','status');
 status.setAttribute('aria-live','polite');
 status.className='notice';
 root.before(status);
 let busy=false;
 function notice(message,error=false){
  status.textContent=message;
  status.className=error?'notice error':'notice';
 }
 function localUrl(raw,allowed){
  const u=new URL(raw,location.href);
  if(u.origin!==location.origin||!allowed.includes(u.searchParams.get('route')))return null;
  return u;
 }
 function validatedRegions(html,names){
  if(typeof html!=='string')throw new Error('ساختار پاسخ نامعتبر است؛ وضعیت نوبت را بررسی کنید.');
  const doc=new DOMParser().parseFromString(html,'text/html');
  const containers=doc.querySelectorAll('#dashboard-workspace');
  if(containers.length!==1)throw new Error('ساختار پاسخ نامعتبر است؛ وضعیت نوبت را بررسی کنید.');
  const freshRoot=containers[0],changes=[];
  // A scoped dashboard must never install fragments from a different organization.
  if(root.hasAttribute('data-org')&&freshRoot.dataset.org!==root.dataset.org)
   throw new Error('پاسخ مربوط به مجموعه دیگری است؛ اطلاعات تغییر نکرد.');
  if(new Set(names).size!==names.length)throw new Error('ناحیه تکراری در پاسخ سرور.');
  for(const name of names){
   const selector='[data-ajax-region="'+name+'"]';
   const old=root.querySelectorAll(selector),fresh=freshRoot.querySelectorAll(selector);
   if(old.length!==1||fresh.length!==1)
    throw new Error('اطلاعات کامل یا یکتای نوبت و پرداخت دریافت نشد: '+name);
   changes.push([old[0],document.importNode(fresh[0],true)]);
  }
  return changes;
 }
 function applyRegions(changes){
  // The entire response is verified and imported before any live node changes.
  const scrollX=window.scrollX,scrollY=window.scrollY;
  for(const [old,fresh] of changes)old.replaceWith(fresh);
  window.scrollTo(scrollX,scrollY);
  window.queueEnhance?.(root);
 }
 root.addEventListener('click',async event=>{
  const button=event.target.closest?.('[data-queue-refresh]');
  if(!button||!root.contains(button))return;
  event.preventDefault();
  if(busy)return;
  busy=true;
  const previousDisabled=button.disabled;
  button.disabled=true;
  const state=root.querySelector('[data-queue-refresh-status]');
  if(state)state.textContent='در حال دریافت وضعیت صف…';
  try{
   const url=localUrl(location.href,['dashboard']);
   if(!url)throw new Error('آدرس داشبورد نامعتبر است.');
   const response=await fetch(url,{
    method:'GET',credentials:'same-origin',redirect:'error',cache:'no-store',
    headers:{'X-Queue-Partial':'dashboard-workspace','Accept':'application/json'}
   });
   if(!(response.headers.get('content-type')||'').includes('application/json'))
    throw new Error('پاسخ سرور نامعتبر است.');
   const data=await response.json();
   if(!response.ok||data.error||typeof data.html!=='string')
    throw new Error(data.error||'وضعیت صف دریافت نشد.');
   applyRegions(validatedRegions(data.html,['customer-bookings']));
   const target=root.querySelector('[data-ajax-region="customer-bookings"]');
   target?.focus?.({preventScroll:true});
   const nextStatus=root.querySelector('[data-queue-refresh-status]');
   if(nextStatus)nextStatus.textContent='وضعیت صف به‌روزرسانی شد.';
  }catch(error){
   if(state?.isConnected)state.textContent=error.message||'خطا در دریافت وضعیت صف.';
   else notice(error.message||'خطا در دریافت وضعیت صف.',true);
  }finally{
   if(button.isConnected)button.disabled=previousDisabled;
   busy=false;
  }
 });
 root.addEventListener('submit',async event=>{
  const form=event.target;
  if(!(form instanceof HTMLFormElement)||form.target||event.defaultPrevented)return;
  const target=localUrl(form.getAttribute('action')||location.href,['cancel']);
  if(!target||form.method.toUpperCase()!=='POST')return;
  event.preventDefault();
  if(busy)return;
  busy=true;
  const controls=Array.from(form.querySelectorAll('button[type="submit"],button:not([type]),input[type="submit"]'));
  const disabled=controls.map(c=>c.disabled);
  controls.forEach(c=>c.disabled=true);
  notice('در حال بررسی و لغو نوبت…');
  try{
   const response=await fetch(target,{
    method:'POST',credentials:'same-origin',redirect:'error',cache:'no-store',
    headers:{'X-Queue-Partial':'dashboard-workspace','Accept':'application/json'},
    body:new FormData(form)
   });
   if(!(response.headers.get('content-type')||'').includes('application/json'))
    throw new Error('پاسخ سرور نامعتبر است؛ وضعیت نوبت را بررسی کنید.');
   const result=await response.json();
   if(!response.ok||result.error)throw new Error(result.error||'لغو نوبت انجام نشد.');
   const nextUrl=localUrl(result.redirect||'', ['dashboard']);
   if(!result.redirect||!nextUrl)throw new Error('آدرس بازگشت سرور معتبر نیست؛ وضعیت نوبت را بررسی کنید.');
   const nextResponse=await fetch(nextUrl,{
    method:'GET',credentials:'same-origin',redirect:'error',cache:'no-store',
    headers:{'X-Queue-Partial':'dashboard-workspace','Accept':'application/json'}
   });
   if(!(nextResponse.headers.get('content-type')||'').includes('application/json'))
    throw new Error('وضعیت جدید دریافت نشد؛ نوبت را دوباره بررسی کنید.');
   const next=await nextResponse.json();
   if(!nextResponse.ok||next.error||typeof next.html!=='string')
    throw new Error(next.error||'وضعیت جدید دریافت نشد؛ نوبت را دوباره بررسی کنید.');
   applyRegions(validatedRegions(next.html,['customer-bookings','customer-payments']));
   const panel=root.querySelector('[data-ajax-region="customer-bookings"]');
   panel?.focus?.({preventScroll:true});
   notice(next.notice||result.notice||'نوبت لغو شد؛ وضعیت استرداد وجه را در تاریخچه مالی بررسی کنید.');
  }catch(error){
   // A cancelled booking may have committed; never replay an uncertain POST.
   notice(error.message||'خطای شبکه؛ وضعیت نوبت را بررسی کنید.',true);
  }finally{
   controls.forEach((c,i)=>{if(c.isConnected)c.disabled=disabled[i]});
   busy=false;
  }
 });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
else boot();
})();
