const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function accountHtml(csrf){
 return `<div id="account-workspace" data-partial-root><div data-ajax-region="account-security" tabindex="-1">
 <form method="post"><input type="hidden" name="csrf" value="${csrf}">
 <label>رمز فعلی<input type="password" name="old" required></label>
 <label>رمز جدید<input type="password" name="new" minlength="12" required></label>
 <label>تکرار رمز جدید<input type="password" name="confirm" required></label>
 <button>تغییر رمز</button></form></div></div>`;
}
test('password update stays on same document and renews security form and CSRF',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=account'));
 await page.setContent(`<html lang="fa" dir="rtl"><body><div id="other">بخش ثابت</div>${accountHtml('old-token')}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('other')});
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(u.searchParams.get('route')!=='account')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||''});
  if(req.method()==='POST'){
   if((req.postData()||'').includes('invalid'))
    return route.fulfill({status:419,contentType:'application/json',body:JSON.stringify({error:'توکن درخواست معتبر نیست.'})});
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=account'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:accountHtml('rotated-token'),notice:'رمز تغییر کرد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/account/js/account.js'});
 await page.locator('input[name=old]').fill('old-password');
 await page.locator('input[name=new]').fill('strong-new-password');
 await page.locator('input[name=confirm]').fill('strong-new-password');
 await page.getByRole('button',{name:'تغییر رمز'}).click();
 await expect(page.locator('input[name=csrf]')).toHaveValue('rotated-token');
 await expect(page.locator('[role=status]')).toContainText('رمز تغییر کرد.');
 await expect(page.locator('input[name=old]')).toHaveValue('');
 await expect(page.locator('[data-ajax-region="account-security"]')).toBeFocused();
 expect(requests[0].method).toBe('POST');
 expect(requests[0].headers['x-queue-partial']).toBe('account-workspace');
 expect(requests[0].body).toContain('csrf');
 expect(await page.evaluate(()=>document===window.originalDocument && document.getElementById('other')===window.other)).toBe(true);
 await page.locator('input[name=old]').fill('invalid');
 await page.locator('input[name=new]').fill('strong-new-password');
 await page.locator('input[name=confirm]').fill('strong-new-password');
 await page.getByRole('button',{name:'تغییر رمز'}).click();
 await expect(page.locator('[role=status]')).toContainText('توکن درخواست معتبر نیست.');
 await expect(page.locator('input[name=old]')).toHaveValue('invalid');
 expect(await page.evaluate(()=>document===window.originalDocument)).toBe(true);
});
