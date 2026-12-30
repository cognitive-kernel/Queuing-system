const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';

function screen(label){
 return `<div id="reception-workspace" data-partial-root data-org="2">
  <section data-ajax-region="reception-date" tabindex="-1"><p>تاریخ پذیرش ${label}</p></section>
  <section data-ajax-region="walkin-create" tabindex="-1"><p data-capacity>ظرفیت ${label}</p></section>
  <section data-ajax-region="discount-requests" tabindex="-1"><p>کارتابل مالی مستقل ${label}</p></section>
  <section data-ajax-region="payment-reconciliation" tabindex="-1">
   <p data-payment-status>پرداخت ${label}</p>
   <form method="post" action="/?route=reception&org=2">
    <input type="hidden" name="route" value="reception">
    <input type="hidden" name="org" value="2">
    <input type="hidden" name="action" value="reception_payment_reconcile_closed_unpaid">
    <input type="hidden" name="id" value="72">
    <input type="hidden" name="reception_date" value="2026-12-30">
    <input type="hidden" name="csrf" value="csrf-fixture">
    <input name="evidence_reference" value="GATEWAY-CHECK-72" required>
    <input name="reason" value="عدم وصول با استعلام درگاه تأیید شد" required>
    <button type="submit">ثبت بسته‌شدن بدون وصول</button>
   </form>
  </section>
  <section data-ajax-region="reception-operations" tabindex="-1"><p>عملیات صف ${label}</p></section>
 </div>`;
}

test('closing an evidenced unpaid payment refreshes payment, capacity and reception regions only',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reception&org=2&reception_date=2026-12-30'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="unrelated">بخش ثابت</aside>'+screen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialDate=document.querySelector('[data-ajax-region="reception-date"]');
  window.initialFinance=document.querySelector('[data-ajax-region="discount-requests"]');
  window.initialUnrelated=document.querySelector('#unrelated');
 });
 const requests=[];
 let fail=false;
 await page.route('**/*',async route=>{
  const req=route.request(),url=new URL(req.url());
  if(url.searchParams.get('route')!=='reception')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   expect(req.postData()).toContain('reception_payment_reconcile_closed_unpaid');
   expect(req.postData()).toContain('GATEWAY-CHECK-72');
   expect(req.postData()).toContain('csrf-fixture');
   if(fail)return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'مدرک عدم وصول قابل تأیید نیست.'})});
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
    redirect:'/?route=reception&org=2&reception_date=2026-12-30'
   })});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen('جدید'),notice:'پرداخت بدون وصول بسته شد و ظرفیت آزاد شد.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reception/js/reception.js'});
 await page.getByRole('button',{name:'ثبت بسته‌شدن بدون وصول'}).click();
 await expect(page.locator('[data-payment-status]')).toHaveText('پرداخت جدید');
 await expect(page.locator('[data-capacity]')).toHaveText('ظرفیت جدید');
 await expect(page.locator('[data-ajax-region="reception-operations"]')).toContainText('عملیات صف جدید');
 await expect(page.locator('[data-ajax-region="reception-date"]')).toContainText('تاریخ پذیرش قدیم');
 await expect(page.locator('[data-ajax-region="discount-requests"]')).toContainText('کارتابل مالی مستقل قدیم');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests.every(r=>!r.navigation && r.headers['x-queue-partial']==='reception-workspace')).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument
  && document.querySelector('[data-ajax-region="reception-date"]')===window.initialDate
  && document.querySelector('[data-ajax-region="discount-requests"]')===window.initialFinance
  && document.querySelector('#unrelated')===window.initialUnrelated)).toBe(true);

 fail=true;
 await page.getByRole('button',{name:'ثبت بسته‌شدن بدون وصول'}).click();
 await expect(page.locator('[role="status"]')).toHaveText('مدرک عدم وصول قابل تأیید نیست.');
 await expect(page.locator('[data-payment-status]')).toHaveText('پرداخت جدید');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET','POST']);
 expect(requests.every(r=>!r.navigation)).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument)).toBe(true);
});
