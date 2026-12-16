(function(){
 'use strict';
 function boot(){
  const root=document.getElementById('identity-workspace');
  if(!root)return;
  const page=root.dataset.identityRoute;
  if(!['otp','reset'].includes(page))return;
  const status=document.createElement('p');
  status.className='notice';
  status.setAttribute('role','status');
  status.setAttribute('aria-live','polite');
  status.setAttribute('tabindex','-1');
  status.setAttribute('data-identity-status','');
  root.before(status);
  let busy=false;
  function announce(message,error=false){
   status.textContent=message;
   status.className=error?'notice error':'notice';
   if(error)status.focus({preventScroll:true});
  }
  function allowed(raw,names){
   const url=new URL(raw,location.href);
   if(url.origin!==location.origin||!names.includes(url.searchParams.get('route')))return null;
   return url;
  }
  function resetCaptcha(){
   if(window.turnstile?.reset){
    try{window.turnstile.reset();}catch(_error){ /* verify stays server-side */ }
   }
  }
  function initializeCaptcha(){
   const widget=root.querySelector('.cf-turnstile');
   if(widget&&!widget.querySelector('iframe')&&window.turnstile?.render){
    window.turnstile.render(widget);
   }
  }
  root.addEventListener('submit',async event=>{
   const form=event.target;
   if(!(form instanceof HTMLFormElement)||form.target||event.defaultPrevented)return;
   if((form.getAttribute('method')||'GET').toUpperCase()!=='POST')return;
   const dest=allowed(form.getAttribute('action')||location.href,[page]);
   if(!dest)return;
   event.preventDefault();
   if(busy)return;
   busy=true;
   const buttons=Array.from(form.querySelectorAll('button[type="submit"],button:not([type]),input[type="submit"]'));
   const disabled=buttons.map(x=>x.disabled);
   buttons.forEach(x=>x.disabled=true);
   let uncertain=false,navigating=false,committed=false;
   announce('در حال بررسی درخواست…');
   try{
    let response,result;
    try{
     response=await fetch(dest,{
      method:'POST',credentials:'same-origin',cache:'no-store',
      headers:{'X-Queue-Partial':'identity-workspace','Accept':'application/json'},
      body:new FormData(form)
     });
    }catch(_error){uncertain=true;throw new Error('ارتباط قطع شد؛ پیش از ارسال مجدد، وضعیت پیامک یا حساب را بررسی کنید.');}
    if(!(response.headers.get('content-type')||'').includes('application/json')){
     uncertain=true;throw new Error('پاسخ سرور نامعتبر است؛ وضعیت درخواست را بررسی کنید.');
    }
    try{result=await response.json();}
    catch(_error){uncertain=true;throw new Error('نتیجه ارسال یا بازیابی مشخص نیست؛ وضعیت را بررسی کنید.');}
    if(!response.ok||result.error){
     if(response.status>=500)uncertain=true;
     throw new Error(result.error||'عملیات ناموفق بود.');
    }
    const next=typeof result.redirect==='string'
     ?allowed(result.redirect,page==='otp'?['register']:['reset','login']):null;
    if(!next){uncertain=true;throw new Error('مقصد پاسخ معتبر نیست؛ وضعیت درخواست را بررسی کنید.');}
    committed=true;
    if(page==='reset'&&next.searchParams.get('route')==='reset'){
     // The SMS request is already committed. GET never re-sends the code.
     let updated,payload;
     try{
      updated=await fetch(next,{
       method:'GET',credentials:'same-origin',cache:'no-store',
       headers:{'X-Queue-Partial':'identity-workspace','Accept':'application/json'}
      });
      if(!(updated.headers.get('content-type')||'').includes('application/json'))
       throw new Error('پاسخ جدید معتبر نیست.');
      payload=await updated.json();
     }catch(_error){
      throw new Error('درخواست کد ثبت شده است؛ برای دیدن فرم ورود کد، صفحه بازیابی را باز کنید.');
     }
     if(!updated.ok||payload.error||typeof payload.html!=='string')
      throw new Error('درخواست کد ثبت شده است؛ صفحه بازیابی را برای ادامه باز کنید.');
     const parsed=new DOMParser().parseFromString(payload.html,'text/html');
     const containers=parsed.querySelectorAll('#identity-workspace');
     if(containers.length!==1||containers[0].dataset.identityRoute!=='reset')
      throw new Error('درخواست کد ثبت شده است؛ صفحه بازیابی را برای ادامه باز کنید.');
     const currentForms=root.querySelectorAll('[data-ajax-region="identity-form"]');
     const freshForms=containers[0].querySelectorAll('[data-ajax-region="identity-form"]');
     if(currentForms.length!==1||freshForms.length!==1)
      throw new Error('فرم جدید یکتا و معتبر نیست؛ صفحه بازیابی را باز کنید.');
     // Validate the entire response and clone the replacement before changing live DOM.
     const replacement=document.importNode(freshForms[0],true);
     const scrollX=window.scrollX,scrollY=window.scrollY;
     currentForms[0].replaceWith(replacement);
     window.scrollTo(scrollX,scrollY);
     window.queueEnhance?.(root);
     initializeCaptcha();
     root.querySelector('[data-ajax-region="identity-form"]')?.focus?.({preventScroll:true});
     announce(payload.notice||'درخواست ارسال کد ثبت شد.');
    }else{
     // Registration and login are different pages: normal navigation allowed.
     navigating=true;
     window.location.assign(next.pathname+next.search);
    }
   }catch(error){
    announce(error.message||'خطای درخواست؛ وضعیت را بررسی کنید.',true);
    if(!committed&&!uncertain)resetCaptcha();
   }finally{
    buttons.forEach((button,i)=>{
     if(button.isConnected)button.disabled=navigating||uncertain||committed||disabled[i];
    });
    busy=navigating;
   }
  });
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
