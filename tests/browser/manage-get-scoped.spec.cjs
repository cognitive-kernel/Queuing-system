const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
const screen=label=>`<div id="manage-workspace" data-partial-root data-org="2">
 <div data-ajax-region="organization-identity" tabindex="-1"><p id="identity">سازمان ثابت</p></div>
 <div data-ajax-region="profile-form" tabindex="-1">
   <a href="/?route=manage&org=2&pane=link">بازخوانی پروفایل</a>
   <form method="get" action="/?route=manage&org=2">
     <label>نوع نمایش <input name="pane" value="filter"></label>
     <button type="submit">فیلتر پروفایل</button>
   </form>
   <p id="profile-result">${label}</p>
 </div>
 <div data-ajax-region="schedule-tables" tabindex="-1"><p id="schedule">تقویم بدون تغییر</p></div>
 </div>`;

test('manager same-route GET link and filter update only their own AJAX region',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent(`<html lang="fa" dir="rtl"><body><p id="outside">خارج از فضای مدیریت</p>${screen('مقدار قدیم')}</body></html>`);
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialOutside=document.getElementById('outside');
  window.initialIdentity=document.querySelector('[data-ajax-region="organization-identity"]');
  window.initialSchedule=document.querySelector('[data-ajax-region="schedule-tables"]');
 });
 const queries=[];
 await page.route('**/*',async route=>{
  const url=new URL(route.request().url());
  if(url.searchParams.get('route')!=='manage')return route.continue();
  queries.push({method:route.request().method(),headers:route.request().headers(),pane:url.searchParams.get('pane')});
  return route.fulfill({
   status:200,contentType:'application/json',
   body:JSON.stringify({html:screen(url.searchParams.get('pane')==='filter'?'مقدار فیلتر':'مقدار پیوند'),notice:'بخش پروفایل تازه شد.'})
  });
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage/js/manage.js'});
 await page.getByRole('link',{name:'بازخوانی پروفایل'}).click();
 await expect(page.locator('#profile-result')).toHaveText('مقدار پیوند');
 expect(queries[0]).toMatchObject({method:'GET',pane:'link'});
 expect(queries[0].headers['x-queue-partial']).toBe('manage-workspace');
 expect(await page.evaluate(()=>document===window.initialDocument &&
    document.getElementById('outside')===window.initialOutside &&
    document.querySelector('[data-ajax-region="organization-identity"]')===window.initialIdentity &&
    document.querySelector('[data-ajax-region="schedule-tables"]')===window.initialSchedule)).toBe(true);
 await page.getByRole('button',{name:'فیلتر پروفایل'}).click();
 await expect(page.locator('#profile-result')).toHaveText('مقدار فیلتر');
 expect(queries[1]).toMatchObject({method:'GET',pane:'filter'});
 expect(await page.evaluate(()=>document===window.initialDocument &&
    document.getElementById('outside')===window.initialOutside &&
    document.querySelector('[data-ajax-region="organization-identity"]')===window.initialIdentity &&
    document.querySelector('[data-ajax-region="schedule-tables"]')===window.initialSchedule)).toBe(true);
 await expect(page.locator('[data-ajax-region="profile-form"]')).toBeFocused();
});

test('manager cross-tenant GET form action cannot navigate the document',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent('<html lang="fa"><body><p id="outside">ثابت</p>'+
  '<div id="manage-workspace" data-org="2"><div data-ajax-region="profile-form">'+
  '<form method="get" action="/?route=manage&org=3"><button type="submit">فیلتر واحد دیگر</button></form>'+
  '</div><div data-ajax-region="schedule-tables">تقویم ثابت</div></div></body></html>');
 await page.evaluate(()=>{window.initialDocument=document;window.initialCalendar=document.querySelector('[data-ajax-region="schedule-tables"]');});
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage/js/manage.js'});
 let requests=0;
 await page.route('**/*',route=>{requests++;return route.fulfill({status:500,body:'unexpected navigation'});});
 await page.getByRole('button',{name:'فیلتر واحد دیگر'}).click();
 await expect(page.locator('[role="status"]')).toContainText('مجموعه فعلی مجاز نیست');
 expect(requests).toBe(0);
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.querySelector('[data-ajax-region="schedule-tables"]')===window.initialCalendar)).toBe(true);
});

test('manager tampered GET form fields cannot change tenant or reload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent('<html><body><p id="outside">ثابت</p><div id="manage-workspace" data-org="2">'+
 '<section data-ajax-region="profile-form"><form method="get" action="/?route=manage&org=2">'+
 '<input type="hidden" name="org" value="3"><button type="submit">فیلتر اشتباه</button>'+
 '</form></section><section data-ajax-region="schedule-tables">تقویم ثابت</section></div></body></html>');
 await page.evaluate(()=>window.initialDocument=document);
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage/js/manage.js'});
 let requests=0;
 await page.route('**/*',route=>{requests++;return route.fulfill({status:500,body:'unexpected'});});
 await page.getByRole('button',{name:'فیلتر اشتباه'}).click();
 await expect(page.locator('[role="status"]')).toContainText('فیلتر به مجموعه یا مسیر دیگری مجاز نیست');
 expect(requests).toBe(0);
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.initialDocument)).toBe(true);
});
