'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

for(const p of ['public/assets/shared/js/partial-actions.js','public/assets/modules/reception/js/reception.js','public/assets/modules/users/js/users.js'])
 new vm.Script(read(p),{filename:p});

const core=read('public/assets/shared/js/partial-actions.js');
assert.match(core,/root\.addEventListener\('submit'/,'delegate dynamically rendered forms');
assert.match(core,/event\.preventDefault\(\)/,'prevent browser navigation');
assert.match(core,/window\.queuePartialActions=initialize/);
assert.match(core,/credentials:'same-origin'/,'session cookies to own host only');
assert.match(core,/u\.origin!==location\.origin/,'same-origin route enforcement');
assert.match(core,/searchParams\.get\('org'\)!==root\.dataset\.org/,'tenant selector cannot be redirected across organizations');
assert.match(core,/event\.submitter/,'multi-button form action preserved');
assert.match(core,/data\.set\(pressed\.name,pressed\.value\)/);
assert.match(core,/active=true/,'prevent accidental double-submit');
assert.match(core,/document\.importNode\(fresh,true\)/,'replace affected DOM only');
assert.match(core,/for\(const name of regions\)/,'updated regions chosen by action');
assert.match(core,/\['reception-operations'\]/,'reception operation should not replace date filter');
assert.match(core,/old\.replaceWith/);
assert.doesNotMatch(core,/location\.reload\s*\(/);
assert.doesNotMatch(core,/root\.innerHTML\s*=/);
assert.match(core,/No automatic replay of a POST/,'financial safety contract');
assert.match(core,/history\.replaceState/,'URL kept in sync without navigation');
assert.match(core,/focus\(\{preventScroll:true\}\)/,'focus restored to changed booking');
const reception=read('src/views/reception-operator.php');
assert.match(reception,/id="reception-workspace"/);
assert.match(reception,/data-org="<\?=esc\(\$org\)\?>"/);
for(const key of ['reception-date','discount-requests','reception-operations'])
 assert.ok(reception.includes('data-ajax-region="'+key+'"'),key);
assert.match(read('src/views/partials/reception-operations.php'),/data-focus-key="booking-/);
const userController=read('src/Application/Controller/UsersController.php');
assert.match(userController,/superadmin\(\)/,'Only superadmins can manage user state');
assert.match(userController,/session_version|toggleDirectoryUser\(/,'User state changes must revoke sessions through repository');
const usersBoot=read('public/assets/modules/users/js/users.js');
assert.match(usersBoot,/document\.readyState==='loading'/,'Users AJAX initializes on normal deferred loading');
assert.match(usersBoot,/else boot\(\)/,'Users AJAX initializes on late dynamic script injection');
const users=read('src/views/users.php');
assert.match(users,/id="users-workspace"/);
assert.match(users,/data-ajax-region="user-directory"/);
assert.match(read('src/views/layout.php'),/partial-actions\.js/);
const php=`$_SERVER['HTTP_X_QUEUE_PARTIAL']='reception-workspace';$_GET['route']='reception';require 'src/core/http.php';echo json_encode(['validated'=>partialRoute()]);`;
const a=JSON.parse(execFileSync('php',['-r',php],{cwd:root,encoding:'utf8'}));
assert.equal(a.validated,'reception');
const wrong=php.replace('reception-workspace','users-workspace');
const b=JSON.parse(execFileSync('php',['-r',wrong],{cwd:root,encoding:'utf8'}));
assert.equal(b.validated,null,'header must match route');
const usersRoute=php.replace(/reception-workspace/g,'users-workspace').replace(/reception/g,'users');
assert.equal(JSON.parse(execFileSync('php',['-r',usersRoute],{cwd:root,encoding:'utf8'})).validated,'users');
const redir=php.replace(`echo json_encode(['validated'=>partialRoute()]);`,`redirect('/?route=reception&org=4');`);
assert.equal(JSON.parse(execFileSync('php',['-r',redir],{cwd:root,encoding:'utf8'})).redirect,'/?route=reception&org=4');
for(const doc of ['AGENTS.md','docs/UI_ASYNC_CONTRACT.fa.md','docs/PROJECT_REQUIREMENTS.fa.md'])
 assert.match(read(doc),/AJAX|بدون رفرش|partial/i);
const queueUi=read('src/views/partials/reception-operations.php');
const queueBackend=read('src/Application/Repository/QueueTicketRepository.php');
const queueService=read('src/Application/Service/ReceptionService.php');
const receptionRouter=read('src/Application/Controller/ReceptionController.php');
for(const action of ['mark_missed','requeue_missed']){
 assert.ok(queueUi.includes('value="reception_'+action+'"'),'queue UI action '+action);
 assert.ok(queueBackend.includes("'"+action+"'"),'backend queue transition '+action);
 assert.ok(queueService.includes("'"+action+"'"),'reception service action '+action);
 assert.ok(receptionRouter.includes("'"+action+"'"),'reception route action '+action);
}
assert.match(queueUi,/queue_status'\]==='called'\):\?><button class="btn" name="action" value="reception_serve"/,'serve button is displayed only after call');
console.log('Reception and users scoped partial navigation contract checks passed');

const managerBookings=read('public/assets/modules/manage-bookings/js/manage-bookings.js');
new vm.Script(managerBookings,{filename:'public/assets/modules/manage-bookings/js/manage-bookings.js'});
assert.match(managerBookings,/url\.searchParams\.get\('org'\)!==workspace\.dataset\.org/,'manager fragments must be unit-scoped');
assert.match(managerBookings,/redirect\.searchParams\.get\('org'\)!==workspace\.dataset\.org/,'manager redirects must remain within unit');
assert.match(managerBookings,/nextRoot\.querySelectorAll\(selector\)/,'manager rejects repeated server panels');
assert.match(managerBookings,/if\(!nextList\.length\)/,'missing existing manager panel is a failed response');
assert.doesNotMatch(managerBookings,/changes\.push\(\[old,null\]\)/,'manager may not remove live panels on incomplete responses');
