(function(){
 'use strict';
 function boot(){
  const root=document.getElementById('book-workspace');
  if(!root)return;
  // Date filters are handled by the shared GET-only partial navigation.
  window.queuePartialActions?.({
   root:'book-workspace',route:'book',
   regions:['booking-date','booking-slots'],
   onlyGet:true,historyPush:true,focusRegion:true
  });
  function enhanceBooking(rootNode){
   const widget=rootNode.querySelector('[data-ajax-region="booking-slots"] .cf-turnstile');
   if(widget && !widget.querySelector('iframe') && window.turnstile?.render){
    window.turnstile.render(widget);
   }
  }
  window.queueBookEnhance=enhanceBooking;
  const notice=document.createElement('p');
  notice.className='notice';
  notice.setAttribute('role','status');
  notice.setAttribute('data-free-reservation-status','');
  notice.setAttribute('aria-live','polite');
  root.before(notice);
  let busy=false;
  function announce(message,error=false,dashboard){
   notice.replaceChildren(document.createTextNode(message));
   notice.className=error?'notice error':'notice';
   if(dashboard){
    const u=new URL(dashboard,location.href);
    if(u.origin===location.origin && u.searchParams.get('route')==='dashboard'){
     const a=document.createElement('a');
     a.className='btn secondary';
     a.href=u.pathname+u.search;
     a.textContent='مشاهده نوبت‌های من';
     notice.append(document.createTextNode(' '),a);
    }
   }
  }
  root.addEventListener('submit',async event=>{
   const form=event.target;
   if(!(form instanceof HTMLFormElement)||form.target||event.defaultPrevented)return;
   if((form.getAttribute('method')||'GET').toUpperCase()!=='POST')return;
   const dest=new URL(form.getAttribute('action')||location.href,location.href);
   if(dest.origin!==location.origin||dest.searchParams.get('route')!=='reserve')return;
   const selected=form.querySelector('input[name="selection"]:checked,input[name="time"]:checked');
   // A payable checkout MUST use the browser's original POST/PSP redirect.
   if(!selected||selected.disabled||selected.dataset.ajaxFree!=='1')return;
   event.preventDefault();
   if(busy)return;
   const data=new FormData(form);
   if(String(data.get('org'))!==root.dataset.org){
    announce('مجموعه انتخاب‌شده معتبر نیست؛ رزرو انجام نشد.',true);
    return;
   }
   busy=true;
   const buttons=Array.from(form.querySelectorAll('button[type="submit"],button:not([type]),input[type="submit"]'));
   const disabled=buttons.map(x=>x.disabled);
   buttons.forEach(x=>x.disabled=true);
   let committed=false,uncertain=false;
   announce('در حال ثبت نوبت و بررسی ظرفیت…');
   try{
    let response,result;
    try{
     response=await fetch(dest,{
      method:'POST',credentials:'same-origin',cache:'no-store',
      headers:{'X-Queue-Partial':'book-workspace','Accept':'application/json'},
      redirect:'error',body:data
     });
    }catch(error){uncertain=true;throw new Error('ارتباط قطع شد؛ پیش از تلاش دوباره وضعیت نوبت‌های خود را بررسی کنید.');}
    if(!(response.headers.get('content-type')||'').includes('application/json')){
     uncertain=true;throw new Error('پاسخ سرور نامعتبر است؛ وضعیت نوبت را بررسی کنید.');
    }
    try{result=await response.json();}
    catch(_error){uncertain=true;throw new Error('نتیجه ثبت نوبت مشخص نیست؛ وضعیت نوبت‌های خود را بررسی کنید.');}
    if(!response.ok||result.error){
     if(response.status>=500)uncertain=true;
     throw new Error(result.error||'ثبت نوبت انجام نشد.');
    }
    if(typeof result.reference!=='string'||!/^[A-F0-9]{16}$/.test(result.reference)){
     uncertain=true;throw new Error('نتیجه ثبت نوبت مشخص نیست؛ وضعیت نوبت‌های خود را بررسی کنید.');
    }
    committed=true;
    const message=result.message||'نوبت ثبت شد. کد رهگیری: '+result.reference;
    announce(message,false,result.dashboard);
    // A GET may fail after commit: keep the confirmed reference visible,
    // disable the old submit button, and never replay the POST.
    try{
     const freshUrl=new URL(location.href);
     if(freshUrl.searchParams.get('route')!=='book'
         || freshUrl.searchParams.get('org')!==root.dataset.org)return;
     freshUrl.searchParams.set('date',String(data.get('date')));
     const updated=await fetch(freshUrl,{
      method:'GET',credentials:'same-origin',cache:'no-store',
      headers:{'X-Queue-Partial':'book-workspace','Accept':'application/json'},
      redirect:'error'
     });
     if(!(updated.headers.get('content-type')||'').includes('application/json'))return;
     const payload=await updated.json();
     if(!updated.ok||payload.error||typeof payload.html!=='string')return;
     const doc=new DOMParser().parseFromString(payload.html,'text/html');
     const workspaces=doc.querySelectorAll('#book-workspace');
     if(workspaces.length!==1||workspaces[0].dataset.org!==root.dataset.org)return;
     // Do not install stale slots if the calendar was changed meanwhile.
     const currentDate=root.querySelector('[data-ajax-region="booking-date"] input[name="date"]')?.value;
     if(currentDate!==data.get('date'))return;
     const oldSlots=root.querySelectorAll('[data-ajax-region="booking-slots"]');
     const newSlots=workspaces[0].querySelectorAll('[data-ajax-region="booking-slots"]');
     // Invalid, missing or duplicate panels must not mutate the live document.
     if(oldSlots.length!==1||newSlots.length!==1)return;
     const replacement=document.importNode(newSlots[0],true);
     const scrollX=window.scrollX,scrollY=window.scrollY;
     oldSlots[0].replaceWith(replacement);
     window.scrollTo(scrollX,scrollY);
     window.queueEnhance?.(root);
     enhanceBooking(root);
     root.querySelector('[data-ajax-region="booking-slots"]')?.focus?.({preventScroll:true});
    }catch(_ignored){
     // The booking already committed. Keep reference and page in place.
    }
   }catch(error){
    announce(error.message||'خطا در ثبت نوبت؛ وضعیت را بررسی کنید.',true);
   }finally{
    buttons.forEach((button,i)=>{
     if(button.isConnected)button.disabled=committed||uncertain||disabled[i];
    });
    busy=false;
   }
  });
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
