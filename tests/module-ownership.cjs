'use strict';
const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');

const root=path.resolve(__dirname,'..');
const inventory=JSON.parse(fs.readFileSync(path.join(root,'docs/M15_FILE_OWNERSHIP.json'),'utf8'));
assert.equal(inventory.schema_version,1,'Unknown ownership manifest schema');
assert.ok(Array.isArray(inventory.entries),'Ownership entries must be an array');
const validOwner=/^(?:M(?:0[1-9]|1\d|2[01])|foundation)$/;
const validState=new Set(['namespaced','modular','supported','migration-review']);
const byPath=new Map();
for(const entry of inventory.entries){
 assert.equal(typeof entry.path,'string','File path required');
 assert.match(entry.path,/^(?:src\/.*\.php|public\/assets\/.*\.(?:css|js))$/,'Only PHP sources and scoped assets belong in the manifest');
 assert.ok(!entry.path.includes('..')&&!path.isAbsolute(entry.path),'Path must be relative and safe');
 assert.match(entry.owner,validOwner,entry.path+' has no valid accountable owner');
 assert.ok(validState.has(entry.state),entry.path+' has an invalid lifecycle state');
 assert.ok(typeof entry.layer==='string'&&entry.layer.length>0,entry.path+' has no layer');
 assert.ok(!byPath.has(entry.path),'Duplicate inventory entry: '+entry.path);
 byPath.set(entry.path,entry);
 if(entry.path.startsWith('src/Application/')){
  assert.equal(entry.state,'namespaced',entry.path+' should be classified as namespaced');
  assert.match(entry.layer,/^psr4-/,entry.path+' must document the namespaced layer');
 }else if(entry.path.startsWith('public/assets/')){
  assert.equal(entry.state,'modular',entry.path+' must be classified as modular');
  const rel=entry.path.slice('public/assets/'.length).split('/');
  if(rel[0]==='shared'){
   assert.equal(entry.owner,'foundation',entry.path+' must belong to shared foundation');
   assert.ok(['css','js'].includes(rel[1]),entry.path+' must be in shared css/js');
  }else{
   assert.equal(rel[0],'modules',entry.path+' must be in shared or modules');
   assert.match(entry.owner,/^M\d{2}$/,entry.path+' must have a concrete module owner');
   assert.ok(['css','js'].includes(rel[2]),entry.path+' must use css/js subfolder');
   assert.equal(rel.length,4,entry.path+' module layout depth changed');
   assert.equal(rel[3],rel[1]+'.'+rel[2],entry.path+' does not follow module asset naming');
  }
 }
}
const actual=[];
function walk(dir){
 if(!fs.existsSync(path.join(root,dir)))return;
 for(const item of fs.readdirSync(path.join(root,dir),{withFileTypes:true})){
  const rel=path.posix.join(dir,item.name);
  if(item.isDirectory())walk(rel);
  else if(item.isFile()&&(dir.startsWith('src')&&rel.endsWith('.php')||dir.startsWith('public/assets')&&/\.(css|js)$/.test(rel)))actual.push(rel);
 }
}
walk('src');walk('public/assets');
actual.sort();
const documented=[...byPath.keys()].sort();
assert.deepEqual(documented,actual,'Source/asset ownership drift: new or removed files require manifest review');
assert.ok(!fs.existsSync(path.join(root,'src/form-helpers.php')),'Flat form helper must not be reintroduced');
assert.ok(fs.existsSync(path.join(root,'src/core/form-helpers.php')),'Core form helper migration missing');
const bootstrap=fs.readFileSync(path.join(root,'src/bootstrap.php'),'utf8');
const walkin=fs.readFileSync(path.join(root,'tests/reception-walkin.php'),'utf8');
assert.match(bootstrap,/require __DIR__\.'\/core\/form-helpers\.php'/,'Bootstrap must load the scoped core helper');
assert.match(walkin,/src\/core\/form-helpers\.php/,'Walk-in integration test must load the relocated helper');
// M06 legacy manager entrypoint was removed after direct PSR-4 migration.
assert.ok(!fs.existsSync(path.join(root,'src/manage-bookings.php')),'Root manager entrypoint must remain removed');
assert.ok(!fs.existsSync(path.join(root,'src/controllers/manage-bookings.php')),'Legacy controller must remain removed');


// M02 now resolves OTP and recovery directly from PSR-4 controllers.
for(const legacy of [
 'src/otp.php',
 'src/controllers/identity-bootstrap.php',
 'src/controllers/otp.php',
 'src/controllers/reset.php',
 'src/pages/otp.php',
 'src/pages/reset.php'
]){
 assert.ok(!fs.existsSync(path.join(root,legacy)),'Removed M02 legacy adapter reappeared: '+legacy);
 assert.ok(!byPath.has(legacy),'Removed M02 adapter has a stale ownership entry: '+legacy);
}
assert.doesNotMatch(bootstrap,/\/services\/otp\.php/,
 'SMS/OTP service must remain available to login and registration before dispatch');
assert.doesNotMatch(bootstrap,/controllers\/identity-bootstrap\.php/,
 'Bootstrap must not load a legacy identity controller');
for(const [file,klass] of [
 ['src/Application/Controller/OtpController.php','OtpController'],
 ['src/Application/Controller/ResetController.php','ResetController']
]){
 assert.equal(byPath.get(file)?.owner,'M02','Identity controller must belong to M02: '+file);
 const code=fs.readFileSync(path.join(root,file),'utf8');
 assert.ok(code.includes('final class '+klass+' implements Controller'),klass+' must be autoloadable');
 assert.match(code,/checkChallenge\(\)/,klass+' must retain CAPTCHA verification');
 assert.doesNotMatch(code,/\/pages\/(?:otp|reset)\.php/,
  klass+' must no longer delegate to an obsolete page adapter');
}

// Identity actions have one owned module JS asset, never a shared-only script.
const identityAsset='public/assets/modules/identity/js/identity.js';
assert.equal(byPath.get(identityAsset)?.owner,'M02','OTP/recovery JS must be owned by identity module');
assert.equal(byPath.get(identityAsset)?.state,'modular','OTP/recovery JS must be a modular asset');
assert.ok(fs.existsSync(path.join(root,identityAsset)),'Identity module JS absent');
assert.ok(!fs.existsSync(path.join(root,'public/assets/shared/js/'+'identity-forms.js')),
 'Legacy shared identity JS must not be reintroduced');
const layout=fs.readFileSync(path.join(root,'src/views/layout.php'),'utf8');
assert.ok(layout.includes('/assets/modules/identity/js/identity.js'),
 'OTP/reset page layout must load its own JS module');
assert.ok(!layout.includes('/assets/shared/js/'+'identity-forms.js'),
 'Layout must not reference the removed shared identity script');

// M15 removed four route adapters; their PSR-4 owners now dispatch directly.
for(const [route,owner] of [
 ['home','M01'],['logout','M02'],['reports','M14'],['manage-bookings','M06']
]){
 const oldPath='src/pages/'+route+'.php';
 assert.ok(!fs.existsSync(path.join(root,oldPath)),oldPath+' must stay removed');
 assert.ok(!byPath.has(oldPath),oldPath+' must not remain in ownership manifest');
 const className=route.split('-').map(x=>x[0].toUpperCase()+x.slice(1)).join('')+'Controller';
 const psr4='src/Application/Controller/'+className+'.php';
 assert.equal(byPath.get(psr4)?.owner,owner,psr4+' must keep its module owner');
 const code=fs.readFileSync(path.join(root,psr4),'utf8');
 assert.match(code,new RegExp('final class '+className+' implements Controller'),psr4+' must stay namespaced');
 assert.ok(!code.includes('/pages/'+route+'.php'),psr4+' cannot delegate to removed adapter');
}
assert.match(fs.readFileSync(path.join(root,'src/Application/Controller/HomeController.php'),'utf8'),/publicOrganizations\(\)/);
assert.match(fs.readFileSync(path.join(root,'src/Application/Controller/LogoutController.php'),'utf8'),/session_regenerate_id\(true\)/);
assert.match(fs.readFileSync(path.join(root,'src/Application/Controller/ReportsController.php'),'utf8'),/AppointmentReportsRepository/);
assert.ok(!fs.existsSync(path.join(root,'src/controllers/reports.php')),'Legacy reports controller must remain removed');
assert.ok(!byPath.has('src/controllers/reports.php'),'Removed report controller cannot have an inventory entry');
assert.ok(!bootstrap.includes('/repositories/reports.php')&&!bootstrap.includes('/repositories/manual-receipt-reports.php'),'M14 reports are autoloaded, not bootstrap legacy includes');
const managerController=fs.readFileSync(path.join(root,'src/Application/Controller/ManageBookingsController.php'),'utf8');
const managerReadController=fs.readFileSync(path.join(root,'src/Application/Controller/ManageBookingsReadController.php'),'utf8');
assert.ok(managerController.includes('ManageBookingsPostController($database))->handle($org)'),'Manager controller must inject the shared database into its POST handler');
assert.ok(managerController.includes('ManageBookingsReadController($database))->render($org)') && managerController.includes('private readonly \\Closure $databaseFactory'),'Manager controller must delegate GET rendering to its read handler');
assert.match(managerController,/\$request->method === 'POST'/,'Manager mutations must use request method');
assert.ok(managerController.includes('requireManage($org, $database)'),'M06 manager authorization must reuse request database');
assert.ok(managerController.includes('private readonly \\Closure $databaseFactory'),'M06 manager route must receive a lazy database factory');
assert.ok(managerReadController.includes('availableSlots($org,$date,$this->database)') && managerReadController.includes('availableSlots($org,$day,$this->database)'),'M06 slot generation must reuse request database');
const managerFactory=fs.readFileSync(path.join(root,'src/Application/Controller/ControllerFactory.php'),'utf8');
assert.ok(managerFactory.includes("'manage-bookings' => new ManageBookingsController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))"),'M06 manager route must use lazy database factory');
assert.match(managerReadController,/new \\Queue\\Repository\\ManagedBookingsRepository\(\$this->database\)\)->forOrganization\(\$org\)/,'M06 read handler must use the injected database with its owned repository');
assert.doesNotMatch(managerReadController,/fromCurrentConnection\(\)/,'M06 read handler must not open hidden database connections');
for(const dependency of ['ProvidersRepository','ReferralPoliciesRepository','ReceptionOperatorRoleService']){
 assert.ok(managerReadController.includes(dependency+'($this->database)'), 'M06 read dependency must reuse the injected database: '+dependency);
}
const managerPostController=fs.readFileSync(path.join(root,'src/Application/Controller/ManageBookingsPostController.php'),'utf8');
assert.equal(byPath.get('src/Application/Controller/ManageBookingsPostController.php')?.owner,'M06','Manager POST controller must belong to M06');
assert.match(managerPostController,/BookingMutationService\(/,'Manager POST handler must retain audited booking service');
assert.ok(managerPostController.includes('private readonly Database $database'),'Manager POST handler must accept the shared database');
assert.ok(!managerPostController.includes('new \\Queue\\Infrastructure\\Database') && !managerPostController.includes('fromCurrentConnection()') && !managerPostController.includes('\\db()'),'Manager POST handler must not open hidden database connections');
for(const dependency of ['ProviderAssignmentService','IssuedReceiptService','ReceptionOperatorRoleService','BankStatementDisputeService','BankStatementDisputeRevisionService','BankStatementImportService','ManualReceiptReviewService','ManualReceiptCorrectionService','DiscountApprovalService','ReceptionDiscountPolicyService','ReceptionAccountManagementService','ReceptionService','BookingNotificationsRepository']){
 assert.ok(managerPostController.includes(dependency+'($this->database)'), 'M06 POST dependency must reuse the injected database: '+dependency);
}

assert.ok(!fs.existsSync(path.join(root,'src/controllers/manage-bookings.php')),'Legacy manager controller must remain removed');
assert.ok(!byPath.has('src/controllers/manage-bookings.php'),'Removed manager controller cannot remain in inventory');
assert.ok(!bootstrap.includes('/services/manage-booking.php'),'M06 legacy manager service must not initialize');
assert.ok(!bootstrap.includes('/repositories/managed-bookings.php'),'M06 global repository wrapper must not load');
assert.match(managerReadController,/new \\Queue\\Repository\\ManagedBookingsRepository\(\$this->database\)\)->forOrganization\(\$org\)/,'M06 repository must use the injected database through the PSR-4 read controller');
assert.match(managerReadController,/ReceptionBookingListRepository\(\$this->database\)/,'M06 reception rows must use the owned read repository and shared database');
assert.match(managerReadController,/allForOrganization\(\$org\)/,'M06 reception accounts must use the owned account repository');

// M01 superadmin and scoped organization management are direct PSR-4 controllers.
for(const [name,role] of [['admin','superadmin'],['manage','requireManage']]){
 const oldPath='src/pages/'+name+'.php';
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Removed '+name+' legacy page must stay removed');
 assert.ok(!byPath.has(oldPath),'Removed '+name+' adapter must not be in inventory');
 const controllerPath='src/Application/Controller/'+name[0].toUpperCase()+name.slice(1)+'Controller.php';
 assert.equal(byPath.get(controllerPath)?.owner,'M01','M01 must own '+name+' controller');
 const source=fs.readFileSync(path.join(root,controllerPath),'utf8');
 assert.doesNotMatch(source,new RegExp('/pages/'+name+'\\.php'),'Direct controller cannot delegate to old route');
 assert.match(source,/\$request->method==='POST'/,'Admin/management POST uses Request method');
 assert.ok(source.includes(role+'('),'Admin/management must enforce the original role guard');
 const mutationPath=name==='manage'?'ManagePostController.php':'AdminPostController.php';
 const mutationSource=name==='manage'||name==='admin'
  ?fs.readFileSync(path.join(root,'src/Application/Controller/'+mutationPath),'utf8'):source;
 assert.match(mutationSource,/checkCsrf\(\)/,'Administration mutation CSRF guard must remain');
}
const adminDirect=fs.readFileSync(path.join(root,'src/Application/Controller/AdminController.php'),'utf8');
const adminPost=fs.readFileSync(path.join(root,'src/Application/Controller/AdminPostController.php'),'utf8');
assert.ok(adminDirect.indexOf('superadmin($this->database())')<adminDirect.indexOf("if($request->method==='POST')"),'superadmin role before writes');
assert.ok(adminDirect.includes('new AdminPostController(fn (): Database => $this->database()))->handle()'),'Admin POST delegates to dedicated handler');
assert.ok(adminDirect.includes('private readonly \\Closure $databaseFactory') && !adminDirect.includes('fromCurrentConnection()') && !adminDirect.includes('\\db()'),'Admin GET must use the injected database without hidden factories');
assert.ok(adminPost.includes('private readonly \\Closure $databaseFactory') && !adminPost.includes('fromCurrentConnection()') && !adminPost.includes('\\db()'),'Admin POST must use the injected database without hidden factories');

assert.equal(byPath.get('src/Application/Controller/AdminPostController.php')?.owner,'M01','M01 POST handler must be owned by M01');
assert.match(adminDirect,/->refundReceipt\(/,'Admin refund receipt remains reachable');
assert.match(adminDirect,/->receipt\(/,'Admin payment receipt remains reachable');
assert.match(adminDirect,/->exportPayments\(/,'Admin protected CSV exports remain reachable');
assert.match(adminPost,/->recordRefund\(/,'Admin refund flow remains guarded');
assert.match(adminPost,/->attachAuthority\(/,'Admin payment authority flow remains guarded');
assert.match(adminPost,/->retryPayment\(/,'Admin payment retry remains guarded');
const manageDirect=fs.readFileSync(path.join(root,'src/Application/Controller/ManageController.php'),'utf8');
const managePostController=fs.readFileSync(path.join(root,'src/Application/Controller/ManagePostController.php'),'utf8');
assert.ok(manageDirect.includes('private readonly \\Closure $databaseFactory'),'M01 manage controller must receive a lazy Database factory');
assert.doesNotMatch(manageDirect,/fromCurrentConnection\(\)|\\\\db\(\)|new \\Queue\\Infrastructure\\Database/,'M01 manage read handler must not open hidden database connections');
assert.match(manageDirect,/requireManage\(\$org,\s*\$database\)/,'M01 scoped manage role uses the shared request database');
assert.ok(manageDirect.includes('requireManage($org, $database)') && manageDirect.includes('findOrg($org, $database)'),'M01 authorization and organization lookup reuse the request database');
const controllerFactory=fs.readFileSync(path.join(root,'src/Application/Controller/ControllerFactory.php'),'utf8');
assert.ok(controllerFactory.includes("'manage' => new ManageController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))"),'M01 manage controller receives a lazy Database factory');
assert.ok(manageDirect.includes('ManagePostController($database))->handle($org, $u)'),'M01 POST actions delegate to owned handler with shared database');
assert.ok(manageDirect.includes('QueueDisplaysRepository($database)'),'Queue display assignments must use the shared database');
assert.equal(byPath.get('src/Application/Controller/ManagePostController.php')?.owner,'M01','M01 POST handler must be owned by M01');

// M06 CLI manager recovery has one owned, parameterized PSR-4 repository.
assert.ok(!fs.existsSync(path.join(root,'src/repositories/manager-recovery.php')),'Legacy password recovery query must stay removed');
assert.ok(!byPath.has('src/repositories/manager-recovery.php'),'Deleted recovery adapter must leave ownership');
const managerRecoveryPath='src/Application/Repository/ManagerRecoveryRepository.php';
assert.equal(byPath.get(managerRecoveryPath)?.owner,'M06','Manager recovery repository retains its owning module');
const managerRecovery=fs.readFileSync(path.join(root,managerRecoveryPath),'utf8');
assert.match(managerRecovery,/final class ManagerRecoveryRepository/);
assert.match(managerRecovery,/is_active=1/,'Manager reset must reject inactive accounts');
assert.match(managerRecovery,/organization_users WHERE user_id=users.id/,'Manager reset must not affect regular customer accounts');
const managerResetCli=fs.readFileSync(path.join(root,'bin/reset-manager-password.php'),'utf8');
assert.match(managerResetCli,/new \\Queue\\Repository\\ManagerRecoveryRepository/);
assert.doesNotMatch(managerResetCli,/\/src\/repositories\/manager-recovery\.php/);

// Owned M01 public-profile validation, scoping and persistence.
for(const legacy of ['src/repositories/organization-profile.php','src/services/organization-profile.php']){
 assert.ok(!fs.existsSync(path.join(root,legacy)),'Removed public-profile adapter returned '+legacy);
 assert.ok(!byPath.has(legacy),'Removed profile inventory entry returned '+legacy);
}
for(const [file,layer] of [
 ['src/Application/Repository/OrganizationProfileRepository.php','psr4-repository'],
 ['src/Application/Service/OrganizationProfileService.php','psr4-service']
]){
 assert.equal(byPath.get(file)?.owner,'M01','Public-profile ownership '+file);
 assert.equal(byPath.get(file)?.layer,layer,'Public-profile layer '+file);
}
const profileRepository=fs.readFileSync(path.join(root,'src/Application/Repository/OrganizationProfileRepository.php'),'utf8');
const profileService=fs.readFileSync(path.join(root,'src/Application/Service/OrganizationProfileService.php'),'utf8');
assert.match(profileRepository,/WHERE organization_id=\?/,'Public-profile SELECT must be scoped');
assert.match(profileRepository,/FOR UPDATE/,'Public-profile write must lock tenant');
assert.match(profileService,/requireManage\(\$org\)/,'Public-profile write requires tenant manager');
assert.match(profileService,/mb_check_encoding/,'Public-profile UTF-8 validation');
const bookProfileSource=fs.readFileSync(path.join(root,'src/Application/Controller/BookController.php'),'utf8');
assert.ok(bookProfileSource.includes('new OrganizationProfileService(')&&bookProfileSource.includes('new OrganizationProfileRepository($this->database)'),'Book profile reads must use the injected database');
assert.ok(!bookProfileSource.includes('fromCurrentConnection()')&&!bookProfileSource.includes('SocialLinksService::connection()')&&!bookProfileSource.includes('\\db()'),'Book controller must not open hidden database connections');
const manageProfileSource=fs.readFileSync(path.join(root,'src/Application/Controller/ManageController.php'),'utf8');
assert.ok(manageProfileSource.includes('OrganizationProfileService(new \\Queue\\Repository\\OrganizationProfileRepository($database))'),'Manage profile reads must use the injected database');
for(const source of [bookProfileSource,manageProfileSource]) assert.doesNotMatch(source,/services\/organization-profile\.php/);
assert.ok(fs.readFileSync(path.join(root,'src/Application/Service/OrganizationManagementService.php'),'utf8').includes('OrganizationProfileService(new OrganizationProfileRepository($this->database))'),'Organization profile writes must use injected database');

// Owned M03/M21 calendar and referral policy code; never reintroduce legacy wrappers.
for(const legacy of ['src/repositories/schedule-rules.php','src/repositories/referral-policies.php','src/services/referral-policies.php']) {
 assert.ok(!fs.existsSync(path.join(root,legacy)),'Removed legacy file returned '+legacy);
 assert.ok(!byPath.has(legacy),'Removed legacy inventory entry returned '+legacy);
}
for(const [file,owner,layer] of [
 ['src/Application/Repository/ScheduleRulesRepository.php','M03','psr4-repository'],
 ['src/Application/Repository/ReferralPoliciesRepository.php','M21','psr4-repository'],
 ['src/Application/Service/ReferralPolicyService.php','M21','psr4-service']
]){
 assert.equal(byPath.get(file)?.owner,owner,'Wrong owner '+file);
 assert.equal(byPath.get(file)?.layer,layer,'Wrong layer '+file);
 assert.ok(fs.existsSync(path.join(root,file)),'Owned code missing '+file);
}
const calendarRepo=fs.readFileSync(path.join(root,'src/Application/Repository/ScheduleRulesRepository.php'),'utf8');
const referralRepo=fs.readFileSync(path.join(root,'src/Application/Repository/ReferralPoliciesRepository.php'),'utf8');
const referralSvc=fs.readFileSync(path.join(root,'src/Application/Service/ReferralPolicyService.php'),'utf8');
assert.match(calendarRepo,/FOR UPDATE/);
assert.match(calendarRepo,/organization_id=\?/);
assert.match(referralRepo,/requireManage\(\$org\)/);
assert.match(referralRepo,/FOR UPDATE/);
assert.match(referralSvc,/requireManage\(\$org\)/);
const manageReferralSource=fs.readFileSync(path.join(root,'src/Application/Controller/ManageController.php'),'utf8');
assert.ok(manageReferralSource.includes('ReferralPoliciesRepository($database)'),'Manage referral policy reads must use the injected database');
assert.doesNotMatch(manageReferralSource,/repositories\/referral-policies\.php/);
assert.match(managerReadController,/ReferralPoliciesRepository\(\$this->database\)/);
assert.doesNotMatch(managerReadController,/ReferralPoliciesRepository::fromCurrentConnection/);
assert.match(fs.readFileSync(path.join(root,'src/Application/Service/OrganizationManagementService.php'),'utf8'),/ScheduleRulesRepository/);

// M01 public/manager social links use owned namespaced service and repository.
for(const name of ['src/repositories/social-links.php','src/services/social-links.php']) {
 assert.ok(!fs.existsSync(path.join(root,name)),'Old social-links adapter must remain deleted: '+name);
 assert.ok(!byPath.has(name),'Old social-links file must not be in ownership manifest');
}
for(const [file,klass,layer] of [
 ['src/Application/Repository/SocialLinksRepository.php','SocialLinksRepository','psr4-repository'],
 ['src/Application/Service/SocialLinksService.php','SocialLinksService','psr4-service']
]) {
 const source=fs.readFileSync(path.join(root,file),'utf8');
 assert.equal(byPath.get(file)?.owner,'M01','Social links must remain owned by M01');
 assert.equal(byPath.get(file)?.layer,layer,'Expected namespaced layer');
 assert.match(source,new RegExp('final class '+klass),'Social links entry must be PSR-4 autoloadable');
}
const socialService=fs.readFileSync(path.join(root,'src/Application/Service/SocialLinksService.php'),'utf8');
assert.match(socialService,/requireManage\(\$organizationId\)/,'Only manager may modify links');
assert.match(socialService,/FILTER_VALIDATE_URL/,'Social links must use server-side URL validation');
const socialRepository=fs.readFileSync(path.join(root,'src/Application/Repository/SocialLinksRepository.php'),'utf8');
assert.match(socialRepository,/WHERE organization_id=\?/,'Social links read/write must scope tenant');
assert.match(socialRepository,/FOR UPDATE/,'Social links replacement must lock organization row');
for(const file of ['src/Application/Controller/BookController.php','src/Application/Controller/ManageController.php']) {
 const source=fs.readFileSync(path.join(root,file),'utf8');
 assert.match(source,/SocialLinksService/,'Book and manage must share owned social links service');
 assert.doesNotMatch(source,/services\/social-links\.php/,'No social-links adapter can be loaded');
}
// Login and registration now use the direct M02 controller, not an old page adapter.
const legacyAuth='src/pages/auth.php';
assert.ok(!fs.existsSync(path.join(root,legacyAuth)),'Auth page adapter must remain removed');
assert.ok(!byPath.has(legacyAuth),'Removed auth page must leave ownership inventory');
const authController='src/Application/Controller/AuthController.php';
assert.equal(byPath.get(authController)?.owner,'M02','Auth controller must belong to identity module');
const authSource=fs.readFileSync(path.join(root,authController),'utf8');
assert.doesNotMatch(authSource,/\/pages\/auth\.php/,'Auth route must not use a page adapter');
assert.match(authSource,/checkChallenge\(\)/,'CAPTCHA must protect login and registration');
assert.match(authSource,/session_regenerate_id\(true\)/,'Authentication must regenerate session');
assert.match(authSource,/unset\(\$_SESSION\['csrf'\]\)/,'Auth must rotate session CSRF');
assert.match(authSource,/passwordFingerprint\(/,'Auth must create a login fingerprint');

// Reception dispatch and read-side SQL are owned by M09; old page entry is gone.
const receptionLegacy='src/pages/reception.php';
assert.ok(!fs.existsSync(path.join(root,receptionLegacy)),'Reception page adapter must not return');
assert.ok(!byPath.has(receptionLegacy),'Reception adapter must leave ownership inventory');
const receptionControllerPath='src/Application/Controller/ReceptionController.php';
const receptionRepoPath='src/Application/Repository/ReceptionBookingListRepository.php';
assert.equal(byPath.get(receptionControllerPath)?.owner,'M09');
assert.equal(byPath.get(receptionRepoPath)?.owner,'M09');
const receptionController=fs.readFileSync(path.join(root,receptionControllerPath),'utf8');
assert.doesNotMatch(receptionController,/\/pages\/reception\.php/,'Reception must not load a legacy page');
assert.match(receptionController,/ReceptionBookingListRepository/,'Read queries belong to M09 repository');
assert.match(receptionController,/checkCsrf\(\)/,'Reception mutations require CSRF');
assert.match(receptionController,/requireReception\(\$org\)/,'Reception requires scoped operator role');
assert.match(receptionController,/\$request->method === 'POST'/,'Reception method must come from request object');

// Account and user management are now direct PSR-4 controllers (M02/M01).
for(const [route,owner] of [['account','M02'],['users','M01']]){
 const legacy='src/pages/'+route+'.php';
 assert.ok(!fs.existsSync(path.join(root,legacy)),legacy+' must stay removed');
 assert.ok(!byPath.has(legacy),legacy+' must not remain in ownership inventory');
 const controller='src/Application/Controller/'+route[0].toUpperCase()+route.slice(1)+'Controller.php';
 assert.equal(byPath.get(controller)?.owner,owner,controller+' must retain module owner');
 const code=fs.readFileSync(path.join(root,controller),'utf8');
 assert.ok(code.includes('implements Controller'),controller+' must remain PSR-4 controller');
 assert.ok(!code.includes('/pages/'+route+'.php'),controller+' cannot load removed adapter');
}
assert.match(fs.readFileSync(path.join(root,'src/Application/Controller/AccountController.php'),'utf8'),
 /session_regenerate_id\(true\)/,'Password change must renew login session');
assert.match(fs.readFileSync(path.join(root,'src/Application/Controller/UsersController.php'),'utf8'),
 /toggleDirectoryUser\(/,'User state change must use repository guard');

// M05 customer cancellation must never be routed through a stale PHP page adapter.
const cancelledLegacy='src/pages/cancel.php';
assert.ok(!fs.existsSync(path.join(root,cancelledLegacy)),'Cancellation page adapter must remain removed');
assert.ok(!byPath.has(cancelledLegacy),'Cancellation adapter must not be in ownership manifest');
const cancellationClass='src/Application/Controller/CancelController.php';
assert.equal(byPath.get(cancellationClass)?.owner,'M05','CancelController must belong to M05');
const cancelSource=fs.readFileSync(path.join(root,cancellationClass),'utf8');
assert.match(cancelSource,/implements Controller/,'Cancellation entrypoint must remain PSR-4');
assert.doesNotMatch(cancelSource,/\/pages\/cancel\.php/,'Cancellation cannot delegate to removed adapter');
assert.match(cancelSource,/checkCsrf\(\)/,'Cancellation must retain CSRF protection');
assert.match(cancelSource,/cancelCustomerBooking\(/,'Cancellation must retain guarded service');

// The M05 dashboard must be rendered directly from its owned PSR-4 controller.
const dashboardLegacy='src/pages/dashboard.php';
assert.ok(!fs.existsSync(path.join(root,dashboardLegacy)),'Dashboard legacy adapter must remain removed');
assert.ok(!byPath.has(dashboardLegacy),'Dashboard legacy adapter must not remain in inventory');
const dashboardController='src/Application/Controller/DashboardController.php';
assert.equal(byPath.get(dashboardController)?.owner,'M05','Dashboard PSR-4 ownership must remain M05');
const dashboardSource=fs.readFileSync(path.join(root,dashboardController),'utf8');
assert.match(dashboardSource,/implements Controller/);
assert.doesNotMatch(dashboardSource,/\/pages\/dashboard\.php/,'Direct dashboard cannot include deleted adapter');
assert.match(dashboardSource,/requireUser\(\$this->database\)/,'Dashboard authentication must reuse the route database');
assert.match(dashboardSource,/managingOrgs\(\(int\) \$u\['id'\], \$this->database\)/,'Managed organization reads must reuse the route database');
assert.match(dashboardSource,/operatorOrganizations\(\(int\) \$u\['id'\], \$this->database\)/,'Operator organization reads must reuse the route database');
assert.match(dashboardSource,/systemDashboardMetrics\(\)/,'Admin dashboard must remain available');
assert.match(dashboardSource,/new CustomerBookingsRepository\(\$this->database\)/,'Customer booking and queue reads must share the route database');
assert.match(dashboardSource,/new PaymentHistoryRepository\(\$this->database\)/,'Customer payment history must share the route database');
assert.match(dashboardSource,/new SubscriptionRecordsRepository\(\$this->database\)/,'Subscription reads must share the route database');
assert.match(dashboardSource,/new SystemDashboardRepository\(\$this->database\)/,'System metrics must share the route database');
assert.match(dashboardSource,/new CustomerTopUpPresentationService\(\$this->database\)/,'Top-up presentation must share the route database');
assert.doesNotMatch(dashboardSource,/fromCurrentConnection|new Database\(/,'Dashboard must not create hidden database connections');

// M05 checkout now runs exclusively through direct ReserveController.
const oldReservation='src/pages/reserve.php';
assert.ok(!fs.existsSync(path.join(root,oldReservation)),'Legacy reservation page must stay removed');
assert.ok(!byPath.has(oldReservation),'Legacy reservation must not be in ownership manifest');
const reservationControllerPath='src/Application/Controller/ReserveController.php';
assert.equal(byPath.get(reservationControllerPath)?.owner,'M05','Reservation controller belongs to M05');
const reservationSource=fs.readFileSync(path.join(root,reservationControllerPath),'utf8');
assert.doesNotMatch(reservationSource,/\/pages\/reserve\.php/,'Reservation cannot include legacy adapter');
assert.match(reservationSource,/\$request->method\s*!==\s*'POST'/,'Reservation method must use request abstraction');
assert.match(reservationSource,/partialRoute\(\)\s*===\s*'reserve'/,'Free reservations must preserve scoped partial API');
assert.match(reservationSource,/PaymentHoldService/,'Paid reservation must retain server-side hold');
assert.match(reservationSource,/private readonly \\Closure \$databaseFactory/,'Reservation must receive lazy Database factory');
assert.doesNotMatch(reservationSource,/fromCurrentConnection\s*\(/,'Reservation must not create hidden database connections');
assert.ok(fs.readFileSync(path.join(root,'src/Application/Controller/ControllerFactory.php'),'utf8').includes("'reserve' => new ReserveController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))"));
assert.ok(reservationSource.indexOf("partialRoute() === 'reserve' &&")<
 reservationSource.indexOf('new PaymentHoldService('),'Partial requests must not create paid holds');

// M05 public booking form must be dispatched by the owned PSR-4 controller.
const oldBookPage='src/pages/book.php';
assert.ok(!fs.existsSync(path.join(root,oldBookPage)),'Removed book route adapter must not return');
assert.ok(!byPath.has(oldBookPage),'Removed book route adapter must leave ownership inventory');
const bookController='src/Application/Controller/BookController.php';
assert.equal(byPath.get(bookController)?.owner,'M05','BookController must belong to M05');
const bookSource=fs.readFileSync(path.join(root,bookController),'utf8');
assert.match(bookSource,/implements Controller/);
assert.doesNotMatch(bookSource,/\/pages\/book\.php/,'BookController must not delegate to old route adapter');
assert.ok(bookSource.includes('new OrganizationDirectoryRepository($this->database)'),'Booking must enforce tenant availability through the injected database');
assert.ok(!bookSource.includes('fromCurrentConnection()')&&!bookSource.includes('SocialLinksService::connection()')&&!bookSource.includes('\\db()'),'BookController must not open hidden database connections');
assert.match(bookSource,/BookingPrice::calculate\(/,'Booking must retain server-side pricing');
assert.match(bookSource,/requiresServiceSelection\(/,'Booking must retain service selection rules');
assert.match(bookSource,/\/views\/book\.php/,'Booking must retain its partial-capable view');
const identityCore=fs.readFileSync(path.join(root,'src/core/identity.php'),'utf8');
assert.ok(identityCore.includes('function findOrg(int $id, ?\\Queue\\Infrastructure\\Database $database = null)'),'Organization lookup must support an injected database');
assert.ok(identityCore.includes('new \\Queue\\Repository\\IdentityRepository($database)'),'Organization lookup must reuse its injected database');
const scheduleCore=fs.readFileSync(path.join(root,'src/core/schedule.php'),'utf8');
assert.ok(scheduleCore.includes('function availableSlots(int $orgId, string $date, ?\\Queue\\Infrastructure\\Database $database = null)'),'Slot availability must support an injected database');
for(const repository of ['SchedulingPolicyRepository','ScheduleRepository','OrganizationBreaksRepository','TariffsRepository'])
 assert.ok(scheduleCore.includes('new \\Queue\\Repository\\'+repository+'($database)'),'Schedule reads must share one injected database: '+repository);

const foundationEntryPoints=['autoload.php','bootstrap.php'];
const rootPhp=actual.filter(p=>/^src\/[^/]+\.php$/.test(p)).map(p=>p.slice(4)).sort();
assert.deepEqual(rootPhp,foundationEntryPoints,'Unexpected flat PHP source; relocate it under its owner layer');
for(const name of foundationEntryPoints){
 const entry=byPath.get('src/'+name);
 assert.equal(entry?.owner,'foundation','Core entrypoint must remain owned by foundation: '+name);
}
for(const entry of inventory.entries){
 if(entry.path.startsWith('src/controllers/')){
  assert.equal(entry.state,'migration-review','Legacy controller needs architectural migration review: '+entry.path);
 }
}

// Only supported foundation entrypoints remain in src/; all other code is scoped.
for(const legacy of ['src/core.php','src/routes.php']){
 assert.ok(!fs.existsSync(path.join(root,legacy)),'Removed legacy flat entrypoint reappeared: '+legacy);
 assert.ok(!byPath.has(legacy),'Removed legacy entrypoint still exists in manifest: '+legacy);
}
const initializer=fs.readFileSync(path.join(root,'src/core/init.php'),'utf8');
const routeMap=fs.readFileSync(path.join(root,'src/core/routes.php'),'utf8');
const frontController=fs.readFileSync(path.join(root,'public/index.php'),'utf8');
assert.equal(byPath.get('src/core/init.php')?.owner,'foundation','Initializer must have foundation owner');
assert.equal(byPath.get('src/core/routes.php')?.owner,'foundation','Route map must have foundation owner');
assert.equal(byPath.get('src/core/routes.php')?.layer,'core-routing-allowlist','Route map must have explicit layer');
assert.match(bootstrap,/require __DIR__\.'\/core\/init\.php'/,'Web bootstrap must load scoped initializer directly');
assert.match(frontController,/\/src\/core\/routes\.php/,'Front controller must load scoped route allowlist');
for(const part of ['autoload.php','config.php','http.php','identity.php','schedule.php','protection.php','audit.php']){
 assert.ok(initializer.includes(part),'Core initializer missing required dependency: '+part);
}
for (const name of ['booking','customer-cancellation']) {
 const legacy='src/services/'+name+'.php';
 assert.ok(!fs.existsSync(path.join(root,legacy)) && !byPath.has(legacy) && !initializer.includes('/services/'+name+'.php'));
}
assert.match(cancelSource,/private readonly \\Closure \$databaseFactory/,'Customer cancellation receives a lazy Database factory from ControllerFactory');
assert.doesNotMatch(cancelSource,/BookingMutationService::fromCurrentConnection\s*\(/,'Customer cancellation cannot create a hidden Database connection');
assert.match(cancelSource,/use Queue\\Service\\BookingMutationService;/,'Customer cancellation imports the owned application service');
assert.match(cancelSource,/new BookingMutationService\(/,'Customer cancellation constructs its service with the injected request Database');
for(const route of ['home','register','login','manage','book','reports','reception']){
 assert.ok(routeMap.includes("'"+route+"'=>"),'Route allowlist missing '+route);
}
for(const dir of ['bin','tests']){
 const rootDir=path.join(root,dir);
 for(const name of fs.readdirSync(rootDir).filter(x=>x.endsWith('.php'))){
  const filename=path.join(rootDir,name);
  const php=fs.readFileSync(filename,'utf8');
  assert.doesNotMatch(php,/\/src\/core\.php/,'Old core.php entrypoint is referenced: '+dir+'/'+name);
 }
}


for(const removed of ['src/repositories/sms-templates.php','src/services/sms-templates.php','src/services/reminder-settings.php']){
 assert.ok(!fs.existsSync(path.join(root,removed)),'M07 legacy notification settings returned: '+removed);
 assert.ok(!byPath.has(removed),'M07 obsolete entry in ownership manifest: '+removed);
}
for(const [target,layer] of [
 ['src/Application/Repository/SmsTemplatesRepository.php','psr4-repository'],
 ['src/Application/Repository/ReminderSettingsRepository.php','psr4-repository'],
 ['src/Application/Service/SmsTemplatesService.php','psr4-service'],
 ['src/Application/Service/ReminderSettingsService.php','psr4-service']
]){
 assert.equal(byPath.get(target)?.owner,'M07','Notification settings must have M07 owner: '+target);
 assert.equal(byPath.get(target)?.layer,layer,'Notification settings layer incorrect: '+target);
}
const manageNotifications=fs.readFileSync(path.join(root,'src/Application/Controller/ManageController.php'),'utf8');
const manageActions=fs.readFileSync(path.join(root,'src/Application/Service/OrganizationManagementService.php'),'utf8');
for(const name of ['SmsTemplatesService','ReminderSettingsService']){
 assert.ok(manageNotifications.includes(name),'Manager GET must use owned M07 service '+name);
 assert.ok(manageActions.includes(name),'Manager action must use owned M07 service '+name);
}


for(const removedFile of ['src/repositories/booking-notifications.php']){
 assert.ok(!fs.existsSync(path.join(root,removedFile)),'Removed M07 booking notification wrapper returned');
 assert.ok(!byPath.has(removedFile),'Removed M07 booking notification wrapper still owned');
}
const notifyPath='src/Application/Repository/BookingNotificationsRepository.php';
assert.equal(byPath.get(notifyPath)?.owner,'M07','Booking notification repository must belong to M07');
assert.equal(byPath.get(notifyPath)?.layer,'psr4-repository','Booking notification must be a namespaced repository');
const notifyController=fs.readFileSync(path.join(root,'src/Application/Controller/ManageBookingsReadController.php'),'utf8');
assert.match(notifyController,/BookingNotificationsRepository/,'Manager notification actions must use the owned repository');


// M03/M19/M20 policy modules are PSR-4 owned; legacy global wrappers must not return.
for(const legacyFile of ['src/repositories/booking-price-policy.php','src/repositories/subscription-period.php','src/repositories/scheduling-policy.php']){
 assert.ok(!fs.existsSync(path.join(root,legacyFile)),'Migrated policy wrapper returned: '+legacyFile);
 assert.ok(!byPath.has(legacyFile),'Legacy policy wrapper reappeared in ownership manifest: '+legacyFile);
}
for(const [file,owner,layer] of [
 ['src/Application/Repository/BookingPricePolicyRepository.php','M19','psr4-repository'],
 ['src/Application/Domain/SubscriptionPeriod.php','M20','psr4-domain'],
 ['src/Application/Repository/SchedulingPolicyRepository.php','M03','psr4-repository']
]){
 assert.equal(byPath.get(file)?.owner,owner,'Policy requires explicit module owner: '+file);
 assert.equal(byPath.get(file)?.layer,layer,'Policy must be namespaced: '+file);
}
for(const p of ['src/Application/Controller/BookController.php','src/Application/Controller/ReserveController.php','src/Application/Service/BookingService.php','src/Application/Controller/ReceptionController.php','src/Application/Service/WalkInBookingService.php'])
 assert.match(fs.readFileSync(path.join(root,p),'utf8'),/BookingPricePolicyRepository/,'Booking pricing must use M19 repository: '+p);
for(const p of ['src/Application/Controller/AdminController.php','src/Application/Repository/SubscriptionRecordsRepository.php','src/Application/Service/SubscriptionAdministrationService.php'])
 assert.match(fs.readFileSync(path.join(root,p),'utf8'),/SubscriptionPeriod::/,'Subscription reports must use M20 domain: '+p);
for(const p of ['src/core/schedule.php','src/Application/Controller/ManageController.php','src/Application/Service/OrganizationManagementService.php'])
 assert.match(fs.readFileSync(path.join(root,p),'utf8'),/SchedulingPolicyRepository/,'Scheduling must use M03 repository: '+p);


for(const pathName of ['src/repositories/accounts.php']){
 assert.ok(!fs.existsSync(path.join(root,pathName)),'M02 account legacy wrapper returned');
 assert.ok(!byPath.has(pathName),'M02 account legacy inventory returned');
}
assert.equal(byPath.get('src/Application/Repository/CustomerAccountRepository.php')?.owner,'M02','Customer accounts repository must belong to M02');
assert.equal(byPath.get('src/Application/Repository/CustomerAccountRepository.php')?.layer,'psr4-repository','Customer accounts must use PSR4 repository');
for(const controller of ['AuthController','AccountController','ResetController']){
 const s=fs.readFileSync(path.join(root,'src/Application/Controller/'+controller+'.php'),'utf8');
 assert.match(s,/CustomerAccountRepository/,'M02 route uses owned account repository: '+controller);
 assert.doesNotMatch(s,/repositories\/accounts\.php/,'Old accounts wrapper must not be loaded in '+controller);
 assert.ok(s.includes('private readonly \\Closure $databaseFactory'),'M02 controller receives lazy Database factory: '+controller);
 assert.ok(!s.includes('fromCurrentConnection()')&&!s.includes('new \\Queue\\Infrastructure\\Database'),'M02 controller cannot create hidden Database wrappers: '+controller);
}
const identityFactory=fs.readFileSync(path.join(root,'src/Application/Controller/ControllerFactory.php'),'utf8');
for(const [route,controller] of [['auth','AuthController'],['account','AccountController'],['reset','ResetController']])
 assert.ok(identityFactory.includes("'"+route+"' => new "+controller+"(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))"),'M02 lazy factory missing: '+route);


// M01/M14 directory and privileged dashboard must remain owned PSR-4 repositories.
for(const legacyFile of ['src/repositories/directory.php','src/repositories/dashboard.php']){
 assert.ok(!fs.existsSync(path.join(root,legacyFile)),'Migrated M01/M14 repository restored: '+legacyFile);
 assert.ok(!byPath.has(legacyFile),'Migrated M01/M14 file remained in ownership manifest: '+legacyFile);
}
for(const [file,owner] of [['src/Application/Repository/DirectoryRepository.php','M01'],['src/Application/Repository/SystemDashboardRepository.php','M14']]){
 assert.equal(byPath.get(file)?.owner,owner,'Wrong repository owner: '+file);
 assert.equal(byPath.get(file)?.layer,'psr4-repository','Wrong repository layer: '+file);
}
for(const [file,repoName] of [
 ['src/Application/Controller/HomeController.php','DirectoryRepository'],
 ['src/Application/Controller/UsersController.php','DirectoryRepository'],
 ['src/Application/Controller/DashboardController.php','SystemDashboardRepository']
]){
 assert.match(fs.readFileSync(path.join(root,file),'utf8'),new RegExp(repoName),'Controller must use owned repository: '+file);
}


// 2026-12-16: scoped read repositories, integration ownership and top-up presentation.
for(const legacy of ["src/repositories/sms-reports.php","src/repositories/organization-breaks.php","src/repositories/customer-topups.php","src/repositories/integration-policy.php"]){
 assert.ok(!fs.existsSync(path.join(root,legacy)),'Migrated PSR-4 wrapper restored: '+legacy);
 assert.ok(!byPath.has(legacy),'Removed legacy wrapper still owned: '+legacy);
}
for(const [file,owner,layer] of [["src/Application/Repository/SmsReportsRepository.php","M14","psr4-repository"],["src/Application/Repository/OrganizationBreaksRepository.php","M03","psr4-repository"],["src/Application/Service/CustomerTopUpPresentationService.php","M08","psr4-service"],["src/Application/Repository/IntegrationPolicyRepository.php","M01","psr4-repository"]]){
 assert.equal(byPath.get(file)?.owner,owner,'Wrong owner: '+file);
 assert.equal(byPath.get(file)?.layer,layer,'Wrong PSR-4 layer: '+file);
}
for(const [file,re,old] of [
 ['src/Application/Controller/ReportsController.php',/SmsReportsRepository/,'smsReportData('],
 ['src/core/schedule.php',/OrganizationBreaksRepository/,'effectiveBreaks('],
 ['src/Application/Controller/ManageController.php',/OrganizationBreaksRepository/,'managedBreaks('],
 ['src/Application/Controller/DashboardController.php',/CustomerTopUpPresentationService/,'attachCustomerTopUpBalances('],
 ['src/Application/Controller/ReserveController.php',/IntegrationPolicyRepository/,'effectiveIntegration('],
 ['src/Application/Controller/TopUpController.php',/IntegrationPolicyRepository/,'effectiveIntegration(']
]){
 const contents=fs.readFileSync(path.join(root,file),'utf8');
 assert.match(contents,re,'Missing PSR-4 delegation: '+file);
 assert.ok(!contents.includes(old),'Legacy global helper referenced: '+file+' / '+old);
}


// 2026-12-16: M01/M10/M13/M14 owned directory, finance and queue display reads.
for(const legacy of ["src/repositories/organization.php","src/repositories/payment-reports.php","src/repositories/payment-history.php","src/repositories/queue-displays.php"]){
 assert.ok(!fs.existsSync(path.join(root,legacy)),'Migrated legacy repository restored: '+legacy);
 assert.ok(!byPath.has(legacy),'Removed repository remains in inventory: '+legacy);
}
for(const [file,owner,layer] of [["src/Application/Repository/OrganizationDirectoryRepository.php","M01","psr4-repository"],["src/Application/Repository/PaymentReportsRepository.php","M14","psr4-repository"],["src/Application/Repository/PaymentHistoryRepository.php","M10","psr4-repository"],["src/Application/Repository/QueueDisplaysRepository.php","M13","psr4-repository"]]){
 assert.equal(byPath.get(file)?.owner,owner,'Wrong ownership for '+file);
 assert.equal(byPath.get(file)?.layer,layer,'Wrong repository layer for '+file);
}
for(const [file,expected] of [
 ['src/Application/Controller/ManageController.php','OrganizationDirectoryRepository'],
 ['src/Application/Controller/ManageController.php','QueueDisplaysRepository'],
 ['src/Application/Controller/AdminController.php','OrganizationDirectoryRepository'],
 ['src/Application/Controller/ReportsController.php','PaymentReportsRepository'],
 ['src/Application/Controller/ReportsController.php','PaymentHistoryRepository'],
 ['src/Application/Controller/DashboardController.php','PaymentHistoryRepository'],
 ['src/Application/Service/OrganizationManagementService.php','OrganizationDirectoryRepository']
]){
 assert.match(fs.readFileSync(path.join(root,file),'utf8'),new RegExp(expected),'Controller/service must use owned repository: '+file);
}


// 2026-12-16: M01/M04/M06/M19 owned PSR-4 repository migration.
for(const legacy of ["src/repositories/managed-bookings.php","src/repositories/provider-specialties.php","src/repositories/tariffs.php","src/repositories/integrations.php","src/repositories/administration.php"]){
 assert.ok(!fs.existsSync(path.join(root,legacy)),'Migrated legacy repository restored: '+legacy);
 assert.ok(!byPath.has(legacy),'Removed legacy repository remained in ownership manifest: '+legacy);
}
for(const [file,owner,layer] of [["src/Application/Repository/ManagedBookingsRepository.php","M06","psr4-repository"],["src/Application/Repository/ProviderSpecialtiesRepository.php","M04","psr4-repository"],["src/Application/Repository/TariffsRepository.php","M19","psr4-repository"],["src/Application/Repository/IntegrationsRepository.php","M01","psr4-repository"],["src/Application/Repository/AdministrationRepository.php","M01","psr4-repository"]]){
 assert.equal(byPath.get(file)?.owner,owner,'Wrong ownership for '+file);
 assert.equal(byPath.get(file)?.layer,layer,'Wrong repository layer for '+file);
}
for(const [file,token] of [
 ['src/Application/Controller/ManageController.php','ProviderSpecialtiesRepository'],
 ['src/Application/Controller/ManageController.php','TariffsRepository'],
 ['src/Application/Controller/ManageController.php','IntegrationsRepository'],
 ['src/Application/Controller/ManageBookingsReadController.php','ManagedBookingsRepository'],
 ['src/Application/Service/OrganizationManagementService.php','TariffsRepository'],
 ['src/Application/Service/IntegrationSettingsService.php','IntegrationsRepository'],
 ['src/Application/Service/SiteAdministrationService.php','AdministrationRepository'],
 ['src/core/schedule.php','TariffsRepository']
]){
 assert.match(fs.readFileSync(path.join(root,file),'utf8'),new RegExp(token),'Missing namespaced repository in '+file);
}


// 2026-12-16: customer queue and managed service catalog must have owned repositories.
for(const legacy of ["src/repositories/customer-bookings.php","src/repositories/service-types.php"]){
 assert.ok(!fs.existsSync(path.join(root,legacy)),'Migrated legacy repository restored: '+legacy);
 assert.ok(!byPath.has(legacy),'Removed repository remains in inventory: '+legacy);
}
for(const [file,owner,layer] of [["src/Application/Repository/CustomerBookingsRepository.php","M05","psr4-repository"],["src/Application/Repository/ServiceTypesRepository.php","M04","psr4-repository"]]){
 assert.equal(byPath.get(file)?.owner,owner,'Wrong ownership: '+file);
 assert.equal(byPath.get(file)?.layer,layer,'Wrong repository layer: '+file);
}
assert.match(dashboardSource,/new CustomerBookingsRepository\(\$this->database\)/,'Customer bookings require the injected owned repository');
assert.ok(fs.readFileSync(path.join(root,'src/Application/Controller/ManageController.php'),'utf8').includes('ServiceTypesRepository($database)'),'Service types are delegated to managed catalog repository with injected database');

for(const legacy of ['src/services/manage-booking.php','src/repositories/organization-validity.php']){
 assert.ok(!fs.existsSync(path.join(root,legacy)),'Migrated legacy restored: '+legacy);
 assert.ok(!byPath.has(legacy),'Migrated file still inventoried: '+legacy);
}
const discountOwned='src/Application/Service/ReceptionDiscountPolicyService.php';
assert.equal(byPath.get(discountOwned)?.owner,'M09','Reception discount service must belong to M09');
assert.equal(byPath.get(discountOwned)?.layer,'psr4-service','Reception discount service must be PSR-4');
assert.ok(!fs.existsSync(path.join(root,'src/services/discount-policy.php')),'Legacy discount policy helper must stay removed');
assert.ok(!byPath.has('src/services/discount-policy.php'),'Legacy discount service remains inventoried');
assert.doesNotMatch(bootstrap,/services\/discount-policy\.php/,'Bootstrap cannot include removed discount helper');
assert.match(managerPostController,/ReceptionDiscountPolicyService/,'Manager POST handler must call owned discount service');
const childIntegration='src/Application/Service/ChildIntegrationPolicyService.php';
assert.equal(byPath.get(childIntegration)?.owner,'M01','Integration policy service must belong to M01');
assert.equal(byPath.get(childIntegration)?.layer,'psr4-service','Integration policy service must be PSR-4');
assert.ok(!fs.existsSync(path.join(root,'src/services/integration-policy.php')),'Legacy child policy must stay removed');
assert.ok(!byPath.has('src/services/integration-policy.php'),'Deleted integration policy remains inventoried');
const mgmtOwned=fs.readFileSync(path.join(root,'src/Application/Service/OrganizationManagementService.php'),'utf8');
assert.ok(mgmtOwned.includes('ChildIntegrationPolicyService($this->database'),'Management must call owned child policy service with shared database');
const manageController=fs.readFileSync(path.join(root,'src/Application/Controller/ManageController.php'),'utf8');
assert.doesNotMatch(manageController,/\/services\/integration-policy\.php/,'Manager may not load removed helper');
for(const [oldPath,newPath] of [
 ['src/services/provider-absence-cases.php','src/Application/Service/ProviderAbsenceContactService.php'],
 ['src/services/provider-services.php','src/Application/Service/ProviderServiceAssignmentService.php']
]) {
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'M04 legacy service restored: '+oldPath);
 assert.ok(!byPath.has(oldPath),'M04 legacy service still inventoried: '+oldPath);
 assert.equal(byPath.get(newPath)?.owner,'M04','M04 must own '+newPath);
 assert.equal(byPath.get(newPath)?.layer,'psr4-service','M04 service must be namespaced: '+newPath);
}
const managerProvider=managePostController;
assert.match(managerProvider,/ProviderAbsenceContactService/,'Absence contact uses owned service');
assert.match(managerProvider,/ProviderServiceAssignmentService/,'Provider rate uses owned service');
assert.doesNotMatch(managerProvider,/\/services\/provider-(?:services|absence-cases)\.php/,'No M04 legacy requires');
for(const [oldPath,newPath,owner] of [
 ['src/services/service-types.php','src/Application/Service/ServiceTypeManagementService.php','M04'],
 ['src/services/organization-breaks.php','src/Application/Service/OrganizationBreakManagementService.php','M03']
]) {
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Legacy manager must stay removed: '+oldPath);
 assert.ok(!byPath.has(oldPath),'Legacy manager still inventoried: '+oldPath);
 assert.equal(byPath.get(newPath)?.owner,owner,'Owned service requires original module '+owner);
 assert.equal(byPath.get(newPath)?.layer,'psr4-service','Owned service must be PSR-4');
}
const manageEntry=fs.readFileSync(path.join(root,'src/Application/Controller/ManageController.php'),'utf8');
assert.ok(manageEntry.includes('private readonly \\Closure $databaseFactory') && manageEntry.includes('ManagePostController($database)'),'M01 manage route must inject its shared database into POST handler');
assert.ok(managePostController.includes('private readonly Database $database'),'M01 POST handler must accept the shared database');
assert.doesNotMatch(managePostController,/fromCurrentConnection\(\)|\\\\db\(\)|new \\Queue\\Infrastructure\\Database/,'M01 POST handler must not open hidden database connections');
const scopedManagement=managePostController;
assert.ok(scopedManagement.includes('ServiceTypeManagementService($this->database)'),'M01 service type mutation must use the injected database');
assert.ok(scopedManagement.includes('OrganizationBreakManagementService($this->database)'),'M01 organization break mutation must use the injected database');
assert.doesNotMatch(scopedManagement,/\/services\/(?:service-types|organization-breaks)\.php/);
for(const [oldPath,newPath,owner] of [
 ['src/services/operator-roles.php','src/Application/Service/ReceptionOperatorRoleService.php','M09'],
 ['src/services/organization-logo.php','src/Application/Service/OrganizationLogoService.php','M01']
]) {
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Deleted legacy service restored: '+oldPath);
 assert.ok(!byPath.has(oldPath),'Deleted service still owned under legacy path: '+oldPath);
 assert.equal(byPath.get(newPath)?.owner,owner,'Owned service must have module '+owner);
 assert.equal(byPath.get(newPath)?.layer,'psr4-service','Owned service must be PSR-4');
}
const operatorActions=managerPostController;
assert.ok(operatorActions.includes('ReceptionOperatorRoleService($this->database)'),'M06 operator role action must reuse the injected database');
assert.doesNotMatch(operatorActions,/\/services\/operator-roles\.php/);
const orgLogoActions=fs.readFileSync(path.join(root,'src/Application/Service/OrganizationManagementService.php'),'utf8');
assert.ok(orgLogoActions.includes('OrganizationLogoService($this->database)'),'Organization logo write must use injected database');
for(const [oldPath,newPath,owner] of [
 ['src/services/reception-accounts.php','src/Application/Service/ReceptionAccountManagementService.php','M10'],
 ['src/services/queue-displays.php','src/Application/Service/QueueDisplayManagementService.php','M13']
]) {
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Deleted legacy service restored: '+oldPath);
 assert.ok(!byPath.has(oldPath),'Deleted service remains in ownership inventory: '+oldPath);
 assert.equal(byPath.get(newPath)?.owner,owner,'Owned service must have module '+owner);
 assert.equal(byPath.get(newPath)?.layer,'psr4-service','Owned service must be PSR-4');
}
const scopedReceipts=managerPostController;
const scopedDisplays=managePostController;
assert.ok(scopedReceipts.includes('ReceptionAccountManagementService($this->database)'),'M06 reception account action must reuse the injected database');
assert.ok(scopedDisplays.includes('QueueDisplayManagementService($this->database)'),'M01 queue display mutation must use the injected database');
assert.doesNotMatch(scopedDisplays,/\/services\/queue-displays\.php/);
assert.doesNotMatch(fs.readFileSync(path.join(root,'src/bootstrap.php'),'utf8'),/\/services\/reception-accounts\.php/);
assert.ok(!fs.existsSync(path.join(root,'src/services/report-export.php')),'Legacy CSV export restored');
assert.ok(!byPath.has('src/services/report-export.php'),'Legacy CSV remains in manifest');
assert.equal(byPath.get('src/Application/Service/ReportCsvExportService.php')?.owner,'M14');
assert.equal(byPath.get('src/Application/Service/ReportCsvExportService.php')?.layer,'psr4-service');
assert.match(fs.readFileSync(path.join(root,'src/Application/Controller/ReportsController.php'),'utf8'),/ReportCsvExportService/);
for(const [oldPath,newPath] of [
 ['src/services/providers.php','src/Application/Service/ProviderManagementService.php'],
 ['src/services/provider-specialties.php','src/Application/Service/ProviderSpecialtyManagementService.php'],
 ['src/services/bookable-resources.php','src/Application/Service/BookableResourceManagementService.php']
]) {
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Deleted M04 service restored: '+oldPath);
 assert.ok(!byPath.has(oldPath),'Deleted M04 service remains in inventory: '+oldPath);
 assert.equal(byPath.get(newPath)?.owner,'M04');
 assert.equal(byPath.get(newPath)?.state,'namespaced');
 assert.equal(byPath.get(newPath)?.layer,'psr4-service');
}
const m04Controller=managePostController;
for(const cls of ['ProviderManagementService','ProviderSpecialtyManagementService','BookableResourceManagementService'])
 assert.ok(m04Controller.includes(cls+'($this->database)'),'M04 controller must inject shared database into owned service: '+cls);
for(const old of ['providers','provider-specialties','bookable-resources'])
 assert.ok(!m04Controller.includes('/services/'+old+'.php'),'Legacy M04 import forbidden');
for(const [oldPath,newPath,layer] of [
 ['src/repositories/subscriptions.php','src/Application/Repository/SubscriptionRecordsRepository.php','psr4-repository'],
 ['src/services/subscription-admin.php','src/Application/Service/SubscriptionAdministrationService.php','psr4-service']
]){
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Deleted M20 legacy restored: '+oldPath);
 assert.ok(!byPath.has(oldPath),'Deleted M20 legacy remains in manifest');
 assert.equal(byPath.get(newPath)?.owner,'M20');
 assert.equal(byPath.get(newPath)?.layer,layer);
 assert.equal(byPath.get(newPath)?.state,'namespaced');
}
for(const name of ['AdminController','DashboardController','SubscriptionController']){
 const src=fs.readFileSync(path.join(root,'src/Application/Controller/'+name+'.php'),'utf8');
 assert.doesNotMatch(src,/\/repositories\/subscriptions\.php|\/services\/subscription-admin\.php/,'Legacy M20 require: '+name);
 assert.match(src,/SubscriptionRecordsRepository/,'M20 reads require owned repository: '+name);
}
assert.match(adminDirect,/SubscriptionAdministrationService/,'M20 admin actions require owned service');
for(const [oldPath,newPath] of [
 ['src/repositories/reports.php','src/Application/Repository/AppointmentReportsRepository.php'],
 ['src/repositories/manual-receipt-reports.php','src/Application/Repository/ManualReceiptReportsRepository.php']
]) {
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Deleted M14 report repo restored: '+oldPath);
 assert.ok(!byPath.has(oldPath),'Deleted M14 report repo remains in inventory');
 assert.equal(byPath.get(newPath)?.owner,'M14');
 assert.equal(byPath.get(newPath)?.layer,'psr4-repository');
 assert.equal(byPath.get(newPath)?.state,'namespaced');
}
for(const p of ['src/bootstrap.php','src/Application/Controller/ReportsController.php','src/Application/Service/ReportCsvExportService.php'])
 assert.doesNotMatch(fs.readFileSync(path.join(root,p),'utf8'),/\/repositories\/(?:reports|manual-receipt-reports)\.php|\\reportScope\(/,'M14 no legacy report functions: '+p);
for(const [oldPath,newPath,layer] of [
 ['src/repositories/identity.php','src/Application/Repository/IdentityRepository.php','psr4-repository'],
 ['src/services/otp.php','src/Application/Service/OtpService.php','psr4-service']
]){
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Deleted M02 legacy restored: '+oldPath);
 assert.ok(!byPath.has(oldPath),'Deleted M02 legacy remains in manifest');
 assert.equal(byPath.get(newPath)?.owner,'M02');
 assert.equal(byPath.get(newPath)?.layer,layer);
 assert.equal(byPath.get(newPath)?.state,'namespaced');
}
const m02Bridge=fs.readFileSync(path.join(root,'src/core/identity.php'),'utf8');
assert.doesNotMatch(m02Bridge,/\/repositories\/identity\.php/);
assert.match(m02Bridge,/IdentityRepository::fromCurrentConnection\(\)/);
assert.match(m02Bridge,/OtpService/);
for(const [oldPath,newPath] of [
 ['src/services/administration.php','src/Application/Service/SiteAdministrationService.php'],
 ['src/services/integrations.php','src/Application/Service/IntegrationSettingsService.php'],
 ['src/services/organization-management.php','src/Application/Service/OrganizationManagementService.php']
]) {
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Deleted M01 legacy service restored: '+oldPath);
 assert.ok(!byPath.has(oldPath),'Deleted M01 service remains in inventory: '+oldPath);
 assert.equal(byPath.get(newPath)?.owner,'M01');
 assert.equal(byPath.get(newPath)?.layer,'psr4-service');
 assert.equal(byPath.get(newPath)?.state,'namespaced');
}
const adminPostSource=fs.readFileSync(path.join(root,'src/Application/Controller/AdminPostController.php'),'utf8');
const managePostSource=fs.readFileSync(path.join(root,'src/Application/Controller/ManagePostController.php'),'utf8');
assert.ok(adminPostSource.includes('SiteAdministrationService($database, new AdministrationRepository($database))'),'M01 admin actions must use the owned site service with injected database');
assert.ok(managePostSource.includes('OrganizationManagementService($this->database)'),'M01 manage actions must inject the shared database into the owned service');
for(const source of [adminPostSource,managePostSource])
 assert.doesNotMatch(source,/\/services\/(?:administration|integrations|organization-management)\.php/,'No M01 legacy requires');
for(const [oldPath,newPath] of [
 ['src/services/sms.php','src/Application/Service/SmsCodeDispatchService.php'],
 ['src/services/sms/kavenegar.php','src/Application/Service/SmsKavenegarTransportService.php'],
 ['src/services/sms/webhook.php','src/Application/Service/SmsWebhookTransportService.php'],
 ['src/services/sms/notification.php','src/Application/Service/BookingSmsNotificationService.php']
]){
 assert.ok(!fs.existsSync(path.join(root,oldPath)),'Deleted M07 legacy SMS code restored: '+oldPath);
 assert.ok(!byPath.has(oldPath),'Deleted M07 legacy SMS remains inventoried: '+oldPath);
 assert.equal(byPath.get(newPath)?.owner,'M07');
 assert.equal(byPath.get(newPath)?.layer,'psr4-service');
 assert.equal(byPath.get(newPath)?.state,'namespaced');
}
for(const p of ['src/bootstrap.php','bin/send-booking-sms.php']){
 const source=fs.readFileSync(path.join(root,p),'utf8');
 assert.doesNotMatch(source,/\/services\/sms(?:\/[^\s'"]+)?\.php/,'SMS legacy includes forbidden: '+p);
}
assert.match(fs.readFileSync(path.join(root,'bin/send-booking-sms.php'),'utf8'),/BookingSmsNotificationService/);
for(const [file,klass] of [['KavenegarSender','SmsKavenegarTransportService'],['WebhookSender','SmsWebhookTransportService']])
 assert.match(fs.readFileSync(path.join(root,'src/Application/Infrastructure/Sms/'+file+'.php'),'utf8'),new RegExp(klass));
assert.match(fs.readFileSync(path.join(root,'src/Application/Service/OtpService.php'),'utf8'),/SmsCodeDispatchService/);
const counts={};for(const e of inventory.entries)counts[e.state]=(counts[e.state]||0)+1;
console.log('M15 ownership inventory validated: '+actual.length+' files; '+JSON.stringify(counts)+'. No unowned PHP source or CSS/JS assets.');
