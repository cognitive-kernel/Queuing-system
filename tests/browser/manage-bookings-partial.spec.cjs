const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';

function screen(label){
 return `<div id="manager-workspace" data-partial-root data-org="2">
  <section data-ajax-region="date-filter" tabindex="-1"><form method="get" action="/?route=manage-bookings&org=2">
   <input type="hidden" name="route" value="manage-bookings"><input type="hidden" name="org" value="2">
   <label>تاریخ <input name="date" value="1405-09-24"></label><button type="submit">نمایش تاریخ</button>
  </form><p id="filter-result">${label}</p></section>
  <section data-ajax-region="calendar" tabindex="-1">تقویم ${label}</section>
  <section data-ajax-region="bookings" tabindex="-1">نوبت‌ها ${label}
   <form id="transfer-form" method="post" action="/?route=manage-bookings&org=2"><input type="hidden" name="id" value="8"><input type="hidden" name="destination_organization_id" value="3"><input type="hidden" name="action" value="transfer_cross_unit"><button type="submit">انتقال خودکار</button></form>
   <form id="provider-assignment-form" method="post" action="/?route=manage-bookings&org=2"><input type="hidden" name="id" value="8"><input type="hidden" name="expected_provider" value="7"><select name="provider_id"><option value="9" selected>ارائه‌دهنده ۹</option></select><input name="reason" value="تغییر ارائه‌دهنده"><label><input type="checkbox" name="customer_consent" value="1" checked required>رضایت</label><button type="submit" name="action" value="assign_provider">تخصیص ارائه‌دهنده</button></form>
   <form id="resource-assignment-form" method="post" action="/?route=manage-bookings&org=2"><input type="hidden" name="id" value="8"><input type="hidden" name="expected_resource" value="3"><select name="resource_id"><option value="4" selected>منبع ۴</option></select><input name="reason" value="تغییر منبع"><button type="submit" name="action" value="assign_resource">ثبت منبع</button></form>
  </section>
  <section data-ajax-region="group-referral" tabindex="-1">ارجاع گروهی ${label}</section>
  <section data-ajax-region="reception" tabindex="-1">پذیرش ${label}</section>
  <section data-ajax-region="notifications" tabindex="-1">اعلان‌ها ${label}</section>
 </div>`;
}

test('manager bookings date filter replaces only its declared regions without reloading the document',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="finance">مالی ثابت</aside>'+screen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFinance=document.getElementById('finance');
  window.initialReception=document.querySelector('[data-ajax-region="reception"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const url=new URL(route.request().url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:route.request().method(),headers:route.request().headers(),date:url.searchParams.get('date')});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen('جدید'),notice:'فهرست نوبت‌ها به‌روز شد.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'نمایش تاریخ'}).click();
 await expect(page.locator('#filter-result')).toHaveText('جدید');
 await expect(page.locator('[data-ajax-region="calendar"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="bookings"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="group-referral"]')).toContainText('جدید');
 expect(requests).toHaveLength(1);
 expect(requests[0]).toMatchObject({method:'GET',date:'1405-09-24'});
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('finance')===window.initialFinance &&
  document.querySelector('[data-ajax-region="reception"]')===window.initialReception)).toBe(true);
});

test('cross-unit transfer replaces only booking-dependent regions without a full reload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body>'+screen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFilter=document.querySelector('[data-ajax-region="date-filter"]');
  window.initialReception=document.querySelector('[data-ajax-region="reception"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings'||request.method()!=='POST')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen('جدید'),notice:'انتقال نوبت ثبت شد.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'انتقال خودکار'}).click();
 expect(requests).toHaveLength(1);
 expect(requests[0].body).toContain('transfer_cross_unit');
 await expect(page.locator('[role="status"]')).toContainText('انتقال نوبت ثبت شد.');
 await expect(page.locator('[data-ajax-region="calendar"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="bookings"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="notifications"]')).toContainText('جدید');
 await expect(page.locator('[data-ajax-region="group-referral"]')).toContainText('ارجاع گروهی قدیم');
 await expect(page.locator('[data-ajax-region="reception"]')).toContainText('پذیرش قدیم');
 expect(requests).toHaveLength(1);
 expect(requests[0].method).toBe('POST');
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="date-filter"]')===window.initialFilter)).toBe(true);
});

test('manager bookings failed date filter preserves every live region and document',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="finance">مالی ثابت</aside>'+screen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFinance=document.getElementById('finance');
  window.initialFilter=document.querySelector('[data-ajax-region="date-filter"]');
  window.initialCalendar=document.querySelector('[data-ajax-region="calendar"]');
  window.initialBookings=document.querySelector('[data-ajax-region="bookings"]');
  window.initialReferral=document.querySelector('[data-ajax-region="group-referral"]');
 });
 let requests=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='manage-bookings')return route.continue();
  requests++;
  return route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({error:'فیلتر تاریخ معتبر نیست.'})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'نمایش تاریخ'}).click();
 await expect(page.locator('[role="status"]')).toContainText('فیلتر تاریخ معتبر نیست.');
 expect(requests).toBe(1);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('finance')===window.initialFinance &&
  document.querySelector('[data-ajax-region="date-filter"]')===window.initialFilter &&
  document.querySelector('[data-ajax-region="calendar"]')===window.initialCalendar &&
  document.querySelector('[data-ajax-region="bookings"]')===window.initialBookings &&
  document.querySelector('[data-ajax-region="group-referral"]')===window.initialReferral)).toBe(true);
});


test('cross-unit manual provider choices follow destination and submit only the selected eligible provider',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const form=`<div id="manager-workspace" data-partial-root data-org="2">
  <section data-ajax-region="calendar">تقویم</section>
  <section data-ajax-region="bookings"><form id="cross-unit-form" class="cross-unit-transfer-form" method="post" action="/?route=manage-bookings&org=2">
   <input type="hidden" name="id" value="8">
   <label>واحد مقصد<select name="destination_organization_id" required>
    <option value="">انتخاب واحد</option><option value="3">واحد ۳</option><option value="4">واحد ۴</option>
   </select></label>
   <label>ارائه‌دهنده مقصد<select name="destination_provider_id" data-cross-unit-provider disabled>
    <option value="">انتخاب خودکار</option>
    <option data-destination="3" value="31">ارائه‌دهنده ۳۱</option>
    <option data-destination="4" value="41">ارائه‌دهنده ۴۱</option>
   </select></label>
   <label>منبع فیزیکی مقصد<select name="destination_resource_id" data-cross-unit-resource disabled>
    <option value="">انتخاب خودکار</option>
    <option data-destination="3" value="301">اتاق ۳۰۱</option>
    <option data-destination="4" value="401">اتاق ۴۰۱</option>
   </select></label>
   <input type="hidden" name="action" value="transfer_cross_unit">
   <button type="submit">انتقال</button>
  </form></section>
  <section data-ajax-region="notifications">اعلان‌ها</section>
 </div>`;
 await page.setContent('<html lang="fa" dir="rtl"><body>'+form+'</body></html>');
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings'||request.method()!=='POST')return route.continue();
  requests.push(request.postData());
  return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'انتقال برای این انتخاب قابل انجام نیست.'})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 const destination=page.locator('[name="destination_organization_id"]');
 const provider=page.locator('[name="destination_provider_id"]');
 const resource=page.locator('[name="destination_resource_id"]');
 await destination.selectOption('3');
 await expect(provider).toBeEnabled();
 await expect(resource).toBeEnabled();
 let options=await provider.locator('option').evaluateAll(items=>items.map(item=>({value:item.value,hidden:item.hidden,disabled:item.disabled})));
 expect(options.find(item=>item.value==='31')).toMatchObject({hidden:false,disabled:false});
 expect(options.find(item=>item.value==='41')).toMatchObject({hidden:true,disabled:true});
 let resourceOptions=await resource.locator('option').evaluateAll(items=>items.map(item=>({value:item.value,hidden:item.hidden,disabled:item.disabled})));
 expect(resourceOptions.find(item=>item.value==='301')).toMatchObject({hidden:false,disabled:false});
 expect(resourceOptions.find(item=>item.value==='401')).toMatchObject({hidden:true,disabled:true});
 await provider.selectOption('31');
 await resource.selectOption('301');
 await destination.selectOption('4');
 await expect(provider).toHaveValue('');
 await expect(resource).toHaveValue('');
 options=await provider.locator('option').evaluateAll(items=>items.map(item=>({value:item.value,hidden:item.hidden,disabled:item.disabled})));
 expect(options.find(item=>item.value==='31')).toMatchObject({hidden:true,disabled:true});
 expect(options.find(item=>item.value==='41')).toMatchObject({hidden:false,disabled:false});
 resourceOptions=await resource.locator('option').evaluateAll(items=>items.map(item=>({value:item.value,hidden:item.hidden,disabled:item.disabled})));
 expect(resourceOptions.find(item=>item.value==='301')).toMatchObject({hidden:true,disabled:true});
 expect(resourceOptions.find(item=>item.value==='401')).toMatchObject({hidden:false,disabled:false});
 await provider.selectOption('41');
 await resource.selectOption('401');
 await page.getByRole('button',{name:'انتقال'}).click();
 await expect(page.locator('[role="status"]')).toContainText('انتقال برای این انتخاب قابل انجام نیست.');
 expect(requests).toHaveLength(1);
 expect(requests[0]).toMatch(/name="destination_provider_id"\r\n\r\n41\r\n/);
 expect(requests[0]).not.toMatch(/name="destination_provider_id"\r\n\r\n31\r\n/);
 expect(requests[0]).toMatch(/name="destination_resource_id"\r\n\r\n401\r\n/);
 expect(requests[0]).not.toMatch(/name="destination_resource_id"\r\n\r\n301\r\n/);
});


async function expectManualAssignment(page,action,buttonLabel,notice,expectedRegions){
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="finance">مالی ثابت</aside>'+screen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialFinance=document.getElementById('finance');
  window.initialDateFilter=document.querySelector('[data-ajax-region="date-filter"]');
  window.initialRegions=Object.fromEntries(['calendar','bookings','group-referral','reception','notifications']
   .map(key=>[key,document.querySelector('[data-ajax-region="'+key+'"]')]));
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()});
  if(request.method()==='POST'){
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
    redirect:'/?route=manage-bookings&org=2'
   })});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:screen('جدید'),notice
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:buttonLabel}).click();
 await expect(page.locator('[role="status"]')).toContainText(notice);
 expect(requests).toHaveLength(2);
 expect(requests[0].method).toBe('POST');
 expect(requests[0].body).toContain(action);
 if(action==='assign_provider'||action==='assign_resource')expect(requests[0].body).toMatch(/name="reason"/);
 if(action==='assign_provider')expect(requests[0].body).toMatch(/name="customer_consent"/);
 expect(requests[0].headers['x-queue-partial']).toBe('manager-workspace');
 expect(requests[1].method).toBe('GET');
 expect(requests[1].headers['x-queue-partial']).toBe('manager-workspace');
 for(const key of ['calendar','bookings','group-referral','reception','notifications']){
  const region=page.locator('[data-ajax-region="'+key+'"]');
  if(expectedRegions.includes(key)){
   await expect(region).toContainText('جدید');
  }else{
   await expect(region).toContainText(key==='group-referral'?'ارجاع گروهی قدیم':key==='reception'?'پذیرش قدیم':'اعلان‌ها قدیم');
   expect(await region.evaluate((node,key)=>node===window.initialRegions[key],key)).toBe(true);
  }
 }
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('finance')===window.initialFinance &&
  document.querySelector('[data-ajax-region="date-filter"]')===window.initialDateFilter)).toBe(true);
}
test('manual provider reassignment uses one POST and refreshes only dependent regions',async({page})=>{
 await expectManualAssignment(page,'assign_provider','تخصیص ارائه‌دهنده','ارائه‌دهنده با موفقیت تغییر کرد.',['calendar','bookings','notifications']);
});

test('manual resource reassignment uses one POST and refreshes only dependent regions',async({page})=>{
 await expectManualAssignment(page,'assign_resource','ثبت منبع','منبع نوبت با موفقیت تغییر کرد.',['calendar','bookings']);
});


test('bank statement CSV import uploads the file and refreshes only statement regions without reloading',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const statementScreen=(version)=>`<div id="manager-workspace" data-partial-root data-org="2">
  <section data-ajax-region="bank-statements" tabindex="-1">
   <form method="post" enctype="multipart/form-data" action="/?route=manage-bookings&org=2">
    <input type="hidden" name="csrf" value="csrf-fixture">
    <input type="hidden" name="action" value="statement_import">
    <select name="account_id" required><option value="12" selected>حساب آزمایشی</option></select>
    <input name="source_label" value="گزارش بانک">
    <input type="file" name="statement_csv" accept=".csv,text/csv" required>
    <button type="submit">ثبت صورت‌حساب</button>
   </form>
   <p data-import-result>${version}</p>
  </section>
  <section data-ajax-region="statement-disputes" tabindex="-1">مغایرت‌ها ${version}</section>
  <section data-ajax-region="calendar" tabindex="-1">تقویم ثابت</section>
  <section data-ajax-region="reception" tabindex="-1">پذیرش ثابت</section>
  <section data-ajax-region="notifications" tabindex="-1">اعلان ثابت</section>
 </div>`;
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="outside">بخش نامرتبط</aside>'+statementScreen('قدیمی')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.outside=document.getElementById('outside');
  window.calendar=document.querySelector('[data-ajax-region="calendar"]');
  window.reception=document.querySelector('[data-ajax-region="reception"]');
  window.notifications=document.querySelector('[data-ajax-region="notifications"]');
 });
 const requests=[];
 const csv='external_id,amount_irr,posted_at,description\\nBANK-CSV-001,250000,2026-12-29 08:30:00,Test transfer\\n';
 await page.locator('input[name="statement_csv"]').setInputFiles({
  name:'statement.csv',mimeType:'text/csv',buffer:Buffer.from(csv,'utf8')
 });
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({
   method:request.method(),
   headers:request.headers(),
   navigation:request.isNavigationRequest(),
   body:request.postDataBuffer()?.toString('utf8')||''
  });
  if(request.method()==='POST'){
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
    redirect:'/?route=manage-bookings&org=2',notice:'صورت‌حساب ثبت شد.'
   })});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:statementScreen('تازه'),notice:'صورت‌حساب و مغایرت‌ها به‌روز شدند.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت صورت‌حساب'}).click();
 await expect(page.locator('[data-import-result]')).toHaveText('تازه');
 await expect(page.locator('[data-ajax-region="statement-disputes"]')).toHaveText('مغایرت‌ها تازه');
 await expect(page.locator('[role="status"]')).toContainText('صورت‌حساب و مغایرت‌ها به‌روز شدند.');
 expect(requests.map(request=>request.method)).toEqual(['POST','GET']);
 expect(requests.every(request=>!request.navigation&&request.headers['x-queue-partial']==='manager-workspace')).toBe(true);
 expect(requests[0].headers['content-type']).toContain('multipart/form-data');
 expect(requests[0].body).toContain('csrf-fixture');
 expect(requests[0].body).toContain('statement_import');
 expect(requests[0].body).toContain('statement.csv');
 expect(requests[0].body).toContain('BANK-CSV-001');
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.getElementById('outside')===window.outside&&
  document.querySelector('[data-ajax-region="calendar"]')===window.calendar&&
  document.querySelector('[data-ajax-region="reception"]')===window.reception&&
  document.querySelector('[data-ajax-region="notifications"]')===window.notifications)).toBe(true);
});


test('bank statement import conflict keeps prior statement panels and never retries the financial upload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const screen=`<div id="manager-workspace" data-partial-root data-org="2">
  <section data-ajax-region="bank-statements" tabindex="-1">
   <form method="post" enctype="multipart/form-data" action="/?route=manage-bookings&org=2">
    <input type="hidden" name="csrf" value="csrf-conflict">
    <input type="hidden" name="action" value="statement_import">
    <select name="account_id"><option value="12" selected>حساب</option></select>
    <input name="source_label" value="گزارش">
    <input type="file" name="statement_csv" required>
    <button type="submit">ثبت صورت‌حساب</button>
   </form><p id="statement-old">صورت‌حساب قبلی</p>
  </section>
  <section data-ajax-region="statement-disputes" tabindex="-1" id="disputes-old">مغایرت قبلی</section>
  <section data-ajax-region="calendar" id="calendar-old">تقویم ثابت</section>
 </div>`;
 await page.setContent('<html><body>'+screen+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.bank=document.querySelector('[data-ajax-region="bank-statements"]');
  window.disputes=document.querySelector('[data-ajax-region="statement-disputes"]');
  window.calendar=document.querySelector('[data-ajax-region="calendar"]');
 });
 let posts=0,gets=0;
 await page.locator('input[type="file"]').setInputFiles({
  name:'duplicate.csv',mimeType:'text/csv',buffer:Buffer.from('external_id,amount_irr,posted_at,description\\nDUP-1,1000,2026-12-29 08:30:00,duplicate\\n')
 });
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  if(request.method()==='POST'){
   posts++;
   return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'این فایل یا شناسه قبلاً ثبت شده است.'})});
  }
  gets++;
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت صورت‌حساب'}).click();
 await expect(page.locator('[role="status"]')).toContainText('این فایل یا شناسه قبلاً ثبت شده است.');
 expect(posts).toBe(1);
 expect(gets).toBe(0);
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.querySelector('[data-ajax-region="bank-statements"]')===window.bank&&
  document.querySelector('[data-ajax-region="statement-disputes"]')===window.disputes&&
  document.querySelector('[data-ajax-region="calendar"]')===window.calendar)).toBe(true);
});


function statementDisputeScreen(label,formHtml){
 return `<div id="manager-workspace" data-partial-root data-org="2">
  <section data-ajax-region="statement-disputes" tabindex="-1">${formHtml}<p id="dispute-version">${label}</p></section>
  <section data-ajax-region="bank-statements" id="bank-statements">صورت‌حساب ثابت</section>
  <section data-ajax-region="calendar" id="statement-calendar">تقویم ثابت</section>
  <section data-ajax-region="reception" id="statement-reception">پذیرش ثابت</section>
  <section data-ajax-region="notifications" id="statement-notifications">اعلان ثابت</section>
 </div>`;
}

test('manual bank refund reconciliation updates only the dispute region without reloading',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const form=`<form method="post" action="/?route=manage-bookings&org=2">
  <input type="hidden" name="csrf" value="csrf-refund">
  <input type="hidden" name="action" value="statement_dispute">
  <input type="hidden" name="statement_line_id" value="501">
  <input type="hidden" name="refund_obligation_id" value="701">
  <input name="evidence_reference" value="proof-refund-501" required>
  <input name="reason" value="تطبیق برداشت با استرداد پرداخت‌شده" required>
  <button type="submit" name="decision" value="manual_refund_link">ثبت پیوند استرداد</button>
 </form>`;
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="outside">بخش ثابت</aside>'+statementDisputeScreen('قدیمی',form)+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.outside=document.getElementById('outside');
  window.bank=document.getElementById('bank-statements');
  window.calendar=document.getElementById('statement-calendar');
  window.reception=document.getElementById('statement-reception');
  window.notifications=document.getElementById('statement-notifications');
  window.disputes=document.querySelector('[data-ajax-region="statement-disputes"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()||''});
  if(request.method()==='POST')return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   redirect:'/?route=manage-bookings&org=2'
  })});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:statementDisputeScreen('تصمیم ثبت‌شده','<p>پیوند استرداد ثبت شد.</p>'),notice:'تصمیم مغایرت ثبت شد.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت پیوند استرداد'}).click();
 await expect(page.locator('#dispute-version')).toHaveText('تصمیم ثبت‌شده');
 await expect(page.locator('[role="status"]')).toContainText('تصمیم مغایرت ثبت شد.');
 expect(requests.map(item=>item.method)).toEqual(['POST','GET']);
 expect(requests.every(item=>item.headers['x-queue-partial']==='manager-workspace')).toBe(true);
 expect(requests[0].body).toContain('statement_dispute');
 expect(requests[0].body).toContain('manual_refund_link');
 expect(requests[0].body).toContain('statement_line_id');
 expect(requests[0].body).toContain('501');
 expect(requests[0].body).toContain('refund_obligation_id');
 expect(requests[0].body).toContain('701');
 expect(requests[0].body).toContain('proof-refund-501');
 expect(requests[0].body).toContain('تطبیق برداشت با استرداد پرداخت‌شده');
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.getElementById('outside')===window.outside&&
  document.getElementById('bank-statements')===window.bank&&
  document.getElementById('statement-calendar')===window.calendar&&
  document.getElementById('statement-reception')===window.reception&&
  document.getElementById('statement-notifications')===window.notifications&&
  document.querySelector('[data-ajax-region="statement-disputes"]')!==window.disputes)).toBe(true);
});

test('manual statement match revision conflict preserves the dispute panel and never retries the POST',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const form=`<form method="post" action="/?route=manage-bookings&org=2">
  <input type="hidden" name="csrf" value="csrf-revision">
  <input type="hidden" name="action" value="statement_match_revision">
  <input type="hidden" name="statement_line_id" value="502">
  <select name="revision_receipt_id"><option value="">بدون دریافت</option></select>
  <select name="revision_payment_intent_id"><option value="">بدون پرداخت</option></select>
  <select name="revision_refund_obligation_id"><option value="">بدون استرداد</option><option value="702" selected>استرداد ۷۰۲</option></select>
  <input name="evidence_reference" value="proof-revision-502" required>
  <input name="reason" value="اصلاح مقصد تطبیق" required>
  <button type="submit">ثبت اصلاح تطبیق</button>
 </form>`;
 await page.setContent('<html lang="fa" dir="rtl"><body>'+statementDisputeScreen('تطبیق قبلی',form)+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.disputes=document.querySelector('[data-ajax-region="statement-disputes"]');
  window.bank=document.getElementById('bank-statements');
  window.calendar=document.getElementById('statement-calendar');
 });
 let posts=0,gets=0;
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  if(request.method()==='POST'){
   posts++;
   return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'ابتدا تصمیم رسیدگی دستی را بازگشایی کنید.'})});
  }
  gets++;
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:statementDisputeScreen('نباید جایگزین شود','')
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت اصلاح تطبیق'}).click();
 await expect(page.locator('[role="status"]')).toContainText('ابتدا تصمیم رسیدگی دستی را بازگشایی کنید.');
 expect(posts).toBe(1);
 expect(gets).toBe(0);
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.querySelector('[data-ajax-region="statement-disputes"]')===window.disputes&&
  document.getElementById('bank-statements')===window.bank&&
  document.getElementById('statement-calendar')===window.calendar)).toBe(true);
});

test('reopening a manual statement decision refreshes only the dispute region',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 const form=`<form method="post" action="/?route=manage-bookings&org=2">
  <input type="hidden" name="csrf" value="csrf-reopen">
  <input type="hidden" name="action" value="statement_dispute_reopen">
  <input type="hidden" name="statement_line_id" value="503">
  <input name="evidence_reference" value="proof-reopen-503" required>
  <input name="reason" value="بازبینی مجدد تصمیم" required>
  <button type="submit">بازکردن تصمیم و بررسی مجدد</button>
 </form>`;
 await page.setContent('<html lang="fa" dir="rtl"><body>'+statementDisputeScreen('تصمیم قبلی',form)+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.bank=document.getElementById('bank-statements');
  window.calendar=document.getElementById('statement-calendar');
  window.disputes=document.querySelector('[data-ajax-region="statement-disputes"]');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()||''});
  if(request.method()==='POST')return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   redirect:'/?route=manage-bookings&org=2'
  })});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:statementDisputeScreen('تصمیم بازگشایی شد','<p>برای رسیدگی تازه آماده است.</p>'),notice:'تصمیم قبلی بازگشایی شد.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'بازکردن تصمیم و بررسی مجدد'}).click();
 await expect(page.locator('#dispute-version')).toHaveText('تصمیم بازگشایی شد');
 expect(requests.map(item=>item.method)).toEqual(['POST','GET']);
 expect(requests.every(item=>item.headers['x-queue-partial']==='manager-workspace')).toBe(true);
 expect(requests[0].body).toContain('statement_dispute_reopen');
 expect(requests[0].body).toContain('statement_line_id');
 expect(requests[0].body).toContain('503');
 expect(requests[0].body).toContain('proof-reopen-503');
 expect(requests[0].body).toContain('بازبینی مجدد تصمیم');
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.getElementById('bank-statements')===window.bank&&
  document.getElementById('statement-calendar')===window.calendar&&
  document.querySelector('[data-ajax-region="statement-disputes"]')!==window.disputes)).toBe(true);
});




function moveScreen(label){
 return `<div id="manager-workspace" data-partial-root data-org="2">
  <section data-ajax-region="date-filter" id="move-date-filter">فیلتر ثابت</section>
  <section data-ajax-region="calendar" tabindex="-1">تقویم ${label}</section>
  <section data-ajax-region="bookings" tabindex="-1">
   <form id="move-booking-form" method="post" action="/?route=manage-bookings&org=2">
    <input type="hidden" name="csrf" value="csrf-move">
    <input type="hidden" name="action" value="move">
    <input type="hidden" name="id" value="81">
    <input type="hidden" name="date" value="2026-12-31">
    <input type="hidden" name="time" value="10:00">
    <label><input type="checkbox" name="customer_consent" value="1" checked> رضایت مشتری برای جایگزینی ارائه‌دهنده ثبت شده است</label>
    <button type="submit">ثبت جابه‌جایی</button>
   </form>
   <p data-move-version>نوبت‌ها ${label}</p>
  </section>
  <section data-ajax-region="group-referral">ارجاع گروهی ${label}</section>
  <section data-ajax-region="reception">پذیرش ${label}</section>
  <section data-ajax-region="notifications">اعلان‌ها ${label}</section>
 </div>`;
}

test('booking move with recorded customer consent refreshes only dependent regions without document reload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body><aside id="outside">بخش ثابت</aside>'+moveScreen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialOutside=document.getElementById('outside');
  window.initialFilter=document.getElementById('move-date-filter');
 });
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  requests.push({method:request.method(),headers:request.headers(),body:request.postData()||''});
  if(request.method()==='POST')return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   redirect:'/?route=manage-bookings&org=2',notice:'جابه‌جایی ثبت شد.'
  })});
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({
   html:moveScreen('جدید'),notice:'تقویم و نوبت‌های وابسته به‌روز شدند.'
  })});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت جابه‌جایی'}).click();
 await expect(page.locator('[data-move-version]')).toHaveText('نوبت‌ها جدید');
 await expect(page.locator('[data-ajax-region="calendar"]')).toHaveText('تقویم جدید');
 await expect(page.locator('[data-ajax-region="group-referral"]')).toHaveText('ارجاع گروهی جدید');
 await expect(page.locator('[data-ajax-region="reception"]')).toHaveText('پذیرش جدید');
 await expect(page.locator('[data-ajax-region="notifications"]')).toHaveText('اعلان‌ها جدید');
 await expect(page.locator('[role="status"]')).toContainText('تقویم و نوبت‌های وابسته به‌روز شدند.');
 expect(requests.map(item=>item.method)).toEqual(['POST','GET']);
 expect(requests.every(item=>item.headers['x-queue-partial']==='manager-workspace')).toBe(true);
 expect(requests[0].body).toMatch(/name="action"\r\n\r\nmove/);
 expect(requests[0].body).toMatch(/name="customer_consent"\r\n\r\n1/);
 expect(requests[0].body).toMatch(/name="csrf"\r\n\r\ncsrf-move/);
 expect(await page.evaluate(()=>document===window.initialDocument&&
  document.getElementById('outside')===window.initialOutside&&
  document.getElementById('move-date-filter')===window.initialFilter)).toBe(true);
});

test('booking move conflict preserves every region and never replays the POST',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=manage-bookings&org=2'));
 await page.setContent('<html lang="fa" dir="rtl"><body>'+moveScreen('قدیم')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.initialRegions=Object.fromEntries(['date-filter','calendar','bookings','group-referral','reception','notifications']
   .map(key=>[key,document.querySelector('[data-ajax-region="'+key+'"]')]));
 });
 let posts=0,gets=0;
 await page.route('**/*',async route=>{
  const request=route.request(),url=new URL(request.url());
  if(url.searchParams.get('route')!=='manage-bookings')return route.continue();
  if(request.method()==='POST'){
   posts++;
   return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'ارائه‌دهنده یا زمان مقصد دیگر در دسترس نیست.'})});
  }
  gets++;
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:moveScreen('نباید جایگزین شود')})});
 });
 await page.addScriptTag({url:server+'/assets/modules/manage-bookings/js/manage-bookings.js'});
 await page.getByRole('button',{name:'ثبت جابه‌جایی'}).click();
 await expect(page.locator('[role="status"]')).toContainText('ارائه‌دهنده یا زمان مقصد دیگر در دسترس نیست.');
 expect(posts).toBe(1);
 expect(gets).toBe(0);
 expect(await page.evaluate(()=>document===window.initialDocument&&
  Object.entries(window.initialRegions).every(([key,node])=>document.querySelector('[data-ajax-region="'+key+'"]')===node))).toBe(true);
});
