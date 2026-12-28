const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
function screen(state){
 const decisionForm=state==='open'||state==='reopened'
  ? '<form method="post" action="/?route=reception&org=2"><input type="hidden" name="csrf" value="csrf-token"><input type="hidden" name="action" value="statement_dispute"><input type="hidden" name="statement_line_id" value="71"><input type="hidden" name="receipt_id" value="81"><input type="hidden" name="evidence_reference" value="bank-proof-71"><input type="hidden" name="reason" value="تطبیق دستی"><button type="submit" name="decision" value="manual_link">ثبت پیوند دستی</button></form>'
  : '';
 const revisionForm=state==='decided'
  ? '<form method="post" action="/?route=reception&org=2"><input type="hidden" name="csrf" value="csrf-token"><input type="hidden" name="action" value="statement_match_revision"><input type="hidden" name="statement_line_id" value="71"><input type="hidden" name="revision_receipt_id" value="82"><input type="hidden" name="evidence_reference" value="correction-proof-71"><input type="hidden" name="reason" value="اصلاح مقصد تطبیق"><button type="submit">اصلاح تطبیق</button></form>'
  : '';
 const reopenForm=state==='revised'
  ? '<form method="post" action="/?route=reception&org=2"><input type="hidden" name="csrf" value="csrf-token"><input type="hidden" name="action" value="statement_dispute_reopen"><input type="hidden" name="statement_line_id" value="71"><input type="hidden" name="evidence_reference" value="reopen-proof-71"><input type="hidden" name="reason" value="نیاز به بررسی دوباره"><button type="submit">بازکردن تصمیم</button></form>'
  : '';
 return '<div id="reception-workspace" data-partial-root data-org="2">'+
  '<section data-ajax-region="reception-date" tabindex="-1">تاریخ ثابت</section>'+
  '<section data-ajax-region="walkin-create" tabindex="-1">ثبت مراجعه ثابت</section>'+
  '<section data-ajax-region="discount-requests" tabindex="-1">مالی ثابت</section>'+
  '<section data-ajax-region="reception-operations" tabindex="-1"><article id="statement-disputes"><p id="statement-state">'+state+'</p>'+decisionForm+revisionForm+reopenForm+'</article></section></div>';
}
test('statement dispute decisions, corrections and reopening update only reception operations over AJAX',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reception&org=2&reception_date=2026-12-28'));
 await page.setContent('<!doctype html><html lang="fa" dir="rtl"><body>'+screen('open')+'</body></html>');
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.dateRegion=document.querySelector('[data-ajax-region="reception-date"]');
  window.walkinRegion=document.querySelector('[data-ajax-region="walkin-create"]');
  window.financeRegion=document.querySelector('[data-ajax-region="discount-requests"]');
 });
 let state='open',failNext=false;
 const requests=[];
 await page.route('**/*',async route=>{
  const req=route.request(),url=new URL(req.url());
  if(url.searchParams.get('route')!=='reception')return route.continue();
  requests.push({method:req.method(),headers:req.headers(),body:req.postData()||'',navigation:req.isNavigationRequest()});
  if(req.method()==='POST'){
   if(failNext)return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'تطبیق توسط مدیر دیگری تغییر کرده است.'})});
   const body=req.postData()||'';
   if(body.includes('statement_dispute_reopen'))state='reopened';
   else if(body.includes('statement_match_revision'))state='revised';
   else if(body.includes('statement_dispute'))state='decided';
   else throw new Error('unexpected statement action');
   return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({redirect:'/?route=reception&org=2&reception_date=2026-12-28'})});
  }
  return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({html:screen(state),notice:'تطبیق به‌روز شد.'})});
 });
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.addScriptTag({url:server+'/assets/modules/reception/js/reception.js'});
 await page.getByRole('button',{name:'ثبت پیوند دستی'}).click();
 await expect(page.locator('#statement-state')).toHaveText('decided');
 expect(requests.slice(0,2).map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[0].body).toContain('statement_dispute');
 expect(requests[0].body).toContain('manual_link');
 expect(requests[0].body).toContain('csrf-token');
 expect(requests[0].body).toContain('bank-proof-71');
 expect(requests[0].headers['x-queue-partial']).toBe('reception-workspace');
 await page.getByRole('button',{name:'اصلاح تطبیق'}).click();
 await expect(page.locator('#statement-state')).toHaveText('revised');
 expect(requests.slice(2,4).map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[2].body).toContain('statement_match_revision');
 expect(requests[2].body).toContain('correction-proof-71');
 await page.getByRole('button',{name:'بازکردن تصمیم'}).click();
 await expect(page.locator('#statement-state')).toHaveText('reopened');
 expect(requests.slice(4,6).map(r=>r.method)).toEqual(['POST','GET']);
 expect(requests[4].body).toContain('statement_dispute_reopen');
 expect(requests[4].body).toContain('reopen-proof-71');
 expect(requests.every(r=>!r.navigation&&r.headers['x-queue-partial']==='reception-workspace')).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.querySelector('[data-ajax-region="reception-date"]')===window.dateRegion &&
  document.querySelector('[data-ajax-region="walkin-create"]')===window.walkinRegion &&
  document.querySelector('[data-ajax-region="discount-requests"]')===window.financeRegion)).toBe(true);
 failNext=true;
 await page.getByRole('button',{name:'ثبت پیوند دستی'}).click();
 await expect(page.locator('[role="status"]')).toContainText('تطبیق توسط مدیر دیگری تغییر کرده است.');
 expect(requests.slice(6).map(r=>r.method)).toEqual(['POST']);
 await expect(page.locator('#statement-state')).toHaveText('reopened');
 expect(await page.evaluate(()=>document===window.initialDocument)).toBe(true);
});
