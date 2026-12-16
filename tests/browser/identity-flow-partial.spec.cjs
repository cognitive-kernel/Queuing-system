const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function screen(route,step='send'){
 const inner=route==='otp'
  ? '<label>موبایل<input name="mobile" value="09121234567"></label><button>ارسال کد</button>'
  : step==='send'
   ? '<input type="hidden" name="action" value="send"><label>موبایل<input name="mobile" value="09121234567"></label><button>ارسال کد</button>'
   : '<input type="hidden" name="action" value="reset"><label>کد<input name="otp" value="123456"></label><label>رمز جدید<input type="password" name="password" value="example-password"></label><button>تغییر رمز</button>';
 return `<div id="identity-workspace" data-partial-root data-identity-route="${route}">
 <div data-ajax-region="identity-form" tabindex="-1">
 <div class="panel narrow"><h1>${route==='otp'?'دریافت کد':'بازیابی رمز'}</h1>
 <form method="post"><input type="hidden" name="csrf" value="test-csrf">${inner}</form>
 </div></div></div>`;
}
async function load(page,route){
 await page.goto(server+'/?route=home');
 await page.evaluate(q=>history.replaceState(null,'','/?route='+q),route);
 await page.setContent(`<html lang="fa" dir="rtl"><body><aside id="outside">بخش ثابت</aside>${screen(route)}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('outside')});
 await page.addScriptTag({url:server+'/assets/modules/identity/js/identity.js'});
}
test('OTP error stays in place and resets challenge; successful send explicitly navigates to registration',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=otp'));
 await page.setContent(`<html lang="fa" dir="rtl"><body><aside id="outside">بخش ثابت</aside>${screen('otp')}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('outside');window.captchaResets=0;window.turnstile={reset(){window.captchaResets++}}});
 const requests=[];let count=0;
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(u.searchParams.get('route')==='otp'){
   count++;requests.push({method:req.method(),headers:req.headers(),body:req.postData()||''});
   if(count===1)return route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({error:'موبایل نامعتبر است.'})});
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=register'})});
  }
  if(u.searchParams.get('route')==='register')
   return route.fulfill({status:200,contentType:'text/html; charset=utf-8',body:'<html lang="fa"><meta charset="utf-8"><body><h1 id="registered">ثبت‌نام</h1></body></html>'});
  return route.continue();
 });
 await page.addScriptTag({url:server+'/assets/modules/identity/js/identity.js'});
 await page.getByRole('button',{name:'ارسال کد'}).click();
 await expect(page.locator('[data-identity-status]')).toHaveText('موبایل نامعتبر است.');
 await expect(page.locator('input[name=mobile]')).toHaveValue('09121234567');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.getElementById('outside')===window.other&&window.captchaResets===1)).toBe(true);
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('POST');
 expect(requests[0].headers['x-queue-partial']).toBe('identity-workspace');
 expect(requests[0].body).toContain('test-csrf');
 await page.getByRole('button',{name:'ارسال کد'}).click();
 await page.waitForURL('**/?route=register');
 await expect(page.locator('#registered')).toHaveText('ثبت‌نام');
 expect(requests).toHaveLength(2);
});
test('recovery SMS send replaces only the code form; password reset success navigates to login',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reset'));
 await page.setContent(`<html lang="fa" dir="rtl"><body><aside id="outside">ثابت</aside>${screen('reset','send')}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('outside')});
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(u.searchParams.get('route')==='reset'){
   requests.push({method:req.method(),body:req.postData()||'',headers:req.headers()});
   if(req.method()==='POST'&&req.postData().includes('name="action"')&&req.postData().includes('reset'))
    return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=login'})});
   if(req.method()==='POST')
    return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=reset'})});
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen('reset','code'),notice:'درخواست ارسال کد ثبت شد.'})});
  }
  if(u.searchParams.get('route')==='login')
   return route.fulfill({status:200,contentType:'text/html; charset=utf-8',body:'<html><meta charset="utf-8"><body><h1 id="login-loaded">ورود</h1></body></html>'});
  return route.continue();
 });
 await page.addScriptTag({url:server+'/assets/modules/identity/js/identity.js'});
 await page.getByRole('button',{name:'ارسال کد'}).click();
 await expect(page.getByRole('button',{name:'تغییر رمز'})).toBeVisible();
 await expect(page.locator('[data-identity-status]')).toContainText('درخواست ارسال کد ثبت شد.');
 await expect(page.locator('[data-ajax-region="identity-form"]')).toBeFocused();
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[0].headers['x-queue-partial']).toBe('identity-workspace');
 expect(requests[1].headers['x-queue-partial']).toBe('identity-workspace');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.getElementById('outside')===window.other)).toBe(true);
 await page.getByRole('button',{name:'تغییر رمز'}).click();
 await page.waitForURL('**/?route=login');
 await expect(page.locator('#login-loaded')).toHaveText('ورود');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET','POST']);
});
test('unknown outcome after SMS submission disables repeat until checked, with no navigation',async({page})=>{
 await load(page,'otp');
 let count=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='otp')return route.continue();
  count++;return route.abort('failed');
 });
 await page.getByRole('button',{name:'ارسال کد'}).click();
 await expect(page.locator('[data-identity-status]')).toContainText('پیش از ارسال مجدد');
 await expect(page.getByRole('button',{name:'ارسال کد'})).toBeDisabled();
 expect(count).toBe(1);
 expect(page.url()).toContain('route=otp');
});

test('recovery rejects duplicate identity forms without reload or partial DOM mutation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reset'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="outside">بخش ثابت</aside>'+screen('reset','send')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.other=document.getElementById('outside');
  window.form=document.querySelector('[data-ajax-region="identity-form"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='reset')return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest()});
  if(req.method()==='POST')
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=reset'})});
  const malformed=screen('reset','code').replace('</div></div></div>',
   '</div><div data-ajax-region="identity-form">فرم تکراری</div></div></div>');
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:malformed})});
 });
 await page.addScriptTag({url:server+'/assets/modules/identity/js/identity.js'});
 await page.getByRole('button',{name:'ارسال کد'}).click();
 await expect(page.locator('[data-identity-status]')).toContainText('یکتا و معتبر نیست');
 await expect(page.getByRole('button',{name:'ارسال کد'})).toBeVisible();
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests.every(r=>!r.navigation)).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('outside')===window.other &&
  document.querySelector('[data-ajax-region="identity-form"]')===window.form)).toBe(true);
});

test('recovery SMS replaces only its local form and maintains scroll despite a shorter result',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reset'));
 const frame=(height,step)=>screen('reset',step).replace('data-ajax-region="identity-form" tabindex="-1"','data-ajax-region="identity-form" tabindex="-1" style="height:'+height+'px"');
 await page.setContent('<html lang="fa" dir="rtl"><body style="margin:0"><div style="height:1250px">بالا</div><aside id="outside">بخش ثابت</aside>'+frame(1000,'send')+'<div style="height:1600px">پایین</div></body></html>');
 await page.addScriptTag({url:server+'/assets/modules/identity/js/identity.js'});
 await page.evaluate(()=>{window.savedDocument=document;window.savedUnrelated=document.getElementById('outside');window.scrollTo(0,1200)});
 const before=await page.evaluate(()=>window.scrollY);
 const requests=[];
 await page.route('**/*',route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(u.searchParams.get('route')!=='reset')return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest()});
  const data=req.method()==='POST'?{redirect:'/?route=reset'}:{html:frame(200,'code'),notice:'کد ارسال شد.'};
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify(data)});
 });
 await page.getByRole('button',{name:'ارسال کد'}).click();
 await expect(page.getByRole('button',{name:'تغییر رمز'})).toBeVisible();
 const after=await page.evaluate(()=>({y:window.scrollY,doc:document===window.savedDocument,unrelated:document.getElementById('outside')===window.savedUnrelated}));
 expect(after.y).toBe(before);
 expect(after.doc&&after.unrelated).toBe(true);
 expect(requests).toEqual([{method:'POST',navigation:false},{method:'GET',navigation:false}]);
});
