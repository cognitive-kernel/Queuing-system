const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function screen(label,weekly){
 return `<div id="manage-workspace" data-partial-root data-org="2">
 <div data-ajax-region="organization-identity" tabindex="-1">
  <form method="post"><input type="hidden" name="csrf" value="dummy"><input type="hidden" name="action" value="profile">
   <input aria-label="نام واحد" name="name" value="${label}"><button>ذخیره مشخصات</button></form>
 </div>
 <div data-ajax-region="schedule-form" tabindex="-1">
  <form method="post"><input type="hidden" name="csrf" value="dummy"><input type="hidden" name="action" value="weekly">
   <input aria-label="تاریخ" name="start" value="09:00"><input aria-label="پایان" name="end" value="10:00">
   <input type="checkbox" name="closed"><button>افزودن ساعت</button></form>
 </div>
 <div data-ajax-region="schedule-tables" tabindex="-1"><p id="weekly-result">${weekly}</p></div>
 <div data-ajax-region="providers" tabindex="-1">ارائه‌دهندگان ثابت</div>
 </div>`;
}
test('manage updates only changed settings and their dependent region without reloading page',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent(`<html lang="fa" dir="rtl"><body><div id="unrelated">فرم نامرتبط</div>${screen('قدیمی','ساعت قبلی')}</body></html>`);
 await page.evaluate(()=>{
  window.originalDocument=document;
  window.other=document.getElementById('unrelated');
  window.weeklyForm=document.querySelector('[data-ajax-region="schedule-form"]');
  window.providerPanel=document.querySelector('[data-ajax-region="providers"]');
 });
 const requests=[];
 let newName='قدیمی',newWeekly='ساعت قبلی';
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url());
  if(u.searchParams.get('route')!=='manage')return route.continue();
  const req=route.request();
  requests.push({method:req.method(),headers:req.headers(),url:u.href,body:req.postData()||''});
  if(req.method()==='POST'){
   const body=req.postData()||'';
   if(body.includes('profile')){
    if(body.includes('rejected'))
     return route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({error:'نام معتبر نیست.'})});
    newName='نام جدید';
   }
   if(body.includes('weekly'))newWeekly='ساعت جدید';
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=manage&org=2'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen(newName,newWeekly),notice:'ذخیره شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage/js/manage.js'});
 await page.getByLabel('نام واحد').fill('نام جدید');
 await page.getByRole('button',{name:'ذخیره مشخصات'}).click();
 await expect(page.getByLabel('نام واحد')).toHaveValue('نام جدید');
 await expect(page.locator('#weekly-result')).toHaveText('ساعت قبلی');
 expect(requests[0].method).toBe('POST');
 expect(requests[0].headers['x-queue-partial']).toBe('manage-workspace');
 expect(requests[0].body).toContain('csrf');
 expect(await page.evaluate(()=>document===window.originalDocument && document.getElementById('unrelated')===window.other &&
  document.querySelector('[data-ajax-region="schedule-form"]')===window.weeklyForm &&
  document.querySelector('[data-ajax-region="providers"]')===window.providerPanel)).toBe(true);
 await expect(page.locator('[data-ajax-region="organization-identity"]')).toBeFocused();
 await page.getByRole('button',{name:'افزودن ساعت'}).click();
 await expect(page.locator('#weekly-result')).toHaveText('ساعت جدید');
 expect(await page.evaluate(()=>document===window.originalDocument &&
  document.querySelector('[data-ajax-region="schedule-form"]')===window.weeklyForm)).toBe(true);
 await expect(page.locator('[data-ajax-region="schedule-tables"]')).toBeFocused();
 await page.getByLabel('نام واحد').fill('rejected');
 await page.getByRole('button',{name:'ذخیره مشخصات'}).click();
 await expect(page.locator('[role=status]')).toHaveText('نام معتبر نیست.');
 await expect(page.getByLabel('نام واحد')).toHaveValue('rejected');
 expect(await page.evaluate(()=>document===window.originalDocument)).toBe(true);
});
test('manage does not capture another organization or other route navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent(`<html><body>${screen('واحد','ساعت')}</body></html>`);
 const seen=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')==='manage'&&req.headers()['x-queue-partial']){
   seen.push(req.url());
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=manage&org=3'})});
  }
  return route.continue();
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage/js/manage.js'});
 await page.getByRole('button',{name:'ذخیره مشخصات'}).click();
 await expect(page.locator('[role=status]')).toContainText('مقصد بازگشت سرور معتبر نیست');
 expect(seen).toHaveLength(1);
 expect(page.url()).toContain('org=2');
});

test('manager reception missed/requeue updates only reception panel without full page navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const panel=state=>`<div id="manager-workspace" data-partial-root data-org="2">
 <div data-ajax-region="calendar" tabindex="-1"><p>تقویم ثابت</p></div>
 <div data-ajax-region="reception" tabindex="-1">
  <form method="post"><input type="hidden" name="csrf" value="dummy">
   <input type="hidden" name="id" value="44">
   <button name="action" value="${state==='called'?'reception_mark_missed':'reception_requeue_missed'}">
     ${state==='called'?'عدم پاسخ به فراخوان':'بازگرداندن به صف'}
   </button>
  </form><p data-ticket-state>${state}</p>
 </div>
 <div data-ajax-region="notifications" tabindex="-1">پیامک ثابت</div></div>`;
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">بخش ثابت</p>'+panel('called')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.other=document.querySelector('#unrelated');
  window.calendar=document.querySelector('[data-ajax-region="calendar"]');
  window.notifications=document.querySelector('[data-ajax-region="notifications"]');
 });
 let state='called';const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   state=state==='called'?'missed':'called';
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=manage-bookings&org=2'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:panel(state)})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'عدم پاسخ به فراخوان'}).click();
 await expect(page.locator('[data-ticket-state]')).toHaveText('missed');
 await page.getByRole('button',{name:'بازگرداندن به صف'}).click();
 await expect(page.locator('[data-ticket-state]')).toHaveText('called');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET','POST','GET']);
 expect(requests[0].body).toContain('reception_mark_missed');
 expect(requests[2].body).toContain('reception_requeue_missed');
 expect(requests.every(r=>!r.navigation && r.headers['x-queue-partial']==='manager-workspace')).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument &&
    document.querySelector('#unrelated')===window.other &&
    document.querySelector('[data-ajax-region="calendar"]')===window.calendar &&
    document.querySelector('[data-ajax-region="notifications"]')!==window.notifications)).toBe(true);
});

test('manager bookings reject missing dependent fragments before any UI mutation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const screen=(label,includeNotifications=true)=>'<div id="manager-workspace" data-partial-root data-org="2">'+
  '<section data-ajax-region="calendar">'+label+'</section>'+
  '<section data-ajax-region="bookings">رزرو اولیه</section>'+
  '<section data-ajax-region="group-referral">ارجاع اولیه</section>'+
  '<section data-ajax-region="reception"><form method="post"><input name="csrf" type="hidden" value="dummy">'+
  '<input name="action" type="hidden" value="reception_arrive"><button>ثبت حضور</button></form></section>'+
  (includeNotifications?'<section data-ajax-region="notifications">اعلان اولیه</section>':'')+
  '</div>';
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">ثابت</p>'+screen('تقویم اولیه')+'</body></html>');
 await page.evaluate(()=>{
  window.savedDocument=document;
  window.savedUnrelated=document.getElementById('unrelated');
  window.savedCalendar=document.querySelector('[data-ajax-region="calendar"]');
  window.savedReception=document.querySelector('[data-ajax-region="reception"]');
  window.savedNotifications=document.querySelector('[data-ajax-region="notifications"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest()});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify(
   req.method()==='POST'?{redirect:'/?route=manage-bookings&org=2'}:{html:screen('تقویم تازه',false)})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت حضور'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('notifications');
 expect(requests.map(x=>x.method)).toEqual(['POST','GET']);
 expect(requests.every(x=>!x.navigation)).toBe(true);
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedUnrelated &&
  document.querySelector('[data-ajax-region="calendar"]')===window.savedCalendar &&
  document.querySelector('[data-ajax-region="reception"]')===window.savedReception &&
  document.querySelector('[data-ajax-region="notifications"]')===window.savedNotifications)).toBe(true);
});

test('manager bookings reject a cross-tenant redirect without following it or reloading',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html><body><p id="unrelated">ثابت</p><div id="manager-workspace" data-org="2">'+
  '<section data-ajax-region="reception"><form method="post"><input type="hidden" name="action" value="reception_arrive">'+
  '<button>ثبت حضور</button></form></section></div></body></html>');
 await page.evaluate(()=>{window.savedDocument=document;window.savedUnrelated=document.getElementById('unrelated');});
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({url:req.url(),method:req.method(),navigation:req.isNavigationRequest()});
  return route.fulfill({status:200,contentType:'application/json',
   body:JSON.stringify({redirect:'/?route=manage-bookings&org=3'})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت حضور'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('مقصد بازگشت سرور معتبر نیست');
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('POST');
 expect(requests[0].navigation).toBe(false);
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedUnrelated)).toBe(true);
});

test('manager bookings reject duplicate workspace roots without partial changes or reload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const form='<div id="manager-workspace" data-org="2"><section data-ajax-region="reception">'+
 '<form method="post"><input type="hidden" name="action" value="reception_arrive"><button>ثبت حضور</button></form>'+
 '<p id="reception-state">اولیه</p></section></div>';
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">ثابت</p>'+form+'</body></html>');
 await page.evaluate(()=>{window.savedDocument=document;window.savedUnrelated=document.getElementById('unrelated');window.savedReception=document.querySelector('[data-ajax-region="reception"]')});
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest()});
  return route.fulfill({status:200,contentType:'application/json',
   body:JSON.stringify(req.method()==='POST'?{redirect:'/?route=manage-bookings&org=2'}:
    {html:form.replace('اولیه','جدید')+form.replace('اولیه','نامعتبر')})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت حضور'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('یکتا');
 await expect(page.locator('#reception-state')).toHaveText('اولیه');
 expect(requests.map(x=>x.method)).toEqual(['POST','GET']);
 expect(requests.every(x=>!x.navigation)).toBe(true);
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedUnrelated &&
  document.querySelector('[data-ajax-region="reception"]')===window.savedReception)).toBe(true);
});

test('manager bookings reject a cross-tenant response HTML before any region changes',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const form=org=>'<div id="manager-workspace" data-org="'+org+'"><section data-ajax-region="reception">'+
 '<form method="post"><input type="hidden" name="action" value="reception_arrive"><button>ثبت حضور</button></form>'+
 '<p id="reception-state">اولیه</p></section></div>';
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">ثابت</p>'+form('2')+'</body></html>');
 await page.evaluate(()=>{window.savedDocument=document;window.savedUnrelated=document.getElementById('unrelated');window.savedReception=document.querySelector('[data-ajax-region="reception"]')});
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest()});
  return route.fulfill({status:200,contentType:'application/json',
   body:JSON.stringify(req.method()==='POST'?{redirect:'/?route=manage-bookings&org=2'}:{html:form('3')})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت حضور'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('مجموعه دیگری');
 expect(page.url()).toContain('org=2');
 expect(requests.map(x=>x.method)).toEqual(['POST','GET']);
 expect(requests.every(x=>!x.navigation)).toBe(true);
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedUnrelated &&
  document.querySelector('[data-ajax-region="reception"]')===window.savedReception)).toBe(true);
});


test('manager bookings reject a server HTTP redirect for POST without following it or reloading',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa"><body><p id="unrelated">ثابت</p>'+
  '<div id="manager-workspace" data-org="2"><section data-ajax-region="reception">'+
  '<form method="post"><input type="hidden" name="action" value="reception_arrive"><button>ثبت حضور</button></form>'+
  '<p id="reception-state">اولیه</p></section></div></body></html>');
 await page.evaluate(()=>{
  window.savedDocument=document;
  window.savedRegion=document.querySelector('[data-ajax-region="reception"]');
  window.savedUnrelated=document.getElementById('unrelated');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({url:req.url(),method:req.method(),navigation:req.isNavigationRequest()});
  return route.fulfill({status:302,headers:{location:'/?route=manage-bookings&org=3'}});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت حضور'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('وضعیت عملیات را بررسی کنید');
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('POST');
 expect(requests[0].navigation).toBe(false);
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedUnrelated &&
  document.querySelector('[data-ajax-region="reception"]')===window.savedRegion &&
  document.getElementById('reception-state').textContent==='اولیه')).toBe(true);
});

test('manager bookings reject HTTP redirects on partial GET without following or navigating',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa"><body><p id="unrelated">ثابت</p>'+
  '<div id="manager-workspace" data-org="2"><section data-ajax-region="reception">'+
  '<form method="get" action="/?route=manage-bookings&org=2"><input name="reception_date" value="2026-12-16">'+
  '<button>فیلتر</button></form><p id="reception-state">اولیه</p></section></div></body></html>');
 await page.evaluate(()=>{
  window.savedDocument=document;
  window.savedRegion=document.querySelector('[data-ajax-region="reception"]');
  window.savedUnrelated=document.getElementById('unrelated');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest()});
  return route.fulfill({status:302,headers:{location:'/?route=manage-bookings&org=3'}});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'فیلتر'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('وضعیت عملیات را بررسی کنید');
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('GET');
 expect(requests[0].navigation).toBe(false);
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedUnrelated &&
  document.querySelector('[data-ajax-region="reception"]')===window.savedRegion)).toBe(true);
});


test('manager rejects unknown local POST without network request or document navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa"><body><aside id="unrelated">ثابت</aside>'+
 '<div id="manager-workspace" data-org="2"><section data-ajax-region="reception">'+
 '<form method="post"><input name="action" value="unregistered_mutation" type="hidden">'+
 '<button type="submit">عملیات ناشناخته</button></form></section></div></body></html>');
 await page.evaluate(()=>{window.savedDocument=document;window.savedUnrelated=document.getElementById('unrelated')});
 let requests=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='manage-bookings')return route.continue();
  requests++;
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:''})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'عملیات ناشناخته'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('عملیات برای به‌روزرسانی جزئی مجاز نیست');
 expect(requests).toBe(0);
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedUnrelated)).toBe(true);
});

test('manager rejects a newly introduced server region before changing live DOM',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const panel='<div id="manager-workspace" data-org="2"><section data-ajax-region="reception">'+
 '<form method="post"><input type="hidden" name="action" value="reception_arrive">'+
 '<button type="submit">ثبت حضور</button></form><p id="reception-state">اولیه</p></section></div>';
 await page.setContent('<html lang="fa"><body><aside id="unrelated">ثابت</aside>'+panel+'</body></html>');
 await page.evaluate(()=>{window.savedDocument=document;window.savedReception=document.querySelector('[data-ajax-region="reception"]')});
 let requests=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='manage-bookings')return route.continue();
  requests++;
  const data=route.request().method()==='POST'
    ?{redirect:'/?route=manage-bookings&org=2'}
    :{html:panel.replace('</div>','<section data-ajax-region="notifications">جدید</section></div>')};
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify(data)});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت حضور'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('بخش جدید بدون محل مشخص');
 expect(requests).toBe(2);
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.querySelector('[data-ajax-region="reception"]')===window.savedReception &&
  !document.querySelector('[data-ajax-region="notifications"]'))).toBe(true);
});

test('manager bookings GET rejects hidden cross-tenant fields without any navigation or fetch',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa"><body><p id="unrelated">ثابت</p>'+
  '<div id="manager-workspace" data-org="2"><section data-ajax-region="date-filter">'+
  '<form method="get" action="/?route=manage-bookings&org=2">'+
  '<input type="hidden" name="route" value="manage-bookings">'+
  '<input type="hidden" name="org" value="3"><button>نمایش زمان‌ها</button></form></section>'+
  '<section data-ajax-region="calendar">تقویم ثابت</section></div></body></html>');
 await page.evaluate(()=>{window.savedDocument=document;window.savedCalendar=document.querySelector('[data-ajax-region="calendar"]')});
 let requests=0;
 await page.route('**/*',route=>{if(new URL(route.request().url()).searchParams.get('route')!=='manage-bookings')return route.continue();requests++;return route.fulfill({status:500,body:'unexpected network request'});});
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'نمایش زمان‌ها'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('فیلتر به مجموعه یا مسیر دیگری مجاز نیست');
 expect(requests).toBe(0);
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.savedDocument&&
  document.querySelector('[data-ajax-region="calendar"]')===window.savedCalendar)).toBe(true);
});

test('manager bookings rejects same-route cross-tenant form action without document reload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa"><body><p id="unrelated">ثابت</p>'+
  '<div id="manager-workspace" data-org="2"><section data-ajax-region="reception">'+
  '<form method="post" action="/?route=manage-bookings&org=3"><button name="action" value="reception_arrive">ثبت حضور نامعتبر</button></form>'+
  '</section></div></body></html>');
 await page.evaluate(()=>window.savedDocument=document);
 let requests=0;
 await page.route('**/*',route=>{if(new URL(route.request().url()).searchParams.get('route')!=='manage-bookings')return route.continue();requests++;return route.fulfill({status:500,body:'unexpected navigation'});});
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت حضور نامعتبر'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('فرم به مجموعه دیگری تعلق دارد');
 expect(requests).toBe(0);
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.savedDocument)).toBe(true);
});

test('manager bookings duplicate submit during pending POST does not replay mutation or navigate',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const screen='<div id="manager-workspace" data-org="2"><section data-ajax-region="reception">'+
  '<form method="post" action="/?route=manage-bookings&org=2">'+
  '<input type="hidden" name="csrf" value="dummy">'+
  '<button name="action" value="reception_arrive">ثبت حضور</button></form>'+
  '<p id="state">اولیه</p></section></div>';
 await page.setContent('<html lang="fa"><body><p id="unrelated">ثابت</p>'+screen+'</body></html>');
 await page.evaluate(()=>{window.savedDocument=document;window.savedOther=document.getElementById('unrelated')});
 let calls=0,release;
 const latch=new Promise(resolve=>{release=resolve;});
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='manage-bookings')return route.continue();
  calls++;
  await latch;
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen.replace('اولیه','جدید')})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت حضور'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('در حال ثبت');
 await page.locator('form').evaluate(form=>form.dispatchEvent(new Event('submit',{bubbles:true,cancelable:true})));
 expect(calls).toBe(1);
 expect(await page.evaluate(()=>document===window.savedDocument)).toBe(true);
 release();
 await expect(page.locator('#state')).toHaveText('جدید');
 expect(await page.evaluate(()=>document===window.savedDocument&&document.getElementById('unrelated')===window.savedOther)).toBe(true);
});

test('manager scoped booking update preserves viewport and unrelated DOM after height reduction',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const screen=(height,label)=>'<div id="manager-workspace" data-org="2">'+
  '<section data-ajax-region="reception" style="height:'+height+'px">'+
  '<form method="get" action="/?route=manage-bookings&org=2">'+
  '<input type="hidden" name="route" value="manage-bookings">'+
  '<input type="hidden" name="org" value="2">'+
  '<input name="reception_date" value="2026-12-16">'+
  '<button type="submit">فیلتر پذیرش</button></form>'+
  '<p id="reception-state">'+label+'</p></section></div>';
 await page.setContent('<html lang="fa" dir="rtl"><body style="margin:0">'+
  '<div style="height:1400px">بالا</div><aside id="unrelated">ثابت</aside>'+
  screen(1000,'قبلی')+'<div style="height:1500px">پایین</div></body></html>');
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.evaluate(()=>{
  window.savedDocument=document;
  window.savedUnrelated=document.getElementById('unrelated');
  window.scrollTo(0,1250);
 });
 const before=await page.evaluate(()=>window.scrollY);
 await page.route('**/*',route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='manage-bookings')return route.continue();
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen(200,'جدید')
  })});
 });
 await page.getByRole('button',{name:'فیلتر پذیرش'}).click();
 await expect(page.locator('#reception-state')).toHaveText('جدید');
 const actual=await page.evaluate(()=>({
  y:window.scrollY,documentSame:document===window.savedDocument,
  unrelatedSame:document.getElementById('unrelated')===window.savedUnrelated
 }));
 expect(actual.y).toBe(before);
 expect(actual.documentSame).toBe(true);
 expect(actual.unrelatedSame).toBe(true);
});

test('manager booking POST rejects hidden cross-tenant fields without any fetch or page navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html><body><aside id="outside">ثابت</aside>'+ 
  '<div id="manager-workspace" data-org="2"><section data-ajax-region="reception">'+
  '<form method="post" action="/?route=manage-bookings&org=2">'+
  '<input name="org" value="3"><button name="action" value="reception_arrive">ثبت حضور نامعتبر</button></form>'+ 
  '</section></div></body></html>');
 await page.evaluate(()=>{window.savedDocument=document;window.savedOther=document.getElementById('outside');});
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 let requests=0;
 await page.route('**/*',route=>{requests++;return route.fulfill({status:500,body:'unexpected network mutation'});});
 await page.getByRole('button',{name:'ثبت حضور نامعتبر'}).click();
 await expect(page.locator('#manager-ajax-status')).toContainText('پارامتر مسیر یا مجموعه');
 expect(requests).toBe(0);
 expect(await page.evaluate(()=>document===window.savedDocument&&document.getElementById('outside')===window.savedOther)).toBe(true);
 expect(page.url()).toContain('org=2');
});

test('statement match correction updates only the statement region without reloading',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const markup=label=>'<div id="manager-workspace" data-partial-root data-org="2">'+
  '<section data-ajax-region="statement-disputes"><p id="statement-state">'+label+'</p>'+
   '<form id="match-revision-form" method="post" action="/?route=manage-bookings&org=2">'+
    '<input type="hidden" name="action" value="statement_match_revision">'+
    '<input type="hidden" name="statement_line_id" value="51">'+
    '<select name="revision_receipt_id"><option value="71" selected>دریافت ۷۱</option></select>'+
    '<input name="reason" value="بررسی دستی"><input name="evidence_reference" value="case-51">'+
    '<button type="submit">ثبت اصلاح تطبیق</button></form></section>'+
  '<section data-ajax-region="reception">پذیرش ثابت</section></div>';
 await page.setContent('<html lang="fa" dir="rtl"><body>'+markup('قبل از اصلاح')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialReception=document.querySelector('[data-ajax-region="reception"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings'||request.method()!=='POST')return route.continue();
  requests.push({body:request.postData(),headers:request.headers()});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:markup('تطبیق اصلاح شد'),notice:'اصلاح تطبیق ثبت شد.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت اصلاح تطبیق'}).click();
 await expect(page.locator('#statement-state')).toHaveText('تطبیق اصلاح شد');
 await expect(page.locator('[data-ajax-region="reception"]')).toHaveText('پذیرش ثابت');
 expect(requests).toHaveLength(1);
 expect(requests[0].body).toContain('statement_match_revision');
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="reception"]')===window.initialReception)).toBe(true);
});


test('cross-unit mapping save and remove refresh only service-types with no full-page reload',async({page})=>{
 const mappingScreen=history=>'<div id="manage-workspace" data-partial-root data-org="2">'+
  '<div data-ajax-region="service-types" tabindex="-1">'+
   '<form method="post"><input type="hidden" name="csrf" value="dummy">'+
    '<select name="source_service_id"><option value="10">خدمت مبدأ</option></select>'+
    '<select name="destination_organization_id"><option value="3">واحد مقصد</option></select>'+
    '<select name="destination_service_id"><option value="30">خدمت مقصد</option></select>'+
    '<label>علت اصلاح/حذف<input name="reason" maxlength="500"></label>'+
    '<button name="action" value="cross_unit_service_mapping_save">ذخیره تطبیق دستی</button>'+
    '<button name="action" value="cross_unit_service_mapping_remove" formnovalidate>حذف تطبیق دستی</button>'+
   '</form><section data-cross-unit-service-mapping-history><p id="mapping-history">'+history+'</p></section>'+
  '</div><div data-ajax-region="organization-identity" tabindex="-1">مشخصات ثابت</div>'+
  '<div data-ajax-region="schedule-form" tabindex="-1">ساعت ثابت</div></div>';
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">بخش ثابت</p>'+mappingScreen('تاریخچه اولیه')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.identityRegion=document.querySelector('[data-ajax-region="organization-identity"]');
  window.scheduleRegion=document.querySelector('[data-ajax-region="schedule-form"]');
 });
 let history='تاریخچه اولیه';const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage')return route.continue();
  requests.push({method:request.method(),body:request.postData()||'',headers:request.headers(),navigation:request.isNavigationRequest()});
  if(request.method()==='POST'){
   const body=request.postData()||'';
   if(body.includes('cross_unit_service_mapping_save'))history='مقصد قبلی ← مقصد جدید';
   if(body.includes('cross_unit_service_mapping_remove'))history='نگاشت حذف شد؛ تاریخچه باقی است';
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=manage&org=2'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:mappingScreen(history),notice:'ذخیره شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage/js/manage.js'});
 await page.getByLabel('علت اصلاح/حذف').fill('اصلاح نگاشت خدمت');
 await page.getByRole('button',{name:'ذخیره تطبیق دستی'}).click();
 await expect(page.locator('#mapping-history')).toHaveText('مقصد قبلی ← مقصد جدید');
 await page.getByLabel('علت اصلاح/حذف').fill('حذف نگاشت');
 await page.getByRole('button',{name:'حذف تطبیق دستی'}).click();
 await expect(page.locator('#mapping-history')).toHaveText('نگاشت حذف شد؛ تاریخچه باقی است');
 expect(requests.map(item=>item.method)).toEqual(['POST','GET','POST','GET']);
 expect(requests[0].body).toContain('cross_unit_service_mapping_save');
 expect(requests[0].body).toContain('اصلاح نگاشت خدمت');
 expect(requests[2].body).toContain('cross_unit_service_mapping_remove');
 expect(requests[2].body).toContain('حذف نگاشت');
 expect(requests.every(item=>!item.navigation&&item.headers['x-queue-partial']==='manage-workspace')).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="organization-identity"]')===window.identityRegion &&
  document.querySelector('[data-ajax-region="schedule-form"]')===window.scheduleRegion)).toBe(true);
 await expect(page.locator('[data-ajax-region="service-types"]')).toBeFocused();
});


test('resource-service mapping attach and detach refresh only the resource region without full navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 const screen=state=>`<div id="manage-workspace" data-partial-root data-org="2">
  <section data-ajax-region="service-types" tabindex="-1">فهرست خدمات ثابت</section>
  <section data-ajax-region="provider-services" tabindex="-1">تعرفه ارائه‌دهندگان ثابت</section>
  <section data-ajax-region="bookable-resources" tabindex="-1">
   <p data-resource-link-state>${state==='linked'?'اتصال فعال است':'اتصالی ثبت نشده است'}</p>
   ${state==='linked'
    ?'<form method="post"><input type="hidden" name="csrf" value="dummy"><input type="hidden" name="resource_id" value="17"><input type="hidden" name="service_id" value="23"><label>علت حذف<input name="reason" value="تغییر چیدمان اتاق" required></label><button name="action" value="resource_service_detach">حذف ارتباط</button></form>'
    :'<form method="post"><input type="hidden" name="csrf" value="dummy"><input type="hidden" name="resource_id" value="17"><input type="hidden" name="service_id" value="23"><button name="action" value="resource_service_attach">اتصال منبع و خدمت</button></form>'}
  </section>
 </div>`;
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">بخش ثابت</p>'+screen('unlinked')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.unrelated=document.getElementById('unrelated');
  window.serviceTypes=document.querySelector('[data-ajax-region="service-types"]');
  window.providerServices=document.querySelector('[data-ajax-region="provider-services"]');
 });
 const requests=[];
 let state='unlinked';
 let rejectNextAttach=false;
 await page.route('**/*',async route=>{
  const req=route.request(),url=new URL(req.url());
  if(url.searchParams.get('route')!=='manage')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   const body=req.postData()||'';
   if(body.includes('resource_service_attach')&&rejectNextAttach){
    rejectNextAttach=false;
    return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'این ارتباط قبلاً تغییر کرده است.'})});
   }
   if(body.includes('resource_service_attach'))state='linked';
   if(body.includes('resource_service_detach'))state='unlinked';
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=manage&org=2'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen(state)})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage/js/manage.js'});
 await page.getByRole('button',{name:'اتصال منبع و خدمت'}).click();
 await expect(page.locator('[data-resource-link-state]')).toHaveText('اتصال فعال است');
 await expect(page.locator('[data-ajax-region="bookable-resources"]')).toBeFocused();
 await page.getByRole('button',{name:'حذف ارتباط'}).click();
 await expect(page.locator('[data-resource-link-state]')).toHaveText('اتصالی ثبت نشده است');
 expect(requests.slice(0,4).map(x=>x.method)).toEqual(['POST','GET','POST','GET']);
 expect(requests[0].body).toContain('resource_service_attach');
 expect(requests[0].body).toContain('name=\\\"csrf\\\"');
 expect(requests[0].body).toContain('dummy');
 expect(requests[2].body).toContain('resource_service_detach');
 expect(requests[2].body).toContain('تغییر چیدمان اتاق');
 expect(requests.slice(0,4).every(x=>!x.navigation&&x.headers['x-queue-partial']==='manage-workspace')).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.getElementById('unrelated')===window.unrelated&&
  document.querySelector('[data-ajax-region="service-types"]')===window.serviceTypes&&
  document.querySelector('[data-ajax-region="provider-services"]')===window.providerServices)).toBe(true);
 rejectNextAttach=true;
 await page.getByRole('button',{name:'اتصال منبع و خدمت'}).click();
 await expect(page.locator('[role=status]')).toContainText('این ارتباط قبلاً تغییر کرده است.');
 expect(requests.slice(4).map(x=>x.method)).toEqual(['POST']);
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.querySelector('[data-resource-link-state]').textContent==='اتصالی ثبت نشده است'&&
  document.querySelector('[data-ajax-region="service-types"]')===window.serviceTypes&&
  document.querySelector('[data-ajax-region="provider-services"]')===window.providerServices)).toBe(true);
});
