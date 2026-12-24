const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';

function screen(label){
 return `<div id="manager-workspace" data-partial-root data-org="2">
  <section data-ajax-region="date-filter" tabindex="-1"><form method="get" action="/?route=manage-bookings&org=2">
   <input type="hidden" name="route" value="manage-bookings"><input type="hidden" name="org" value="2">
   <label>تاریخ <input name="date" value="1405-09-24"></label><button type="submit">نمایش تاریخ</button>
  </form><p id="filter-result">${label}</p></section>
  <section data-ajax-region="calendar" tabindex="-1">تقویم ${label}</section>
  <section data-ajax-region="bookings" tabindex="-1">نوبت‌ها ${label}
   <form id="transfer-form" method="post" action="/?route=manage-bookings&org=2"><input type="hidden" name="id" value="8"><input type="hidden" name="destination_organization_id" value="3"><input type="hidden" name="action" value="transfer_cross_unit"><button type="submit">انتقال خودکار</button></form>
   <form id="provider-assignment-form" method="post" action="/?route=manage-bookings&org=2"><input type="hidden" name="id" value="8"><input type="hidden" name="expected_provider" value="0"><select name="provider_id"><option value="9" selected>ارائه‌دهنده ۹</option></select><button type="submit" name="action" value="assign_provider">تخصیص ارائه‌دهنده</button></form>
   <form id="resource-assignment-form" method="post" action="/?route=manage-bookings&org=2"><input type="hidden" name="id" value="8"><input type="hidden" name="expected_resource" value="0"><select name="resource_id"><option value="4" selected>منبع ۴</option></select><button type="submit" name="action" value="assign_resource">ثبت منبع</button></form>
  </section>
  <section data-ajax-region="group-referral" tabindex="-1">ارجاع گروهی ${label}</section>
  <section data-ajax-region="reception" tabindex="-1">پذیرش ${label}</section>
  <section data-ajax-region="notifications" tabindex="-1">اعلان‌ها ${label}</section>
 </div>`;
}

test('manager bookings date filter replaces only its declared regions without reloading the document',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="finance">مالی ثابت</aside>'+screen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFinance=document.getElementById('finance');
  window.initialReception=document.querySelector('[data-ajax-region="reception"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const url=new URL(route.request().url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:route.request().method(),headers:route.request().headers(),date:url.searchParams.get('date')});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen('جدید'),notice:'فهرست نوبت‌ها به‌روز شد.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'نمایش تاریخ'}).click();
 await expect(page.locator('#filter-result')).toHaveText('جدید');
 await expect(page.locator('[data-ajax-region="calendar"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="bookings"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="group-referral"]')).toContainText('جدید');
 expect(requests).toHaveLength(1);
 expect(requests[0]).toMatchObject({method:'GET',date:'1405-09-24'});
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('finance')===window.initialFinance &&
  document.querySelector('[data-ajax-region="reception"]')===window.initialReception)).toBe(true);
});

test('cross-unit transfer replaces only booking-dependent regions without a full reload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body>'+screen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFilter=document.querySelector('[data-ajax-region="date-filter"]');
  window.initialReception=document.querySelector('[data-ajax-region="reception"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings'||request.method()!=='POST')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen('جدید'),notice:'انتقال نوبت ثبت شد.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'انتقال خودکار'}).click();
 expect(requests).toHaveLength(1);
 expect(requests[0].body).toContain('transfer_cross_unit');
 await expect(page.locator('[role="status"]')).toContainText('انتقال نوبت ثبت شد.');
 await expect(page.locator('[data-ajax-region="calendar"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="bookings"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="notifications"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="group-referral"]')).toContainText('ارجاع گروهی قدیم');
 await expect(page.locator('[data-ajax-region="reception"]')).toContainText('پذیرش قدیم');
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('POST');
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="date-filter"]')===window.initialFilter)).toBe(true);
});

test('manager bookings failed date filter preserves every live region and document',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="finance">مالی ثابت</aside>'+screen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFinance=document.getElementById('finance');
  window.initialFilter=document.querySelector('[data-ajax-region="date-filter"]');
  window.initialCalendar=document.querySelector('[data-ajax-region="calendar"]');
  window.initialBookings=document.querySelector('[data-ajax-region="bookings"]');
  window.initialReferral=document.querySelector('[data-ajax-region="group-referral"]');
 });
 let requests=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='manage-bookings')return route.continue();
  requests++;
  return route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({error:'فیلتر تاریخ معتبر نیست.'})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'نمایش تاریخ'}).click();
 await expect(page.locator('[role="status"]')).toContainText('فیلتر تاریخ معتبر نیست.');
 expect(requests).toBe(1);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('finance')===window.initialFinance &&
  document.querySelector('[data-ajax-region="date-filter"]')===window.initialFilter &&
  document.querySelector('[data-ajax-region="calendar"]')===window.initialCalendar &&
  document.querySelector('[data-ajax-region="bookings"]')===window.initialBookings &&
  document.querySelector('[data-ajax-region="group-referral"]')===window.initialReferral)).toBe(true);
});


async function expectManualAssignment(page,action,buttonLabel,notice){
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="finance">مالی ثابت</aside>'+screen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFinance=document.getElementById('finance');
  window.initialDateFilter=document.querySelector('[data-ajax-region="date-filter"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()});
  if(request.method()==='POST'){
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
    redirect:'/?route=manage-bookings&org=2'
   })});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen('جدید'),notice
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:buttonLabel}).click();
 await expect(page.locator('[role="status"]')).toContainText(notice);
 expect(requests).toHaveLength(2);
 expect(requests[0].method).toBe('POST');
 expect(requests[0].body).toContain(action);
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(requests[1].method).toBe('GET');
 expect(requests[1].headers['x-queue-partial']).toBe('manager-workspace');
 await expect(page.locator('[data-ajax-region="calendar"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="bookings"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="group-referral"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="reception"]')).toContainText('پذیرش جدید');
 await expect(page.locator('[data-ajax-region="notifications"]')).toContainText('جدید');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('finance')===window.initialFinance &&
  document.querySelector('[data-ajax-region="date-filter"]')===window.initialDateFilter)).toBe(true);
}

test('manual provider reassignment uses one POST and refreshes only dependent regions',async({page})=>{
 await expectManualAssignment(page,'assign_provider','تخصیص ارائه‌دهنده','ارائه‌دهنده با موفقیت تغییر کرد.');
});

test('manual resource reassignment uses one POST and refreshes only dependent regions',async({page})=>{
 await expectManualAssignment(page,'assign_resource','ثبت منبع','منبع نوبت با موفقیت تغییر کرد.');
});
