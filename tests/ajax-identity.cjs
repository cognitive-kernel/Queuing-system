'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

new vm.Script(read('public/assets/modules/identity/js/identity.js'),{filename:'identity.js'});
const client=read('public/assets/modules/identity/js/identity.js');
for(const snippet of ["'otp','reset'","'X-Queue-Partial':'identity-workspace'","new FormData(form)","if(busy)return","identity-form","'GET'","'POST'","window.location.assign","committed||disabled[i]","resetCaptcha()"])
 assert.ok(client.includes(snippet),'missing guarded identity behavior '+snippet);
assert.doesNotMatch(client,/location\.reload\s*\(/);
assert.match(client,/\['reset','login'\]/,'recovery navigation only to reset or login');
assert.match(client,/\['register'\]/,'OTP send navigates only to register');
assert.match(client,/containers\.length!==1/,'reject duplicate identity workspace containers');
assert.match(client,/currentForms\.length!==1\|\|freshForms\.length!==1/,'reject missing or duplicate identity forms');
assert.match(client,/currentForms\[0\]\.replaceWith\(replacement\)/,'only identity form is replaced after validation');
assert.match(client,/const scrollX=window\.scrollX,scrollY=window\.scrollY/,'recovery viewport captured before scoped form replacement');
assert.match(client,/window\.scrollTo\(scrollX,scrollY\)/,'recovery viewport restored after scoped form replacement');
for(const p of ['src/views/otp.php','src/views/reset.php']){
 const view=read(p);
 assert.match(view,/id="identity-workspace"/);
 assert.match(view,/data-ajax-region="identity-form"/);
 assert.match(view,/csrfField\(\)/);
}
assert.ok(read('src/views/layout.php').includes('/assets/modules/identity/js/identity.js'),'Identity module asset must be loaded on OTP and reset routes');
assert.match(read('public/index.php'),/'book','reset','reception'/);
const otp=read('src/Application/Controller/OtpController.php');
const reset=read('src/Application/Controller/ResetController.php');
assert.match(otp,/class OtpController implements Controller/);
assert.match(reset,/class ResetController implements Controller/);
assert.doesNotMatch(otp,/\/pages\/otp\.php/,'OTP controller must not include legacy route adapter');
assert.doesNotMatch(reset,/\/pages\/reset\.php/,'Recovery controller must not include legacy route adapter');
assert.match(otp,/checkChallenge\(\)/);
assert.match(reset,/checkChallenge\(\)/);
assert.match(reset,/private readonly \\Closure \$databaseFactory/,'password reset uses a lazy Database factory');
assert.doesNotMatch(reset,/fromCurrentConnection\s*\(/,'password reset cannot create hidden Database wrappers');

assert.match(reset,/in_array\(\$_POST\['action'\]\s*\?\?\s*null,\s*\['send',\s*'reset'\],\s*true\)/,'explicit action allowlist before verification');
assert.match(reset,/verifyOtp\(/);
assert.match(reset,/session_regenerate_id\(true\)/);
assert.match(read('src/Application/Http/Middleware.php'),/if \(\$request->method === 'POST'\)[\s\S]*?checkCsrf\(\)/);
const php=(route,header,method)=>{
 const code=`$_GET['route']=${JSON.stringify(route)};$_SERVER['HTTP_X_QUEUE_PARTIAL']=${JSON.stringify(header)};$_SERVER['REQUEST_METHOD']=${JSON.stringify(method)};require 'src/core/http.php';echo json_encode(['route'=>partialRoute()]);`;
 return JSON.parse(execFileSync('php',['-r',code],{cwd:root,encoding:'utf8'})).route;
};
assert.equal(php('otp','identity-workspace','POST'),'otp');
assert.equal(php('otp','identity-workspace','GET'),null);
assert.equal(php('reset','identity-workspace','POST'),'reset');
assert.equal(php('reset','identity-workspace','GET'),'reset');
assert.equal(php('reset','auth-workspace','GET'),null);
assert.equal(php('login','identity-workspace','POST'),null);
assert.equal(php('subscription','identity-workspace','POST'),null);
console.log('OTP and recovery same-origin POST/GET fragments, CSRF, challenge and action security validated');
