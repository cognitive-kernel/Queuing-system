const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';

function notificationScreen(label){
 return `<div id="manager-workspace" data-partial-root data-org="2">
  <section data-ajax-region="notifications">
   <h2>وضعیت اطلاع‌رسانی پیامکی</h2>
   <table><tbody><tr><td>BOOKING-8</td><td>${label}
    <form id="sms-reconcile-form" method="post" action="/?route=manage-bookings&org=2">
     <input type="hidden" name="id" value="81">
     <input type="hidden" name="action" value="sms_reconcile">
     <input type="hidden" name="_csrf" value="csrf-fixture">
     <label>شناسه مدرک <input name="evidence_reference" required value="provider-ticket-81"></label>
     <label>شرح بررسی <input name="reason" required value="Provider history checked"></label>
     <button type="submit" name="decision" value="accepted">پذیرش تأیید شد</button>
     <button type="submit" name="decision" value="not-accepted">عدم پذیرش تأیید شد</button>
    </form>
    <form id="sms-retry-form" method="post" action="/?route=manage-bookings&org=2">
     <input type="hidden" name="id" value="82">
     <input type="hidden" name="action" value="retry_sms">
     <input type="hidden" name="_csrf" value="csrf-fixture">
     <button type="submit">ارسال مجدد</button>
    </form>
   </td></tr></tbody></table>
  </section>
  <section data-ajax-region="bookings">نوبت‌های ثابت ${label}</section>
 </div>`;
}

async function prepare(page){
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="outside">بخش نامرتبط ثابت</aside>'+notificationScreen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialOutside=document.getElementById('outside');
  window.initialBookings=document.querySelector('[data-ajax-region="bookings"]');
  window.initialNotifications=document.querySelector('[data-ajax-region="notifications"]');
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
}

test('SMS manager reconciliation updates only notifications after POST and safe GET',async({page})=>{
 await prepare(page);
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()});
  if(request.method()==='POST'){
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
    redirect:'/?route=manage-bookings&org=2',notice:'نتیجه رسیدگی ثبت شد.'
   })});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:notificationScreen('نتیجه جدید'),notice:'نتیجه رسیدگی ثبت شد.'
  })});
 });
 await page.getByRole('button',{name:'پذیرش تأیید شد',exact:true}).click();
 await expect(page.locator('[data-ajax-region="notifications"]')).toContainText('نتیجه جدید');
 await expect(page.locator('[role="status"]')).toContainText('نتیجه رسیدگی ثبت شد.');
 expect(requests.map(item=>item.method)).toEqual(['POST','GET']);
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(requests[0].body).toContain('sms_reconcile');
 expect(requests[0].body).toContain('provider-ticket-81');
 expect(requests[0].body).toContain('accepted');
 expect(requests[1].headers['x-queue-partial']).toBe('manager-workspace');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('outside')===window.initialOutside &&
  document.querySelector('[data-ajax-region="bookings"]')===window.initialBookings &&
  document.querySelector('[data-ajax-region="notifications"]')!==window.initialNotifications)).toBe(true);
});

test('failed SMS reconciliation is not replayed and leaves every region untouched',async({page})=>{
 await prepare(page);
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push(request);
  return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({
   error:'وضعیت ارسال هم‌زمان تغییر کرده است.'
  })});
 });
 await page.getByRole('button',{name:'عدم پذیرش تأیید شد',exact:true}).click();
 await expect(page.locator('[role="status"]')).toContainText('وضعیت ارسال هم‌زمان تغییر کرده است.');
 expect(requests).toHaveLength(1);
 expect(requests[0].method()).toBe('POST');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('outside')===window.initialOutside &&
  document.querySelector('[data-ajax-region="bookings"]')===window.initialBookings &&
  document.querySelector('[data-ajax-region="notifications"]')===window.initialNotifications)).toBe(true);
});

test('failed SMS retry uses one POST and refreshes only notifications',async({page})=>{
 await prepare(page);
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()});
  if(request.method()==='POST'){
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
    redirect:'/?route=manage-bookings&org=2',notice:'پیام به صف ارسال بازگشت.'
   })});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:notificationScreen('در صف ارسال'),notice:'پیام به صف ارسال بازگشت.'
  })});
 });
 await page.getByRole('button',{name:'ارسال مجدد'}).click();
 await expect(page.locator('[data-ajax-region="notifications"]')).toContainText('در صف ارسال');
 expect(requests.map(item=>item.method)).toEqual(['POST','GET']);
 expect(requests[0].body).toContain('retry_sms');
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('outside')===window.initialOutside &&
  document.querySelector('[data-ajax-region="bookings"]')===window.initialBookings)).toBe(true);
});
