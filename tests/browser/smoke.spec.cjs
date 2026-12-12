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
   expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)).toBeTruthy();
   await page.screenshot({path:'test-results/'+route+'-'+viewport.width+'.png',fullPage:true});
  }
  expect(errors).toEqual([]);
 });
}
