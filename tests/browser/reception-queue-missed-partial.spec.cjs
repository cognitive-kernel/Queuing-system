const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function screen(state){
 const button=state==='called'
  ? '<button name="action" value="reception_mark_missed">عدم پاسخ به فراخوان</button>'
  : '<button name="action" value="reception_requeue_missed">بازگرداندن به صف</button>';
 return `<div id="reception-workspace" data-partial-root data-org="2">
  <div data-ajax-region="reception-date" tabindex="-1"><p>تاریخ مستقل</p></div>
  <div data-ajax-region="discount-requests" tabindex="-1"><p>کارتابل مالی مستقل</p></div>
  <div data-ajax-region="reception-operations" tabindex="-1">
   <article tabindex="-1" data-focus-key="booking-44">
    <p id="ticket-state">${state}</p>
    <form method="post" action="/?route=reception&org=2">
     <input type="hidden" name="csrf" value="dummy">
     <input type="hidden" name="org" value="2">
     <input type="hidden" name="reception_date" value="2026-12-14">
     <input type="hidden" name="id" value="44">
     ${button}
    </form>
   </article>
  </div>
 </div>`;
}
test('called ticket missed/requeue only refreshes reception operations and never navigates',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reception&org=2&reception_date=2026-12-14'));
 await page.setContent('<!doctype html><html lang="fa" dir="rtl"><body><p id="unrelated">بخش ثابت</p>'+screen('called')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.other=document.querySelector('#unrelated');
  window.calendar=document.querySelector('[data-ajax-region="reception-date"]');
  window.finance=document.querySelector('[data-ajax-region="discount-requests"]');
 });
 let state='called',failed=false;
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='reception')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   if(failed)return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'وضعیت صف تغییر کرده است.'})});
   if(req.postData()?.includes('reception_mark_missed'))state='missed';
   else if(req.postData()?.includes('reception_requeue_missed'))state='called';
   else throw new Error('unexpected action');
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=reception&org=2'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen(state),notice:'ذخیره شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reception/js/reception.js'});
 await page.evaluate(()=>document.dispatchEvent(new Event('DOMContentLoaded')));
 await page.getByRole('button',{name:'عدم پاسخ به فراخوان'}).click();
 await expect(page.locator('#ticket-state')).toHaveText('missed');
 await expect(page.locator('[data-focus-key="booking-44"]')).toBeFocused();
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[0].body).toContain('reception_mark_missed');
 expect(requests[0].body).toContain('csrf');
 expect(requests.every(r=>!r.navigation && r.headers['x-queue-partial']==='reception-workspace')).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument &&
    document.querySelector('#unrelated')===window.other &&
    document.querySelector('[data-ajax-region="reception-date"]')===window.calendar &&
    document.querySelector('[data-ajax-region="discount-requests"]')===window.finance)).toBe(true);
 await page.getByRole('button',{name:'بازگرداندن به صف'}).click();
 await expect(page.locator('#ticket-state')).toHaveText('called');
 expect(requests[2].body).toContain('reception_requeue_missed');
 failed=true;
 await page.getByRole('button',{name:'عدم پاسخ به فراخوان'}).click();
 await expect(page.locator('[role=status]')).toHaveText('وضعیت صف تغییر کرده است.');
 await expect(page.locator('#ticket-state')).toHaveText('called');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET','POST','GET','POST']);
 expect(await page.evaluate(()=>document===window.initialDocument)).toBe(true);
});
