const {test,expect}=require('@playwright/test');

test('admin subscription period renders two blank Persian pickers, accepts past dates and clears them', async ({page})=>{
 const errors=[];
 page.on('pageerror',error=>errors.push(error.message));
 // The admin route requires authentication. Exercise the exact shared
 // calendar controls in isolation, independent of superadmin credentials.
 await page.setContent(`<html lang="fa" dir="rtl"><body>
  <form method="get" id="admin-period">
   <input type="hidden" name="route" value="admin">
   <div class="calendar-field">
    <input type="hidden" class="iso-date" name="sub_from" value="">
    <button type="button" class="date-trigger" data-calendar data-allow-past data-clearable data-placeholder="انتخاب شروع">انتخاب شروع</button>
   </div>
   <div class="calendar-field">
    <input type="hidden" class="iso-date" name="sub_to" value="">
    <button type="button" class="date-trigger" data-calendar data-allow-past data-clearable data-placeholder="انتخاب پایان">انتخاب پایان</button>
   </div>
   <button type="submit">اعمال فیلتر</button>
  </form>
 </body></html>`);
 await page.addScriptTag({path:'public/assets/shared/js/jalali.js'});
 await page.addScriptTag({path:'public/assets/shared/js/datepicker.js'});
 const from=page.locator('.calendar-field').first();
 const to=page.locator('.calendar-field').nth(1);
 await expect(from.locator('[data-calendar]')).toContainText('انتخاب شروع');
 await expect(to.locator('[data-calendar]')).toContainText('انتخاب پایان');
 await from.locator('[data-calendar]').click();
 await expect(from.locator('.calendar-popup')).toBeVisible();
 await from.locator('[aria-label="سال"]').selectOption('1403');
 await from.locator('[aria-label="ماه"]').selectOption('10');
 await from.locator('.calendar-grid').getByRole('button',{name:'۱۲',exact:true}).click();
 await expect(from.locator('input[name="sub_from"]')).toHaveValue('2025-01-01');
 await expect(from.locator('[data-calendar]')).toContainText('۱۴۰۳/۱۰/۱۲');
 await to.locator('[data-calendar]').click();
 await to.locator('[aria-label="سال"]').selectOption('1403');
 await to.locator('[aria-label="ماه"]').selectOption('10');
 await to.locator('.calendar-grid').getByRole('button',{name:'۲۰',exact:true}).click();
 await expect(to.locator('input[name="sub_to"]')).toHaveValue('2025-01-09');
 const values=await page.locator('#admin-period').evaluate(form=>Object.fromEntries(new FormData(form)));
 expect(values).toMatchObject({route:'admin',sub_from:'2025-01-01',sub_to:'2025-01-09'});
 await to.locator('[data-calendar]').click();
 await to.locator('.calendar-clear').click();
 await expect(to.locator('input[name="sub_to"]')).toHaveValue('');
 await expect(to.locator('[data-calendar]')).toContainText('انتخاب پایان');
 expect(errors).toEqual([]);
});

test('one empty picker must not disable later initialized pickers',async({page})=>{
 await page.setContent(`<div class="calendar-field"><input class="iso-date" value=""><button data-calendar>انتخاب تاریخ</button></div>
 <div class="calendar-field"><input class="iso-date" value="2026-09-23"><button data-calendar>انتخاب تاریخ</button></div>`);
 await page.addScriptTag({path:'public/assets/shared/js/jalali.js'});
 await page.addScriptTag({path:'public/assets/shared/js/datepicker.js'});
 await expect(page.locator('[data-calendar]').nth(1)).toContainText('۱۴۰۵/۰۷/۰۱');
 await page.locator('[data-calendar]').nth(1).click();
 await expect(page.locator('.calendar-popup')).toBeVisible();
});


test('admin subscription date filter updates only its region without full document navigation',async({page})=>{
 const server='http://127.0.0.1:8080';
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=admin'));
 const revenue=(from='',to='',label='داده قبلی')=>`<section data-ajax-region="subscription-revenue" tabindex="-1">
  <form method="get" action="/?route=admin">
   <input type="hidden" name="route" value="admin">
   <div class="calendar-field"><input type="hidden" class="iso-date" name="sub_from" value="${from}">
    <button type="button" data-calendar data-allow-past data-clearable data-placeholder="انتخاب شروع">انتخاب شروع</button></div>
   <div class="calendar-field"><input type="hidden" class="iso-date" name="sub_to" value="${to}">
    <button type="button" data-calendar data-allow-past data-clearable data-placeholder="انتخاب پایان">انتخاب پایان</button></div>
   <button data-focus-key="subscriptions-filter">اعمال فیلتر</button>
  </form><p id="revenue-result">${label}</p>
 </section>`;
 await page.setContent(`<!doctype html><html lang="fa" dir="rtl"><body>
  <aside id="outside">بخش نامرتبط ثابت</aside>
  <div id="admin-workspace" data-partial-root>
   <section data-ajax-region="admin-onboarding" tabindex="-1"><p id="onboarding">فرم ایجاد سازمان ثابت</p></section>
   ${revenue()}
  </div></body></html>`);
 await page.evaluate(()=>{
  window.originalDocument=document;
  window.outside=document.getElementById('outside');
  window.onboarding=document.querySelector('[data-ajax-region="admin-onboarding"]');
  window.oldRevenue=document.querySelector('[data-ajax-region="subscription-revenue"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='admin')return route.continue();
  requests.push({method:request.method(),url:url.toString(),headers:request.headers(),navigation:request.isNavigationRequest()});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:`<div id="admin-workspace" data-partial-root>
    <section data-ajax-region="admin-onboarding" tabindex="-1"><p id="onboarding">فرم ایجاد سازمان ثابت</p></section>
    ${revenue(url.searchParams.get('sub_from')||'',url.searchParams.get('sub_to')||'','فیلتر اعمال شد')}
   </div>`,notice:'فیلتر درآمد به‌روز شد.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({path:'public/assets/shared/js/jalali.js'});
 await page.addScriptTag({path:'public/assets/shared/js/datepicker.js'});
 await page.addScriptTag({url:server+'/assets/modules/admin/js/admin.js'});
 const from=page.locator('.calendar-field').first(),to=page.locator('.calendar-field').nth(1);
 for(const [field,day,expected] of [[from,'۱۲','2025-01-01'],[to,'۲۰','2025-01-09']]){
  await field.locator('[data-calendar]').click();
  await field.locator('[aria-label="سال"]').selectOption('1403');
  await field.locator('[aria-label="ماه"]').selectOption('10');
  await field.locator('.calendar-grid').getByRole('button',{name:day,exact:true}).click();
  await expect(field.locator('.iso-date')).toHaveValue(expected);
 }
 await page.getByRole('button',{name:'اعمال فیلتر'}).click();
 await expect(page.locator('#revenue-result')).toHaveText('فیلتر اعمال شد');
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('GET');
 expect(requests[0].navigation).toBe(false);
 expect(requests[0].headers['x-queue-partial']).toBe('admin-workspace');
 expect(new URL(requests[0].url).searchParams).toMatchObject;
 const requestedUrl=new URL(requests[0].url);
 expect(requestedUrl.searchParams.get('sub_from')).toBe('2025-01-01');
 expect(requestedUrl.searchParams.get('sub_to')).toBe('2025-01-09');
 expect(await page.evaluate(()=>document===window.originalDocument&&
  document.getElementById('outside')===window.outside&&
  document.querySelector('[data-ajax-region="admin-onboarding"]')===window.onboarding&&
  document.querySelector('[data-ajax-region="subscription-revenue"]')!==window.oldRevenue)).toBe(true);
 expect(page.url()).toContain('sub_from=2025-01-01');
 expect(page.url()).toContain('sub_to=2025-01-09');
 await expect(page.locator('[data-ajax-region="subscription-revenue"]')).toBeFocused();
});
