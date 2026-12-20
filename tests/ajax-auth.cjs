'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

new vm.Script(read('public/assets/modules/auth/js/auth.js'),{filename:'auth.js'});
const client=read('public/assets/modules/auth/js/auth.js');
for(const snippet of ["'login'","'register'","'auth-workspace'","new FormData(form)","credentials:'same-origin'","window.location.assign","if(busy)return","turnstile.reset()"])
 assert.ok(client.includes(snippet),'auth client missing '+snippet);
assert.doesNotMatch(client,/location\.reload\s*\(/);
assert.match(client,/\['dashboard','account'\]/,'only authenticated local destinations accepted');
assert.match(client,/if\(next.origin!==location.origin/,'external redirects rejected');
const view=read('src/views/auth.php');
assert.match(view,/id="auth-workspace"/);
assert.match(view,/data-ajax-region="identity-form"/);
assert.match(view,/csrfField\(\)/);
const controller=read('src/Application/Controller/AuthController.php');
assert.match(controller,/checkChallenge\(\)/,'CAPTCHA remains mandatory');
assert.match(controller,/private readonly \\Closure \$databaseFactory/,'authentication uses a lazy Database factory');
assert.doesNotMatch(controller,/fromCurrentConnection\s*\(/,'authentication cannot create hidden Database wrappers');

assert.match(controller,/session_regenerate_id\(true\)/,'session fixation protection remains');
assert.match(controller,/unset\(\$_SESSION\['csrf'\]\)/,'new session rotates CSRF');
assert.match(read('src/Application/Http/Middleware.php'),/if \(\$request->method === 'POST'\)[\s\S]*?checkCsrf\(\)/,'global CSRF remains');
const php=(route,header,method)=>{
 const code=`$_GET['route']=${JSON.stringify(route)};$_SERVER['HTTP_X_QUEUE_PARTIAL']=${JSON.stringify(header)};$_SERVER['REQUEST_METHOD']=${JSON.stringify(method)};require 'src/core/http.php';echo json_encode(['route'=>partialRoute()]);`;
 return JSON.parse(execFileSync('php',['-r',code],{cwd:root,encoding:'utf8'})).route;
};
for(const route of ['login','register']){
 assert.equal(php(route,'auth-workspace','POST'),route);
 assert.equal(php(route,'auth-workspace','GET'),null);
 assert.equal(php(route,'book-workspace','POST'),null);
}
assert.equal(php('reset','auth-workspace','POST'),null);
assert.equal(php('otp','auth-workspace','POST'),null);
assert.equal(php('logout','auth-workspace','POST'),null);
assert.match(read('src/core/routes.php'),/'login'=>'auth'/);
assert.match(read('src/core/routes.php'),/'register'=>'auth'/);
console.log('Authentication AJAX POST route, CSRF, CAPTCHA, session rotation and safe redirect contracts passed');
