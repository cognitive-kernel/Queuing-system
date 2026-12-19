const {test,expect}=require('@playwright/test');
const server='http://127.0.0.1:8080';
const displayToken='a'.repeat(64);

function markup(endpoint){
 return '<!doctype html><html lang="fa" dir="rtl"><body>'+
  '<h1 id="display-title">نمایشگر</h1><time id="clock"></time>'+
  '<button id="fullscreen" type="button">تمام صفحه</button>'+
  '<button id="enable-audio" type="button">فعال‌سازی صدا</button>'+
  '<p id="connection" role="status">در حال اتصال</p>'+
  '<main id="queue" data-endpoint="'+endpoint+'"></main>'+
  '<aside id="announcement" hidden></aside><p id="outside">بخش ثابت</p></body></html>';
}
async function mount(page,endpoint){
 await page.goto(server+'/?route=home');
 await page.evaluate(token=>history.replaceState(null,'','/?route=queue-display#'+token),displayToken);
 await page.setContent(markup(endpoint));
 await page.evaluate(()=>{
  window.initialDocument=document;
  window.other=document.getElementById('outside');
  window.queueRoot=document.getElementById('queue');
 });
}
const snapshot=(number,cursor)=>({
 title:'صف پذیرش',mode:'grid',
 refresh_seconds:2,slide_seconds:10,announcement_seconds:4,cursor,
 groups:[{name:'پذیرش',room:'اتاق ۲',tickets:[{number,status:'waiting'}]}],
 events:[]
});

test('same-origin queue polling updates only the queue and never reloads the document',async({page})=>{
 await mount(page,'/?route=queue-snapshot');
 let count=0;
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),u=new URL(request.url());
  if(u.searchParams.get('route')!=='queue-snapshot')return route.continue();
  count++;
  requests.push({header:request.headers()['x-display-token'],navigation:request.isNavigationRequest(),url:request.url()});
  return route.fulfill({status:200,contentType:'application/json',
   body:JSON.stringify(snapshot(count===1?'A001':'A002','cursor-'+count))});
 });
 await page.addScriptTag({url:server+'/assets/modules/queue-display/js/queue-display.js'});
 await expect(page.locator('#queue .ticket b')).toHaveText('A001');
 await expect(page.locator('#queue .ticket b')).toHaveText('A002',{timeout:15000});
 expect(requests.length).toBeGreaterThanOrEqual(2);
 expect(requests.every(x=>x.header===displayToken&&!x.navigation)).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('outside')===window.other &&
  document.getElementById('queue')===window.queueRoot)).toBe(true);
});

test('display token is never transmitted to a cross-origin endpoint',async({page})=>{
 await mount(page,'https://other.example/?route=queue-snapshot');
 const outgoing=[];
 page.on('request',request=>{
  if(request.url().startsWith('https://other.example/'))outgoing.push(request.url());
 });
 await page.addScriptTag({url:server+'/assets/modules/queue-display/js/queue-display.js'});
 await expect(page.locator('#connection')).toHaveText('آدرس سرویس نمایشگر نامعتبر است');
 expect(outgoing).toEqual([]);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('outside')===window.other &&
  document.getElementById('queue')===window.queueRoot)).toBe(true);
});

test('display token is never transmitted to an unexpected same-origin route',async({page})=>{
 await mount(page,'/?route=account');
 let calls=0;
 await page.route('**/*',async route=>{
  if(new URL(route.request().url()).searchParams.get('route')!=='account')return route.continue();
  calls++;
  return route.fulfill({status:200,contentType:'application/json',body:'{}'});
 });
 await page.addScriptTag({url:server+'/assets/modules/queue-display/js/queue-display.js'});
 await expect(page.locator('#connection')).toHaveText('آدرس سرویس نمایشگر نامعتبر است');
 expect(calls).toBe(0);
});

test('snapshot redirect never sends the display token to another origin',async({page})=>{
 await mount(page,'/?route=queue-snapshot');
 let snapshotRequests=0;
 const externalRequests=[];
 page.on('request',req=>{
  if(req.url().startsWith('https://other.example/'))externalRequests.push(req.url());
 });
 await page.route('**/*',async route=>{
  const u=new URL(route.request().url());
  if(u.searchParams.get('route')!=='queue-snapshot')return route.continue();
  snapshotRequests++;
  return route.fulfill({status:302,headers:{Location:'https://other.example/collect'},body:''});
 });
 await page.addScriptTag({url:server+'/assets/modules/queue-display/js/queue-display.js'});
 await expect(page.locator('#connection')).toContainText('ارتباط قطع است');
 expect(snapshotRequests).toBe(1);
 expect(externalRequests).toEqual([]);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('outside')===window.other &&
  document.getElementById('queue')===window.queueRoot)).toBe(true);
});


test('audio and fullscreen controls stay local and preserve the display document',async({page})=>{
 await mount(page,'/?route=queue-snapshot');
 let snapshotRequests=0,fullscreenRequests=0;
 const requests=[];
 await page.route('**/*',async route=>{
  const request=route.request(),u=new URL(request.url());
  if(u.searchParams.get('route')!=='queue-snapshot')return route.continue();
  snapshotRequests++;
  requests.push({navigation:request.isNavigationRequest(),method:request.method()});
  return route.fulfill({status:200,contentType:'application/json',
   body:JSON.stringify(snapshot('A010','controls-'+snapshotRequests))});
 });
 await page.evaluate(()=>{
  document.documentElement.requestFullscreen=()=>{
   window.fullscreenRequests=(window.fullscreenRequests||0)+1;
   return Promise.resolve();
  };
 });
 await page.addScriptTag({url:server+'/assets/modules/queue-display/js/queue-display.js'});
 await expect(page.locator('#queue .ticket b')).toHaveText('A010');

 await page.getByRole('button',{name:'فعال‌سازی صدا'}).click();
 await expect(page.locator('#enable-audio')).toHaveText('صدا فعال (در صورت پشتیبانی فارسی)');
 await page.getByRole('button',{name:'تمام صفحه'}).click();
 await expect.poll(()=>page.evaluate(()=>window.fullscreenRequests||0)).toBe(1);

 expect(snapshotRequests).toBeGreaterThanOrEqual(1);
 expect(requests.every(request=>request.method==='GET'&&!request.navigation)).toBe(true);
 expect(await page.evaluate(()=>document===window.initialDocument &&
  document.getElementById('outside')===window.other &&
  document.getElementById('queue')===window.queueRoot &&
  document.getElementById('display-title').textContent==='صف پذیرش')).toBe(true);
});
