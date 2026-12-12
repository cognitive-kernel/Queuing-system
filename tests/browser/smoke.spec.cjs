const {test,expect}=require('@playwright/test');
for(const viewport of [{width:390,height:844},{width:1440,height:900}]){
 test('RTL home and authentication '+viewport.width,async({page})=>{
  await page.setViewportSize(viewport);
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  for(const route of ['home','login','register']){
   const response=await page.goto('http://127.0.0.1:8080/?route='+route);
   expect(response.status()).toBe(200);
   await expect(page.locator('html')).toHaveAttribute('dir','rtl');
   await expect(page.locator('h1')).toBeVisible();
   const overflow=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,offenders:[...document.querySelectorAll('body *')].filter(e=>{const r=e.getBoundingClientRect();return r.width>0&&(r.left < -1 || r.right > innerWidth+1)}).slice(0,12).map(e=>({tag:e.tagName,className:String(e.className)}))}));
   expect(overflow.scroll,route+' '+JSON.stringify(overflow)).toBeLessThanOrEqual(overflow.width+1);
   await page.screenshot({path:'test-results/'+route+'-'+viewport.width+'.png',fullPage:true});
  }
  expect(errors).toEqual([]);
 });
}
