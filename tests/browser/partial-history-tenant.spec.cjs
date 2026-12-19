const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
const markup=(label,method='get',route='reports')=>
 '<div id="'+(route==='manage'?'manage':'reports')+'-workspace" data-org="2">'+
 '<section data-ajax-region="'+(route==='manage'?'panel':'report-filter')+'">'+
 '<form method="'+method+'" action="/?route='+route+'&org=2">'+
 (method==='post'?'<input name="action" value="save">':'<input name="from" value="next">')+
 '<button type="submit">اعمال</button></form></section>'+
 (route==='manage'?'':'<section data-ajax-region="report-results" id="result">'+label+'</section>')+
 '</div>';
async function setup(page,route='reports',method='get'){
 await page.goto(server+'/?route=home');
 await page.evaluate(route=>{
  history.replaceState(null,'','/?route='+route+'&org=2&from=old');
  history.pushState(null,'','/?route='+route+'&org=2&from=current');
 },route);
 await page.setContent('<html lang="fa"><body><aside id="outside">ثابت</aside>'+markup('initial',method,route)+'</body></html>');
 await page.evaluate(()=>{window.originalDocument=document;window.outside=document.getElementById('outside');});
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
}
test('cross-tenant report links and download links cannot escape to a native reload',async({page})=>{
 await page.goto(server+'/?route=home');
 await page.evaluate(()=>history.replaceState(null,'','/?route=reports&org=2'));
 await page.setContent('<html><body><aside id="outside">ثابت</aside><div id="reports-workspace" data-org="2">'+
  '<section data-ajax-region="report-filter"><a id="bad-filter" href="/?route=reports&org=3&from=other">گزارش دیگر</a>'+
  '<a id="bad-csv" href="/?route=reports&org=3&format=csv" download>CSV دیگر</a></section>'+
  '<section data-ajax-region="report-results">گزارش فعلی</section></div></body></html>');
 await page.evaluate(()=>{window.originalDocument=document;window.outside=document.getElementById('outside');});
 await page.addScriptTag({url:server+'/assets/shared/js/partial-actions.js'});
 await page.evaluate(()=>window.queuePartialActions({root:'reports-workspace',route:'reports',regions:['report-filter','report-results'],blockedQueryKeys:['format']}));
 let network=0;
 await page.route('**/*',route=>{network++;return route.fulfill({status:500,body:'unexpected network or reload'});});
 await page.locator('#bad-filter').click();
 await expect(page.locator('[role=status]')).toContainText('مجموعه دیگری');
 await page.locator('#bad-csv').click();
 await expect(page.locator('[role=status]')).toContainText('مجموعه دیگری');
 expect(network).toBe(0);
 expect(page.url()).toContain('org=2');
 expect(await page.evaluate(()=>document===window.originalDocument && document.getElementById('outside')===window.outside)).toBe(true);
});
test('Back during pending report GET aborts stale result and refreshes the previous region',async({page})=>{
 await setup(page);
 await page.evaluate(()=>{
  window.requests=[];window.aborted=0;
  const html=label=>'<div id="reports-workspace" data-org="2"><section data-ajax-region="report-filter">'+
   '<form method="get" action="/?route=reports&org=2"><input name="from" value="next">'+
   '<button type="submit">اعمال</button></form></section>'+
   '<section data-ajax-region="report-results" id="result">'+label+'</section></div>';
  const good=label=>({ok:true,headers:new Headers({'content-type':'application/json'}),
   json:async()=>({html:html(label)})});
  window.fetch=(url,options)=>{
   const from=new URL(url).searchParams.get('from');
   window.requests.push(from);
   if(from==='next')return new Promise((resolve,reject)=>{
    window.releaseStale=()=>resolve(good('stale'));
    options.signal.addEventListener('abort',()=>{
     window.aborted++;reject(new DOMException('Cancelled','AbortError'));
    },{once:true});
   });
   return Promise.resolve(good(from==='old'?'restored':'unexpected'));
  };
  window.queuePartialActions({root:'reports-workspace',route:'reports',
   regions:['report-filter','report-results'],historyPush:true});
 });
 await page.getByRole('button',{name:'اعمال'}).click();
 await expect.poll(()=>page.evaluate(()=>window.requests.length)).toBe(1);
 await page.evaluate(()=>history.back());
 await expect(page.locator('#result')).toHaveText('restored');
 expect(await page.evaluate(()=>window.aborted)).toBe(1);
 expect(await page.evaluate(()=>window.requests)).toEqual(['next','old']);
 expect(page.url()).toContain('from=old');
 expect(await page.evaluate(()=>document===window.originalDocument &&
  document.getElementById('outside')===window.outside)).toBe(true);
});
test('Back during pending POST does not replay mutation or overwrite the chosen history',async({page})=>{
 await setup(page,'manage','post');
 await page.evaluate(()=>{
  window.posts=0;window.gets=[];window.readyToFinish=false;
  const good=value=>({ok:true,headers:new Headers({'content-type':'application/json'}),
   json:async()=>value});
  window.fetch=(url,options)=>{
   if(options.method==='POST'){
    window.posts++;
    return new Promise(resolve=>{window.finishPost=()=>resolve(good({
     redirect:'/?route=manage&org=2&from=committed'
    }));});
   }
   const from=new URL(url).searchParams.get('from');
   window.gets.push(from);
   return Promise.resolve(good({html:'<div id="manage-workspace" data-org="2">'+
    '<section data-ajax-region="panel"><form method="post" action="/?route=manage&org=2">'+
    '<input name="action" value="save"><button type="submit">اعمال</button></form>'+
    '<p id="state">'+(from==='old'?'restored':'stale')+'</p></section></div>'}));
  };
  window.queuePartialActions({root:'manage-workspace',route:'manage',regions:['panel'],
   historyPush:true,actionRegions:{save:['panel']}});
 });
 await page.getByRole('button',{name:'اعمال'}).click();
 await expect.poll(()=>page.evaluate(()=>window.posts)).toBe(1);
 await page.evaluate(()=>history.back());
 await page.evaluate(()=>window.finishPost());
 await expect(page.locator('#state')).toHaveText('restored');
 expect(await page.evaluate(()=>window.posts)).toBe(1);
 expect(await page.evaluate(()=>window.gets)).toEqual(['old']);
 expect(page.url()).toContain('from=old');
 expect(await page.evaluate(()=>document===window.originalDocument &&
  document.getElementById('outside')===window.outside)).toBe(true);
});
