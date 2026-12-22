const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';

test('receipt print profiles switch locally without full page navigation',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.setContent(`<!doctype html><html lang="fa" dir="rtl"><head><link rel="stylesheet" href="${server}/assets/modules/receipt/css/receipt.css"></head><body class="page-receipt">
 <aside id="outside">بخش ثابت</aside>
 <article class="panel" data-receipt-number="R-رسید-۱۴۰۵/۱۲/۳۰">
  <div class="receipt-verification-qr" data-receipt-qr data-verification-url="https://example.test/?route=receipt-verify&amp;number=0123456789abcdef0123456789abcdef&amp;signature=0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef"><p>در حال تولید کد QR محلی…</p></div>
  <div class="receipt-print-control">
   <label for="receipt-paper">اندازه چاپ</label>
   <select id="receipt-paper" data-receipt-paper>
    <option value="58">۵۸</option><option value="80">۸۰</option>
    <option value="a4" selected>A4</option><option value="a5">A5</option>
   </select>
   <button type="button" data-receipt-print>چاپ</button>
   <a href="/?route=receipt&amp;org=1&amp;number=0123456789abcdef0123456789abcdef&amp;format=pdf&amp;paper=a4" data-receipt-pdf-download>دانلود PDF فارسی</a>
  </div>
 </article>
 </body></html>`);
 await page.evaluate(()=>{
  window.receiptDocument=document;
  window.receiptOutside=document.querySelector('#outside');
  window.print=()=>{window.receiptPrintInvoked=true;window.receiptPrintTitle=document.title;};
 });
 const initialUrl=page.url(),navigations=[];
 page.on('framenavigated',frame=>{if(frame===page.mainFrame())navigations.push(frame.url());});
 await page.addScriptTag({url:server+'/assets/modules/receipt/js/receipt.js'});
 await expect(page.locator('[data-receipt-qr] svg')).toBeVisible();
 expect(await page.locator('[data-receipt-qr]').getAttribute('data-verification-url')).toContain('signature=');
 for(const profile of ['58','80','a4','a5']){
  await page.locator('select[data-receipt-paper]').selectOption(profile);
  await expect(page.locator('body')).toHaveAttribute('data-receipt-paper',profile);
  expect(await page.evaluate(()=>document===window.receiptDocument &&
   document.querySelector('#outside')===window.receiptOutside)).toBe(true);
  expect(page.url()).toBe(initialUrl);
 }
 await page.getByRole('button',{name:'چاپ',exact:true}).click();
 expect(await page.evaluate(()=>window.receiptPrintInvoked===true)).toBe(true);
 const downloadLink=page.locator('[data-receipt-pdf-download]');
 expect(await downloadLink.getAttribute('href')).toContain('format=pdf');
 await page.locator('select[data-receipt-paper]').selectOption('80');
 expect(new URL(await downloadLink.getAttribute('href'),initialUrl).searchParams.get('paper')).toBe('80');
 await page.locator('select[data-receipt-paper]').selectOption('a5');
 expect(new URL(await downloadLink.getAttribute('href'),initialUrl).searchParams.get('paper')).toBe('a5');
 expect(navigations).toEqual([]);
});
