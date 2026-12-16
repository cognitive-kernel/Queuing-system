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


test('unknown manager POST stays on the same document without even sending a mutation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent('<html lang="fa"><body><aside id="unrelated">ثابت</aside>'+
  '<div id="manage-workspace" data-org="2"><section data-ajax-region="profile-form">'+
  '<form method="post" action="/?route=manage&org=2">'+
  '<input name="action" value="unknown_mutation"><button type="submit">ثبت نامعتبر</button>'+
  '</form></section></div></body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialPanel=document.querySelector('[data-ajax-region="profile-form"]');
  window.initialUnrelated=document.getElementById('unrelated');
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.evaluate(()=>window.queuePartialActions({
  root:'manage-workspace',route:'manage',
  regions:['profile-form'],actionRegions:{profile:['profile-form']}
 }));
 let mutations=0;
 await page.route('**/*',route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='manage')return route.continue();
  mutations++;
  return route.fulfill({status:500,body:'unexpected navigation'});
 });
 await page.getByRole('button',{name:'ثبت نامعتبر'}).click();
 await expect(page.locator('[role="status"]')).toContainText('عملیات برای به‌روزرسانی جزئی مجاز نیست');
 expect(mutations).toBe(0);
 expect(page.url()).toContain('route=manage&org=2');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="profile-form"]')===window.initialPanel &&
  document.getElementById('unrelated')===window.initialUnrelated)).toBe(true);
});

test('export form uses native GET download, not JSON fragment navigation or page reload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reports&org=2'));
 await page.setContent('<html lang="fa"><body><aside id="unrelated">ثابت</aside>'+
  '<div id="reports-workspace" data-org="2">'+
  '<section data-ajax-region="report-filter"><form method="get" action="/?route=reports&org=2">'+
  '<input type="hidden" name="route" value="reports"><input type="hidden" name="org" value="2">'+
  '<button type="submit" name="format" value="csv">دریافت CSV</button>'+
  '</form></section><section data-ajax-region="report-results">گزارش اولیه</section></div>'+
  '</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialResult=document.querySelector('[data-ajax-region="report-results"]');
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.evaluate(()=>window.queuePartialActions({
  root:'reports-workspace',route:'reports',
  regions:['report-filter','report-results'],blockedQueryKeys:['format']
 }));
 let requestHeaders=null;
 await page.route('**/*',route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='reports')return route.continue();
  requestHeaders=route.request().headers();
  return route.fulfill({status:200,headers:{
   'Content-Type':'text/csv; charset=utf-8',
   'Content-Disposition':'attachment; filename="report.csv"'
  },body:'id,amount\\n1,200\\n'});
 });
 const [download]=await Promise.all([
  page.waitForEvent('download'),
  page.getByRole('button',{name:'دریافت CSV'}).click()
 ]);
 expect(download.suggestedFilename()).toBe('report.csv');
 expect(requestHeaders).not.toBeNull();
 expect(requestHeaders['x-queue-partial']).toBeUndefined();
 expect(page.url()).toContain('route=reports&org=2');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="report-results"]')===window.initialResult)).toBe(true);
});


test('HTTP 302 from partial endpoint cannot follow another route or mutate the current document',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reports&org=2'));
 await page.setContent('<html lang="fa"><body><aside id="unrelated">ثابت</aside>'+screen('نتیجه اولیه')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialPanel=document.querySelector('[data-ajax-region="report-results"]');
  window.initialUnrelated=document.getElementById('unrelated');
 });
 let redirects=0,followed=0;
 await page.route('**/*',async route=>{
  const target=new URL(route.request().url());
  if(target.searchParams.get('route')==='reports'){
   redirects++;
   return route.fulfill({status:302,headers:{location:'/?route=home'}});
  }
  if(target.searchParams.get('route')==='home'){
   followed++;
   return route.fulfill({status:200,contentType:'application/json',
    body:JSON.stringify({html:screen('نتیجه جعلی')})});
  }
  return route.continue();
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reports/js/reports.js'});
 await page.getByRole('button',{name:'نمایش گزارش'}).click();
 await expect(page.locator('[role="status"]')).toHaveClass(/error/);
 expect(redirects).toBe(1);
 expect(followed).toBe(0);
 await expect(page.locator('[data-ajax-region="report-results"]')).toHaveText('نتیجه اولیه');
 expect(page.url()).toContain('route=reports&org=2');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="report-results"]')===window.initialPanel &&
  document.getElementById('unrelated')===window.initialUnrelated)).toBe(true);
});

test('second GET form submit during an in-flight partial request cannot trigger native page navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reports&org=2'));
 await page.setContent('<html><body><aside id="outside">unchanged</aside>'+
 '<div id="reports-workspace" data-org="2"><section data-ajax-region="report-filter">'+
 '<form method="get" action="/?route=reports&org=2"><input name="term" value="first"><button id="submit" type="submit">Apply</button></form>'+
 '</section><section data-ajax-region="report-results">old</section></div></body></html>');
 await page.evaluate(()=>{window.initialDocument=document;window.initialOutside=document.getElementById('outside');});
 let requests=0, release;
 const latch=new Promise(resolve=>{release=resolve;});
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='reports')return route.continue();
  requests++;
  await latch;
  return route.fulfill({status:200,contentType:'application/json',
   body:JSON.stringify({html:'<div id="reports-workspace" data-org="2"><section data-ajax-region="report-filter">'+
   '<form method="get" action="/?route=reports&org=2"><button type="submit">Apply</button></form>'+
   '</section><section data-ajax-region="report-results">new</section></div>'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reports/js/reports.js'});
 await page.locator('#submit').click();
 await expect(page.locator('[role=status]')).toContainText('در حال ثبت');
 // dispatchEvent simulates a second submission from a keyboard or a script
 // while the first asynchronous update is pending, independent of disabled buttons.
 await page.locator('form').evaluate(form=>form.dispatchEvent(new Event('submit',{bubbles:true,cancelable:true})));
 expect(requests).toBe(1);
 expect(await page.evaluate(()=>document===window.initialDocument)).toBe(true);
 release();
 await expect(page.locator('[data-ajax-region="report-results"]')).toHaveText('new');
 expect(await page.evaluate(()=>document===window.initialDocument&&
 document.getElementById('outside')===window.initialOutside)).toBe(true);
});


test('explicit same-route link uses native navigation instead of partial JSON',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent('<html><body><div id="manage-workspace" data-org="2">'+
 '<section data-ajax-region="profile-form"><a data-full-navigation="true" '+
 'href="/?route=manage&org=2&pane=native">باز کردن صفحه مستقل</a></section></div></body></html>');
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.evaluate(()=>window.queuePartialActions({root:'manage-workspace',route:'manage',regions:['profile-form']}));
 let partial=0,native=0;
 await page.route('**/*',route=>{
  if(new URL(route.request().url()).searchParams.get('pane')!=='native')return route.continue();
  if(route.request().headers()['x-queue-partial'])partial++;else native++;
  return route.fulfill({status:200,contentType:'text/html',body:'<html><head><meta charset="utf-8"></head><body><h1>ناوبری عمدی</h1></body></html>'});
 });
 await page.getByRole('link',{name:'باز کردن صفحه مستقل'}).click();
 await expect(page.getByRole('heading',{name:'ناوبری عمدی'})).toBeVisible();
 expect(partial).toBe(0);
 expect(native).toBe(1);
 expect(page.url()).toContain('pane=native');
});

test('explicit same-route GET form uses native navigation instead of partial JSON',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent('<html><body><div id="manage-workspace" data-org="2">'+
 '<section data-ajax-region="profile-form"><form method="get" data-full-navigation="true" '+
 'action="/?route=manage&org=2"><input type="hidden" name="pane" value="native-form">'+
 '<button type="submit">باز کردن فرم مستقل</button></form></section></div></body></html>');
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.evaluate(()=>window.queuePartialActions({root:'manage-workspace',route:'manage',regions:['profile-form']}));
 let partial=0,native=0;
 await page.route('**/*',route=>{
  if(new URL(route.request().url()).searchParams.get('pane')!=='native-form')return route.continue();
  if(route.request().headers()['x-queue-partial'])partial++;else native++;
  return route.fulfill({status:200,contentType:'text/html',body:'<html><head><meta charset="utf-8"></head><body><h1>فرم مستقل</h1></body></html>'});
 });
 await page.getByRole('button',{name:'باز کردن فرم مستقل'}).click();
 await expect(page.getByRole('heading',{name:'فرم مستقل'})).toBeVisible();
 expect(partial).toBe(0);
 expect(native).toBe(1);
 expect(page.url()).toContain('pane=native-form');
});

test('scoped AJAX update preserves scroll position and unrelated DOM',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reports&org=2'));
 const markup='<html lang="fa" dir="rtl"><body style="margin:0">'+
  '<div style="height:1400px" id="above">بالا</div><aside id="unrelated">ثابت</aside>'+
  '<div id="reports-workspace" data-org="2">'+
  '<section data-ajax-region="report-filter"><form method="get" action="/?route=reports&org=2">'+
  '<button type="submit">به‌روزرسانی</button></form></section>'+
  '<section data-ajax-region="report-results" style="height:1000px">قبل</section></div>'+
  '<div style="height:1400px">پایین</div></body></html>';
 await page.setContent(markup);
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.evaluate(()=>{
  window.queuePartialActions({root:'reports-workspace',route:'reports',regions:['report-filter','report-results']});
  window.scrollTo(0,1250);
  window.initialDocument=document;
  window.initialUnrelated=document.getElementById('unrelated');
 });
 const before=await page.evaluate(()=>window.scrollY);
 await page.route('**/*',route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='reports')return route.continue();
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:'<div id="reports-workspace" data-org="2">'+
    '<section data-ajax-region="report-filter"><form method="get" action="/?route=reports&org=2">'+
    '<button type="submit">به‌روزرسانی</button></form></section>'+
    '<section data-ajax-region="report-results" style="height:200px">بعد</section></div>'
  })});
 });
 await page.getByRole('button',{name:'به‌روزرسانی'}).click();
 await expect(page.locator('[data-ajax-region="report-results"]')).toHaveText('بعد');
 const after=await page.evaluate(()=>({
  y:window.scrollY,documentSame:document===window.initialDocument,
  unrelatedSame:document.getElementById('unrelated')===window.initialUnrelated
 }));
 expect(after.documentSame).toBe(true);
 expect(after.unrelatedSame).toBe(true);
 expect(after.y).toBe(before);
});

test('scoped management POST rejects forged hidden organization before sending any network request',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage&org=2'));
 await page.setContent('<html><body><aside id="outside">ثابت</aside>'+ 
  '<div id="manage-workspace" data-org="2"><section data-ajax-region="profile-form">'+
  '<form method="post" action="/?route=manage&org=2">'+
  '<input name="action" value="profile"><input name="org" value="3">'+
  '<button type="submit">ثبت داده دستکاری‌شده</button></form></section></div></body></html>');
 await page.evaluate(()=>{window.savedDocument=document;window.savedOther=document.getElementById('outside');});
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.evaluate(()=>window.queuePartialActions({root:'manage-workspace',route:'manage',regions:['profile-form'],actionRegions:{profile:['profile-form']}}));
 let requests=0;
 await page.route('**/*',route=>{requests++;return route.fulfill({status:500,body:'unexpected network mutation'});});
 await page.getByRole('button',{name:'ثبت داده دستکاری‌شده'}).click();
 await expect(page.locator('[role=status]')).toContainText('پارامتر مسیر یا مجموعه');
 expect(requests).toBe(0);
 expect(await page.evaluate(()=>document===window.savedDocument&&document.getElementById('outside')===window.savedOther)).toBe(true);
 expect(page.url()).toContain('org=2');
});
