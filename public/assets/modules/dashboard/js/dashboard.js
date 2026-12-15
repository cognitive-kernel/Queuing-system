(function(){
'use strict';
function boot(){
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
    method:'GET',credentials:'same-origin',cache:'no-store',
    headers:{'X-Queue-Partial':'dashboard-workspace','Accept':'application/json'}
   });
   if(!(response.headers.get('content-type')||'').includes('application/json'))
    throw new Error('پاسخ سرور نامعتبر است.');
   const data=await response.json();
   if(!response.ok||data.error||typeof data.html!=='string')
    throw new Error(data.error||'وضعیت صف دریافت نشد.');
   const doc=new DOMParser().parseFromString(data.html,'text/html');
   const fresh=doc.querySelector('#dashboard-workspace [data-ajax-region="customer-bookings"]');
   const current=root.querySelector('[data-ajax-region="customer-bookings"]');
   if(!fresh||!current)throw new Error('ساختار جدید صف نامعتبر است.');
   current.replaceWith(document.importNode(fresh,true));
   window.queueEnhance?.(root);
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
    method:'POST',credentials:'same-origin',cache:'no-store',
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
    method:'GET',credentials:'same-origin',cache:'no-store',
    headers:{'X-Queue-Partial':'dashboard-workspace','Accept':'application/json'}
   });
   if(!(nextResponse.headers.get('content-type')||'').includes('application/json'))
    throw new Error('وضعیت جدید دریافت نشد؛ نوبت را دوباره بررسی کنید.');
   const next=await nextResponse.json();
   if(!nextResponse.ok||next.error||typeof next.html!=='string')
    throw new Error(next.error||'وضعیت جدید دریافت نشد؛ نوبت را دوباره بررسی کنید.');
   const doc=new DOMParser().parseFromString(next.html,'text/html');
   const fresh=doc.querySelector('#dashboard-workspace');
   if(!fresh)throw new Error('ساختار پاسخ نامعتبر است؛ نوبت را دوباره بررسی کنید.');
   const regions=['customer-bookings','customer-payments'];
   for(const name of regions){
    if(!root.querySelector('[data-ajax-region="'+name+'"]')||
       !fresh.querySelector('[data-ajax-region="'+name+'"]'))
     throw new Error('اطلاعات کامل نوبت و پرداخت دریافت نشد.');
   }
   for(const name of regions){
    const old=root.querySelector('[data-ajax-region="'+name+'"]');
    const latest=fresh.querySelector('[data-ajax-region="'+name+'"]');
    old.replaceWith(document.importNode(latest,true));
   }
   window.queueEnhance?.(root);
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
