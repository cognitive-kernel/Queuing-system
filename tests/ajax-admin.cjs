'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

new vm.Script(read('public/assets/modules/admin/js/admin.js'),{filename:'admin.js'});
new vm.Script(read('public/assets/shared/js/partial-actions.js'),{filename:'partial-actions.js'});
const view=read('src/views/admin.php'),client=read('public/assets/modules/admin/js/admin.js');
assert.match(view,/id="admin-workspace"/);
for(const region of ['admin-onboarding','admin-org-list','admin-validity','admin-subscription-plans'])
 assert.ok(view.includes('data-ajax-region="'+region+'"'),region);
assert.match(read('src/views/partials/subscription-revenue.php'),/data-ajax-region="subscription-revenue"/);
for(const action of ['org','manager','toggle','validity','subscription_plan','subscription_refund','subscription_attach_authority','subscription_retry'])
 assert.ok(client.includes(action+':'),'missing local panel mapping for '+action);
assert.match(client,/blockedQueryKeys:\['export','receipt','refund_receipt'\]/);
assert.match(client,/historyPush:true/);
assert.match(client,/actionRegions/);
const shared=read('public/assets/shared/js/partial-actions.js');
assert.match(shared,/config\.route==='admin'/);
assert.match(shared,/config\.actionRegions\?\.\[mutation\]/,'unknown mutation must be guarded before fetch');
assert.match(shared,/عملیات برای به‌روزرسانی جزئی مجاز نیست/,'unknown mutation must be blocked without full-page navigation');
assert.match(shared,/\['sub_from','sub_to'\]/,'POST preserves report period');
assert.match(shared,/notice_type/,'error flash severity preserved');
assert.doesNotMatch(shared,/location\.reload\s*\(/);
const page=read('src/Application/Controller/AdminController.php');
const handler=read('src/Application/Controller/AdminPostController.php');
assert.match(page,/\$request->method==='POST'/,'Admin dispatch uses Request method');
assert.ok(page.includes('new AdminPostController(fn (): Database => $this->database()))->handle()'),'POST is delegated to the dedicated handler');
assert.doesNotMatch(page,/checkCsrf\(|rateLimit\('admin'/,'POST guards must live in the dedicated handler');
assert.doesNotMatch(page,/\/pages\/admin\.php/,'No legacy superadmin adapter');
const csrf=handler.indexOf('checkCsrf();');
const action=handler.indexOf("if ($action === 'org')");
assert.ok(csrf>0&&csrf<action,'CSRF before any admin mutation');
assert.match(handler,/rateLimit\('admin',\s*60,\s*3600\)/,'Admin mutation throttle preserved');
assert.match(page,/superadmin\(\$this->database\(\)\)/,'Superadmin guard must use the shared request database before POST dispatch');
for(const action of ['org','manager','toggle','validity','subscription_plan','subscription_refund','subscription_attach_authority','subscription_retry'])
 assert.ok(handler.includes("$action === '"+action+"'"),'missing POST handler action '+action);
const php=(route,header,method,action,query='')=>{
 const code=`$_GET['route']=${JSON.stringify(route)};$_SERVER['HTTP_X_QUEUE_PARTIAL']=${JSON.stringify(header)};$_SERVER['REQUEST_METHOD']=${JSON.stringify(method)};$_POST['action']=${JSON.stringify(action)};${query}require 'src/core/http.php';echo json_encode(['route'=>partialRoute()]);`;
 return JSON.parse(execFileSync('php',['-r',code],{cwd:root,encoding:'utf8'})).route;
};
for(const action of ['org','manager','toggle','validity','subscription_plan','subscription_refund','subscription_attach_authority','subscription_retry'])
 assert.equal(php('admin','admin-workspace','POST',action),'admin',action);
assert.equal(php('admin','admin-workspace','POST','arbitrary'),null);
assert.equal(php('admin','reports-workspace','POST','org'),null);
assert.equal(php('admin','admin-workspace','GET',''),'admin');
assert.equal(php('admin','admin-workspace','GET','','$_GET["export"]="subscriptions";'),null);
assert.equal(php('admin','admin-workspace','GET','','$_GET["receipt"]=10;'),null);
assert.equal(php('admin','admin-workspace','GET','','$_GET["refund_receipt"]=10;'),null);
assert.equal(php('admin','admin-workspace','POST','subscription_refund','$_GET["export"]="subscriptions";'),null);
assert.match(read('public/index.php'),/notice_type/);
console.log('Superadmin same-origin AJAX routes, delegated POST guards, action allowlist and financial/download boundaries verified');
