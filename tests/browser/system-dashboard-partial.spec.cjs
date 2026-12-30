const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function systemDashboard(metrics){
 return `<div class="system-dashboard" id="system-dashboard-workspace">
  <aside id="system-sidebar"><a href="/?route=admin">مدیریت سامانه</a></aside>
  <section class="dashboard-content">
   <h1>داشبورد مدیرکل</h1>
   <div class="system-dashboard-toolbar">
    <button type="button" data-system-metrics-refresh>به‌روزرسانی آمار</button>
    <span data-system-metrics-status role="status" aria-live="polite"></span>
   </div>
   <div class="dashboard-metrics" data-ajax-region="system-dashboard-metrics" tabindex="-1">${metrics}</div>
   <aside id="system-unrelated">پنل نامرتبط ثابت</aside>
  </section>
 </div>`;
}
test('superadmin metrics refresh replaces only metrics without full document navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=dashboard'));
 await page.setContent('<!doctype html><html lang="fa" dir="rtl"><body>'+systemDashboard('<strong id="metric">7</strong>')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.sidebar=document.querySelector('#system-sidebar');
  window.unrelated=document.querySelector('#system-unrelated');
  window.oldMetrics=document.querySelector('[data-ajax-region="system-dashboard-metrics"]');
  window.refreshButton=document.querySelector('[data-system-metrics-refresh]');
 });
 const requests=[];let failure=false;
 await page.route('**/*',async route=>{
  const req=route.request(),url=new URL(req.url());
  if(url.searchParams.get('route')!=='dashboard')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),navigation:req.isNavigationRequest()});
  if(failure)return route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({error:'آمار در دسترس نیست.'})});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:systemDashboard('<strong id="metric">12</strong>')})});
 });
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 await page.getByRole('button',{name:'به‌روزرسانی آمار'}).click();
 await expect(page.locator('#metric')).toHaveText('12');
 await expect(page.locator('[data-system-metrics-status]')).toHaveText('آمار سامانه به‌روزرسانی شد.');
 await expect(page.locator('[data-ajax-region="system-dashboard-metrics"]')).toBeFocused();
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('GET');
 expect(requests[0].headers['x-queue-partial']).toBe('dashboard-workspace');
 expect(requests[0].navigation).toBe(false);
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.querySelector('#system-sidebar')===window.sidebar&&
  document.querySelector('#system-unrelated')===window.unrelated&&
  document.querySelector('[data-system-metrics-refresh]')===window.refreshButton&&
  document.querySelector('[data-ajax-region="system-dashboard-metrics"]')!==window.oldMetrics)).toBe(true);
 failure=true;
 await page.getByRole('button',{name:'به‌روزرسانی آمار'}).click();
 await expect(page.locator('[data-system-metrics-status]')).toHaveText('آمار در دسترس نیست.');
 await expect(page.locator('#metric')).toHaveText('12');
 expect(requests).toHaveLength(2);
 expect(await page.evaluate(()=>document===window.initialDocument)).toBe(true);
});
test('incomplete or duplicated metrics fragments leave the live dashboard untouched',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=dashboard'));
 await page.setContent('<!doctype html><html lang="fa" dir="rtl"><body>'+systemDashboard('<strong id="metric">7</strong>')+'</body></html>');
 await page.evaluate(()=>{window.initialDocument=document;window.oldMetrics=document.querySelector('[data-ajax-region="system-dashboard-metrics"]')});
 await page.route('**/*',async route=>{
  const url=new URL(route.request().url());
  if(url.searchParams.get('route')!=='dashboard')return route.continue();
  const malformed=systemDashboard('<strong>12</strong>').replace('</div>\n   <aside id="system-unrelated">','<div data-ajax-region="system-dashboard-metrics">duplicate</div></div>\n   <aside id="system-unrelated">');
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:malformed})});
 });
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 await page.getByRole('button',{name:'به‌روزرسانی آمار'}).click();
 await expect(page.locator('[data-system-metrics-status]')).toContainText('ناقص یا تکراری');
 await expect(page.locator('#metric')).toHaveText('7');
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.querySelector('[data-ajax-region="system-dashboard-metrics"]')===window.oldMetrics)).toBe(true);
});

test('superadmin metrics refresh automatically every minute without stealing focus or reloading the document',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=dashboard'));
 await page.setContent('<!doctype html><html lang="fa" dir="rtl"><body>'+systemDashboard('<strong id="metric">7</strong>')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.sidebar=document.querySelector('#system-sidebar');
  window.unrelated=document.querySelector('#system-unrelated');
  window.refreshButton=document.querySelector('[data-system-metrics-refresh]');
  window.metricTimers=[];
  window.setInterval=(callback,delay)=>{
   window.metricTimers.push({callback,delay});
   return window.metricTimers.length;
  };
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),url=new URL(req.url());
  if(url.searchParams.get('route')!=='dashboard')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),navigation:req.isNavigationRequest()});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:systemDashboard('<strong id="metric">24</strong>')
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 expect(await page.evaluate(()=>window.metricTimers.map(timer=>timer.delay))).toEqual([60000]);
 await page.evaluate(()=>window.metricTimers[0].callback());
 await expect(page.locator('#metric')).toHaveText('24');
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('GET');
 expect(requests[0].headers['x-queue-partial']).toBe('dashboard-workspace');
 expect(requests[0].navigation).toBe(false);
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.querySelector('#system-sidebar')===window.sidebar&&
  document.querySelector('#system-unrelated')===window.unrelated&&
  document.querySelector('[data-system-metrics-refresh]')===window.refreshButton&&
  !document.querySelector('[data-ajax-region="system-dashboard-metrics"]').contains(document.activeElement))).toBe(true);
});
