const {defineConfig}=require('@playwright/test');
module.exports=defineConfig({use:{launchOptions:process.env.PLAYWRIGHT_CHROME?{executablePath:process.env.PLAYWRIGHT_CHROME,args:['--no-sandbox','--disable-dev-shm-usage']}:{}},timeout:30000});
