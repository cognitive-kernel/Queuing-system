const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function screen(route){
 return `<div id="auth-workspace" data-partial-root data-auth-route="${route}">
 <div class="panel narrow" data-ajax-region="identity-form">
 <h1>${route==='login'?'ورود':'ثبت‌نام'}</h1>
 <form method="post">
  <input type="hidden" name="csrf" value="valid-csrf">
  ${route==='login'?'<label>نام کاربری<input name="login" value="tester"></label>':'<label>موبایل<input name="mobile" value="09121234567"></label>'}
  <label>رمز عبور<input type="password" name="password" value="example-password"></label>
  <button class="btn">${route==='login'?'ورود':'ثبت‌نام'}</button>
 </form></div></div>`;
}
async function load(page,route){
 await page.goto(server+'/?route=home');
 await page.evaluate(q=>history.replaceState(null,'','/?route='+q),route);
 await page.setContent(`<html lang="fa" dir="rtl"><body><div id="other">پنل خارج از فرم</div>${screen(route)}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('other');window.formPanel=document.querySelector('[data-ajax-region="identity-form"]');});
}
test('invalid login stays on the page with local error, captcha reset, then success intentionally navigates',async({page})=>{
 await load(page,'login');
 await page.evaluate(()=>{window.captchaResets=0;window.turnstile={reset(){window.captchaResets++}}});
 let calls=0;const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(u.searchParams.get('route')==='login'){
   calls++;requests.push({method:req.method(),headers:req.headers(),body:req.postData()||''});
   if(calls===1)return route.fulfill({status:401,contentType:'application/json',body:JSON.stringify({error:'اطلاعات ورود صحیح نیست.'})});
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=dashboard'})});
  }
  if(u.searchParams.get('route')==='dashboard')
   return route.fulfill({status:200,contentType:'text/html; charset=utf-8',body:'<html lang="fa"><head><meta charset="utf-8"></head><body><h1 id="dashboard-loaded">داشبورد</h1></body></html>'});
  return route.continue();
 });
 await page.addScriptTag({url:server+'/assets/modules/auth/js/auth.js'});
 await page.getByRole('button',{name:'ورود'}).click();
 await expect(page.locator('#auth-workspace [role=status]')).toHaveText('اطلاعات ورود صحیح نیست.');
 await expect(page.locator('#auth-workspace [role=status]')).toBeFocused();
 await expect(page.locator('input[name=login]')).toHaveValue('tester');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.getElementById('other')===window.other &&
  document.querySelector('[data-ajax-region="identity-form"]')===window.formPanel&&window.captchaResets===1)).toBe(true);
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('POST');
 expect(requests[0].headers['x-queue-partial']).toBe('auth-workspace');
 expect(requests[0].body).toContain('valid-csrf');
 await page.getByRole('button',{name:'ورود'}).click();
 await page.waitForURL('**/?route=dashboard');
 await expect(page.locator('#dashboard-loaded')).toHaveText('داشبورد');
 expect(requests).toHaveLength(2);
});
test('registration validation error preserves document and controls without form reload',async({page})=>{
 await load(page,'register');
 let posts=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='register')return route.continue();
  posts++;
  return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'این موبایل قبلاً ثبت شده است.'})});
 });
 await page.addScriptTag({url:server+'/assets/modules/auth/js/auth.js'});
 await page.getByRole('button',{name:'ثبت‌نام'}).click();
 await expect(page.locator('#auth-workspace [role=status]')).toHaveText('این موبایل قبلاً ثبت شده است.');
 await expect(page.getByRole('button',{name:'ثبت‌نام'})).toBeEnabled();
 expect(posts).toBe(1);
 expect(await page.evaluate(()=>document===window.originalDocument&&document.getElementById('other')===window.other)).toBe(true);
 expect(page.url()).toContain('route=register');
});
test('registration network uncertainty is not blindly retried and disables the old submit',async({page})=>{
 await load(page,'register');
 let posts=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='register')return route.continue();
  posts++;return route.abort('failed');
 });
 await page.addScriptTag({url:server+'/assets/modules/auth/js/auth.js'});
 await page.getByRole('button',{name:'ثبت‌نام'}).click();
 await expect(page.locator('#auth-workspace [role=status]')).toContainText('پیش از ارسال مجدد');
 await expect(page.getByRole('button',{name:'ثبت‌نام'})).toBeDisabled();
 expect(posts).toBe(1);
 expect(page.url()).toContain('route=register');
});
