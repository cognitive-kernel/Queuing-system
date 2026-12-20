const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function usersHtml(label,offset){
 return '<div id="users-workspace" data-partial-root>'+
  '<section data-ajax-region="user-directory" tabindex="-1">'+
  '<div id="user-state">'+label+'</div>'+
  '<form method="post"><input type="hidden" name="csrf" value="valid">'+
  '<input type="hidden" name="id" value="44">'+
  '<button type="submit">تغییر وضعیت</button></form>'+
  '<a href="/?route=users&offset='+(offset+50)+'">بعدی</a>'+
  '</section></div>';
}
async function initialize(page){
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=users&offset=50'));
 await page.setContent('<html lang="fa" dir="rtl"><body>'+
  '<aside id="outside">بخش ثابت</aside>'+usersHtml('فعال',50)+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialOther=document.querySelector('#outside');
  window.initialRoot=document.querySelector('#users-workspace');
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 // A script injected after DOMContentLoaded must also initialize the module.
 await page.addScriptTag({url:server+'/assets/modules/users/js/users.js'});
}
test('user status POST and pagination replace only directory region without document reload',async({page})=>{
 await initialize(page);
 const initialScroll=await page.evaluate(()=>{document.body.insertAdjacentHTML('afterbegin','<div aria-hidden="true" style="height:600px"></div>');document.documentElement.style.minHeight='1800px';window.scrollTo(0,350);return window.scrollY;});
 expect(initialScroll).toBe(350);
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='users')return route.continue();
  requests.push({
   method:req.method(),
   partial:req.headers()['x-queue-partial'],
   offset:u.searchParams.get('offset'),
   body:req.postData()||''
  });
  if(req.method()==='POST')return route.fulfill({
   status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=users'})
  });
  const offset=Number(u.searchParams.get('offset')||0);
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:usersHtml(offset===100?'بعدی':'مسدود',offset),notice:'وضعیت حساب تغییر کرد.'
  })});
 });
 await page.locator('button[type="submit"]').evaluate(element=>element.click());
 await expect(page.locator('#user-state')).toHaveText('مسدود');
 await expect(page.locator('[role="status"]')).toContainText('وضعیت حساب تغییر کرد.');
 await expect(page.locator('[data-ajax-region="user-directory"]')).toBeFocused();
 expect(await page.evaluate(()=>window.scrollY)).toBe(350);
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[0].partial).toBe('users-workspace');
 expect(requests[0].body).toContain('csrf');
 expect(requests[0].body).toContain('id');
 expect(requests[1].offset).toBe('50');
 expect(page.url()).toContain('offset=50');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('#outside')===window.initialOther &&
  document.querySelector('#users-workspace')===window.initialRoot)).toBe(true);
 await page.locator('a[href*="offset=100"]').evaluate(element=>element.click());
 await expect(page.locator('#user-state')).toHaveText('بعدی');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET','GET']);
 expect(requests[2].offset).toBe('100');
 expect(page.url()).toContain('offset=100');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('#outside')===window.initialOther &&
  document.querySelector('#users-workspace')===window.initialRoot)).toBe(true);
});
test('failed user mutation never reloads, resends, or replaces the prior directory',async({page})=>{
 await initialize(page);
 await page.evaluate(()=>window.initialRegion=document.querySelector('[data-ajax-region="user-directory"]'));
 let attempts=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='users')return route.continue();
  attempts++;
  return route.fulfill({status:403,contentType:'application/json',
   body:JSON.stringify({error:'اجازه تغییر این حساب را ندارید.'})});
 });
 await page.getByRole('button',{name:'تغییر وضعیت'}).click();
 await expect(page.locator('[role="status"]')).toContainText('اجازه تغییر این حساب را ندارید.');
 await expect(page.locator('#user-state')).toHaveText('فعال');
 expect(attempts).toBe(1);
 expect(page.url()).toContain('route=users&offset=50');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="user-directory"]')===window.initialRegion &&
  document.querySelector('#outside')===window.initialOther)).toBe(true);
});
