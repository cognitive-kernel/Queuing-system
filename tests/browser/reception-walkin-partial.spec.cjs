const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function screen(bookings){
 return `<div id="reception-workspace" data-partial-root data-org="2">
 <section data-ajax-region="reception-date" tabindex="-1"><p>تاریخ پذیرش</p></section>
 <section data-ajax-region="walkin-create" tabindex="-1">
 <form method="post" action="/?route=reception&org=2">
 <input type="hidden" name="csrf" value="dummy">
 <input type="hidden" name="org" value="2">
 <input type="hidden" name="action" value="walkin_create">
 <input type="hidden" name="request_token" value="a".repeat(64)>
 <input type="hidden" name="walkin_date" value="2026-12-15">
 <input type="hidden" name="reception_date" value="2026-12-15">
 <input name="walkin_phone" value="09121234567">
 <input name="walkin_first" value="Test">
 <input name="walkin_last" value="Customer">
 <input type="hidden" name="time" value="13:30">
 <button type="submit">ثبت نوبت حضوری</button>
 </form></section>
 <section data-ajax-region="discount-requests" tabindex="-1"><p>مالی ثابت</p></section>
 <section data-ajax-region="reception-operations" tabindex="-1">
 <p data-bookings>${bookings}</p></section></div>`;
}
test('walk-in booking replaces only dependent reception regions and never retries POST',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reception&org=2&reception_date=2026-12-15'));
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">بخش ثابت</p>'+screen(0)+'</body></html>');
 await page.evaluate(()=>{
  window.originalDocument=document;
  window.other=document.querySelector('#unrelated');
  window.finance=document.querySelector('[data-ajax-region="discount-requests"]');
 });
 let count=0,fail=false;
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='reception')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   if(fail)return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'ظرفیت تکمیل شده است.'})});
   count++;
   return route.fulfill({status:200,contentType:'application/json',
    body:JSON.stringify({redirect:'/?route=reception&org=2&reception_date=2026-12-15'})});
  }
  return route.fulfill({status:200,contentType:'application/json',
   body:JSON.stringify({html:screen(count),notice:'نوبت ثبت شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reception/js/reception.js'});
 await page.getByRole('button',{name:'ثبت نوبت حضوری'}).click();
 await expect(page.locator('[data-bookings]')).toHaveText('1');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[0].body).toContain('walkin_create');
 expect(requests[0].body).toContain('csrf');
 expect(requests[0].body).toContain('request_token');
 expect(requests.every(r=>!r.navigation && r.headers['x-queue-partial']==='reception-workspace')).toBe(true);
 expect(await page.evaluate(()=>document===window.originalDocument
  && document.querySelector('#unrelated')===window.other
  && document.querySelector('[data-ajax-region="discount-requests"]')===window.finance)).toBe(true);
 fail=true;
 await page.getByRole('button',{name:'ثبت نوبت حضوری'}).click();
 await expect(page.locator('[role=status]')).toHaveText('ظرفیت تکمیل شده است.');
 await expect(page.locator('[data-bookings]')).toHaveText('1');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET','POST']);
 expect(count).toBe(1);
 expect(await page.evaluate(()=>document===window.originalDocument)).toBe(true);
});


function verifiedPaymentScreen(label){
 return \`<div id="reception-workspace" data-partial-root data-org="2">
 <section data-ajax-region="reception-date" tabindex="-1"><p>تاریخ پذیرش \${label}</p></section>
 <section data-ajax-region="walkin-create" tabindex="-1"><p>ثبت نوبت حضوری \${label}</p></section>
 <section data-ajax-region="discount-requests" tabindex="-1"><p>مالی ثابت \${label}</p></section>
 <section data-ajax-region="payment-reconciliation" tabindex="-1">
 <p data-payment-status>\${label}</p>
 <form method="post" action="/?route=reception&org=2">
 <input type="hidden" name="route" value="reception"><input type="hidden" name="org" value="2">
 <input type="hidden" name="action" value="reception_payment_reconcile_refund">
 <input type="hidden" name="id" value="71"><input type="hidden" name="reception_date" value="2026-12-15">
 <input name="evidence_reference" value="BANK-CASE-71" required>
 <input name="reason" value="پرداخت تأیید شد اما نوبت ایجاد نشد" required>
 <button type="submit">ثبت تعهد استرداد</button>
 </form></section>
 <section data-ajax-region="reception-operations" tabindex="-1"><p>عملیات پذیرش \${label}</p></section>
 </div>\`;
}

test('verified payment refund decision refreshes only payment reconciliation without a full reload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reception&org=2&reception_date=2026-12-15'));
 await page.setContent('<html lang="fa" dir="rtl"><body>'+verifiedPaymentScreen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.originalDocument=document;
  window.originalWalkin=document.querySelector('[data-ajax-region="walkin-create"]');
  window.originalReception=document.querySelector('[data-ajax-region="reception-operations"]');
  window.originalFinance=document.querySelector('[data-ajax-region="discount-requests"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),url=new URL(req.url());
  if(url.searchParams.get('route')!=='reception')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   expect(req.postData()).toContain('reception_payment_reconcile_refund');
   expect(req.postData()).toContain('BANK-CASE-71');
   return route.fulfill({status:200,contentType:'application/json',
    body:JSON.stringify({redirect:'/?route=reception&org=2&reception_date=2026-12-15'})});
  }
  return route.fulfill({status:200,contentType:'application/json',
   body:JSON.stringify({html:verifiedPaymentScreen('جدید'),notice:'تعهد استرداد ثبت شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reception/js/reception.js'});
 await page.getByRole('button',{name:'ثبت تعهد استرداد'}).click();
 await expect(page.locator('[data-payment-status]')).toHaveText('جدید');
 await expect(page.locator('[data-ajax-region="walkin-create"]')).toContainText('ثبت نوبت حضوری قدیم');
 await expect(page.locator('[data-ajax-region="reception-operations"]')).toContainText('عملیات پذیرش قدیم');
 await expect(page.locator('[data-ajax-region="discount-requests"]')).toContainText('مالی ثابت قدیم');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests.every(r=>!r.navigation && r.headers['x-queue-partial']==='reception-workspace')).toBe(true);
 expect(await page.evaluate(()=>document===window.originalDocument
  && document.querySelector('[data-ajax-region="walkin-create"]')===window.originalWalkin
  && document.querySelector('[data-ajax-region="reception-operations"]')===window.originalReception
  && document.querySelector('[data-ajax-region="discount-requests"]')===window.originalFinance)).toBe(true);
});
