(function(){
'use strict';
function boot(){
 const workspace=document.getElementById('manager-workspace');
 if(!workspace||workspace.dataset.managerBound==='1')return;
 workspace.dataset.managerBound='1';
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
  if(target.searchParams.get('org')!==workspace.dataset.org)return null;
  return target;
 };
 const readJson=async(response)=>{
  const type=response.headers.get('content-type')||'';
  if(!type.includes('application/json'))throw new Error('نشست یا پاسخ سرور تغییر کرده است. وضعیت عملیات را بررسی کنید.');
  const result=await response.json();
  if(!response.ok||result.error)throw new Error(result.error||'عملیات ناموفق بود.');
  return result;
 };
 const initializeCrossUnitForms=()=>{
  workspace.querySelectorAll('.cross-unit-transfer-form').forEach(form=>{
   const destination=form.querySelector('[name="destination_organization_id"]');
   const provider=form.querySelector('[name="destination_provider_id"]');
   const resource=form.querySelector('[name="destination_resource_id"]');
   if(!destination||(!provider&&!resource))return;
   const refresh=()=>{
    const selected=destination.value;
    for(const control of [provider,resource]){
     if(!control)continue;
     let eligible=false;
     for(const option of control.options){
      if(!option.value){option.hidden=false;option.disabled=false;continue;}
      const visible=option.dataset.destination===selected;
      option.hidden=!visible;option.disabled=!visible;
      if(visible)eligible=true;
     }
     if(control.selectedOptions[0]?.value&&control.selectedOptions[0].dataset.destination!==selected)control.value='';
     control.disabled=!selected||!eligible;
    }
   };
   if(form.dataset.crossUnitChoicesBound!=='1'){
    destination.addEventListener('change',refresh);
    form.dataset.crossUnitChoicesBound='1';
   }
   refresh();
  });
 };
 const regionsFor=(form,data)=>{
  const action=String(data.get('action')||'');
  if((form.getAttribute('method')||'get').toLowerCase()==='get'){
   return data.has('reception_date')?['reception']:['date-filter','calendar','bookings','group-referral'];
  }
  if(action==='transfer_cross_unit')return ['calendar','bookings','notifications'];
  if(action==='assign_provider')return ['calendar','bookings','notifications'];
  if(action==='assign_resource')return ['calendar','bookings'];
  if(action==='refer_group')return ['calendar','bookings','group-referral','notifications'];
  if(action==='move'||action==='cancel')return ['calendar','bookings','group-referral','reception','notifications'];
  if(action==='statement_import')return ['bank-statements','statement-disputes'];
  if(action==='statement_dispute'||action==='statement_dispute_reopen')return ['statement-disputes'];
  if(action==='statement_match_revision')return ['statement-disputes'];
  if(action==='refund_obligation_paid')return ['refund-obligations'];
  if(action==='manual_receipt_review')return ['manual-reviews','reception'];
  if(action==='receipt_correction')return ['manual-corrections','reception','manual-reviews'];
  if(action==='operator_role')return ['operator-roles'];
  if(action==='issue_receipt')return ['reception'];
  if(action==='discount_policy'||action==='discount_decision')return ['reception'];
  if(action.startsWith('account_'))return ['reception-accounts','reception','bank-statements'];
  if(action.startsWith('reception_'))return ['reception','manual-reviews','manual-corrections','notifications'];
  if(action==='retry_sms'||action==='sms_reconcile')return ['notifications'];
  const nearest=form.closest('[data-ajax-region]');
  return nearest?[nearest.dataset.ajaxRegion]:[];
 };
 const replaceRegions=(html,keys)=>{
  if(typeof html!=='string')throw new Error('پاسخ مدیریت در سرور نامعتبر است.');
  const doc=new DOMParser().parseFromString(html,'text/html');
  const roots=doc.querySelectorAll('#manager-workspace');
  if(roots.length!==1)throw new Error('ریشه بخش مدیریت باید یکتا باشد.');
  const nextRoot=roots[0];
  if(nextRoot.dataset.org!==workspace.dataset.org)
   throw new Error('پاسخ مدیریت متعلق به مجموعه دیگری است؛ اطلاعات تغییر نکرد.');
  if(!Array.isArray(keys)||!keys.length)throw new Error('بخش مرتبط با عملیات تعیین نشده است.');
  if(new Set(keys).size!==keys.length)throw new Error('نام بخش تکراری است.');
  // Validate and prepare every requested existing panel before mutating live DOM.
  // Optional panels absent on both sides remain absent. A newly appearing panel
  // is not inserted into an unknown layout, and is intentionally ignored.
  const changes=[];
  for(const key of keys){
   if(typeof key!=='string'||!/^[a-z0-9-]+$/.test(key))
    throw new Error('نام بخش نامعتبر است.');
   const selector='[data-ajax-region="'+key+'"]';
   const oldList=workspace.querySelectorAll(selector);
   const nextList=nextRoot.querySelectorAll(selector);
   if(oldList.length>1||nextList.length>1)
    throw new Error('بخش تکراری در پاسخ سرور یافت شد: '+key);
   if(!oldList.length&&!nextList.length)continue;
   if(!oldList.length)throw new Error('بخش جدید بدون محل مشخص در صفحه دریافت شد: '+key);
   if(!nextList.length)
    throw new Error('بخش مورد انتظار در پاسخ سرور موجود نیست: '+key);
   changes.push([oldList[0],document.importNode(nextList[0],true)]);
  }
  if(!changes.length)throw new Error('بخش مرتبط در پاسخ سرور پیدا نشد.');
  // Keep the viewport steady when booking lists, calendars and dependent
  // finance/reception regions change height after a scoped response.
  const scrollX=window.scrollX,scrollY=window.scrollY;
  for(const [old,next] of changes)old.replaceWith(next);
  window.scrollTo(scrollX,scrollY);
  if(window.queueEnhance)window.queueEnhance(workspace);
  if(window.queueDatepickerEnhance)window.queueDatepickerEnhance(workspace);
  initializeCalendar();
  initializeCrossUnitForms();
 };
 const getFragment=async(url)=>{
  if(url.origin!==window.location.origin||url.searchParams.get('route')!=='manage-bookings'||
     url.searchParams.get('org')!==workspace.dataset.org)
   throw new Error('آدرس به‌روزرسانی معتبر نیست.');
  const response=await fetch(url.toString(),{
   method:'GET',headers:{[partialHeader]:'manager-workspace','Accept':'application/json'},
   credentials:'same-origin',cache:'no-store',redirect:'error'
  });
  return readJson(response);
 };
 async function submitPartial(form,submitter){
  if(busy)return;
  const target=urlForForm(form);
  if(!target)return;
  busy=true;
  const controls=Array.from(form.querySelectorAll('button[type="submit"],button:not([type]),input[type="submit"]'));
  const disabledBefore=controls.map(el=>el.disabled);
  for(const el of controls)el.disabled=true;
  notify('در حال ثبت و به‌روزرسانی قسمت مرتبط…');
  try{
   const method=(form.getAttribute('method')||'get').toUpperCase();
   const data=new FormData(form);
   if(submitter&&submitter.name)data.set(submitter.name,submitter.value);
   const regions=regionsFor(form,data);
   if(!regions.length)throw new Error('برای این عملیات بخش قابل به‌روزرسانی تعریف نشده است.');
   let requestUrl=target,response;
   if(method==='GET'){
    requestUrl=new URL(target);
    for(const [key,value] of data.entries()){
     if(typeof value==='string')requestUrl.searchParams.set(key,value);
    }
    // Revalidate route and tenant after hidden GET fields have been added.
    if(requestUrl.origin!==window.location.origin||
       requestUrl.searchParams.get('route')!=='manage-bookings'||
       requestUrl.searchParams.get('org')!==workspace.dataset.org)
     throw new Error('فیلتر به مجموعه یا مسیر دیگری مجاز نیست.');
    response=await fetch(requestUrl.toString(),{
     method:'GET',headers:{[partialHeader]:'manager-workspace','Accept':'application/json'},
     credentials:'same-origin',cache:'no-store',redirect:'error'
    });
   }else{
    // Reject a manipulated hidden route/tenant on POST as well as GET.
    // URL-only validation is insufficient for a FormData mutation.
    const suppliedRoute=data.get('route'),suppliedOrg=data.get('org');
    if((suppliedRoute!==null&&String(suppliedRoute)!=='manage-bookings')||
       (suppliedOrg!==null&&String(suppliedOrg)!==workspace.dataset.org))
     throw new Error('پارامتر مسیر یا مجموعه در فرم نامعتبر است؛ درخواست ارسال نشد.');
    response=await fetch(target.toString(),{
     method:'POST',headers:{[partialHeader]:'manager-workspace','Accept':'application/json'},
     body:data,credentials:'same-origin',cache:'no-store',redirect:'error'
    });
   }
   const result=await readJson(response);
   if(result.redirect){
    const redirect=new URL(result.redirect,window.location.href);
    if(redirect.origin!==window.location.origin||
       redirect.searchParams.get('route')!=='manage-bookings'||
       redirect.searchParams.get('org')!==workspace.dataset.org)
     throw new Error('مقصد بازگشت سرور معتبر نیست؛ وضعیت عملیات را بررسی کنید.');
    const previous=new URL(window.location.href);
    // Keep an unrelated calendar/filter date stable across a successful POST.
    for(const key of ['date','reception_date']){
     if(!redirect.searchParams.has(key)&&previous.searchParams.has(key))
      redirect.searchParams.set(key,previous.searchParams.get(key));
    }
    const fresh=await getFragment(redirect);
    replaceRegions(fresh.html,regions);
    history.replaceState(null,'',redirect.pathname+redirect.search);
    notify(fresh.notice||'تغییرات ثبت شد.');
   }else if(typeof result.html==='string'){
    replaceRegions(result.html,regions);
    if(method==='GET')history.replaceState(null,'',requestUrl.pathname+requestUrl.search);
    notify(result.notice||'اطلاعات به‌روز شد.');
   }else throw new Error('پاسخ سرور قابل استفاده نیست.');
  }catch(error){
   // Do not automatically retry financial POSTs: the server may have committed
   // before a network interruption, and replay might duplicate an operation.
   notify(error?.name==='TypeError'?'درخواست جزئی ناموفق بود؛ قبل از تلاش دوباره وضعیت عملیات را بررسی کنید.':(error?.message||'خطای ارتباط با سرور؛ قبل از تلاش دوباره وضعیت ثبت را بررسی کنید.'),true);
  }finally{
   busy=false;
   controls.forEach((el,i)=>{if(el.isConnected)el.disabled=disabledBefore[i]});
  }
 }
 initializeCrossUnitForms();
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
  // Pending asynchronous requests may not fall through to native submission.
  if(busy){event.preventDefault();return;}
  if(!urlForForm(form)){
   const raw=form.getAttribute('action')||window.location.href;
   const attempted=new URL(raw,window.location.href);
   if(attempted.origin===window.location.origin &&
      attempted.searchParams.get('route')==='manage-bookings'){
    event.preventDefault();
    notify('فرم به مجموعه دیگری تعلق دارد.',true);
   }
   return;
  }
  event.preventDefault();
  // Refuse unknown local mutations before any network request. They must
  // never fall back to a full-page submission or an unrelated parent panel.
  const method=(form.getAttribute('method')||'get').toUpperCase();
  const data=new FormData(form);
  if(submitter?.name)data.set(submitter.name,submitter.value);
  const action=String(data.get('action')||'');
  if(method!=='GET'&&method!=='POST'){
   notify('روش درخواست مجاز نیست.',true);
   return;
  }
  if(method==='POST'&&!(
   ['move','cancel','assign_provider','assign_resource','refer_group','transfer_cross_unit','statement_import',
    'statement_dispute','statement_dispute_reopen','statement_match_revision','refund_obligation_paid','manual_receipt_review','receipt_correction',
    'operator_role','issue_receipt','discount_policy','discount_decision',
    'retry_sms','sms_reconcile'].includes(action) ||
   /^account_[a-z0-9_]+$/.test(action) ||
   /^reception_[a-z0-9_]+$/.test(action)
  )){
   notify('عملیات برای به‌روزرسانی جزئی مجاز نیست.',true);
   return;
  }
  if(!regionsFor(form,data).length){
   notify('بخش مرتبط با عملیات تعیین نشده است.',true);
   return;
  }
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
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});
else boot();
})();
