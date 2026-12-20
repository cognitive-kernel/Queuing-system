const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
async function onOrigin(page,query){
 await page.goto(server+'/?route=home');
 await page.evaluate(q=>history.replaceState(null,'','/?'+q),query);
}
function dashboardScreen(booking,payment){
 return `<div id="dashboard-workspace" data-partial-root>
 <div data-ajax-region="customer-bookings" tabindex="-1">
 <p id="booking-status">${booking}</p>
 <form method="post" action="/?route=cancel">
 <input type="hidden" name="csrf" value="valid-token">
 <input type="hidden" name="booking_id" value="14">
 <button>لغو نوبت</button></form></div>
 <div data-ajax-region="customer-payments" tabindex="-1">
 <p id="payment-status">${payment}</p></div></div>`;
}
function bookScreen(date,slots){
 return `<div id="book-workspace" data-partial-root data-org="2">
 <div data-ajax-region="booking-date" tabindex="-1">
 <form method="get" action="/?route=book&org=2">
 <input type="hidden" name="route" value="book">
 <input type="hidden" name="org" value="2">
 <input aria-label="تاریخ" name="date" value="${date}">
 <button>نمایش ساعت‌ها</button></form></div>
 <div data-ajax-region="booking-slots" tabindex="-1">
 <p id="slot-status">${slots}</p>
 <form method="post" action="/?route=reserve">
 <input type="hidden" name="csrf" value="valid-token">
 <button>ادامه رزرو نوبت</button></form></div></div>`;
}
test('cancel updates booking and payment panels without document navigation, never retries a failed POST',async({page})=>{
 await onOrigin(page,'route=dashboard');
 await page.setContent(`<html lang="fa" dir="rtl"><body><div id="unrelated">پروفایل ثابت</div>${dashboardScreen('تأیید','پرداخت ثبت‌شده')}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('unrelated')});
 const requests=[];let fail=false;
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(!['dashboard','cancel'].includes(u.searchParams.get('route')))return route.continue();
  requests.push({url:u.href,method:req.method(),headers:req.headers(),body:req.postData()||''});
  if(u.searchParams.get('route')==='cancel'){
   if(fail)return route.fulfill({status:419,contentType:'application/json',body:JSON.stringify({error:'توکن نامعتبر است.'})});
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=dashboard'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:dashboardScreen('لغوشده','نیازمند بررسی استرداد'),notice:'وضعیت جدید دریافت شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 await page.getByRole('button',{name:'لغو نوبت'}).click();
 await expect(page.locator('#booking-status')).toHaveText('لغوشده');
 await expect(page.locator('#payment-status')).toHaveText('نیازمند بررسی استرداد');
 await expect(page.locator('[data-ajax-region="customer-bookings"]')).toBeFocused();
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[0].headers['x-queue-partial']).toBe('dashboard-workspace');
 expect(requests[0].body).toContain('csrf');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.getElementById('unrelated')===window.other)).toBe(true);
 fail=true;await page.getByRole('button',{name:'لغو نوبت'}).click();
 await expect(page.locator('[role=status]')).toHaveText('توکن نامعتبر است.');
 await expect(page.locator('#booking-status')).toHaveText('لغوشده');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET','POST']);
 expect(await page.evaluate(()=>document===window.originalDocument)).toBe(true);
});
test('booking day filter only updates date and slots, preserves other panels and blocks cross-tenant input',async({page})=>{
 await onOrigin(page,'route=book&org=2');
 await page.setContent(`<html lang="fa" dir="rtl"><body><aside id="unrelated">مشخصات مجموعه</aside>${bookScreen('2026-12-14','ساعت قبلی')}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('unrelated')});
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url());
  if(u.searchParams.get('route')!=='book')return route.continue();
  requests.push({url:u.href,headers:route.request().headers()});
  const date=u.searchParams.get('date')||'2026-12-14';
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:bookScreen(date,'ساعت‌های '+date)})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/book/js/book.js'});
 await page.getByLabel('تاریخ').fill('2026-12-20');
 await page.getByRole('button',{name:'نمایش ساعت‌ها'}).click();
 await expect(page.locator('#slot-status')).toHaveText('ساعت‌های 2026-12-20');
 expect(page.url()).toContain('date=2026-12-20');
 expect(requests[0].headers['x-queue-partial']).toBe('book-workspace');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.getElementById('unrelated')===window.other)).toBe(true);
 await page.locator('input[name=org]').evaluate(node=>{node.value='3';});
 await page.getByRole('button',{name:'نمایش ساعت‌ها'}).click();
 await expect(page.locator('[role=status]:not([data-free-reservation-status])')).toContainText('مجموعه');
 expect(requests).toHaveLength(1);
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.originalDocument)).toBe(true);
});

test('queue position refresh updates only customer booking region, not payments or document',async({page})=>{
 await onOrigin(page,'route=dashboard');
 const frame=(ahead,wait)=>`<div id="dashboard-workspace" data-partial-root>
 <div data-ajax-region="customer-bookings" tabindex="-1">
 <button type="button" data-queue-refresh>به‌روزرسانی وضعیت صف</button>
 <span data-queue-refresh-status role="status"></span>
 <p data-ahead>تعداد نفرات جلوتر: ${ahead}</p>
 <p data-wait>برآورد انتظار: ${wait} دقیقه (تقریبی)</p></div>
 <div data-ajax-region="customer-payments" tabindex="-1"><p>پرداخت ثابت</p></div></div>`;
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">پروفایل ثابت</p>'+frame(3,90)+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.other=document.querySelector('#unrelated');
  window.payment=document.querySelector('[data-ajax-region="customer-payments"]');
 });
 let fail=false;const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='dashboard')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),navigation:req.isNavigationRequest()});
  if(fail)return route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({error:'ارتباط صف برقرار نیست.'})});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:frame(1,60)})});
 });
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 await page.getByRole('button',{name:'به‌روزرسانی وضعیت صف'}).click();
 await expect(page.locator('[data-ahead]')).toHaveText('تعداد نفرات جلوتر: 1');
 await expect(page.locator('[data-wait]')).toHaveText('برآورد انتظار: 60 دقیقه (تقریبی)');
 await expect(page.locator('[data-ajax-region="customer-bookings"]')).toBeFocused();
 expect(requests.map(r=>r.method)).toEqual(['GET']);
 expect(requests[0].headers['x-queue-partial']).toBe('dashboard-workspace');
 expect(requests[0].navigation).toBe(false);
 expect(await page.evaluate(()=>document===window.initialDocument &&
    document.querySelector('#unrelated')===window.other &&
    document.querySelector('[data-ajax-region="customer-payments"]')===window.payment)).toBe(true);
 fail=true;
 await page.getByRole('button',{name:'به‌روزرسانی وضعیت صف'}).click();
 await expect(page.locator('[data-queue-refresh-status]')).toHaveText('ارتباط صف برقرار نیست.');
 await expect(page.locator('[data-ahead]')).toHaveText('تعداد نفرات جلوتر: 1');
 expect(requests.map(r=>r.method)).toEqual(['GET','GET']);
 expect(await page.evaluate(()=>document===window.initialDocument)).toBe(true);
});

test('cancel rejects duplicate payment fragments without changing booking or payment UI',async({page})=>{
 await onOrigin(page,'route=dashboard');
 await page.setContent('<html lang="fa" dir="rtl"><body><div id="unrelated">پروفایل ثابت</div>'+dashboardScreen('تأیید','پرداخت ثبت‌شده')+'</body></html>');
 await page.evaluate(()=>{
  window.savedDocument=document;
  window.savedOther=document.getElementById('unrelated');
  window.savedBookings=document.querySelector('[data-ajax-region="customer-bookings"]');
  window.savedPayments=document.querySelector('[data-ajax-region="customer-payments"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(!['dashboard','cancel'].includes(u.searchParams.get('route')))return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest()});
  if(u.searchParams.get('route')==='cancel')
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=dashboard'})});
  const malformed=dashboardScreen('لغوشده','نیازمند بررسی استرداد')
   .replace('</div></div>','</div><div data-ajax-region="customer-payments">پرداخت تکراری</div></div>');
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:malformed})});
 });
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 await page.getByRole('button',{name:'لغو نوبت'}).click();
 await expect(page.locator('[role=status]')).toContainText('customer-payments');
 await expect(page.locator('#booking-status')).toHaveText('تأیید');
 await expect(page.locator('#payment-status')).toHaveText('پرداخت ثبت‌شده');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests.every(r=>!r.navigation)).toBe(true);
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedOther &&
  document.querySelector('[data-ajax-region="customer-bookings"]')===window.savedBookings &&
  document.querySelector('[data-ajax-region="customer-payments"]')===window.savedPayments)).toBe(true);
});

test('queue refresh rejects duplicate bookings fragment and preserves all live panels',async({page})=>{
 await onOrigin(page,'route=dashboard');
 await page.setContent('<html lang="fa" dir="rtl"><body><div id="unrelated">پروفایل ثابت</div>'+
  '<div id="dashboard-workspace"><div data-ajax-region="customer-bookings" tabindex="-1">'+
  '<button type="button" data-queue-refresh>به‌روزرسانی وضعیت صف</button><span data-queue-refresh-status role="status"></span>'+
  '<p id="booking-status">صف قبلی</p></div><div data-ajax-region="customer-payments">پرداخت ثابت</div></div></body></html>');
 await page.evaluate(()=>{
  window.savedDocument=document;window.savedOther=document.getElementById('unrelated');
  window.savedBookings=document.querySelector('[data-ajax-region="customer-bookings"]');
  window.savedPayments=document.querySelector('[data-ajax-region="customer-payments"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='dashboard')return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest()});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:'<div id="dashboard-workspace"><div data-ajax-region="customer-bookings">صف جدید</div>'+
   '<div data-ajax-region="customer-bookings">صف تکراری</div></div>'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 await page.getByRole('button',{name:'به‌روزرسانی وضعیت صف'}).click();
 await expect(page.locator('[data-queue-refresh-status]')).toContainText('customer-bookings');
 await expect(page.locator('#booking-status')).toHaveText('صف قبلی');
 expect(requests).toEqual([{method:'GET',navigation:false}]);
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedOther &&
  document.querySelector('[data-ajax-region="customer-bookings"]')===window.savedBookings &&
  document.querySelector('[data-ajax-region="customer-payments"]')===window.savedPayments)).toBe(true);
});

test('dashboard queue refresh rejects cross-organization fragments without DOM changes',async({page})=>{
 await onOrigin(page,'route=dashboard');
 const frame=org=>'<div id="dashboard-workspace" data-org="'+org+'"><div data-ajax-region="customer-bookings">'+
 '<button type="button" data-queue-refresh>به‌روزرسانی وضعیت صف</button><span data-queue-refresh-status role="status"></span>'+
 '<p id="booking-status">صف قبلی</p></div><div data-ajax-region="customer-payments">پرداخت ثابت</div></div>';
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">پروفایل ثابت</p>'+frame('2')+'</body></html>');
 await page.evaluate(()=>{
  window.savedDocument=document;window.savedOther=document.getElementById('unrelated');
  window.savedBookings=document.querySelector('[data-ajax-region="customer-bookings"]');
  window.savedPayments=document.querySelector('[data-ajax-region="customer-payments"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='dashboard')return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest()});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:frame('3')})});
 });
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 await page.getByRole('button',{name:'به‌روزرسانی وضعیت صف'}).click();
 await expect(page.locator('[data-queue-refresh-status]')).toContainText('مجموعه دیگری');
 await expect(page.locator('#booking-status')).toHaveText('صف قبلی');
 expect(requests).toEqual([{method:'GET',navigation:false}]);
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedOther &&
  document.querySelector('[data-ajax-region="customer-bookings"]')===window.savedBookings &&
  document.querySelector('[data-ajax-region="customer-payments"]')===window.savedPayments)).toBe(true);
});

test('dashboard snapshot redirect is rejected without following external target or reloading',async({page})=>{
 await onOrigin(page,'route=dashboard');
 const frame=dashboardScreen('تأیید','پرداخت ثبت‌شده').replace('data-partial-root','data-partial-root data-org="2"');
 await page.setContent('<html lang="fa" dir="rtl"><body><p id="unrelated">پروفایل ثابت</p>'+
  frame.replace('<div data-ajax-region="customer-bookings" tabindex="-1">',
   '<div data-ajax-region="customer-bookings" tabindex="-1"><button type="button" data-queue-refresh>به‌روزرسانی وضعیت صف</button><span data-queue-refresh-status role="status"></span>')+
  '</body></html>');
 await page.evaluate(()=>{
  window.savedDocument=document;window.savedOther=document.getElementById('unrelated');
  window.savedBookings=document.querySelector('[data-ajax-region="customer-bookings"]');
  window.savedPayments=document.querySelector('[data-ajax-region="customer-payments"]');
 });
 const external=[];
 page.on('request',req=>{
  if(req.url().startsWith('https://other.example/'))external.push(req.url());
 });
 let snapshots=0;
 await page.route('**/*',async route=>{
  const req=route.request(),u=new URL(req.url());
  if(u.searchParams.get('route')!=='dashboard')return route.continue();
  snapshots++;
  return route.fulfill({status:302,headers:{Location:'https://other.example/collect'},body:''});
 });
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 await page.getByRole('button',{name:'به‌روزرسانی وضعیت صف'}).click();
 await expect(page.locator('[data-queue-refresh-status]')).not.toContainText('در حال دریافت وضعیت صف');
 await expect(page.locator('[data-queue-refresh-status]')).not.toBeEmpty();
 expect(snapshots).toBe(1);
 expect(external).toEqual([]);
 expect(await page.evaluate(()=>document===window.savedDocument &&
  document.getElementById('unrelated')===window.savedOther &&
  document.querySelector('[data-ajax-region="customer-bookings"]')===window.savedBookings &&
  document.querySelector('[data-ajax-region="customer-payments"]')===window.savedPayments)).toBe(true);
});


test('book filter rejects duplicate slots fragments atomically without navigating or replacing unrelated panels',async({page})=>{
 await onOrigin(page,'route=book&org=2');
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="unchanged">نمایه ثابت</aside>'+
   bookScreen('2026-12-14','زمان‌های اولیه')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.other=document.getElementById('unchanged');
  window.oldDate=document.querySelector('[data-ajax-region="booking-date"]');
  window.oldSlots=document.querySelector('[data-ajax-region="booking-slots"]');
 });
 const requests=[];
 const malformed=bookScreen('2026-12-25','ساعت‌های اشتباه').replace(
   '<div data-ajax-region="booking-slots" tabindex="-1">',
   '<div data-ajax-region="booking-slots">ساعت‌های تکراری</div><div data-ajax-region="booking-slots" tabindex="-1">'
 );
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),req=route.request();
  if(u.searchParams.get('route')!=='book')return route.continue();
  requests.push({method:req.method(),navigation:req.isNavigationRequest(),headers:req.headers()});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:malformed})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/book/js/book.js'});
 await page.getByLabel('تاریخ').fill('2026-12-25');
 await page.getByRole('button',{name:'نمایش ساعت‌ها'}).click();
 await expect(page.locator('[role="status"]').filter({hasText:'booking-slots'})).toContainText('booking-slots');
 await expect(page.locator('#slot-status')).toHaveText('زمان‌های اولیه');
 expect(requests.map(r=>[r.method,r.navigation])).toEqual([['GET',false]]);
 expect(requests[0].headers['x-queue-partial']).toBe('book-workspace');
 expect(page.url().includes('date=')).toBe(false);
 expect(await page.evaluate(()=>document===window.initialDocument &&
    document.getElementById('unchanged')===window.other &&
    document.querySelector('[data-ajax-region="booking-date"]')===window.oldDate &&
    document.querySelector('[data-ajax-region="booking-slots"]')===window.oldSlots)).toBe(true);
});

test('dashboard queue refresh keeps viewport during shrinking scoped result',async({page})=>{
 await onOrigin(page,'route=dashboard');
 const screen=(height,label)=>'<div id="dashboard-workspace"><section data-ajax-region="customer-bookings" style="height:'+height+'px">'+
 '<button type="button" data-queue-refresh>به‌روزرسانی صف</button><span data-queue-refresh-status></span><p id="status-text">'+label+'</p></section>'+
 '<section data-ajax-region="customer-payments">پرداخت ثابت</section></div>';
 await page.setContent('<html lang="fa"><body style="margin:0"><div style="height:1300px"></div><aside id="unrelated">ثابت</aside>'+screen(1100,'قدیم')+'<div style="height:1600px"></div></body></html>');
 await page.addScriptTag({url:server+'/assets/modules/dashboard/js/dashboard.js'});
 await page.evaluate(()=>{window.savedDocument=document;window.savedUnrelated=document.getElementById('unrelated');window.savedPayment=document.querySelector('[data-ajax-region="customer-payments"]');window.scrollTo(0,1250)});
 const before=await page.evaluate(()=>window.scrollY);
 await page.route('**/*',route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='dashboard')return route.continue();
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen(200,'جدید')})});
 });
 await page.getByRole('button',{name:'به‌روزرسانی صف'}).click();
 await expect(page.locator('#status-text')).toHaveText('جدید');
 const now=await page.evaluate(()=>({y:window.scrollY,doc:document===window.savedDocument,unrelated:document.getElementById('unrelated')===window.savedUnrelated,payment:document.querySelector('[data-ajax-region="customer-payments"]')===window.savedPayment}));
 expect(now.y).toBe(before);
 expect(now.doc&&now.unrelated&&now.payment).toBe(true);
});

test('confirmed free booking replaces only slots without scrolling or replaying POST',async({page})=>{
 await onOrigin(page,'route=book&org=2');
 const slots=(height,label)=>'<div data-ajax-region="booking-slots" tabindex="-1" style="height:'+height+'px"><p id="slot-result">'+label+'</p><form method="post" action="/?route=reserve"><input name="org" value="2"><input name="date" value="2026-12-20"><input type="radio" name="selection" value="1" data-ajax-free="1" checked><button type="submit">رزرو رایگان</button></form></div>';
 const frame=(height,label)=>'<div id="book-workspace" data-org="2"><div data-ajax-region="booking-date"><input name="date" value="2026-12-20"></div>'+slots(height,label)+'</div>';
 await page.setContent('<html lang="fa"><body style="margin:0"><div style="height:1200px"></div><aside id="unrelated">ثابت</aside>'+frame(1000,'قبلی')+'<div style="height:1600px"></div></body></html>');
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/book/js/book.js'});
 await page.evaluate(()=>{window.savedDocument=document;window.savedUnrelated=document.getElementById('unrelated');window.savedDate=document.querySelector('[data-ajax-region="booking-date"]');window.scrollTo(0,1150)});
 const before=await page.evaluate(()=>window.scrollY);
 const requests=[];
 await page.route('**/*',route=>{
  const u=new URL(route.request().url());
  if(!['reserve','book'].includes(u.searchParams.get('route')))return route.continue();
  requests.push(route.request().method());
  if(u.searchParams.get('route')==='reserve')return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({reference:'0123456789ABCDEF',message:'رزرو ثبت شد.'})});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:frame(200,'جدید')})});
 });
 await page.getByRole('button',{name:'رزرو رایگان'}).click();
 await expect(page.locator('#slot-result')).toHaveText('جدید');
 const now=await page.evaluate(()=>({y:window.scrollY,doc:document===window.savedDocument,unrelated:document.getElementById('unrelated')===window.savedUnrelated,date:document.querySelector('[data-ajax-region="booking-date"]')===window.savedDate}));
 expect(now.y).toBe(before);
 expect(now.doc&&now.unrelated&&now.date).toBe(true);
 expect(requests).toEqual(['POST','GET']);
});
