'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

for(const p of ['public/assets/shared/js/partial-actions.js','public/assets/modules/reports/js/reports.js','public/assets/modules/admin/js/admin.js']){
 new vm.Script(read(p),{filename:p});
}
const browser=read('public/assets/shared/js/partial-actions.js');
assert.match(browser,/root\.addEventListener\('submit'/,'intercepts locally managed GET forms');
assert.match(browser,/config\.onlyGet && method!=='GET'/,'financial POST remains normal navigation');
assert.match(browser,/blockedQueryKeys/,'export and receipt navigation is not intercepted');
const scopedGet=browser.slice(browser.indexOf("if(method==='GET'){"),browser.indexOf("}else if(method==='POST'){"));
assert.ok(scopedGet.includes("new FormData(form)")===false,'GET uses precomputed named-submit data');
assert.ok(scopedGet.indexOf("blockedQueryKeys")>=0&&scopedGet.indexOf("blockedQueryKeys")<scopedGet.indexOf("event.preventDefault()"),
 'export button values must bypass interception before preventing native GET');
assert.match(browser,/preview.get\('action'\)|mutation=String\(data.get\('action'\)/,'POST must resolve submitted operation explicitly');

assert.match(browser,/config\.historyPush/,'filter navigation uses history without reload');
assert.match(browser,/addEventListener\('popstate'/,'browser back works without reload');
assert.match(browser,/document\.importNode\(fresh,true\)/,'affected panels replaced locally');
assert.match(browser,/roots\.length!==1/,'duplicate or missing partial roots rejected');
assert.match(browser,/next\.dataset\.org!==root\.dataset\.org/,'cross-organization partial response rejected before mutation');
assert.doesNotMatch(browser,/location\.reload\s*\(/);
assert.match(browser,/u\.searchParams\.get\('org'\)\|\|'0'/,'report tenant identity cannot change within the same page');
const configReports=read('public/assets/modules/reports/js/reports.js');
assert.match(configReports,/onlyGet:true/);
assert.match(configReports,/blockedQueryKeys:\['format'\]/);
assert.match(configReports,/report-filter','report-results/);
const configAdmin=read('public/assets/modules/admin/js/admin.js');
assert.match(configAdmin,/actionRegions/,'admin POSTs update only allowlisted dependent regions');
assert.match(configAdmin,/blockedQueryKeys:\['export','receipt','refund_receipt'\]/);
assert.match(configAdmin,/regions:\['subscription-revenue'\]/);
const reportController=read('src/Application/Controller/ReportsController.php');
assert.match(reportController,/appointmentReports->scope\(\$org\)/,'ReportsController validates tenant scope');
assert.match(reportController,/appointmentReports->data\(\$org/,'ReportsController owns report rendering');
assert.match(reportController,/private readonly \\Closure \$databaseFactory/,'reports use lazy request-scoped Database composition');
assert.doesNotMatch(reportController,/fromCurrentConnection\s*\(/,'reports cannot construct hidden Database wrappers');
assert.match(reportController,/new PaymentReportsRepository\(\$database\)/,'payment reports reuse the request Database');
assert.match(reportController,/new ManualReceiptReportsRepository\(\$database, \$appointmentReports\)/,'manual receipt reports reuse the same request Database');
assert.match(read('src/Application/Service/ReportCsvExportService.php'),/appointments\(PDOStatement \$rows\)/,'appointment CSV streams rows from the injected repository');

assert.ok(!fs.existsSync(path.join(root,'src/controllers/reports.php')),'Legacy report controller wrapper must remain removed');
const reportView=read('src/views/reports.php');
for(const part of ['id="reports-workspace"','data-ajax-region="report-filter"','data-ajax-region="report-results"','data-focus-key="report-submit"'])
 assert.ok(reportView.includes(part),part);
const adminView=read('src/views/admin.php');
const sub=read('src/views/partials/subscription-revenue.php');
assert.match(adminView,/id="admin-workspace"/);
assert.match(sub,/data-ajax-region="subscription-revenue"/);
assert.match(sub,/data-focus-key="subscriptions-filter"/);
assert.match(read('src/views/layout.php'),/'reports','admin'/);
assert.match(read('public/index.php'),/'reports','admin'/);

function check(route,header,params={},method='GET'){
 const vars=Object.entries(params).map(([k,v])=>`$_GET[${JSON.stringify(k)}]=${JSON.stringify(v)};`).join('');
 const src=`$_GET['route']=${JSON.stringify(route)};$_SERVER['REQUEST_METHOD']=${JSON.stringify(method)};$_SERVER['HTTP_X_QUEUE_PARTIAL']=${JSON.stringify(header)};${vars}require 'src/core/http.php';echo json_encode(['route'=>partialRoute()]);`;
 return JSON.parse(execFileSync('php',['-r',src],{cwd:root,encoding:'utf8'})).route;
}
assert.equal(check('reports','reports-workspace',{org:'2'}),'reports');
assert.equal(check('reports','admin-workspace'),null);
assert.equal(check('reports','reports-workspace',{format:'csv'}),null);
assert.equal(check('reports','reports-workspace',{format:'payments-csv'}),null);
assert.equal(check('reports','reports-workspace',{format:'manual-receipts-csv'}),null);\nassert.equal(check('reports','reports-workspace',{format:'sms-csv'}),null);
assert.equal(check('reports','reports-workspace',{},'POST'),null);
assert.equal(check('admin','admin-workspace',{sub_from:'2026-01-01'}),'admin');
assert.equal(check('admin','reports-workspace'),null);
assert.equal(check('admin','admin-workspace',{export:'subscriptions'}),null);
assert.equal(check('admin','admin-workspace',{receipt:'8'}),null);
assert.equal(check('admin','admin-workspace',{refund_receipt:'8'}),null);
assert.equal(check('admin','admin-workspace',{},'POST'),null);
const smsController=read('src/Application/Controller/ReportsController.php');
assert.match(smsController,/format'\\] \\?\\? ''\\) === 'sms-csv'/,'SMS export route is explicit');
assert.match(smsController,/SmsReportsRepository\\(\\$database\\)\\)->exportRows\\(\\$org, \\$from, \\$to\\)/,'SMS export uses the authorized tenant/date scope');
const smsRepository=read('src/Application/Repository/SmsReportsRepository.php');
assert.match(smsRepository,/function exportRows\\(int \\$org,string \\$from,string \\$to\\)/);
assert.match(smsRepository,/AppointmentReportsRepository\\(\\$this->database\\)\\)->scope\\(\\$org\\)/,'SMS export reuses tenant authorization');
assert.match(smsRepository,/n\\.event_type,n\\.status,n\\.attempts/,'SMS export excludes phone numbers and message bodies');
assert.match(read('src/Application/Service/ReportCsvExportService.php'),/function sms\\(PDOStatement \\$rows\\)/,'SMS CSV streams the full result');
assert.match(read('src/views/partials/sms-report.php'),/format'=>'sms-csv'/,'SMS report exposes the CSV download');
console.log('Scoped AJAX reports, CSV bypass, partialRoute, history and access guards verified');
