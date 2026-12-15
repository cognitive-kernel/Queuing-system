const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
async function onOrigin(page){
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=book&org=2&date=2026-12-14'));
}
function bookScreen(free=true,label='ظرفیت اولیه'){
 return `<div id="book-workspace" data-partial-root data-org="2">
  <div data-ajax-region="booking-date" tabindex="-1">
   <form method="get" action="/?route=book&org=2"><input name="date" value="2026-12-14"><button>نمایش ساعت‌ها</button></form>
  </div>
  <div data-ajax-region="booking-slots" tabindex="-1">
   <p id="slot-status">${label}</p>
   <form method="post" action="/?route=reserve" class="booking-form">
    <input type="hidden" name="csrf" value="correct-csrf">
    <input type="hidden" name="org" value="2">
    <input type="hidden" name="date" value="2026-12-14">
    <label>انتخاب ساعت <input type="radio" name="selection" value="10:00|7|9|0" checked data-ajax-free="${free?'1':'0'}"></label>
    <button class="btn">ادامه رزرو نوبت</button>
   </form>
  </div></div>`;
}
async function boot(page){
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/book/js/book.js'});
}
test('free reservation commits once, updates only slots, shows reference, preserves unrelated panels and document',async({page})=>{
 await onOrigin(page);
 await page.setContent(`<html lang="fa" dir="rtl"><body><aside id="unrelated">پروفایل ثابت</aside>${bookScreen()}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document;window.other=document.getElementById('unrelated');window.datePanel=document.querySelector('[data-ajax-region="booking-date"]')});
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),request=route.request();
  if(!['reserve','book'].includes(u.searchParams.get('route')))return route.continue();
  requests.push({method:request.method(),route:u.searchParams.get('route'),headers:request.headers(),body:request.postData()||''});
  if(u.searchParams.get('route')==='reserve')return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
    reference:'A1B2C3D4E5F60708',message:'نوبت ثبت شد. کد رهگیری: A1B2C3D4E5F60708',dashboard:'/?route=dashboard'
  })});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:bookScreen(true,'ظرفیت به‌روز شد')})});
 });
 await boot(page);
 await page.getByRole('button',{name:'ادامه رزرو نوبت'}).click();
 const confirmed=page.locator('[data-free-reservation-status]');
 await expect(confirmed).toContainText('A1B2C3D4E5F60708');
 await expect(confirmed.getByRole('link',{name:'مشاهده نوبت‌های من'})).toHaveAttribute('href','/?route=dashboard');
 await expect(page.locator('#slot-status')).toHaveText('ظرفیت به‌روز شد');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests.map(r=>r.route)).toEqual(['reserve','book']);
 expect(requests[0].headers['x-queue-partial']).toBe('book-workspace');
 expect(requests[0].body).toContain('correct-csrf');
 expect(await page.evaluate(()=>document===window.originalDocument&&document.getElementById('unrelated')===window.other &&
  document.querySelector('[data-ajax-region="booking-date"]')===window.datePanel)).toBe(true);
 expect(page.url()).toContain('route=book');
});
test('failed or cross-tenant free submission shows local error, preserves selected time, never retries',async({page})=>{
 await onOrigin(page);
 await page.setContent(`<html lang="fa" dir="rtl"><body><aside id="unrelated">ثابت</aside>${bookScreen()}</body></html>`);
 await page.evaluate(()=>{window.originalDocument=document});
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url());
  if(u.searchParams.get('route')!=='reserve')return route.continue();
  requests.push(route.request().method());
  return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'ظرفیت تکمیل شده است.'})});
 });
 await boot(page);
 await page.getByRole('button',{name:'ادامه رزرو نوبت'}).click();
 await expect(page.locator('[data-free-reservation-status]')).toHaveText('ظرفیت تکمیل شده است.');
 await expect(page.locator('input[name=selection]')).toBeChecked();
 expect(requests).toEqual(['POST']);
 expect(await page.evaluate(()=>document===window.originalDocument)).toBe(true);
 await page.locator('input[name=org]').evaluate(node=>{node.value='3'});
 await page.getByRole('button',{name:'ادامه رزرو نوبت'}).click();
 await expect(page.locator('[data-free-reservation-status]')).toContainText('مجموعه');
 expect(requests).toHaveLength(1);
});
test('network uncertainty disables old booking submit; paid choice stays a regular PSP navigation',async({page})=>{
 await onOrigin(page);
 await page.setContent(`<html lang="fa" dir="rtl"><body><aside>ثابت</aside>${bookScreen()}</body></html>`);
 let postCount=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')==='reserve'){
   postCount++;return route.abort('failed');
  }
  return route.continue();
 });
 await boot(page);
 await page.getByRole('button',{name:'ادامه رزرو نوبت'}).click();
 await expect(page.locator('[data-free-reservation-status]')).toContainText('پیش از تلاش دوباره');
 await expect(page.getByRole('button',{name:'ادامه رزرو نوبت'})).toBeDisabled();
 expect(postCount).toBe(1);
 // Paid checkout is explicitly not intercepted: on a fresh page the browser
 // remains in charge of the POST and the eventual PSP navigation.
 await page.setContent(`<html lang="fa" dir="rtl"><body>${bookScreen(false,'پرداختی')}</body></html>`);
 await boot(page);
 await page.locator('.booking-form').evaluate(form=>form.addEventListener('submit',e=>e.preventDefault(),{once:true}));
 await page.getByRole('button',{name:'ادامه رزرو نوبت'}).click();
 expect(postCount).toBe(1);
 expect(page.url()).toContain('route=book');
});

test('confirmed free booking rejects duplicate slot fragments without changing the displayed availability',async({page})=>{
 await onOrigin(page);
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="unrelated">پروفایل ثابت</aside>'+bookScreen()+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.other=document.getElementById('unrelated');
  window.oldSlots=document.querySelector('[data-ajax-region="booking-slots"]');
  window.oldDate=document.querySelector('[data-ajax-region="booking-date"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url()),request=route.request();
  if(!['reserve','book'].includes(u.searchParams.get('route')))return route.continue();
  requests.push({method:request.method(),route:u.searchParams.get('route'),navigation:request.isNavigationRequest()});
  if(u.searchParams.get('route')==='reserve')
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
    reference:'A1B2C3D4E5F60708',message:'نوبت ثبت شد. کد رهگیری: A1B2C3D4E5F60708'
   })});
  const malformed=bookScreen(true,'ظرفیت جدید').replace('</div></div>',
   '</div><div data-ajax-region="booking-slots">ساعت تکراری</div></div>');
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:malformed})});
 });
 await boot(page);
 await page.getByRole('button',{name:'ادامه رزرو نوبت'}).click();
 await expect(page.locator('[data-free-reservation-status]')).toContainText('A1B2C3D4E5F60708');
 await expect(page.locator('#slot-status')).toHaveText('ظرفیت اولیه');
 expect(requests.map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests.every(r=>!r.navigation)).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('unrelated')===window.other &&
  document.querySelector('[data-ajax-region="booking-date"]')===window.oldDate &&
  document.querySelector('[data-ajax-region="booking-slots"]')===window.oldSlots)).toBe(true);
});
