(function(){
'use strict';
/** General-purpose narrow opt-in partial navigation for selected routes.
 * Server authorization, CSRF, tenant separation and mutation semantics do not
 * depend on this script. No automatic replay of a POST on network failure. */
function initialize(config){
 const root=document.getElementById(config.root);
 if(!root||root.dataset.partialBound==='1')return;
 root.dataset.partialBound='1';
 const header={'X-Queue-Partial':config.root,'Accept':'application/json'};
 let active=false,submitter=null,inFlight=null,pendingHistoryUrl=null;
 const status=document.createElement('p');
 status.setAttribute('role','status');
 status.setAttribute('aria-live','polite');
 status.className='notice';
 root.before(status);
 function announce(message,error=false){
  status.textContent=message;
  status.className=error?'notice error':'notice';
 }
 function routeUrl(raw){
  const u=new URL(raw||location.href,location.href);
  if(u.origin!==location.origin||u.searchParams.get('route')!==config.route)return null;
  // CSV downloads, receipts and external navigation must use the browser.
  if((config.blockedQueryKeys||[]).some(key=>u.searchParams.has(key)))return null;
  if(config.route==='reception'&&
    u.searchParams.get('org')!==root.dataset.org)return null;
  if((config.route==='reports'||config.route==='manage'||config.route==='book')&&
    (u.searchParams.get('org')||'0')!==root.dataset.org)return null;
  return u;
 }
 async function request(url,method='GET',body,signal){
  const response=await fetch(url.toString(),{
   // Do not follow an implicit HTTP 30x into another route/tenant.
   // Explicit JSON PRG targets are separately validated by routeUrl().
   method,headers:header,credentials:'same-origin',cache:'no-store',redirect:'error',signal,
   ...(body?{body}:{})
  });
  if(!(response.headers.get('content-type')||'').includes('application/json'))
   throw new Error('پاسخ سرور معتبر نیست؛ قبل از تلاش دوباره وضعیت عملیات را بررسی کنید.');
  const result=await response.json();
  if(!response.ok||result.error)throw new Error(result.error||'عملیات ناموفق بود.');
  return result;
 }
 function update(html,regions,focusKey){
  if(typeof html!=='string')throw new Error('پاسخ خالی دریافت شد.');
  const doc=new DOMParser().parseFromString(html,'text/html');
  const roots=doc.querySelectorAll('[id="'+config.root+'"]');
  if(roots.length!==1)throw new Error('ریشه بخش مورد نظر باید یکتا باشد.');
  const next=roots[0];
  // Reject a different tenant's fragment before changing any live region.
  if(root.hasAttribute('data-org')&&next.dataset.org!==root.dataset.org)
   throw new Error('پاسخ مربوط به مجموعه دیگری است؛ اطلاعات تغییر نکرد.');
  if(!regions.length)throw new Error('بخش مرتبط با عملیات تعیین نشده است.');
  if(new Set(regions).size!==regions.length)throw new Error('بخش تکراری در پاسخ جزئی درخواست شده است.');
  // Validate the entire response before changing any live DOM node.
  // A stale or incomplete server response must not leave the UI half-updated.
  const replacements=[];
  for(const name of regions){
   if(typeof name!=='string'||!/^[a-z0-9-]+$/.test(name))
    throw new Error('نام بخش مورد نظر نامعتبر است.');
   const selector='[data-ajax-region="'+name+'"]';
   const old=root.querySelector(selector);
   const fresh=next.querySelector(selector);
   // Optional regions absent on both sides are not part of this screen.
   if(!old&&!fresh)continue;
   if(!old||!fresh)throw new Error('بخش مورد انتظار در پاسخ سرور موجود نیست: '+name);
   // Reject ambiguous duplicate fragments rather than silently selecting the
   // first match and mixing regions from a stale or malformed response.
   if(root.querySelectorAll(selector).length!==1||next.querySelectorAll(selector).length!==1)
    throw new Error('بخش تکراری در پاسخ سرور یافت شد: '+name);
   replacements.push([old,document.importNode(fresh,true)]);
  }
  if(!replacements.length)throw new Error('هیچ بخش قابل به‌روزرسانی یافت نشد.');
  // Region replacement must not move the reader's viewport. Reapply the
  // captured offset before focus recovery (which uses preventScroll).
  const scrollX=window.scrollX,scrollY=window.scrollY;
  for(const [old,fresh] of replacements)old.replaceWith(fresh);
  window.scrollTo(scrollX,scrollY);
  if(window.queueEnhance)window.queueEnhance(root);
  if(window.queueDatepickerEnhance)window.queueDatepickerEnhance(root);
  if(window.queueManageEnhance)window.queueManageEnhance(root);
  if(window.queueBookEnhance)window.queueBookEnhance(root);
  if(window.queueLocationMapEnhance)window.queueLocationMapEnhance(root);
  if(window.queueLocationPickerEnhance)window.queueLocationPickerEnhance(root);
  if(focusKey){
   const choice=root.querySelector('[data-focus-key="'+focusKey+'"]');
   if(choice&&choice.focus)choice.focus({preventScroll:true});
  }else if(config.focusRegion){
   const first=root.querySelector('[data-ajax-region="'+regions[0]+'"]');
   if(first?.focus)first.focus({preventScroll:true});
  }
 }
 async function navigate(u,method,body,regions,focusKey,updateHistory=true){
  if(active)return;
  active=true;
  const controller=new AbortController();
  inFlight={method,controller};
  const buttons=Array.from(root.querySelectorAll('button[type="submit"],input[type="submit"],button:not([type])'));
  const disabled=buttons.map(b=>b.disabled);
  for(const b of buttons)b.disabled=true;
  announce('در حال ثبت و به‌روزرسانی قسمت مرتبط…');
  try{
   const result=await request(u,method,body,controller.signal);
   // The user may have pressed Back while the mutation or query was pending.
   // Do not install a fragment or rewrite history for an obsolete address.
   if(pendingHistoryUrl)return;
   let target=u,view=result;
   if(result.redirect){
    target=routeUrl(result.redirect);
    if(!target)throw new Error('مقصد بازگشت سرور معتبر نیست.');
    if(config.route==='reception' && !target.searchParams.has('reception_date')){
     const selected=u.searchParams.get('reception_date')
       || root.querySelector('input[name="reception_date"]')?.value;
     if(selected)target.searchParams.set('reception_date',selected);
    }
    if(config.route==='users' && !target.searchParams.has('offset')){
     const offset=new URL(location.href).searchParams.get('offset');
     if(offset)target.searchParams.set('offset',offset);
    }
    if(config.route==='admin'&&method==='POST'){
     const current=new URL(location.href);
     for(const key of ['sub_from','sub_to'])
      if(!target.searchParams.has(key)&&current.searchParams.has(key))
       target.searchParams.set(key,current.searchParams.get(key));
    }
    view=await request(target,'GET',null,controller.signal);
   }
   if(pendingHistoryUrl)return;
   update(view.html,regions,focusKey);
   if(updateHistory && (method==='GET'||result.redirect)){
    const address=target.pathname+target.search;
    if(method==='GET' && config.historyPush && address!==location.pathname+location.search)
     history.pushState(null,'',address);
    else history.replaceState(null,'',address);
   }
   announce(view.notice||result.notice||'اطلاعات به‌روز شد.',
    (view.notice_type||result.notice_type)==='error');
  }catch(e){
   // Aborted GETs on browser Back are expected. Never replay a POST.
   if(e.name!=='AbortError')
    announce(e.message||'خطای شبکه؛ وضعیت عملیات را بررسی کنید.',true);
  }finally{
   active=false;
   inFlight=null;
   buttons.forEach((v,i)=>{if(v.isConnected)v.disabled=disabled[i]});
   // Only the latest Back/Forward target wins. A POST may already have
   // committed, so fetch the requested view without repeating the mutation.
   const queued=pendingHistoryUrl;
   pendingHistoryUrl=null;
   if(queued)navigate(queued,'GET',null,config.regions,null,false);
  }
 }
 // Local manager GET controls may refresh only the panel containing the
 // clicked link or submitted filter, never the entire management workspace.
 function getRegionsForGet(element){
  if(config.route!=='manage')return config.regions;
  const panel=element.closest('[data-ajax-region]');
  if(!panel||!root.contains(panel))return null;
  const region=panel.dataset.ajaxRegion;
  if(!region||!/^[a-z0-9-]+$/.test(region)||
     root.querySelectorAll('[data-ajax-region="'+region+'"]').length!==1)return null;
  return [region];
 }
 root.addEventListener('click',event=>{
  const button=event.target.closest('button');
  if(button?.form)submitter=button;
  const link=event.target.closest('a[href]');
  // Deliberate native navigation must bypass partial interception.
  if(link?.dataset.fullNavigation==='true')return;
  if(active&&link){
   const pendingUrl=routeUrl(link.getAttribute('href'));
   if(pendingUrl){event.preventDefault();return;}
  }
  if(!link||event.defaultPrevented||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey
     ||event.button!==0||link.target)return;
  const attempted=new URL(link.getAttribute('href'),location.href);
  // An invalid tenant-scoped link must not fall through to a native full-page
  // navigation, even when it is marked for CSV/file download.
  if(attempted.origin===location.origin && attempted.searchParams.get('route')===config.route &&
     root.hasAttribute('data-org') &&
     (attempted.searchParams.get('org')||'0')!==root.dataset.org){
   event.preventDefault();
   announce('پیوند مربوط به مجموعه دیگری است؛ صفحه تغییر نکرد.',true);
   return;
  }
  if(link.hasAttribute('download'))return;
  const url=routeUrl(link.getAttribute('href'));
  if(!url)return;
  // Do not swallow intentional navigation to a different fragment: only
  // same-route refresh links with an explicit region update may be handled.
  const hash=url.hash;
  if(hash && hash!==location.hash)return;
  const regions=getRegionsForGet(link);
  if(!regions){
   // A deliberate full navigation requires an explicit opt-in; accidental
   // same-route links without a panel may not reload the management page.
   if(link.dataset.fullNavigation==='true')return;
   event.preventDefault();
   announce('ناحیه مربوط به این پیوند مشخص نیست.',true);
   return;
  }
  event.preventDefault();
  navigate(url,'GET',null,regions);
 });
 root.addEventListener('submit',event=>{
  const form=event.target;
  if(!(form instanceof HTMLFormElement)||form.target||event.defaultPrevented||
     form.dataset.fullNavigation==='true')return;
  // While a request is pending, block repeated native submissions too. A
  // duplicate POST must not escape to a full-page reload or double mutation.
  if(active){event.preventDefault();return;}
  const method=(form.getAttribute('method')||'GET').toUpperCase();
  // GET-only screens may contain payment/checkout forms that intentionally
  // navigate. Do not intercept these POSTs in the shared handler.
  if(config.onlyGet && method!=='GET')return;
  const rawAction=form.getAttribute('action')||location.href;
  const url=routeUrl(rawAction);
  if(!url){
   // Local same-route forms cannot fall back to full page navigation on a
   // malformed or cross-tenant action. Only explicit navigation may do so.
   const attempted=new URL(rawAction,location.href);
   if(attempted.origin===location.origin && attempted.searchParams.get('route')===config.route &&
      form.dataset.fullNavigation!=='true'){
    event.preventDefault();
    announce('این فرم برای مجموعه فعلی مجاز نیست.',true);
   }
   return;
  }
  if(config.route==='manage'&&!form.closest('[data-ajax-region]')){
   event.preventDefault();
   announce('بخش مربوط به فرم مدیریت مشخص نیست.',true);
   return;
  }
  const pressed=event.submitter||(submitter?.form===form?submitter:null);
  const data=new FormData(form);
  if(pressed?.name)data.set(pressed.name,pressed.value);
  if(method==='GET'){
   const target=new URL(url.toString());
   for(const [key,value] of data.entries())if(typeof value==='string')target.searchParams.set(key,value);
   // File exports and receipt downloads deliberately retain normal navigation.
   // Their response is not a JSON fragment and must never be fetched as one.
   const isDownload=(config.blockedQueryKeys||[]).some(key=>target.searchParams.has(key));
   const sameTenant=target.origin===location.origin && target.searchParams.get('route')===config.route &&
     (!root.hasAttribute('data-org') || (target.searchParams.get('org')||'0')===root.dataset.org);
   if(isDownload){
    if(sameTenant)return;
    event.preventDefault();
    submitter=null;
    announce('دانلود برای مجموعه یا مسیر دیگری مجاز نیست.',true);
    return;
   }
   event.preventDefault();
   submitter=null;
   if(!routeUrl(target)){announce('فیلتر به مجموعه یا مسیر دیگری مجاز نیست.',true);return;}
   const regions=getRegionsForGet(form);
   if(!regions){announce('ناحیه مربوط به این فیلتر مشخص نیست.',true);return;}
   navigate(target,'GET',null,regions,config.filterFocusKey||null);
  }else if(method==='POST'){
   const mutation=String(data.get('action')||'');
   // The server also validates the action, but client-side unknown actions must
   // never degrade into an unexpected full-page submission when JS is active.
   if((config.route==='admin'||config.route==='manage')&&
      (!Array.isArray(config.actionRegions?.[mutation])||
       !config.actionRegions[mutation].length)){
    event.preventDefault();
    submitter=null;
    announce('عملیات برای به‌روزرسانی جزئی مجاز نیست.',true);
    return;
   }
   event.preventDefault();
   submitter=null;
   // A manipulated POST action or hidden tenant value must never bypass the
   // current workspace context, even when the form's action URL was valid.
   const suppliedRoute=data.get('route'),suppliedOrg=data.get('org');
   if((suppliedRoute!==null&&String(suppliedRoute)!==config.route)||
      (root.hasAttribute('data-org')&&suppliedOrg!==null&&String(suppliedOrg)!==root.dataset.org)){
    announce('پارامتر مسیر یا مجموعه در فرم نامعتبر است؛ درخواست ارسال نشد.',true);
    return;
   }
   if(config.route==='reception'&&!url.searchParams.has('org'))
    url.searchParams.set('org',root.dataset.org);
   if(config.route==='reception'){
    const date=data.get('reception_date');
    if(typeof date==='string')url.searchParams.set('reception_date',date);
   }
   const action=String(data.get('action')||'');
   let regions=config.route==='reception'&&Array.isArray(config.actionRegions?.[action])
     ? config.actionRegions[action]
     : config.route==='reception'&&action==='walkin_create'
       ? ['reception-date','walkin-create','reception-operations']
     : config.route==='reception'&&action.startsWith('reception_')
       ? (action==='reception_discount' ? ['reception-operations','discount-requests'] : ['reception-operations'])
       : config.regions;
   if(config.route==='manage'){
    regions=config.actionRegions[action];
   }
   if(config.route==='admin'){
    regions=config.actionRegions[action];
   }
   const bookingId=data.get('id');
   const focusKey=config.route==='reception'&&bookingId&&action!=='reception_payment_reconcile_closed_unpaid'?'booking-'+bookingId:null;
   navigate(url,'POST',data,regions,focusKey);
  }
 });
 if(config.historyPush){
  window.addEventListener('popstate',()=>{
   const address=routeUrl(location.href);
   if(!address)return;
   if(active){
    pendingHistoryUrl=address;
    if(inFlight?.method==='GET')inFlight.controller.abort();
   }else navigate(address,'GET',null,config.regions,null,false);
  });
 }
}
window.queuePartialActions=initialize;
})();