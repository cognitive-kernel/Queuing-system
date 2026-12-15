const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function screen(label,includeResults=true){
 return '<div id="reports-workspace" data-org="2">'+
 '<section data-ajax-region="report-filter"><form method="get" action="/?route=reports&org=2">'+
 '<input type="hidden" name="route" value="reports"><input type="hidden" name="org" value="2">'+
 '<button type="submit">نمایش گزارش</button></form></section>'+
 (includeResults?'<section data-ajax-region="report-results">'+label+'</section>':'')+'</div>';
}
test('incomplete partial response leaves every existing panel intact and never reloads',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reports&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="unrelated">ثابت</aside>'+screen('نتیجه اولیه')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFilter=document.querySelector('[data-ajax-region="report-filter"]');
  window.initialResult=document.querySelector('[data-ajax-region="report-results"]');
  window.initialUnrelated=document.getElementById('unrelated');
 });
 let requests=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='reports')return route.continue();
  requests++;
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen('نتیجه جدید',false)})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reports/js/reports.js'});
 await page.getByRole('button',{name:'نمایش گزارش'}).click();
 await expect(page.locator('[role="status"]')).toContainText('report-results');
 await expect(page.locator('[data-ajax-region="report-results"]')).toHaveText('نتیجه اولیه');
 expect(requests).toBe(1);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="report-filter"]')===window.initialFilter &&
  document.querySelector('[data-ajax-region="report-results"]')===window.initialResult &&
  document.getElementById('unrelated')===window.initialUnrelated)).toBe(true);
});

test('duplicate requested fragments reject the whole response without replacing any live region',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reports&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="unrelated">ثابت</aside>'+screen('نتیجه اولیه')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFilter=document.querySelector('[data-ajax-region="report-filter"]');
  window.initialResult=document.querySelector('[data-ajax-region="report-results"]');
  window.initialUnrelated=document.getElementById('unrelated');
 });
 let requests=0;
 const malformed=screen('نتیجه جدید').replace(
  '</div>',
  '<section data-ajax-region="report-results">نتیجه تکراری</section></div>'
 );
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='reports')return route.continue();
  requests++;
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:malformed})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reports/js/reports.js'});
 await page.getByRole('button',{name:'نمایش گزارش'}).click();
 await expect(page.locator('[role="status"]')).toContainText('report-results');
 await expect(page.locator('[data-ajax-region="report-results"]')).toHaveText('نتیجه اولیه');
 expect(requests).toBe(1);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="report-filter"]')===window.initialFilter &&
  document.querySelector('[data-ajax-region="report-results"]')===window.initialResult &&
  document.getElementById('unrelated')===window.initialUnrelated)).toBe(true);
});

test('duplicate root workspaces are rejected atomically without replacing the live report',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reports&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="unrelated">ثابت</aside>'+screen('نتیجه اولیه')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFilter=document.querySelector('[data-ajax-region="report-filter"]');
  window.initialResult=document.querySelector('[data-ajax-region="report-results"]');
  window.initialUnrelated=document.getElementById('unrelated');
 });
 let requests=0;
 const malformed=screen('نتیجه جدید')+screen('نتیجه ریشه تکراری');
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='reports')return route.continue();
  requests++;
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:malformed})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reports/js/reports.js'});
 await page.getByRole('button',{name:'نمایش گزارش'}).click();
 await expect(page.locator('[role="status"]')).toContainText('ریشه بخش مورد نظر باید یکتا باشد');
 expect(requests).toBe(1);
 await expect(page.locator('[data-ajax-region="report-results"]')).toHaveText('نتیجه اولیه');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="report-filter"]')===window.initialFilter &&
  document.querySelector('[data-ajax-region="report-results"]')===window.initialResult &&
  document.getElementById('unrelated')===window.initialUnrelated)).toBe(true);
});

test('cross-organization partial response cannot replace report regions or navigate',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reports&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="unrelated">ثابت</aside>'+screen('نتیجه اولیه')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFilter=document.querySelector('[data-ajax-region="report-filter"]');
  window.initialResult=document.querySelector('[data-ajax-region="report-results"]');
  window.initialUnrelated=document.getElementById('unrelated');
 });
 let requests=0;
 const malformed=screen('نتیجه اشتباه').replace('id="reports-workspace" data-org="2"','id="reports-workspace" data-org="3"');
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='reports')return route.continue();
  requests++;
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:malformed})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reports/js/reports.js'});
 await page.getByRole('button',{name:'نمایش گزارش'}).click();
 await expect(page.locator('[role="status"]')).toContainText('مجموعه دیگری');
 expect(requests).toBe(1);
 await expect(page.locator('[data-ajax-region="report-results"]')).toHaveText('نتیجه اولیه');
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="report-filter"]')===window.initialFilter &&
  document.querySelector('[data-ajax-region="report-results"]')===window.initialResult &&
  document.getElementById('unrelated')===window.initialUnrelated)).toBe(true);
});
