const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function editor(title,seconds){
 return `<div id="manage-workspace" data-partial-root data-org="2">
  <div data-ajax-region="providers" tabindex="-1"><p>ارائه‌دهندگان ثابت</p></div>
  <div data-ajax-region="queue-displays" tabindex="-1">
   <form method="post"><input type="hidden" name="csrf" value="dummy">
    <input type="hidden" name="action" value="display_edit"><input type="hidden" name="display_id" value="8">
    <label>عنوان نمایشگر<input name="display_title" value="${title}"></label>
    <input name="display_mode" value="grid">
    <input name="refresh_seconds" value="5">
    <input name="slide_seconds" value="10">
    <label>مدت اعلان<input name="announcement_seconds" type="number" value="${seconds}"></label>
    <label>ارائه‌دهنده<input name="providers[]" type="checkbox" value="3" checked></label>
    <button>ذخیره تنظیمات نمایشگر</button>
   </form>
  </div>
 </div>`;
}
test('queue display editor replaces only its region without full document navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent('<!doctype html><html lang="fa" dir="rtl"><body><p id="unrelated">فرم نامرتبط</p>'+editor('قدیمی','8')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.other=document.querySelector('#unrelated');
  window.providerRegion=document.querySelector('[data-ajax-region="providers"]');
  window.beforeEditor=document.querySelector('[data-ajax-region="queue-displays"]');
 });
 const requests=[];
 let currentTitle='قدیمی',seconds='8';
 await page.route('**/*',async route=>{
  const request=route.request(),u=new URL(request.url());
  if(u.searchParams.get('route')!=='manage')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()||'',navigation:request.isNavigationRequest()});
  if(request.method()==='POST'){
   if((request.postData()||'').includes('invalid')){
    return route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({error:'عنوان نامعتبر است.'})});
   }
   currentTitle='جدید';seconds='12';
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=manage&org=2'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:editor(currentTitle,seconds),notice:'ذخیره شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage/js/manage.js'});
 await page.getByLabel('عنوان نمایشگر').fill('جدید');
 await page.getByRole('button',{name:'ذخیره تنظیمات نمایشگر'}).click();
 await expect(page.getByLabel('عنوان نمایشگر')).toHaveValue('جدید');
 await expect(page.getByLabel('مدت اعلان')).toHaveValue('12');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests.every(r=>!r.navigation)).toBe(true);
 expect(requests.every(r=>r.headers['x-queue-partial']==='manage-workspace')).toBe(true);
 expect(requests[0].body).toContain('action=display_edit');
 expect(requests[0].body).toContain('csrf=dummy');
 expect(requests[0].body).toContain('providers%5B%5D=3');
 expect(await page.evaluate(()=>document===window.initialDocument &&
    document.querySelector('#unrelated')===window.other &&
    document.querySelector('[data-ajax-region="providers"]')===window.providerRegion &&
    document.querySelector('[data-ajax-region="queue-displays"]')!==window.beforeEditor)).toBe(true);
 await expect(page.locator('[data-ajax-region="queue-displays"]')).toBeFocused();
 await page.getByLabel('عنوان نمایشگر').fill('invalid');
 await page.getByRole('button',{name:'ذخیره تنظیمات نمایشگر'}).click();
 await expect(page.locator('[role=status]')).toHaveText('عنوان نامعتبر است.');
 await expect(page.getByLabel('عنوان نمایشگر')).toHaveValue('invalid');
 expect(await page.evaluate(()=>document===window.initialDocument &&
   document.querySelector('[data-ajax-region="providers"]')===window.providerRegion)).toBe(true);
});
