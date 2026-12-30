const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';

function screen(label){
 const form=(action,id,button,evidence,reason)=>`<form method="post" action="/?route=reception&org=2">
 <input type="hidden" name="csrf" value="csrf-payment-token">
 <input type="hidden" name="route" value="reception"><input type="hidden" name="org" value="2">
 <input type="hidden" name="action" value="${action}"><input type="hidden" name="id" value="${id}">
 <input type="hidden" name="reception_date" value="2026-12-30">
 <input name="evidence_reference" value="${evidence}" required>
 <input name="reason" value="${reason}" required><button type="submit">${button}</button></form>`;
 return `<main id="reception-workspace" data-partial-root data-org="2">
 <section data-ajax-region="reception-date" id="date-region" tabindex="-1">تاریخ ثابت ${label}</section>
 <section data-ajax-region="walkin-create" id="walkin-region" tabindex="-1">ثبت نوبت ${label}</section>
 <section data-ajax-region="discount-requests" id="discount-region" tabindex="-1">تخفیف ثابت ${label}</section>
 <section data-ajax-region="payment-reconciliation" id="payment-region" tabindex="-1">
 <p data-payment-state>${label}</p>
 ${form('reception_payment_reconcile_closed_unpaid',71,'ثبت بسته‌شدن بدون وصول','BANK-UNPAID-71','استعلام مستقل عدم وصول پرداخت')}
 ${form('reception_payment_reconcile_refund',72,'ثبت تعهد استرداد','BANK-REFUND-72','مدرک وصول و علت تعهد استرداد')}
 </section>
 <section data-ajax-region="reception-operations" id="operations-region" tabindex="-1">پذیرش ${label}</section>
 </main>`;
}

test('payment reconciliation uses action-scoped AJAX and never retries a conflicting financial POST',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reception&org=2&reception_date=2026-12-30'));
 await page.setContent('<!doctype html><html lang="fa" dir="rtl"><body><p id="outside">بخش خارج از پذیرش</p>'+screen('اولیه')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.dateRegion=document.querySelector('#date-region');
  window.discountRegion=document.querySelector('#discount-region');
  window.outside=document.querySelector('#outside');
 });
 let revision=0,conflict=false;
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),url=new URL(req.url());
  if(url.searchParams.get('route')!=='reception')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   const body=req.postData()||'';
   const fields=new URLSearchParams(body);
   expect(fields.get('csrf')).toBe('csrf-payment-token');
   if(conflict)return route.fulfill({status:409,contentType:'application/json',
    body:JSON.stringify({error:'وضعیت پرداخت هم‌زمان تغییر کرده است؛ فهرست را تازه‌سازی کنید.'})});
   if(fields.get('action')==='reception_payment_reconcile_closed_unpaid'){
    expect(fields.get('evidence_reference')).toBe('BANK-UNPAID-71');
    expect(fields.get('reason')).toBe('استعلام مستقل عدم وصول پرداخت');
   }else if(fields.get('action')==='reception_payment_reconcile_refund'){
    expect(fields.get('evidence_reference')).toBe('BANK-REFUND-72');
    expect(fields.get('reason')).toBe('مدرک وصول و علت تعهد استرداد');
   }else throw new Error('Unexpected payment reconciliation action');
   revision++;
   return route.fulfill({status:200,contentType:'application/json',
    body:JSON.stringify({redirect:'/?route=reception&org=2&reception_date=2026-12-30'})});
  }
  return route.fulfill({status:200,contentType:'application/json',
   body:JSON.stringify({html:screen('به‌روزرسانی '+revision),notice:'رسیدگی مالی ثبت شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reception/js/reception.js'});

 await page.getByRole('button',{name:'ثبت بسته‌شدن بدون وصول'}).click();
 await expect(page.locator('[data-payment-state]')).toHaveText('به‌روزرسانی 1');
 await expect(page.locator('#walkin-region')).toContainText('ثبت نوبت به‌روزرسانی 1');
 await expect(page.locator('#operations-region')).toContainText('پذیرش به‌روزرسانی 1');
 expect(requests.slice(0,2).map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[0].headers['x-queue-partial']).toBe('reception-workspace');
 expect(requests[1].headers['x-queue-partial']).toBe('reception-workspace');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('#date-region')===window.dateRegion &&
  document.querySelector('#discount-region')===window.discountRegion &&
  document.querySelector('#outside')===window.outside)).toBe(true);

 await page.evaluate(()=>{window.walkinAfterClose=document.querySelector('#walkin-region');window.operationsAfterClose=document.querySelector('#operations-region');});
 await page.getByRole('button',{name:'ثبت تعهد استرداد'}).click();
 await expect(page.locator('[data-payment-state]')).toHaveText('به‌روزرسانی 2');
 expect(requests.slice(2,4).map(r=>r.method)).toEqual(['POST','GET']);
 expect(new URLSearchParams(requests[2].body).get('action')).toBe('reception_payment_reconcile_refund');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('#walkin-region')===window.walkinAfterClose &&
  document.querySelector('#operations-region')===window.operationsAfterClose &&
  document.querySelector('#date-region')===window.dateRegion &&
  document.querySelector('#discount-region')===window.discountRegion)).toBe(true);

 conflict=true;
 await page.getByRole('button',{name:'ثبت بسته‌شدن بدون وصول'}).click();
 await expect(page.getByRole('status')).toContainText('وضعیت پرداخت هم‌زمان تغییر کرده است');
 expect(requests.slice(4).map(r=>r.method)).toEqual(['POST']);
 expect(revision).toBe(2);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('#walkin-region')===window.walkinAfterClose &&
  document.querySelector('#operations-region')===window.operationsAfterClose)).toBe(true);
 expect(requests.every(r=>!r.navigation && r.headers['x-queue-partial']==='reception-workspace')).toBe(true);
});
