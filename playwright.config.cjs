const {defineConfig}=require('@playwright/test');
module.exports=defineConfig({use:{launchOptions:process.env.PLAYWRIGHT_CHROME?{executablePath:process.env.PLAYWRIGHT_CHROME}:{}},timeout:30000});
