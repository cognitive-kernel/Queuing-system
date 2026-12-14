(function(){
 'use strict';
 function boot(){
  const root=document.getElementById('auth-workspace');
  if(!root)return;
  const route=root.dataset.authRoute;
  if(route!=='login'&&route!=='register')return;
  const form=root.querySelector('form[method="post"]');
  if(!form)return;
  const status=document.createElement('p');
  status.className='notice';
  status.setAttribute('role','status');
  status.setAttribute('aria-live','polite');
  status.setAttribute('tabindex','-1');
  (root.querySelector('h1')||root).after(status);
  let busy=false,navigating=false;
  function announce(message,error=false){
   status.textContent=message;
   status.className=error?'notice error':'notice';
   if(error)status.focus({preventScroll:true});
  }
  form.addEventListener('submit',async event=>{
   if(event.defaultPrevented)return;
   const dest=new URL(form.getAttribute('action')||location.href,location.href);
   if(dest.origin!==location.origin||dest.searchParams.get('route')!==route)return;
   event.preventDefault();
   if(busy)return;
   busy=true;
   const controls=Array.from(form.querySelectorAll('button[type="submit"],button:not([type]),input[type="submit"]'));
   const disabled=controls.map(x=>x.disabled);
   controls.forEach(x=>x.disabled=true);
   let uncertain=false;
   announce('در حال بررسی اطلاعات…');
   try{
    let response,result;
    try{
     response=await fetch(dest,{
      method:'POST',credentials:'same-origin',cache:'no-store',
      headers:{'X-Queue-Partial':'auth-workspace','Accept':'application/json'},
      body:new FormData(form)
     });
    }catch(_error){uncertain=true;throw new Error('ارتباط قطع شد؛ پیش از ارسال مجدد وضعیت ورود یا ثبت‌نام را بررسی کنید.');}
    if(!(response.headers.get('content-type')||'').includes('application/json')){
     uncertain=true;throw new Error('پاسخ سرور نامعتبر است؛ وضعیت حساب خود را بررسی کنید.');
    }
    try{result=await response.json();}
    catch(_error){uncertain=true;throw new Error('وضعیت درخواست مشخص نیست؛ وضعیت حساب خود را بررسی کنید.');}
    if(!response.ok||result.error){
     if(response.status>=500)uncertain=true;
     throw new Error(result.error||'عملیات ناموفق بود.');
    }
    if(typeof result.redirect!=='string'){
     uncertain=true;throw new Error('وضعیت ورود مشخص نیست؛ ابتدا وضعیت حساب را بررسی کنید.');
    }
    const next=new URL(result.redirect,location.href);
    if(next.origin!==location.origin||!['dashboard','account'].includes(next.searchParams.get('route'))){
     uncertain=true;throw new Error('مقصد ورود سرور معتبر نیست؛ وضعیت حساب را بررسی کنید.');
    }
    // Navigation to a different authenticated page is explicitly permitted.
    // The server already regenerated the session and rotated CSRF.
    navigating=true;
    window.location.assign(next.pathname+next.search);
   }catch(error){
    announce(error.message||'خطا در بررسی اطلاعات.',true);
    if(!uncertain&&window.turnstile?.reset){
     try{window.turnstile.reset();}catch(_error){ /* the next challenge remains server verified */ }
    }
   }finally{
    controls.forEach((button,i)=>{
     if(button.isConnected)button.disabled=navigating||uncertain||disabled[i];
    });
    busy=navigating;
   }
  });
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
 else boot();
})();
