'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

for(const p of ['public/assets/shared/js/partial-actions.js','public/assets/modules/manage/js/manage.js',
 'public/assets/shared/js/location-map.js','public/assets/shared/js/location-picker.js']){
 new vm.Script(read(p),{filename:p});
}
const view=read('src/views/manage.php');
const panels=[
 'organization-identity','profile-form','social-form','scheduling-policy','schedule-form',
 'schedule-tables','organization-breaks','sms-templates','integrations','integration-policy',
 'tariffs','service-types','provider-specialties','providers','referral-policy',
 'provider-services','bookable-resources','queue-displays'
];
assert.ok(view.includes('id="manage-workspace"'), 'must have a stable manager root');
assert.ok(view.includes('data-org="'), 'must bind manager tenant to the root');
for(const panel of panels)assert.ok(view.includes('data-ajax-region="'+panel+'"'),panel);
const code=read('public/assets/modules/manage/js/manage.js');
for(const action of ['profile','logo','public_profile','weekly','override','delete_weekly',
 'social_links','scheduling_policy','break_create','reminder_settings','sms_templates','integrations','tariff_create','service_create',
 'specialty_assign','provider_enable','provider_absence','resource_create',
 'cross_unit_service_mapping_save','cross_unit_service_mapping_remove',
 'referral_policy_save','display_create','display_edit','display_revoke']){
 assert.ok(code.includes(action+':'), 'missing panel mapping for '+action);
}
assert.match(code,/public_profile:\['profile-form'\]/,'Public profile must update the profile panel only');
assert.match(code,/social_links:\['social-form'\]/,'Social links must update their own panel only');
assert.match(code,/reminder_settings:\['sms-templates'\]/,'Reminder setting must not refresh entire document');
assert.match(code,/sms_templates:\['sms-templates'\]/,'SMS templates must only refresh notification panel');
assert.match(code,/scheduling_policy:\['scheduling-policy'\]/,'Scheduling policy must update its panel only');
assert.match(code,/referral_policy_save:\['referral-policy'\]/,'Referral policy must update its panel only');
assert.match(code,/cross_unit_service_mapping_save:\['service-types'\]/,'Manual service mapping must update only the service panel');
assert.match(code,/cross_unit_service_mapping_remove:\['service-types'\]/,'Removing manual service mapping must update only the service panel');
assert.match(code,/weekly:\['schedule-tables'\]/,'Weekly schedule change must update schedule table only');

assert.match(code,/window\.queueManageEnhance=enhance/);
assert.match(code,/actionRegions,focusRegion:true/);
assert.match(read('public/assets/shared/js/location-map.js'),/window\.queueLocationMapEnhance=enhance/);
assert.match(read('public/assets/shared/js/location-picker.js'),/window\.queueLocationPickerEnhance=enhance/);
const partial=read('public/assets/shared/js/partial-actions.js');
assert.match(partial,/config\.route==='manage'/);
assert.match(partial,/config\.actionRegions\?\.\[mutation\]/,'unknown mutation must be guarded before fetch');
assert.match(partial,/عملیات برای به‌روزرسانی جزئی مجاز نیست/,'unknown mutation must be blocked without full-page navigation');
assert.match(partial,/form\.closest\('\[data-ajax-region\]'\)/);
assert.match(partial,/getRegionsForGet\(link\)/,'Manager link must update own section');
assert.match(partial,/getRegionsForGet\(form\)/,'Manager filter must update own section');
assert.match(partial,/event\.preventDefault\(\)/);
assert.match(partial,/document\.importNode\(fresh,true\)/);
assert.doesNotMatch(partial,/location\.reload\s*\(/);
assert.match(partial,/window\.queueManageEnhance\(root\)/);
assert.match(partial,/window\.queueLocationPickerEnhance\(root\)/);
assert.match(partial,/window\.queueLocationMapEnhance\(root\)/);
assert.match(read('src/views/layout.php'),/'manage','account','dashboard','book','reception'/);
assert.match(read('public/index.php'),/'manage-bookings','manage','account','dashboard','book','reset','reception'/);
const php=(route,header,method='GET')=>{
 const s=`$_GET['route']=${JSON.stringify(route)};$_SERVER['HTTP_X_QUEUE_PARTIAL']=${JSON.stringify(header)};$_SERVER['REQUEST_METHOD']=${JSON.stringify(method)};require 'src/core/http.php';echo json_encode(['route'=>partialRoute()]);`;
 return JSON.parse(execFileSync('php',['-r',s],{cwd:root,encoding:'utf8'})).route;
};
assert.equal(php('manage','manage-workspace'),'manage');
assert.equal(php('manage','manage-workspace','POST'),'manage');
assert.equal(php('manage','users-workspace'),null);
assert.equal(php('admin','manage-workspace'),null);
assert.equal(php('manage-bookings','manager-workspace'),'manage-bookings');
assert.match(read('AGENTS.md'),/Mandatory AJAX\/partial-update/);
assert.match(read('docs/UI_ASYNC_CONTRACT.fa.md'),/manage/);
console.log('Management panel AJAX contract, tenant, legacy rebind and CSRF-preserving routes verified');

assert.ok(read('src/Application/Controller/ManagePostController.php').includes('QueueDisplayManagementService($this->database))->update($org,$_POST)'),'Queue display POST must use the route-injected database');
assert.ok(read('src/Application/Controller/ManageController.php').includes('QueueDisplaysRepository($database)'),'Queue display reads must use the injected database');
assert.match(read('src/views/partials/queue-displays.php'),/name="announcement_seconds"/);
assert.match(read('src/views/partials/queue-displays.php'),/value="display_edit"/);
