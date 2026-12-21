const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
async function onOrigin(page,query){
 await page.goto(server+'/?route=home');
 await page.evaluate(query=>history.replaceState(null,'','/?'+query),query);
}
function reportScreen(from,to,label){
 return `<div id="reports-workspace" data-partial-root data-org="2">
 <div class="panel" data-ajax-region="report-filter">
  <form method="get" action="/?route=reports&org=2">
   <input type="hidden" name="route" value="reports">
   <input type="hidden" name="org" value="2">
   <input name="from" value="${from}">
   <input name="to" value="${to}">
   <button class="btn" data-focus-key="report-submit">نمایش گزارش</button>
   <a id="download-report" href="/?route=reports&org=2&format=csv">دانلود CSV</a>\n   <a id="download-sms-report" href="/?route=reports&org=2&format=sms-csv">دانلود گزارش پیامک</a>
  </form>
 </div>
 <section data-ajax-region="report-results" id="report-results">${label}</section>
 </div>`;
}
function adminScreen(from,label){
 return `<div id="admin-workspace" data-partial-root>
 <section data-ajax-region="subscription-revenue">
  <form method="get" action="/?route=admin">
   <input type="hidden" name="route" value="admin">
   <input name="sub_from" value="${from}">
   <button data-focus-key="subscriptions-filter">اعمال فیلتر</button>
   <a id="download-subs" href="/?route=admin&export=subscriptions">CSV اشتراک</a>
  </form>
  <div id="subscription-result">${label}</div>
 </section>
 <div data-ajax-region="admin-other">تنظیمات دیگر</div>
 </div>`;
}
test('report period filtering replaces only report regions, preserves page, supports back and CSV',async({page})=>{
 await onOrigin(page,'route=reports&org=2');
 await page.setContent(`<html lang="fa" dir="rtl"><body><div id="unrelated">فرم نامرتبط</div>${reportScreen('2026-12-01','2026-12-14','قدیمی')}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.otherNode=document.querySelector('#unrelated')});
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url());
  if(u.searchParams.get('route')!=='reports')return route.continue();
  requests.push({url:u.toString(),header:route.request().headers()['x-queue-partial']||''});
  if(u.searchParams.has('format')){const filename=u.searchParams.get('format')==='sms-csv'?'sms-report.csv':'report.csv';return route.fulfill({status:200,headers:{'Content-Type':'text/csv','Content-Disposition':'attachment; filename="'+filename+'"'},body:'a,b\n1,2\n'});}
  const from=u.searchParams.get('from')||'initial';
  if(from==='invalid')return route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({error:'بازه تاریخ نامعتبر است.'})});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:reportScreen(from,u.searchParams.get('to')||'',from==='initial'?'اول دوره':'گزارش جدید '+from)})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reports/js/reports.js'});
 await page.locator('input[name="from"]').fill('2026-11-01');
 await page.getByRole('button',{name:'نمایش گزارش'}).click();
 await expect(page.locator('#report-results')).toHaveText('گزارش جدید 2026-11-01');
 expect(requests[0].header).toBe('reports-workspace');
 expect(page.url()).toContain('from=2026-11-01');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.querySelector('#unrelated')===window.otherNode)).toBe(true);
 await expect(page.locator('[data-focus-key="report-submit"]')).toBeFocused();
 // Validation error must not clobber the last successful report.
 await page.locator('input[name="from"]').fill('invalid');
 await page.getByRole('button',{name:'نمایش گزارش'}).click();
 await expect(page.locator('#report-results')).toHaveText('گزارش جدید 2026-11-01');
 await expect(page.locator('[role=status]')).toContainText('بازه تاریخ نامعتبر است.');
 const download=page.waitForEvent('download');
 await page.locator('#download-report').click();
 expect((await download).suggestedFilename()).toBe('report.csv');
 expect(requests.at(-1).header).toBe('','CSV bypasses AJAX');
 const smsDownload=page.waitForEvent('download');
 await page.locator('#download-sms-report').click();
 expect((await smsDownload).suggestedFilename()).toBe('sms-report.csv');
 expect(requests.at(-1).url).toContain('format=sms-csv');
 expect(requests.at(-1).header).toBe('','SMS CSV is an explicit download, not a partial request');
 await page.goBack({waitUntil:'domcontentloaded'}).catch(()=>{});
 // Browser back may be handled by the history API without document navigation.
 await expect(page.locator('#report-results')).toHaveText('اول دوره');
 expect(await page.evaluate(()=>document===window.originalDocument)).toBe(true);
});
test('subscription revenue report filters update one admin panel without resetting other controls',async({page})=>{
 await onOrigin(page,'route=admin');
 await page.setContent(`<html lang="fa" dir="rtl"><body><aside id="outside-admin">پروفایل ثابت</aside>${adminScreen('','قدیمی')}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.outsideNode=document.querySelector('#outside-admin');window.adminOtherNode=document.querySelector('[data-ajax-region="admin-other"]')});
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url());
  if(u.searchParams.get('route')!=='admin')return route.continue();
  requests.push({header:route.request().headers()['x-queue-partial']||'',url:u.toString()});
  if(u.searchParams.has('export'))return route.fulfill({status:200,headers:{'Content-Type':'text/csv','Content-Disposition':'attachment; filename="subscriptions.csv"'},body:'a,b\n1,2\n'});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:adminScreen(u.searchParams.get('sub_from')||'', 'اشتراک جدید')})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/admin/js/admin.js'});
 await page.locator('input[name="sub_from"]').fill('2026-01-01');
 await page.getByRole('button',{name:'اعمال فیلتر'}).click();
 await expect(page.locator('#subscription-result')).toHaveText('اشتراک جدید');
 expect(requests[0].header).toBe('admin-workspace');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.querySelector('#outside-admin')===window.outsideNode&&document.querySelector('[data-ajax-region="admin-other"]')===window.adminOtherNode)).toBe(true);
 await expect(page.locator('[data-focus-key="subscriptions-filter"]')).toBeFocused();
 const d=page.waitForEvent('download');
 await page.locator('#download-subs').click();
 expect((await d).suggestedFilename()).toBe('subscriptions.csv');
 expect(requests.at(-1).header).toBe('','subscription CSV bypasses AJAX');
});
