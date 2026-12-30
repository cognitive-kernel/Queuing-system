'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

const js=read('public/assets/modules/manage-bookings/js/manage-bookings.js');
const shared=read('public/assets/shared/js/app.js');
const picker=read('public/assets/shared/js/datepicker.js');
for(const [name,source] of [['manager',js],['shared',shared],['datepicker',picker]]){
 new vm.Script(source,{filename:name+'.js'});
}
assert.match(js,/workspace\.addEventListener\('submit'/,'intercepts delegated manager forms');
assert.match(js,/event\.preventDefault\(\)/,'prevents full-page form navigation');
assert.match(js,/window\.location\.origin/,'same-origin boundary');
assert.match(js,/readJson\(response\)/,'JSON response validation');
assert.match(js,/data\.set\(submitter\.name,submitter\.value\)/,'multi-action submit buttons retain pressed action');
assert.match(js,/document\.importNode\(nextList\[0\],true\)/,'validated localized DOM replacement');
assert.match(js,/if\(!nextList\.length\)/,'incomplete server response is rejected before replacement');
assert.match(js,/if\(!oldList\.length\)throw new Error/,'new unexpected server region is rejected before replacement');
assert.match(js,/unregistered_mutation|به‌روزرسانی جزئی مجاز نیست/,'unknown manager mutations fail closed');
assert.match(js,/roots\.length!==1/,'duplicate manager workspaces are rejected');
assert.match(js,/nextRoot\.dataset\.org!==workspace\.dataset\.org/,'cross-tenant manager responses are rejected');
assert.match(js,/old\.replaceWith/,'only the affected region is replaced');
assert.match(js,/const scrollX=window\.scrollX,scrollY=window\.scrollY/,'manager viewport captured before region swap');
assert.match(js,/window\.scrollTo\(scrollX,scrollY\)/,'manager viewport restored after region swap');
assert.doesNotMatch(js,/location\.reload\s*\(/,'no reload of entire page');
assert.doesNotMatch(js,/workspace\.innerHTML\s*=/,'no wholesale workspace reset');
assert.match(js,/busy=true/,'guard duplicate submit');
assert.match(js,/credentials:'same-origin'/,'carry session cookies to same-origin only');
assert.equal((js.match(/redirect:'error'/g)||[]).length,3,'all manager GET and POST fetches must reject implicit HTTP redirects');
assert.match(js,/method:'POST'/,'POSTs retain server CSRF validation');
assert.match(js,/suppliedRoute=data\.get\('route'\),suppliedOrg=data\.get\('org'\)/,'Manager POST must validate hidden route and tenant');
assert.match(js,/String\(suppliedOrg\)!==workspace\.dataset\.org/,'Manager forged tenant cannot be posted');
assert.match(shared,/window\.queueEnhance=enhance/,'confirmation and date render handlers can be rebound');
assert.match(picker,/window\.queueDatepickerEnhance=enhance/,'Jalali calendar is reinitialized after a partial update');

const panels={
 'src/views/partials/manager-calendar.php':'calendar',
 'src/views/partials/operator-roles.php':'operator-roles',
 'src/views/partials/reception-accounts.php':'reception-accounts',
 'src/views/partials/bank-statement-import.php':'bank-statements',
 'src/views/partials/statement-disputes.php':'statement-disputes',
 'src/views/partials/refund-obligations.php':'refund-obligations',
 'src/views/partials/manual-receipt-reviews.php':'manual-reviews',
 'src/views/partials/manual-receipt-corrections.php':'manual-corrections',
 'src/views/partials/reception.php':'reception',
 'src/views/partials/booking-notifications.php':'notifications'
};
for(const [file,region] of Object.entries(panels)){
 assert.ok(read(file).includes('data-ajax-region="'+region+'"'),file+' must have a stable AJAX region');
}
const managerController=read('src/Application/Controller/ManageBookingsController.php');
const managerReadController=read('src/Application/Controller/ManageBookingsReadController.php');
const managerPostController=read('src/Application/Controller/ManageBookingsPostController.php');
assert.match(managerController,/ManageBookingsPostController/,'manager route delegates POST actions to its owned handler');
assert.match(managerPostController,/BookingMutationService\(/,'manager booking mutations stay inside the dedicated module controller');
assert.match(managerReadController,/BookingNotificationsRepository/,'SMS retry and read use owned repository without changing partial navigation');
assert.match(js,/['\"]notifications['\"]/,'notifications remain an independently refreshed region');
assert.match(managerController,/\$request->method === 'POST'/,'manager requires validated request method');
assert.ok(!fs.existsSync(path.join(root,'src/controllers/manage-bookings.php')),'obsolete manager wrapper must not reappear');
const view=read('src/views/manage-bookings.php');
assert.match(view,/id="manager-workspace"/);
assert.match(view,/data-partial-root data-org=/,'the real manager root must expose its tenant for AJAX interception');
assert.match(view,/data-ajax-region="bookings"/);
assert.match(read('public/index.php'),/partialRoute\(\)/,'only validated per-route opt-in requests receive JSON fragments');
assert.match(read('src/core/http.php'),/HTTP_X_QUEUE_PARTIAL/,'opt-in is validated by the HTTP helper');
assert.match(read('src/core/http.php'),/JSON_UNESCAPED_UNICODE/,'partial redirects preserve Persian messages');
const php="$_SERVER['HTTP_X_QUEUE_PARTIAL']='manager-workspace';$_GET['route']='manage-bookings';require 'src/core/http.php';redirect('/?route=manage-bookings&org=1');";
const output=execFileSync('php',['-r',php],{cwd:root,encoding:'utf8'});
assert.equal(JSON.parse(output).redirect,'/?route=manage-bookings&org=1');
assert.match(read('AGENTS.md'),/partial|بدون رفرش|AJAX/i,'future development contract enforces partial updates');
assert.match(read('docs/PROJECT_REQUIREMENTS.fa.md'),/AJAX/i);
const managerReception=read('src/views/partials/reception.php');
const operatorReception=read('src/views/partials/reception-operations.php');
for(const action of ['reception_mark_missed','reception_requeue_missed']){
 assert.ok(managerReception.includes('value="'+action+'"'),'manager reception missing action '+action);
 assert.ok(operatorReception.includes('value="'+action+'"'),'operator reception missing action '+action);
}
assert.ok(managerReception.includes("$entry['queue_status']==='called'):?><button class=\"btn\" name=\"action\" value=\"reception_serve\""),'manager only offers service after call');
assert.ok(js.includes("action.startsWith('reception_')") && js.includes("'reception'"),'manager partial refresh remains scoped to reception');
assert.match(js,/if\(action==='transfer_cross_unit'\)return \['calendar','bookings','notifications'\]/,'cross-unit transfer refreshes only its affected regions');
assert.match(js,/if\(action==='assign_provider'\)return \['calendar','bookings','notifications'\]/,'provider reassignment refreshes booking, calendar and notification dependencies only');
assert.match(js,/if\(action==='assign_resource'\)return \['calendar','bookings'\]/,'resource reassignment refreshes booking and calendar only');
assert.match(js,/if\(action==='refer_group'\)return \['calendar','bookings','group-referral','notifications'\]/,'group referral refreshes its own dependent regions');
assert.match(js,/\['move','cancel','assign_provider','assign_resource','refer_group','transfer_cross_unit','statement_import'/,'cross-unit transfer is explicitly allowed by the local POST action guard');
assert.match(view,/name="destination_provider_id"/,'manager can override automatic provider selection during cross-unit transfer');
assert.ok(view.includes('name="customer_consent" value="1"'),'same-unit move form can record consent for automatic provider fallback');
assert.ok(read('src/views/partials/manager-calendar.php').includes('name="customer_consent" value="1"'),'calendar move form can record consent for automatic provider fallback');
assert.ok(managerPostController.includes("$customerConsentRecorded=($_POST['customer_consent']??'')==='1';"),'manager POST handler passes explicit customer consent to the mutation service');
assert.ok(managerPostController.includes('null,$customerConsentRecorded'),'manager move keeps customer actor separate from consent flag');
assert.ok(read('src/Application/Service/BookingMutationService.php').includes('booking.provider_auto_rematched_on_move'),'automatic provider rematch is audited');
assert.match(view,/data-cross-unit-provider/,'cross-unit provider choices are scoped to the selected destination');
assert.match(view,/name="destination_resource_id"/,'manager can override automatic resource selection during cross-unit transfer');
assert.match(view,/data-cross-unit-resource/,'cross-unit resource choices are scoped to the selected destination');
assert.match(js,/initializeCrossUnitForms/,'cross-unit provider and resource choices react to destination selection');
assert.match(view,/name="resource_id"/,'manager can select an available resource');
assert.match(view,/name="expected_resource"/,'resource assignment rejects stale manager forms');
assert.match(view,/value="assign_resource"/,'resource assignment is a real manager action');
assert.match(view,/name="reason"/,'manual provider and resource changes collect a reason');
assert.match(read('src/views/partials/group-referral.php'),/name="reason"[^>]+required/,'group referral requires a correction reason');
console.log('AJAX manager, reception state and no-reload contracts passed');
