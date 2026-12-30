const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';

function screen(state,corrected=0){
 const review=state==='pending'
  ? '<form method="post" action="/?route=manage-bookings&org=2"><input type="hidden" name="csrf" value="csrf-token"><input type="hidden" name="action" value="manual_receipt_review"><input type="hidden" name="receipt_id" value="81"><input type="hidden" name="reception_date" value="2026-12-30"><input name="evidence_reference" value="bank-settlement-81"><input name="reason" value="بررسی سند مستقل" required><button type="submit" name="decision" value="accepted">پذیرش حسابداری</button><button type="submit" name="decision" value="rejected">رد دریافت</button></form>'
  : '<p id="review-state">دریافت پذیرفته‌شده توسط مدیر</p>';
 const correction='<form method="post" action="/?route=manage-bookings&org=2"><input type="hidden" name="csrf" value="csrf-token"><input type="hidden" name="action" value="receipt_correction"><input type="hidden" name="receipt_id" value="81"><input type="hidden" name="reception_date" value="2026-12-30"><input type="hidden" name="request_token" value="correction-request-token-81"><input type="number" name="amount" value="200" min="1" max="'+(500-corrected)+'" required><input name="reason" value="اصلاح ثبت حسابداری" required><button type="submit">ثبت برگشت اصلاحی</button></form>';
 return '<main id="manager-workspace" data-partial-root data-org="2">'+
  '<section data-ajax-region="calendar" id="calendar-region">تقویم ثابت</section>'+
  '<section data-ajax-region="bookings" id="bookings-region">فهرست نوبت ثابت</section>'+
  '<section data-ajax-region="manual-reviews" id="manual-reviews"><p id="review-state">'+(state==='pending'?'در انتظار بررسی':'پذیرفته‌شده')+'</p>'+review+'</section>'+
  '<section data-ajax-region="manual-corrections" id="manual-corrections"><p id="correction-total">اصلاح‌شده: '+corrected+'؛ خالص: '+(500-corrected)+'</p>'+correction+'</section>'+
  '<section data-ajax-region="reception" id="reception-region">اطلاعات پذیرش ثابت</section>'+
  '<section data-ajax-region="notifications" id="notifications-region">اعلان‌های ثابت</section>'+
  '</main>';
}

test('manual receipt review and correction update only their dependent manager regions over AJAX',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2&date=2026-12-30'));
 await page.setContent('<!doctype html><html lang="fa" dir="rtl"><body>'+screen('pending')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.calendarRegion=document.querySelector('#calendar-region');
  window.bookingsRegion=document.querySelector('#bookings-region');
  window.notificationsRegion=document.querySelector('#notifications-region');
 });
 let state='pending',corrected=0,failNext=false;
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),url=new URL(req.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   const body=req.postData()||'';
   if(failNext)return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'دریافت هم‌زمان توسط مدیر دیگری تغییر کرده است.'})});
   if(body.includes('manual_receipt_review')){
    expect(body).toContain('decision=accepted');
    expect(body).toContain('bank-settlement-81');
    state='accepted';
   }else if(body.includes('receipt_correction')){
    expect(body).toContain('correction-request-token-81');
    expect(body).toContain('اصلاح ثبت حسابداری');
    corrected+=200;
   }else throw new Error('unexpected manual receipt action');
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=manage-bookings&org=2&date=2026-12-30'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen(state,corrected),notice:'اطلاعات دریافت به‌روز شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});

 await page.getByRole('button',{name:'پذیرش حسابداری'}).click();
 await expect(page.locator('#review-state')).toContainText('پذیرفته‌شده');
 expect(requests.slice(0,2).map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[0].body).toContain('manual_receipt_review');
 expect(requests[0].body).toContain('csrf-token');
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(requests[1].headers['x-queue-partial']).toBe('manager-workspace');

 await page.getByRole('button',{name:'ثبت برگشت اصلاحی'}).click();
 await expect(page.locator('#correction-total')).toContainText('اصلاح‌شده: 200');
 expect(requests.slice(2,4).map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[2].body).toContain('receipt_correction');
 expect(requests[2].body).toContain('correction-request-token-81');
 expect(requests[2].body).toContain('csrf-token');
 expect(requests[2].headers['x-queue-partial']).toBe('manager-workspace');

 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('#calendar-region')===window.calendarRegion &&
  document.querySelector('#bookings-region')===window.bookingsRegion &&
  document.querySelector('#notifications-region')===window.notificationsRegion)).toBe(true);
 expect(requests.every(r=>!r.navigation&&r.headers['x-queue-partial']==='manager-workspace')).toBe(true);

 failNext=true;
 await page.getByRole('button',{name:'ثبت برگشت اصلاحی'}).click();
 await expect(page.locator('[role="status"]')).toContainText('دریافت هم‌زمان توسط مدیر دیگری تغییر کرده است.');
 expect(requests.slice(4).map(r=>r.method)).toEqual(['POST']);
 await expect(page.locator('#correction-total')).toContainText('اصلاح‌شده: 200');
 expect(await page.evaluate(()=>document===window.initialDocument)).toBe(true);
});
