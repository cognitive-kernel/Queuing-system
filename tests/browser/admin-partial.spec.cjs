const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function screen(orgName,financial){
 return `<div id="admin-workspace" data-partial-root>
 <div data-ajax-region="admin-onboarding" tabindex="-1">
  <form method="post"><input type="hidden" name="csrf" value="valid"><input type="hidden" name="action" value="org">
   <label>نام مجموعه<input name="name" value="${orgName}" required></label>
   <button>ایجاد مجموعه</button></form></div>
 <div data-ajax-region="admin-org-list" tabindex="-1"><p id="org-result">${orgName}</p></div>
 <div data-ajax-region="admin-validity" tabindex="-1"><p id="validity-result">اعتبار ${orgName}</p></div>
 <div data-ajax-region="admin-subscription-plans" tabindex="-1"><p id="plan-result">پلن ثابت</p></div>
 <section data-ajax-region="subscription-revenue" tabindex="-1">
  <form method="get" action="/?route=admin"><input type="hidden" name="route" value="admin">
   <input name="sub_from" aria-label="از تاریخ"><button data-focus-key="subscriptions-filter">اعمال فیلتر</button></form>
  <form method="post"><input type="hidden" name="csrf" value="valid"><input type="hidden" name="payment_id" value="12">
   <label>مبلغ ریال<input name="amount_irr" type="number" value="1000"></label>
   <button name="action" value="subscription_refund">ثبت استرداد</button></form>
  <p id="financial-result">${financial}</p>
  <a id="download" href="/?route=admin&export=subscriptions">دانلود CSV</a>
 </section></div>`;
}
test('superadmin local POST updates only affected company settings and leaves financial form untouched',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=admin'));
 await page.setContent(`<html lang="fa" dir="rtl"><body><aside id="outside">بخش ثابت</aside>${screen('قدیمی','مانده اولیه')}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('outside');
  window.financial=document.querySelector('[data-ajax-region="subscription-revenue"]');
  window.plans=document.querySelector('[data-ajax-region="admin-subscription-plans"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(u.searchParams.get('route')!=='admin')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||''});
  if(req.method()==='POST')return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=admin'})});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen('جدید','مانده جدید'),notice:'ثبت شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/admin/js/admin.js'});
 await page.getByLabel('نام مجموعه').fill('جدید');
 await page.getByRole('button',{name:'ایجاد مجموعه'}).click();
 await expect(page.locator('#org-result')).toHaveText('جدید');
 await expect(page.locator('#validity-result')).toHaveText('اعتبار جدید');
 await expect(page.locator('#financial-result')).toHaveText('مانده اولیه');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[0].headers['x-queue-partial']).toBe('admin-workspace');
 expect(requests[0].body).toContain('csrf');
 expect(requests[0].body).toContain('action');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.getElementById('outside')===window.other &&
  document.querySelector('[data-ajax-region="subscription-revenue"]')===window.financial &&
  document.querySelector('[data-ajax-region="admin-subscription-plans"]')===window.plans)).toBe(true);
 await expect(page.locator('[data-ajax-region="admin-onboarding"]')).toBeFocused();
});
test('failed financial POST does not modify financial history, navigate or blindly retry',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=admin&sub_from=2026-01-01'));
 await page.setContent(`<html lang="fa" dir="rtl"><body><div id="other">کارت ثابت</div>${screen('شرکت','مالی قبلی')}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('other')});
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(u.searchParams.get('route')!=='admin')return route.continue();
  requests.push({method:req.method(),body:req.postData()||''});
  return route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({error:'مدرک بانکی معتبر نیست.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/admin/js/admin.js'});
 await page.getByRole('button',{name:'ثبت استرداد'}).click();
 await expect(page.locator('[role=status]')).toHaveText('مدرک بانکی معتبر نیست.');
 await expect(page.locator('#financial-result')).toHaveText('مالی قبلی');
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('POST');
 expect(requests[0].body).toContain('name="action"');
 expect(requests[0].body).toContain('subscription_refund');
 expect(page.url()).toContain('sub_from=2026-01-01');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.getElementById('other')===window.other)).toBe(true);
});
