'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');

for(const p of ['public/assets/modules/book/js/book.js','public/assets/modules/dashboard/js/dashboard.js','public/assets/shared/js/partial-actions.js'])
 new vm.Script(read(p),{filename:p});
const dashboard=read('src/views/dashboard.php');
assert.match(dashboard,/id="dashboard-workspace"/);
for(const name of ['customer-bookings','customer-payments'])
 assert.ok(dashboard.includes('data-ajax-region="'+name+'"'),name);
assert.match(dashboard,/route\('cancel'\)/,'cancel form must target existing protected endpoint');
const cancel=read('src/Application/Controller/CancelController.php');
assert.ok(cancel.indexOf('checkCsrf();')>cancel.indexOf('$u = \\requireUser();'),'CSRF is validated');
assert.ok(cancel.indexOf('checkCsrf();')<cancel.indexOf('cancelCustomerBooking('),'CSRF before mutation');
assert.match(cancel,/cancelCustomerBooking\(/,'preserve transactional mutation');
const client=read('public/assets/modules/dashboard/js/dashboard.js');
for(const phrase of ["['cancel']","['dashboard']","'customer-bookings','customer-payments'","credentials:'same-origin'","'X-Queue-Partial':'dashboard-workspace'",'new FormData(form)','event.preventDefault()'])
 assert.ok(client.includes(phrase),'missing '+phrase);
assert.doesNotMatch(client,/location\.reload\s*\(/);
assert.match(client,/const scrollX=window\.scrollX,scrollY=window\.scrollY/,'dashboard must capture viewport before scoped region replacement');
assert.match(client,/window\.scrollTo\(scrollX,scrollY\)/,'dashboard must restore viewport after scoped region replacement');
assert.match(client,/if\(busy\)return/,'prevent duplicate submits');
const directBooking=read('src/Application/Controller/BookController.php');
assert.ok(directBooking.includes('new OrganizationDirectoryRepository($this->database)'),'direct book must use the injected tenant repository');
assert.ok(!directBooking.includes('fromCurrentConnection()')&&!directBooking.includes('new \\Queue\\Infrastructure\\Database(\\db())'),'direct book must not create hidden database connections');
assert.ok(directBooking.includes('BookingPrice::calculate('),'direct book must retain price calculation');
assert.ok(!directBooking.includes('/pages/book.php'),'book cannot include legacy route adapter');
const booking=read('src/views/book.php');
assert.match(booking,/id="book-workspace"/);
assert.match(booking,/data-org=/);
assert.match(booking,/data-ajax-region="booking-date"/);
assert.match(booking,/data-ajax-region="booking-slots"/);
assert.match(booking,/route\('reserve'\)/,'checkout remains standard navigation');
const filter=read('public/assets/modules/book/js/book.js');
assert.match(filter,/onlyGet:true,historyPush:true/,'only GET date filters become AJAX');
assert.match(read('public/assets/shared/js/partial-actions.js'),/config\.route==='book'/);
assert.match(read('public/assets/shared/js/partial-actions.js'),/if\(!routeUrl\(target\)\)/,'recheck tenant after GET form inputs');
const php=(route,header,method)=>{
 const code=`$_GET['route']=${JSON.stringify(route)};$_SERVER['HTTP_X_QUEUE_PARTIAL']=${JSON.stringify(header)};$_SERVER['REQUEST_METHOD']=${JSON.stringify(method)};require 'src/core/http.php';echo json_encode(['route'=>partialRoute()]);`;
 return JSON.parse(execFileSync('php',['-r',code],{cwd:root,encoding:'utf8'})).route;
};
assert.equal(php('book','book-workspace','GET'),'book');
assert.equal(php('book','book-workspace','POST'),null);
assert.equal(php('dashboard','dashboard-workspace','GET'),'dashboard');
assert.equal(php('dashboard','dashboard-workspace','POST'),null);
assert.equal(php('cancel','dashboard-workspace','POST'),'cancel');
assert.equal(php('cancel','dashboard-workspace','GET'),null);
assert.equal(php('cancel','book-workspace','POST'),null);
assert.equal(php('reserve','book-workspace','POST'),'reserve');
assert.equal(php('reserve','book-workspace','GET'),null);
assert.equal(php('reserve','dashboard-workspace','POST'),null);
const free=read('src/Application/Controller/ReserveController.php');
assert.ok(free.indexOf("partialRoute() === 'reserve' &&") < free.indexOf('new PaymentHoldService('),
 'a paid booking cannot start a payment hold on an AJAX request');
assert.match(free,/private readonly \\Closure \$databaseFactory/,'reservation receives a lazy Database factory');
assert.doesNotMatch(free,/fromCurrentConnection\s*\(/,'reservation cannot create hidden Database wrappers');
assert.match(free,/new BookingService\(\$database, \$repository/,'free booking service reuses the request Database and Repository');
const createAt=free.indexOf('new BookingService($database, $repository');
assert.ok(createAt>=0 && createAt<free.indexOf("'reference' => $ref"),
 'only a committed booking returns a reference');
assert.match(free,/policy\['mode'\]!=='free' && !\$freeService/,
 'server revalidates the pricing policy and free selection');
const choices=read('src/views/book.php');
assert.match(choices,/data-ajax-free=/,'each selectable time declares whether AJAX is free');
const reserveClient=read('public/assets/modules/book/js/book.js');
for(const snippet of ["dataset.ajaxFree!=='1'","'X-Queue-Partial':'book-workspace'","new FormData(form)","'booking-slots'","'book'","'reserve'","if(busy)return","committed||uncertain"])
 assert.ok(reserveClient.includes(snippet),'missing free reservation guard '+snippet);
assert.doesNotMatch(reserveClient,/location\.reload\s*\(/);
assert.match(read('src/Application/Http/Middleware.php'),/if \(\$request->method === 'POST'\)[\s\S]*?checkCsrf\(\)/,
 'global middleware verifies CSRF for free and paid bookings');
assert.equal(php('topup','dashboard-workspace','POST'),null);
assert.match(read('public/index.php'),/'dashboard','book'/);
assert.match(read('src/views/layout.php'),/'dashboard','book'/);
const queueRepository=read('src/Application/Repository/CustomerBookingsRepository.php');
assert.match(queueRepository,/function queuePositions\(int \$customerId\)/);
assert.match(queueRepository,/b\.customer_id=\?/);
assert.match(queueRepository,/ahead\.provider_id <=> mine\.provider_id/);
assert.match(queueRepository,/ahead\.organization_id=mine\.organization_id/);
assert.match(queueRepository,/ahead\.status='waiting'/);
assert.match(queueRepository,/ahead\.id<mine\.id/);
assert.match(queueRepository,/estimated_wait_minutes/);
assert.match(dashboard,/برآورد انتظار/);
assert.match(dashboard,/estimated_wait_minutes/);
assert.match(read('src/Application/Controller/DashboardController.php'),/\$bookings->queuePositions\(\(int\) \$u\['id'\]\)/,'queue positions must use the injected shared database repository');
assert.match(dashboard,/data-queue-refresh/);
assert.match(dashboard,/customerQueuePositions|queuePositions/);
assert.match(client,/\[data-queue-refresh\]/);
assert.match(client,/method:'GET',credentials:'same-origin'/);
assert.match(client,/function validatedRegions\(html,names\)/,'validate complete fragment set');
assert.match(client,/freshRoot\.dataset\.org!==root\.dataset\.org/,'dashboard rejects cross-tenant fragments before mutation');
assert.equal((client.match(/redirect:'error'/g)||[]).length,4,'all customer and superadmin dashboard fetches reject HTTP redirects');
assert.match(client,/old\.length!==1\|\|fresh\.length!==1/,'reject missing or duplicate dashboard fragments');
assert.match(client,/changes\.push\(\[old\[0\],document\.importNode\(fresh\[0\],true\)\]\)/,'prepare replacements before any mutation');
assert.match(client,/applyRegions\(validatedRegions\(data\.html,\['customer-bookings'\]\)\)/,'queue refresh uses validated fragment');
assert.match(client,/applyRegions\(validatedRegions\(next\.html,\['customer-bookings','customer-payments'\]\)\)/,'cancel refresh validates both dependent panels');

const systemDashboard=read('src/views/system-dashboard.php');
assert.match(systemDashboard,/id="system-dashboard-workspace"/);
assert.match(systemDashboard,/data-ajax-region="system-dashboard-metrics"/);
assert.match(systemDashboard,/data-system-metrics-refresh/);
assert.match(read('public/assets/modules/dashboard/js/dashboard.js'),/function bootSystemDashboard\(root\)/);
assert.match(read('public/assets/modules/dashboard/js/dashboard.js'),/headers:\{'X-Queue-Partial':'dashboard-workspace','Accept':'application\/json'\}/);
assert.match(read('public/assets/modules/dashboard/js/dashboard.js'),/redirect:'error'/);
assert.match(read('public/index.php'),/'dashboard','book'/);

console.log('Customer and superadmin dashboard partial navigation contracts passed');
