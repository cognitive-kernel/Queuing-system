const {test,expect}=require('@playwright/test');
test('public HTTP burst',async({request})=>{
 const results=await Promise.all(Array.from({length:40},()=>request.get('http://127.0.0.1:8080/?route=home')));
 for(const response of results)expect(response.status()).toBe(200);
});
