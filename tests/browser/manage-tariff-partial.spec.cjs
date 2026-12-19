const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';

function screen(tariffLabel,serviceLabel){
 return `<div id="manage-workspace" data-partial-root data-org="2">
  <section data-ajax-region="tariffs" tabindex="-1">
   <form method="post" action="/?route=manage&org=2">
    <input type="hidden" name="csrf" value="valid">
    <input type="hidden" name="action" value="tariff_create">
    <input type="hidden" name="valid_from" value="2027-01-01">
    <input type="hidden" name="valid_to" value="2027-12-31">
    <input type="hidden" name="weekday" value="">
    <input type="hidden" name="start" value="08:00">
    <input type="hidden" name="end" value="20:00">
    <input type="hidden" name="fee" value="250000">
    <button type="submit">ثبت نسخه جدید تعرفه</button>
   </form>
   <p data-tariff-version>${tariffLabel}</p>
  </section>
  <section data-ajax-region="provider-services" tabindex="-1"><p data-service-price>${serviceLabel}</p></section>
  <section data-ajax-region="schedule-tables" tabindex="-1">تقویم نامرتبط</section>
 </div>`;
}

test('tariff version creation updates only tariff and dependent service regions without document navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent('<!doctype html><html lang="fa" dir="rtl"><body><aside id="outside">بخش ثابت</aside>'+screen('نسخه قبلی','تعرفه قبلی')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.outside=document.querySelector('#outside');
  window.schedule=document.querySelector('[data-ajax-region="schedule-tables"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),url=new URL(req.url());
  if(url.searchParams.get('route')!=='manage')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=manage&org=2'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen('نسخه ۲۵۰۰۰۰ ریالی ثبت شد','قیمت خدمت به‌روز شد')
  })});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage/js/manage.js'});
 await page.getByRole('button',{name:'ثبت نسخه جدید تعرفه'}).click();
 await expect(page.locator('[data-tariff-version]')).toHaveText('نسخه ۲۵۰۰۰۰ ریالی ثبت شد');
 await expect(page.locator('[data-service-price]')).toHaveText('قیمت خدمت به‌روز شد');
 await expect(page.locator('[data-ajax-region="schedule-tables"]')).toHaveText('تقویم نامرتبط');
 expect(requests.map(request=>request.method)).toEqual(['POST','GET']);
 expect(requests.every(request=>!request.navigation&&request.headers['x-queue-partial']==='manage-workspace')).toBe(true);
 expect(requests[0].body).toContain('tariff_create');
 expect(requests[0].body).toContain('csrf');
 expect(requests[0].body).toContain('250000');
 expect(await page.evaluate(()=>document===window.initialDocument
  && document.querySelector('#outside')===window.outside
  && document.querySelector('[data-ajax-region="schedule-tables"]')===window.schedule)).toBe(true);
 await expect(page.locator('[data-ajax-region="provider-services"]')).toBeFocused();
});
