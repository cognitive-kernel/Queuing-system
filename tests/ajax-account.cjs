'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

new vm.Script(read('public/assets/modules/account/js/account.js'),{filename:'account.js'});
const page=read('src/Application/Controller/AccountController.php');
const pos=page.indexOf("if ($request->method === 'POST')");
const csrf=page.indexOf('checkCsrf();',pos);
const password=page.indexOf('password_verify(',pos);
assert.ok(pos>=0&&csrf>pos&&csrf<password,'CSRF must be verified before password validation/mutation');
assert.match(page,/session_regenerate_id\(true\)/,'renew session after changing password');
assert.match(page,/unset\(\$_SESSION\['csrf'\]\)/,'rotate CSRF after password update');
const view=read('src/views/account.php');
assert.match(view,/id="account-workspace"/);
assert.match(view,/data-ajax-region="account-security"/);
assert.match(view,/csrfField\(\)/);
assert.match(view,/autocomplete="current-password"/);
const js=read('public/assets/modules/account/js/account.js');
assert.match(js,/root:'account-workspace',route:'account'/);
assert.match(js,/focusRegion:true/);
const partial=read('public/assets/shared/js/partial-actions.js');
assert.match(partial,/root\.addEventListener\('submit'/);
assert.match(partial,/credentials:'same-origin'/);
assert.match(partial,/method:'POST'|method,headers:header/);
assert.match(partial,/active=true/);
assert.doesNotMatch(partial,/location\.reload\s*\(/);
for(const route of ['account','manage','reports']){
 const header=route==='account'?'account-workspace':'account-workspace';
 const code=`$_GET['route']=${JSON.stringify(route)};$_SERVER['HTTP_X_QUEUE_PARTIAL']=${JSON.stringify(header)};require 'src/core/http.php';echo json_encode(['route'=>partialRoute()]);`;
 const r=JSON.parse(execFileSync('php',['-r',code],{cwd:root,encoding:'utf8'}));
 assert.equal(r.route,route==='account'?'account':null,route+' auth header');
}
assert.match(read('public/index.php'),/'manage','account','dashboard','book','reset','reception'/);
for(const route of ['manage','account','dashboard','book','reception'])
 assert.ok(read('src/views/layout.php').includes("'"+route+"'"),'partial script route enabled in layout: '+route);

const accountsRepo=read('src/Application/Repository/CustomerAccountRepository.php');
for(const term of ['byLogin','passwordHash','resetCustomerPassword','replacePassword','recoveryValid'])
 assert.ok(accountsRepo.includes('function '+term+'('),'M02 repository missing '+term);
for(const name of ['AuthController','AccountController','ResetController'])
 assert.match(read('src/Application/Controller/'+name+'.php'),/CustomerAccountRepository/,'M02 '+name+' still uses a global helper');

console.log('Account CSRF validation, token rotation and no-reload route verified');
