<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$views=['manage','dashboard','book','auth','otp','reset','home','users','admin','account','reports','manage-bookings','receipt-verification'];
foreach($views as $name){
 $source=file_get_contents($root.'/src/views/'.$name.'.php');
 if(preg_match('/\b(?:query|db|currentUser|managingOrgs)\s*\(/',$source))throw new RuntimeException("Data access in view: ".$name);
}
foreach(['admin','account','auth','users','home','dashboard','manage'] as $name){
 $controllerClass=ucfirst($name).'Controller';
 $controllerPath=in_array($name,['home','account','users','dashboard','book','auth','admin','manage'],true)
  ? $root.'/src/Application/Controller/'.$controllerClass.'.php'
  : $root.'/src/pages/'.$name.'.php';
 $source=file_get_contents($controllerPath);
 if(preg_match('/\b(?:query|db)\s*\(/',$source))throw new RuntimeException("SQL in controller: ".$name);
}
$receiptVerificationController=file_get_contents($root.'/src/Application/Controller/ReceiptVerificationController.php');
$receiptVerificationView=file_get_contents($root.'/src/views/receipt-verification.php');
$receiptRoutes=file_get_contents($root.'/src/core/routes.php');
$receiptFactory=file_get_contents($root.'/src/Application/Controller/ControllerFactory.php');
$receiptController=file_get_contents($root.'/src/Application/Controller/ReceiptController.php');
$receiptRouter=file_get_contents($root.'/src/Application/Http/Router.php');
if(preg_match('/\\bdb\\s*\\(/',$receiptController.$receiptVerificationController)
 || !str_contains($receiptController,'private readonly Database $database')
 || !str_contains($receiptVerificationController,'private readonly Database $database')
 || !str_contains($receiptFactory,"'receipt' => new ReceiptController(new \\Queue\\Infrastructure\\Database(\\db()))")
 || !str_contains($receiptFactory,"'receipt-verify' => new ReceiptVerificationController(new \\Queue\\Infrastructure\\Database(\\db()))")) {
 throw new RuntimeException('M11 receipt controllers must receive the request Database from the composition root');
}
if(!str_contains($receiptRoutes,"'receipt-verify'=>'receipt-verify'")
 || !str_contains($receiptFactory,"'receipt-verify' => new ReceiptVerificationController(new \\Queue\\Infrastructure\\Database(\\db()))")
 || !str_contains($receiptRouter,"'receipt-verify'")
 || !str_contains($receiptVerificationController,'verifyPublic')
 || !str_contains($receiptVerificationView,'تأیید پرداخت یا تسویه بانکی نیست')) {
 throw new RuntimeException('Public receipt verification must be routed, signed and explicitly not claim bank settlement');
}
$receptionSource=file_get_contents($root.'/src/Application/Controller/ReceptionController.php');
if(str_contains($receptionSource,'/pages/reception.php') || str_contains($receptionSource,'FROM bookings b')
 || !str_contains($receptionSource,'private readonly \\Closure $databaseFactory')
 || preg_match('/fromCurrentConnection\\s*\\(/',$receptionSource)
 || str_contains($receptionSource,'new \\Queue\\Infrastructure\\Database(')
 || !str_contains($receiptFactory,"'reception' => new ReceptionController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")) {
 throw new RuntimeException('Reception controller must use a lazy shared Database factory after authorization and must not create hidden connections');
}
$homeSource=file_get_contents($root.'/src/Application/Controller/HomeController.php');
$usersSource=file_get_contents($root.'/src/Application/Controller/UsersController.php');
if(!str_contains($homeSource,'private readonly Database $database')
 || preg_match('/fromCurrentConnection\\s*\\(/',$homeSource)
 || str_contains($homeSource,'new \\Queue\\Infrastructure\\Database(')
 || !str_contains($receiptFactory,"'home' => new HomeController(new \\Queue\\Infrastructure\\Database(\\db()))")
 || !str_contains($usersSource,'private readonly \\Closure $databaseFactory')
 || preg_match('/fromCurrentConnection\\s*\\(/',$usersSource)
 || str_contains($usersSource,'new \\Queue\\Infrastructure\\Database(')
 || !str_contains($receiptFactory,"'users' => new UsersController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")) {
 throw new RuntimeException('Home and user directory controllers must receive one composed Database and must not create hidden connections');
}
$reportsSource=file_get_contents($root.'/src/Application/Controller/ReportsController.php');
$reportCsvSource=file_get_contents($root.'/src/Application/Service/ReportCsvExportService.php');
if(!str_contains($reportsSource,'private readonly \\Closure $databaseFactory')
 || preg_match('/fromCurrentConnection\\s*\\(/',$reportsSource)
 || !str_contains($receiptFactory,"'reports' => new ReportsController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")
 || str_contains($reportCsvSource,'AppointmentReportsRepository::fromCurrentConnection')
 || !str_contains($reportsSource,'new PaymentReportsRepository($database)')
 || !str_contains($reportsSource,'new PaymentHistoryRepository($database)')
 || !str_contains($reportsSource,'new SmsReportsRepository($database)')
 || !str_contains($reportsSource,'new ManualReceiptReportsRepository($database, $appointmentReports)')) {
 throw new RuntimeException('M14 report controller and CSV export must reuse the request-scoped Database composed by ControllerFactory');
}
$accountSource=file_get_contents($root.'/src/Application/Controller/AccountController.php');
$cancelSource=file_get_contents($root.'/src/Application/Controller/CancelController.php');
if(!str_contains($accountSource,'private readonly \\Closure $databaseFactory')
 || preg_match('/fromCurrentConnection\\s*\\(/',$accountSource)
 || str_contains($accountSource,'new \\Queue\\Infrastructure\\Database(')
 || !str_contains($receiptFactory,"'account' => new AccountController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")
 || !str_contains($cancelSource,'private readonly \\Closure $databaseFactory')
 || preg_match('/fromCurrentConnection\\s*\\(/',$cancelSource)
 || str_contains($cancelSource,'new \\Queue\\Infrastructure\\Database(')
 || !str_contains($receiptFactory,"'cancel' => new CancelController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")) {
 throw new RuntimeException('Account and cancellation controllers must receive lazy Database factories from the composition root');
}
$authSource=file_get_contents($root.'/src/Application/Controller/AuthController.php');
$resetSource=file_get_contents($root.'/src/Application/Controller/ResetController.php');
if(!str_contains($authSource,'private readonly \\Closure $databaseFactory')
 || preg_match('/fromCurrentConnection\\s*\\(/',$authSource)
 || str_contains($authSource,'new \\Queue\\Infrastructure\\Database(')
 || !str_contains($receiptFactory,"'auth' => new AuthController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")
 || !str_contains($resetSource,'private readonly \\Closure $databaseFactory')
 || preg_match('/fromCurrentConnection\\s*\\(/',$resetSource)
 || str_contains($resetSource,'new \\Queue\\Infrastructure\\Database(')
 || !str_contains($receiptFactory,"'reset' => new ResetController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")) {
 throw new RuntimeException('Auth and Reset controllers must receive lazy Database factories and avoid hidden repository connections');
}
$receptionRead=file_get_contents($root.'/src/Application/Repository/ReceptionBookingListRepository.php');
if(!str_contains($receptionRead,'WHERE s.organization_id=? AND s.slot_date=?')) {
 throw new RuntimeException('Reception read repository must scope by tenant and requested date');
}
$reserveController=file_get_contents($root.'/src/Application/Controller/ReserveController.php');
if(str_contains($reserveController,'/pages/reserve.php')
 || !str_contains($reserveController,'PaymentHoldService')
 || !str_contains($reserveController,"partialRoute() === 'reserve'")
 || !str_contains($reserveController,'private readonly \\Closure $databaseFactory')
 || str_contains($reserveController,'fromCurrentConnection()')
 || str_contains($reserveController,'new \\Queue\\Infrastructure\\Database(')
 || !str_contains($reserveController,'new OrganizationDirectoryRepository($database)')
 || !str_contains($reserveController,'new BookingPricePolicyRepository($database)')
 || !str_contains($reserveController,'new BookingService($database, $repository')
 || !str_contains($receiptFactory,"'reserve' => new ReserveController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")) {
 throw new RuntimeException('Reservation controller must reuse one lazy Database across directory, pricing, hold and booking services while guarding partial financial holds');
}
foreach (['admin','manage'] as $name) {
 $path=$root.'/src/Application/Controller/'.ucfirst($name).'Controller.php';
 $source=file_get_contents($path);
 if(str_contains($source,'/pages/'.$name.'.php') || !str_contains($source,'$request->method')) {
  throw new RuntimeException('Direct administration/management controller contract failed: '.$name);
 }
}
$adminPostController=file_get_contents($root.'/src/Application/Controller/AdminPostController.php');
$adminController=file_get_contents($root.'/src/Application/Controller/AdminController.php');
if(!str_contains($adminController,'private readonly \Closure $databaseFactory')
 || !str_contains($adminController,'superadmin($this->database())')
 || !str_contains($adminController,'new AdminPostController(fn (): Database => $this->database()))->handle()')
 || !str_contains($receiptFactory,"'admin' => new AdminController(static fn() => new \Queue\Infrastructure\Database(\db()))")
 || !str_contains($adminPostController,'private readonly \Closure $databaseFactory')
 || !str_contains($adminPostController,'checkCsrf();')
 || !str_contains($adminPostController,"rateLimit('admin', 60, 3600)")
 || !str_contains($adminPostController,"in_array(\$action, ['org', 'manager', 'subscription_refund', 'subscription_attach_authority', 'subscription_retry', 'subscription_plan', 'validity', 'toggle'], true)")) {
 throw new RuntimeException('Admin controller must lazily create one Database only after superadmin, CSRF, rate-limit and action validation');
}
$adminGuardPosition=strpos($adminController,'superadmin($this->database())');
$adminDatabasePosition=strpos($adminController,'$this->database()');
$adminPostCsrfPosition=strpos($adminPostController,'checkCsrf();');
$adminPostRatePosition=strpos($adminPostController,"rateLimit('admin', 60, 3600)");
$adminPostAllowlistPosition=strpos($adminPostController,'in_array($action,');
$adminPostDatabasePosition=strpos($adminPostController,'$this->database()');
if($adminGuardPosition===false || $adminDatabasePosition===false || $adminDatabasePosition<$adminGuardPosition
 || $adminPostCsrfPosition===false || $adminPostRatePosition<$adminPostCsrfPosition
 || $adminPostAllowlistPosition<$adminPostRatePosition || $adminPostDatabasePosition<$adminPostAllowlistPosition) {
 throw new RuntimeException('Admin database creation order regressed ahead of authorization, CSRF, rate limit or action validation');
}

$topUpSource=file_get_contents($root.'/src/Application/Controller/TopUpController.php');
$paymentReturnSource=file_get_contents($root.'/src/Application/Controller/PaymentReturnController.php');
if(!str_contains($topUpSource,'private readonly \\Closure $databaseFactory')
 || str_contains($topUpSource,'new \\Queue\\Infrastructure\\Database(')
 || preg_match('/fromCurrentConnection\\s*\\(/',$topUpSource)
 || !str_contains($receiptFactory,"'topup' => new TopUpController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")
 || !str_contains($paymentReturnSource,'private readonly \\Closure $databaseFactory')
 || str_contains($paymentReturnSource,'new \\Queue\\Infrastructure\\Database(')
 || preg_match('/fromCurrentConnection\\s*\\(/',$paymentReturnSource)
 || !str_contains($receiptFactory,"'payment-return' => new PaymentReturnController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")) {
 throw new RuntimeException('Payment top-up and return controllers must receive lazy Database factories from the composition root');
}

$publicProfileRepo=file_get_contents($root.'/src/Application/Repository/OrganizationProfileRepository.php');
$publicProfileSvc=file_get_contents($root.'/src/Application/Service/OrganizationProfileService.php');
if(!str_contains($publicProfileRepo,'WHERE organization_id=?')
 || !str_contains($publicProfileRepo,'FOR UPDATE')
 || !str_contains($publicProfileSvc,'requireManage($org)')
 || !str_contains($publicProfileSvc,'mb_check_encoding')) {
 throw new RuntimeException('M01 public profile must validate UTF-8 and preserve tenant transaction and role guard');
}

$scheduleRepoSource=file_get_contents($root.'/src/Application/Repository/ScheduleRulesRepository.php');
$referralRepoSource=file_get_contents($root.'/src/Application/Repository/ReferralPoliciesRepository.php');
$referralServiceSource=file_get_contents($root.'/src/Application/Service/ReferralPolicyService.php');
if(!str_contains($scheduleRepoSource,'FOR UPDATE') || !str_contains($scheduleRepoSource,'organization_id=?')
 || !str_contains($referralRepoSource,'organization_id=?') || !str_contains($referralRepoSource,'requireManage($org)')
 || !str_contains($referralServiceSource,'requireManage($org)')) {
 throw new RuntimeException('Calendar and referral repositories require tenant lock and role guard');
}

$socialRepo=file_get_contents($root.'/src/Application/Repository/SocialLinksRepository.php');
$socialService=file_get_contents($root.'/src/Application/Service/SocialLinksService.php');
if(!str_contains($socialRepo,'WHERE organization_id=?')
 || !str_contains($socialRepo,'FOR UPDATE')
 || !str_contains($socialService,'requireManage($organizationId)')
 || !str_contains($socialService,'FILTER_VALIDATE_URL')) {
 throw new RuntimeException('M01 social links must use a tenant-scoped repository and server-side HTTPS validation');
}
$notificationRepositorySource=file_get_contents($root.'/src/Application/Repository/BookingNotificationsRepository.php');
$notificationControllerSource=file_get_contents($root.'/src/Application/Controller/ManageBookingsReadController.php');
if(!str_contains($notificationRepositorySource,'s.organization_id=?')
 || !str_contains($notificationRepositorySource,"n.status='failed'")
 || !str_contains($notificationRepositorySource,'superseded_at IS NULL')
 || !str_contains($notificationControllerSource,'BookingNotificationsRepository')) {
 throw new RuntimeException('M07 notification retry must remain scoped, non-superseded and namespaced');
}
$smsSettingsRepository=file_get_contents($root.'/src/Application/Repository/SmsTemplatesRepository.php');
$reminderSettingsRepository=file_get_contents($root.'/src/Application/Repository/ReminderSettingsRepository.php');
if(!str_contains($smsSettingsRepository,'organization_id=?') || !str_contains($smsSettingsRepository,'FOR UPDATE')
 || !str_contains($reminderSettingsRepository,'organization_id=?') || !str_contains($reminderSettingsRepository,'FOR UPDATE')) {
 throw new RuntimeException('M07 settings must use tenant-scoped transactions and organization lock');
}
$managerRecoverySource=file_get_contents($root.'/src/Application/Repository/ManagerRecoveryRepository.php');
$managerRecoveryCli=file_get_contents($root.'/bin/reset-manager-password.php');
if(!str_contains($managerRecoverySource,'organization_users WHERE user_id=users.id')
 || !str_contains($managerRecoverySource,'must_change_password=1')
 || !str_contains($managerRecoveryCli,'ManagerRecoveryRepository')
 || str_contains($managerRecoveryCli,'/repositories/manager-recovery.php')) {
 throw new RuntimeException('Manager recovery requires a scoped PSR-4 repository and the original CLI safety rules');
}
foreach(glob($root.'/public/assets/modules/*/css/*.css') as $path){
 $name=basename($path,'.css');
 $css=file_get_contents($path);
 // @media print remains valid only when all nested selectors are scoped.
 // This is a deliberately bounded exception: the remainder of the CSS
 // contract continues to reject global page styling.
 if($name==='receipt'){
  if(substr_count($css,'@media print{')!==1)throw new RuntimeException('Receipt print media scope missing');
  $parts=explode('@media print{',$css,2);
  if(!str_ends_with(trim($parts[1]),'}'))throw new RuntimeException('Receipt print block malformed');
  $body=substr(trim($parts[1]),0,-1);
  // Remove line comments before parsing: they are metadata, not selectors.
  $css=preg_replace('~/\\*.*?\\*/~s','',$parts[0].$body);
 }
 foreach(explode('}', $css) as $rule){
  if(trim($rule)==='')continue;
  $selector=trim(explode('{',$rule,2)[0]);
  // Named @page rules are required for receipt paper profiles; allow only
  // the four explicit M11 page names and keep all ordinary selectors scoped.
  if($name==='receipt' && preg_match('/^@page\s+receipt-(?:58|80|a4|a5)$/',$selector))continue;
  foreach(explode(',',$selector) as $part){
   $part=trim($part);
   if(!str_starts_with($part,'.page-'.$name.' ') && !str_starts_with($part,'.page-'.$name.'['))
    throw new RuntimeException("Unscoped page style: ".$name);
  }
 }
}
foreach(glob($root.'/src/views/partials/*.php') as $path){
 if(preg_match('/\b(?:query|db|currentUser|managingOrgs)\s*\(/',file_get_contents($path)))throw new RuntimeException("Data access in partial: ".$path);
}
$managed=file_get_contents($root.'/src/Application/Repository/ManagedBookingsRepository.php');
if (!str_contains($managed,"new DateTimeZone('Asia/Tehran')")) {
    throw new RuntimeException('Managed booking list must use Tehran business date');
}
// Domain language must stay industry neutral: medical vocabulary is permitted
// as examples in documentation, never as mandatory booking/provider UI labels.
$publicBooking=file_get_contents($root.'/src/views/book.php');
$providerAdmin=file_get_contents($root.'/src/views/partials/providers.php');
if(preg_match('/پزشک|بیمار|مطب|کلینیک/u',$publicBooking.$providerAdmin)) {
 throw new RuntimeException('Industry-specific terminology in shared booking UI');
}
$readme=file_get_contents($root.'/README.md');
$requirements=file_get_contents($root.'/docs/PROJECT_REQUIREMENTS.fa.md');
if(!str_contains($readme,'industry-neutral') || !str_contains($requirements,'صنعت')) {
 throw new RuntimeException('Industry-neutral domain contract is missing');
}
// Specialty management must be scoped by unit and separated from service catalog.
$specialtyService=file_get_contents($root.'/src/Application/Service/ProviderSpecialtyManagementService.php');
$specialtyMigration=file_get_contents($root.'/database/migrations/040_provider_specialties.sql');
$specialtyView=file_get_contents($root.'/src/views/partials/provider-specialties.php');
if(!str_contains($specialtyService,'organization_id=? FOR UPDATE') ||
   !str_contains($specialtyService,'provider_specialty_assignments') ||
   !str_contains($specialtyMigration,'uq_provider_specialty_name') ||
   !str_contains($specialtyMigration,'FOREIGN KEY (organization_id,provider_id)') ||
   !str_contains($specialtyView,'specialty_assign')) {
    throw new RuntimeException('Unit-scoped specialists and specialties are not wired');
}
$adminSubscription=file_get_contents($root.'/src/views/partials/subscription-revenue.php');
if(substr_count($adminSubscription,'data-calendar data-allow-past data-clearable')!==2 ||
   !str_contains($adminSubscription,'name="sub_from"') ||
   !str_contains($adminSubscription,'name="sub_to"')) {
    throw new RuntimeException('Admin subscription date range requires two past-enabled Persian calendar controls');
}
$managerBooking=file_get_contents($root.'/src/Application/Controller/ManageBookingsReadController.php');
if(str_contains($managerBooking,"??date(") ||
   !str_contains($managerBooking,"new \\DateTimeZone('Asia/Tehran')")) {
    throw new RuntimeException('Manager booking dates must follow Tehran');
}
$managerBookingReadSource=file_get_contents($root.'/src/Application/Controller/ManageBookingsReadController.php');
if(preg_match('/\\bquery\\s*\\(/',$managerBookingReadSource)
 || !str_contains($managerBookingReadSource,'ReceptionBookingListRepository')
 || !str_contains($managerBookingReadSource,'allForOrganization($org)')) {
 throw new RuntimeException('M06 read controller must delegate reception queries to owned repositories');
}
$managerBookingEntry=file_get_contents($root.'/src/Application/Controller/ManageBookingsController.php');
if(preg_match('/\\b(?:query|db)\\s*\\(/',$managerBookingEntry)
 || !str_contains($managerBookingEntry,'requireManage($org, $database)')
 || !str_contains($managerBookingEntry,'ManageBookingsPostController($database))->handle($org)')
 || !str_contains($managerBookingEntry,'ManageBookingsReadController($database))->render($org)')
 || !str_contains($managerBookingEntry,'private readonly \Closure $databaseFactory')
 || !str_contains($managerBookingEntry,'\\requireManage($org, $database)')
 || !str_contains($receiptFactory,"'manage-bookings' => new ManageBookingsController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")) {
 throw new RuntimeException('M06 entry controller must authorize then delegate POST and read rendering');
}
// Resource selection is independent of the specialist and must be enforced at
// both booking and payment confirmation, not only in the public form.
$resourceRepo=file_get_contents($root.'/src/Application/Repository/ResourceAvailabilityRepository.php');
$resourceManagement=file_get_contents($root.'/src/Application/Service/BookableResourceManagementService.php');
$resourceSchema=file_get_contents($root.'/database/schema.sql');
$resourceForm=file_get_contents($root.'/src/views/partials/bookable-resources.php');
if(!str_contains($resourceRepo,'resource_services') ||
   !str_contains($resourceRepo,'booking_payment_intents') ||
   !str_contains($resourceManagement,'organization_id=? FOR UPDATE') ||
   !str_contains($resourceSchema,'uq_resource_scoped') ||
   !str_contains($resourceForm,'resource_service_attach')) {
    throw new RuntimeException('Resources must be tenant-scoped and capacity-aware');
}
// The SMS worker must check the supersession marker and current appointment
// state immediately before attempting any external provider dispatch.
$smsWorker=file_get_contents($root.'/bin/send-booking-sms.php');
if(!str_contains($smsWorker,'booking_status') ||
   !str_contains($smsWorker,"'superseded_at'") && !str_contains($smsWorker,"n.superseded_at") ||
   !str_contains($smsWorker,'$dispatchStarted=true;')) {
    throw new RuntimeException('SMS worker must revalidate cancellation and supersession before dispatch');
}
// A pre-dispatch SMS exception may happen after a booking change has
// superseded the claimed message. Such messages must never be retried.
if(!str_contains($smsWorker,"IF(superseded_at IS NOT NULL OR attempts>=5,'failed','pending')") ||
   !str_contains($smsWorker,'WHERE id=? AND status=\'sending\'')) {
    throw new RuntimeException('Superseded SMS must not be requeued after pre-dispatch failures');
}
// Display cursors are tenant/display-scoped and must never be allowed to
// advance beyond the maximum committed event for this display.
$displayRepository=file_get_contents($root.'/src/Application/Repository/DisplayRepository.php');
if(!str_contains($displayRepository,'MAX(e.id)') ||
   !str_contains($displayRepository,'strlen($cursor)>strlen($latest)') ||
   !str_contains($displayRepository,'strcmp($cursor,$latest)>0')) {
    throw new RuntimeException('Display cursor must be bounded by visible events');
}
// Top-up payments must be distinguishable from capacity-holding deposits.
$topupSource=file_get_contents($root.'/src/Application/Service/PaymentTopUpService.php');
$confirmationSource=file_get_contents($root.'/src/Application/Service/PaymentConfirmationService.php');
$expirySource=file_get_contents($root.'/bin/expire-payment-holds.php');
$schemaSource=file_get_contents($root.'/database/schema.sql');
if(!str_contains($topupSource,"createTopUp(")
   || !str_contains($confirmationSource,"purpose']==='topup'")
   || !str_contains($expirySource,"purpose']==='booking'")
   || !str_contains($schemaSource,"purpose ENUM('booking','topup')")){
    throw new RuntimeException('Additional payments must never reserve or release booking capacity');
}
// Recovering a timed-out bank verification may never let the old callback
// settle a new claim, and observed external references must remain auditable.
$fencing=file_get_contents($root.'/src/Application/Service/PaymentConfirmationService.php');
$recovery=file_get_contents($root.'/bin/recover-payments.php');
$migration=file_get_contents($root.'/database/migrations/048_payment_verification_fencing.sql');
if(!str_contains($fencing,'hash_equals($claim') ||
   !str_contains($fencing,'booking_payment_verification_evidence') ||
   !str_contains($recovery,'verification_claim=NULL') ||
   !str_contains($recovery,'NOT EXISTS (SELECT 1 FROM booking_payment_verification_evidence') ||
   !str_contains($migration,'UNIQUE KEY uq_verification_attempt')) {
    throw new RuntimeException('Stale bank verification must be fenced and independently auditable');
}
// Only the specific original payment intent can release its slot hold.
// Shared slot booked_count is never proof of payment ownership.
$ownershipMigration=file_get_contents($root.'/database/migrations/049_payment_capacity_ownership.sql');
$paymentIntents=file_get_contents($root.'/src/Application/Repository/PaymentIntentRepository.php');
$paymentConfirmation=file_get_contents($root.'/src/Application/Service/PaymentConfirmationService.php');
$expiry=file_get_contents($root.'/bin/expire-payment-holds.php');
$reconcile=file_get_contents($root.'/bin/reconcile-payment.php');
$paymentReconcileService=file_get_contents($root.'/src/Application/Service/PaymentReconciliationService.php');
$paymentReconcileMigration=file_get_contents($root.'/database/migrations/070_payment_reconciliation_events.sql');
$providerAvailability=file_get_contents($root.'/src/Application/Repository/ProviderAvailabilityRepository.php');
$resourceAvailability=file_get_contents($root.'/src/Application/Repository/ResourceAvailabilityRepository.php');
if(!str_contains($ownershipMigration,'capacity_reserved')
   ||!str_contains($paymentIntents,'capacity_reserved,expires_at')
   ||!str_contains($paymentConfirmation,"(int)$". "owner['capacity_reserved']===1")
   ||!str_contains($expiry,"(int)$". "intent['capacity_reserved']===1")
   ||!str_contains($paymentReconcileService,"(int)$". "intent['capacity_reserved'] === 1")
   ||!str_contains($paymentReconcileService,"verification_claim IS NULL")
   ||!str_contains($paymentReconcileService,"booking_payment_verification_evidence")
   ||!str_contains($paymentReconcileService,"booking_payment_reconciliation_events")
   ||!str_contains($reconcile,"PaymentReconciliationService")
   ||!str_contains($paymentReconcileMigration,"UNIQUE KEY uq_payment_reconciliation_payment")
   ||!str_contains($providerAvailability,'i.capacity_reserved=1')
   ||!str_contains($resourceAvailability,'i.capacity_reserved=1')) {
    throw new RuntimeException('Each bank payment must own its hold before capacity can be released');
}

$pricingPolicy=file_get_contents($root.'/src/Application/Repository/BookingPricePolicyRepository.php');
$subscriptionPeriodDomain=file_get_contents($root.'/src/Application/Domain/SubscriptionPeriod.php');
$schedulingPolicyRepo=file_get_contents($root.'/src/Application/Repository/SchedulingPolicyRepository.php');
if(!str_contains($pricingPolicy,'WHERE o.id=?')
   ||!str_contains($pricingPolicy,"parent_mode")
   ||!str_contains($subscriptionPeriodDomain,"'Asia/Tehran'")
   ||!str_contains($subscriptionPeriodDomain,"['p.created_at','p.paid_at','r.recorded_at']")
   ||!str_contains($schedulingPolicyRepo,'organization_id=?')
   ||!str_contains($schedulingPolicyRepo,'FOR UPDATE')
   ||!str_contains($schedulingPolicyRepo,'rollBack()')) {
 throw new RuntimeException('M03/M19/M20 policies must keep tenancy, Tehran UTC boundaries, transaction safety');
}

$customerAccountRepo=file_get_contents($root.'/src/Application/Repository/CustomerAccountRepository.php');
if(!str_contains($customerAccountRepo,'WHERE username=? OR phone=?')
 ||!str_contains($customerAccountRepo,'AND is_superadmin=0')
 ||!str_contains($customerAccountRepo,'NOT EXISTS (SELECT 1 FROM organization_users')
 ||!str_contains($customerAccountRepo,'password_hash=?')
 ||!str_contains($customerAccountRepo,'recovery_expires_at>UTC_TIMESTAMP()'))
 throw new RuntimeException('M02 customer account identity, isolation and guarded password mutations regressed');

$directorySource=file_get_contents($root.'/src/Application/Repository/DirectoryRepository.php');
$dashboardSource=file_get_contents($root.'/src/Application/Repository/SystemDashboardRepository.php');
if(!str_contains($directorySource,'session_version=session_version+1')
 ||!str_contains($directorySource,'AND is_superadmin=0')
 ||!str_contains($directorySource,'parent_id')
 ||!str_contains($dashboardSource,'superadmin()')
 ||!str_contains($dashboardSource,'s.slot_date=?')
 ||str_contains($dashboardSource,'fromCurrentConnection')
 ||str_contains($dashboardSource,'new Database(')) {
 throw new RuntimeException('M01/M14 directory and dashboard authorization or validity guard missing');
}

$breakRepo=file_get_contents($root.'/src/Application/Repository/OrganizationBreaksRepository.php');
$smsReportRepo=file_get_contents($root.'/src/Application/Repository/SmsReportsRepository.php');
$integrationRepo=file_get_contents($root.'/src/Application/Repository/IntegrationPolicyRepository.php');
$topupPresentation=file_get_contents($root.'/src/Application/Service/CustomerTopUpPresentationService.php');
if(!str_contains($breakRepo,'requireManage($org)')
 ||!str_contains($breakRepo,'b.organization_id=o.parent_id')
 ||!str_contains($breakRepo,'LIMIT 100')
 ||!str_contains($smsReportRepo,'AppointmentReportsRepository($this->database))->scope($org)')
 ||!str_contains($smsReportRepo,'s.slot_date BETWEEN ? AND ?')
 ||!str_contains($integrationRepo,"['sms','payment']")
 ||!str_contains($integrationRepo,'IntegrationPolicy::owner')
 ||!str_contains($integrationRepo,'IntegrationSecret::decrypt')
 ||!str_contains($topupPresentation,"PAYMENT_ENABLED")
 ||!str_contains($topupPresentation,'confirmed')) {
 throw new RuntimeException('M01/M03/M08/M14 scoped integrations, breaks, SMS reports and payment presentation contracts regressed');
}

$directory=file_get_contents($root.'/src/Application/Repository/OrganizationDirectoryRepository.php');
$finance=file_get_contents($root.'/src/Application/Repository/PaymentReportsRepository.php');
$history=file_get_contents($root.'/src/Application/Repository/PaymentHistoryRepository.php');
$displays=file_get_contents($root.'/src/Application/Repository/QueueDisplaysRepository.php');
if(!str_contains($directory,'requireManage($org)') || !str_contains($directory,'superadmin()')
 || !str_contains($directory,'WHERE organization_id=?')
 || !str_contains($finance,'AppointmentReportsRepository($this->database))->scope($org)') || !str_contains($finance,'s.slot_date BETWEEN ? AND ?')
 || !str_contains($finance,'PDOStatement') || !str_contains($history,'p.customer_id=?')
 || !str_contains($history,'AppointmentReportsRepository($this->database))->scope($org)')
 || !str_contains($displays,'requireManage($org)')
 || !str_contains($displays,'d.organization_id=?')
 || !str_contains($displays,'dp.sort_order,dp.provider_id')) {
 throw new RuntimeException('M01/M10/M13/M14 scoped owned directory, finance and display data regressions');
}

$tariffRepo=file_get_contents($root.'/src/Application/Repository/TariffsRepository.php');
$integrationSettingsRepo=file_get_contents($root.'/src/Application/Repository/IntegrationsRepository.php');
$adminRepo=file_get_contents($root.'/src/Application/Repository/AdministrationRepository.php');
$specialtyRepo=file_get_contents($root.'/src/Application/Repository/ProviderSpecialtiesRepository.php');
if(!str_contains($managed,'requireManage($org)')
 ||!str_contains($managed,"b.status='confirmed'")
 ||!str_contains($managed,'LIMIT 100')
 ||!str_contains($tariffRepo,'requireManage($org)')
 ||!str_contains($tariffRepo,'beginTransaction')
 ||!str_contains($tariffRepo,'FOR UPDATE')
 ||!str_contains($integrationSettingsRepo,'sms_secret=COALESCE')
 ||!str_contains($integrationSettingsRepo,'requireManage($org)')
 ||!str_contains($adminRepo,'superadmin()')
 ||!str_contains($specialtyRepo,'requireManage($org)')
 ||!str_contains($specialtyRepo,'a.organization_id=?')) {
 throw new RuntimeException('M01/M04/M06/M19 PSR-4 scoped repository contract regressed');
}

$customerQueueRepo=file_get_contents($root.'/src/Application/Repository/CustomerBookingsRepository.php');
$serviceCatalogRepo=file_get_contents($root.'/src/Application/Repository/ServiceTypesRepository.php');
if(!str_contains($customerQueueRepo,'b.customer_id=?')
 ||!str_contains($customerQueueRepo,'ahead.provider_id <=> mine.provider_id')
 ||!str_contains($customerQueueRepo,'ahead.organization_id=mine.organization_id')
 ||!str_contains($customerQueueRepo,"ahead.status='waiting'")
 ||!str_contains($customerQueueRepo,'ahead.id<mine.id')
 ||!str_contains($serviceCatalogRepo,'requireManage($org)')
 ||!str_contains($serviceCatalogRepo,'WHERE s.organization_id=?')
 ||!str_contains($serviceCatalogRepo,'h2.organization_id=?')) {
 throw new RuntimeException('M04/M05 owned service catalog and customer queue tenant scoping regressed');
}
$discountPolicy=file_get_contents($root.'/src/Application/Service/ReceptionDiscountPolicyService.php');
$managerDiscount=file_get_contents($root.'/src/Application/Controller/ManageBookingsPostController.php');
if(!str_contains($discountPolicy,'requireManage($org)')
 || !str_contains($discountPolicy,'beginTransaction')
 || !str_contains($discountPolicy,'ReceptionAccountRepository')
 || !str_contains($discountPolicy,'ON DUPLICATE KEY UPDATE')
 || !str_contains($discountPolicy,'rollBack')
 || !str_contains($managerDiscount,'ReceptionDiscountPolicyService')) {
 throw new RuntimeException('M09 owned reception discount policy guard regressed');
}
$childPolicyService=file_get_contents($root.'/src/Application/Service/ChildIntegrationPolicyService.php');
$orgManagement=file_get_contents($root.'/src/Application/Service/OrganizationManagementService.php');
if(!str_contains($childPolicyService,'requireManage($org)')
 || !str_contains($childPolicyService,'IntegrationPolicyRepository')
 || !str_contains($childPolicyService,'FOR UPDATE')
 || !str_contains($childPolicyService,'beginTransaction')
 || !str_contains($childPolicyService,'rollBack')
 || !str_contains($orgManagement,'ChildIntegrationPolicyService($this->database,new IntegrationPolicyRepository($this->database)))->save($org,$input)')) {
 throw new RuntimeException('M01 child integration policy owner and root lock regressed');
}
$contactService=file_get_contents($root.'/src/Application/Service/ProviderAbsenceContactService.php');
$providerRateService=file_get_contents($root.'/src/Application/Service/ProviderServiceAssignmentService.php');
$managerM04=file_get_contents($root.'/src/Application/Controller/ManagePostController.php');
if(!str_contains($contactService,'requireManage($org)')
 || !str_contains($contactService,'provider_absence_cases WHERE id=? AND organization_id=? FOR UPDATE')
 || !str_contains($contactService,'rollBack')
 || !str_contains($providerRateService,'service_providers WHERE id=? AND organization_id=? FOR UPDATE')
 || !str_contains($providerRateService,'service_types WHERE id=? AND organization_id=? FOR UPDATE')
 || !str_contains($providerRateService,'rollBack')
 || !str_contains($managerM04,'ProviderAbsenceContactService')
 || !str_contains($managerM04,'ProviderServiceAssignmentService')) {
 throw new RuntimeException('M04 owned provider policy contracts regressed');
}
$ownedServiceTypes=file_get_contents($root.'/src/Application/Service/ServiceTypeManagementService.php');
$ownedBreaks=file_get_contents($root.'/src/Application/Service/OrganizationBreakManagementService.php');
$managedServiceController=file_get_contents($root.'/src/Application/Controller/ManagePostController.php');
if(!str_contains($ownedServiceTypes,'requireManage($org)')
 || !str_contains($ownedServiceTypes,'service_types WHERE id=? AND organization_id=? FOR UPDATE')
 || !str_contains($ownedServiceTypes,'rollBack')
 || !str_contains($ownedBreaks,'requireManage($org)')
 || !str_contains($ownedBreaks,'organization_breaks WHERE id=? AND organization_id=? FOR UPDATE')
 || !str_contains($ownedBreaks,'rollBack')
 || !str_contains($managedServiceController,'ServiceTypeManagementService($this->database)')
 || !str_contains($managedServiceController,'OrganizationBreakManagementService($this->database)')) {
 throw new RuntimeException('M03/M04 owned break and catalog guards regressed');
}
$ownedOperator=file_get_contents($root.'/src/Application/Service/ReceptionOperatorRoleService.php');
$ownedLogo=file_get_contents($root.'/src/Application/Service/OrganizationLogoService.php');
$operatorController=file_get_contents($root.'/src/Application/Controller/ManageBookingsPostController.php');
$orgManagementLogo=file_get_contents($root.'/src/Application/Service/OrganizationManagementService.php');
if(!str_contains($ownedOperator,'requireManage($org)')
 || !str_contains($ownedOperator,'organization_id=? AND user_id=? AND role=?')
 || !str_contains($ownedOperator,'FOR UPDATE')
 || !str_contains($ownedOperator,'rollBack')
 || !str_contains($ownedLogo,'is_uploaded_file')
 || !str_contains($ownedLogo,'move_uploaded_file')
 || !str_contains($ownedLogo,'@unlink($destination)')
 || !str_contains($operatorController,'ReceptionOperatorRoleService($this->database)')
 || !str_contains($orgManagementLogo,'OrganizationLogoService($this->database)')) {
 throw new RuntimeException('M01/M09 owned operator and logo security contracts regressed');
}
$ownedAccount=file_get_contents($root.'/src/Application/Service/ReceptionAccountManagementService.php');
$ownedQueueDisplay=file_get_contents($root.'/src/Application/Service/QueueDisplayManagementService.php');
$ownedManageBooking=file_get_contents($root.'/src/Application/Controller/ManageBookingsPostController.php');
$ownedManageDisplay=file_get_contents($root.'/src/Application/Controller/ManagePostController.php');
$bootstrapCore=file_get_contents($root.'/src/bootstrap.php');
if(!str_contains($ownedAccount,'requireManage($org)')
 || !str_contains($ownedAccount,'ReceptionAccountRepository')
 || !str_contains($ownedAccount,'organization_id=? FOR UPDATE')
 || !str_contains($ownedAccount,'rollBack')
 || !str_contains($ownedQueueDisplay,'requireManage($org)')
 || !str_contains($ownedQueueDisplay,'organization_id=? AND active=1 FOR UPDATE')
 || !str_contains($ownedQueueDisplay,'token_hash')
 || !str_contains($ownedQueueDisplay,'rollBack')
 || !str_contains($ownedManageBooking,'ReceptionAccountManagementService($this->database)')
 || !str_contains($ownedManageDisplay,'QueueDisplayManagementService($this->database)')
 || str_contains($bootstrapCore,'services/reception-accounts.php')
 || str_contains($ownedManageDisplay,'services/queue-displays.php')) {
 throw new RuntimeException('M10/M13 scoped mutation contracts regressed');
}
$csvSource=file_get_contents($root.'/src/Application/Service/ReportCsvExportService.php');
$csvController=file_get_contents($root.'/src/Application/Controller/ReportsController.php');
$csvBootstrap=file_get_contents($root.'/src/bootstrap.php');
if(!str_contains($csvSource,'while($row=$rows->fetch(PDO::FETCH_NUM))')
 || !str_contains($csvSource,'Cache-Control: no-store')
 || !str_contains($csvSource,'safeCell')
 || !str_contains($csvController,'ReportCsvExportService')
 || str_contains($csvBootstrap,'services/report-export.php')) {
 throw new RuntimeException('M14 CSV export safety or owned wiring regressed');
}
$m04Controller=file_get_contents($root.'/src/Application/Controller/ManagePostController.php');
foreach([
 'ProviderSpecialtyManagementService'=>'src/Application/Service/ProviderSpecialtyManagementService.php',
 'BookableResourceManagementService'=>'src/Application/Service/BookableResourceManagementService.php',
 'ProviderManagementService'=>'src/Application/Service/ProviderManagementService.php'
] as $class=>$ownedPath){
 $source=file_get_contents($root.'/'.$ownedPath);
 if(!str_contains($source,'requireManage($org)')
   || !str_contains($source,"organization_id=?")
   || !str_contains($source,'FOR UPDATE')
   || !str_contains($source,'rollBack')
   || !str_contains($m04Controller,$class.'($this->database)'))
  throw new RuntimeException('M04 owned provider/resource catalog safety regression: '.$class);
}
if(str_contains($m04Controller,"services/providers.php")
 || str_contains($m04Controller,"services/provider-specialties.php")
 || str_contains($m04Controller,"services/bookable-resources.php"))
 throw new RuntimeException('M04 controller still loads legacy services');
$m20Repo=file_get_contents($root.'/src/Application/Repository/SubscriptionRecordsRepository.php');
$m20Admin=file_get_contents($root.'/src/Application/Service/SubscriptionAdministrationService.php');
$m20Controller=file_get_contents($root.'/src/Application/Controller/AdminController.php');
$m20Dash=file_get_contents($root.'/src/Application/Controller/DashboardController.php');
if(str_contains($m20Dash,'fromCurrentConnection') || !str_contains($m20Dash,'new SubscriptionRecordsRepository($this->database)') || !str_contains($m20Dash,'new CustomerTopUpPresentationService($this->database)')) {
 throw new RuntimeException('Dashboard must use the single Database instance composed by ControllerFactory');
}
$m20Subscription=file_get_contents($root.'/src/Application/Controller/SubscriptionController.php');
if(!str_contains($m20Repo,'superadmin()')
 || !str_contains($m20Repo,"u.role='manager'")
 || !str_contains($m20Repo,'subscription_refunds')
 || !str_contains($m20Admin,'superadmin()')
 || !str_contains($m20Admin,'FOR UPDATE')
 || !str_contains($m20Admin,'rollBack')
 || !str_contains($m20Controller,'SubscriptionAdministrationService')
 || !str_contains($m20Controller,'SubscriptionRecordsRepository')
 || !str_contains($m20Dash,'SubscriptionRecordsRepository')
 || !str_contains($m20Subscription,'SubscriptionRecordsRepository')
 || str_contains($m20Controller,'services/subscription-admin.php')
 || str_contains($m20Controller,'repositories/subscriptions.php')) {
 throw new RuntimeException('M20 owned subscription administration, tenant receipt or rollback contracts regressed');
}
$m14Reports=file_get_contents($root.'/src/Application/Repository/AppointmentReportsRepository.php');
$m14Receipts=file_get_contents($root.'/src/Application/Repository/ManualReceiptReportsRepository.php');
$m14Controller=file_get_contents($root.'/src/Application/Controller/ReportsController.php');
if(!str_contains($m14Reports,'requireManage($org)')
 || !str_contains($m14Reports,'superadmin()')
 || !str_contains($m14Reports,'o.parent_id=?')
 || !str_contains($m14Receipts,'appointmentReports->scope($org)')
 || !str_contains($m14Receipts,'corrected_irr')
 || !str_contains($m14Controller,'AppointmentReportsRepository')
 || !str_contains($m14Controller,'ManualReceiptReportsRepository')
 || str_contains(file_get_contents($root.'/src/bootstrap.php'),'/repositories/reports.php')) {
 throw new RuntimeException('M14 tenant-scoped owned reporting contract regressed');
}
$m02Identity=file_get_contents($root.'/src/Application/Repository/IdentityRepository.php');
$m02Otp=file_get_contents($root.'/src/Application/Service/OtpService.php');
$m02Bridge=file_get_contents($root.'/src/core/identity.php');
if(!str_contains($m02Identity,'organization_users')
 || !str_contains($m02Identity,'reception_operator_roles')
 || !str_contains($m02Identity,'a.user_id=? AND a.role=?')
 || !str_contains($m02Otp,'hash_equals')
 || !str_contains($m02Otp,'hash_hmac')
 || !str_contains($m02Otp,"'otp-mobile'")
 || !str_contains($m02Bridge,'IdentityRepository::fromCurrentConnection()')
 || !str_contains($m02Bridge,'OtpService')
 || str_contains(file_get_contents($root.'/src/bootstrap.php'),'/services/otp.php')) {
 throw new RuntimeException('M02 identity/OTP module ownership or security guard regressed');
}
$m01Site=file_get_contents($root.'/src/Application/Service/SiteAdministrationService.php');
$m01Integration=file_get_contents($root.'/src/Application/Service/IntegrationSettingsService.php');
$m01Org=file_get_contents($root.'/src/Application/Service/OrganizationManagementService.php');
$m01AdminController=file_get_contents($root.'/src/Application/Controller/AdminPostController.php');
$m01ManageController=file_get_contents($root.'/src/Application/Controller/ManagePostController.php');
$m01ManageEntry=file_get_contents($root.'/src/Application/Controller/ManageController.php');
if(!str_contains($m01ManageEntry,'private readonly \Closure $databaseFactory')
 || str_contains($m01ManageEntry,'fromCurrentConnection()')
 || str_contains($m01ManageEntry,'new \\Queue\\Infrastructure\\Database(')
 || !str_contains($m01ManageEntry,'new \\Queue\\Repository\\SchedulingPolicyRepository($database)')
 || !str_contains($m01ManageEntry,'new \\Queue\\Service\\ReminderSettingsService(new \\Queue\\Repository\\ReminderSettingsRepository($database))')
 || str_contains($m01ManageEntry,'SocialLinksService::connection()')
 || str_contains($m01ManageEntry,'\\db()')
 || !str_contains($m01ManageEntry,'ManagePostController($database)')
 || !str_contains($m01ManageEntry,'requireManage($org, $database)')
 || !str_contains($m01ManageEntry,'findOrg($org, $database)')
 || !str_contains($receiptFactory,"'manage' => new ManageController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")
 || !str_contains($m01Site,'superadmin()')
 || !str_contains($m01Site,'beginTransaction')
 || !str_contains($m01Site,'rollBack')
 || !str_contains($m01Integration,'requireManage($org)')
 || !str_contains($m01Integration,'parent_sms_policy')
 || !str_contains($m01Integration,'IntegrationSecret::encrypt')
 || !str_contains($m01Org,'requireManage($org)')
 || !str_contains($m01Org,'IntegrationSettingsService')
 || !str_contains($m01AdminController,'SiteAdministrationService($database, new AdministrationRepository($database))')
 || !str_contains($adminController,'private readonly \Closure $databaseFactory')
 || !str_contains($m01AdminController,'private readonly \Closure $databaseFactory')
 || str_contains($adminController,'fromCurrentConnection()')
 || str_contains($m01AdminController,'fromCurrentConnection()')
 || str_contains($adminController,'\\db()')
 || str_contains($m01AdminController,'\\db()')
 || !str_contains($adminController,'SubscriptionRecordsRepository($this->database())')
 || !str_contains($adminController,'SubscriptionAdministrationService($this->database())')
 || !str_contains($m01AdminController,'SubscriptionAdministrationService($database)')
 || !str_contains($m01ManageController,'OrganizationManagementService($this->database)')
 || str_contains($m01AdminController,'services/administration.php')
 || str_contains($m01ManageController,'services/organization-management.php')) {
 throw new RuntimeException('M01 scoped owned site/integration/organization management contract regressed');
}
$m07Worker=file_get_contents($root.'/bin/send-booking-sms.php');
$m07Code=file_get_contents($root.'/src/Application/Service/SmsCodeDispatchService.php');
$m07Notification=file_get_contents($root.'/src/Application/Service/BookingSmsNotificationService.php');
$m07Webhook=file_get_contents($root.'/src/Application/Service/SmsWebhookTransportService.php');
$m07Kavenegar=file_get_contents($root.'/src/Application/Service/SmsKavenegarTransportService.php');
if(!str_contains($m07Worker,'BookingSmsNotificationService')
 || str_contains($m07Worker,'services/sms.php')
 || !str_contains($m07Code,'SmsCodeDispatchService')
 || !str_contains($m07Notification,'idempotency_key')
 || !str_contains($m07Notification,'booking-sms-')
 || !str_contains($m07Notification,'max_redirects')
 || !str_contains($m07Kavenegar,'verify/lookup.json')
 || !str_contains($m07Webhook,'Authorization: Bearer')
 || !str_contains($m07Webhook,'max_redirects')) {
 throw new RuntimeException('M07 SMS transport owner, no-redirect and booking idempotency contracts regressed');
}
// M15: connection creation belongs to the composition root; these services
// must receive repositories/database dependencies and must not open hidden PDOs.
foreach ([
    'ReminderSettingsService.php',
    'SmsTemplatesService.php',
    'OrganizationManagementService.php',
] as $serviceFile) {
    $serviceSource = file_get_contents($root.'/src/Application/Service/'.$serviceFile);
    if (str_contains($serviceSource, 'fromCurrentConnection()') || str_contains($serviceSource, '\\db()')) {
        throw new RuntimeException('Hidden database connection factory in '.$serviceFile);
    }
}
echo "Architecture checks passed\n";


// Compatibility factories without any call sites are removed rather than retained as hidden DB entry points.
foreach ([
 'src/Application/Service/OrganizationLogoService.php',
 'src/Application/Repository/SmsReportsRepository.php',
 'src/Application/Repository/TariffsRepository.php',
 'src/Application/Repository/ServiceTypesRepository.php',
 'src/Application/Repository/IntegrationsRepository.php',
 'src/Application/Repository/ManagedBookingsRepository.php',
 'src/Application/Service/ProviderAbsenceContactService.php',
 'src/Application/Service/SiteAdministrationService.php',
 'src/Application/Service/OrganizationProfileService.php',
 'src/Application/Repository/OrganizationProfileRepository.php',
 'src/Application/Repository/AdministrationRepository.php',
 'src/Application/Repository/ProviderServicesRepository.php',
 'src/Application/Repository/OrganizationBreaksRepository.php',
 'src/Application/Repository/ProviderSpecialtiesRepository.php',
 'src/Application/Repository/BookableResourcesRepository.php',
 'src/Application/Repository/ProvidersRepository.php',
 'src/Application/Service/ServiceTypeManagementService.php',
 'src/Application/Service/ReceptionAccountManagementService.php',
 'src/Application/Service/OrganizationBreakManagementService.php',
 'src/Application/Service/ProviderServiceAssignmentService.php',
 'src/Application/Repository/SubscriptionRecordsRepository.php',
 'src/Application/Service/SubscriptionAdministrationService.php',
 'src/Application/Service/BookableResourceManagementService.php',
 'src/Application/Service/IntegrationSettingsService.php',
 'src/Application/Service/ChildIntegrationPolicyService.php',
 'src/Application/Service/ProviderSpecialtyManagementService.php',
 'src/Application/Repository/ReferralPoliciesRepository.php',
 'src/Application/Repository/CustomerAccountRepository.php',
 'src/Application/Repository/AppointmentReportsRepository.php',
 'src/Application/Repository/DirectoryRepository.php',
] as $factoryPath) {
 $factorySource=file_get_contents($root.'/'.$factoryPath);
 if (str_contains($factorySource,'fromCurrentConnection')) {
  throw new RuntimeException('Unused implicit Database factory reintroduced: '.$factoryPath);
 }
}


// Queue-display service and repository must receive the test/request Database explicitly.
foreach ([
 'src/Application/Service/QueueDisplayManagementService.php',
 'src/Application/Repository/QueueDisplaysRepository.php',
] as $factoryPath) {
 $factorySource=file_get_contents($root.'/'.$factoryPath);
 if (str_contains($factorySource,'fromCurrentConnection')) {
  throw new RuntimeException('Queue-display code must not reintroduce an implicit Database factory: '.$factoryPath);
 }
}


// Reporting repositories must receive an explicit request/test Database.
foreach ([
 'src/Application/Repository/PaymentHistoryRepository.php',
 'src/Application/Repository/PaymentReportsRepository.php',
 'src/Application/Repository/ManualReceiptReportsRepository.php',
] as $factoryPath) {
 $factorySource=file_get_contents($root.'/'.$factoryPath);
 if (str_contains($factorySource,'fromCurrentConnection')) {
  throw new RuntimeException('Implicit reporting Database factory reintroduced: '.$factoryPath);
 }
}


// Test-only queue/provider services must use explicit shared Database injection.
foreach ([
 'src/Application/Repository/CustomerBookingsRepository.php',
 'src/Application/Repository/PublicServiceOfferingsRepository.php',
 'src/Application/Service/ProviderManagementService.php',
 'src/Application/Service/ReceptionOperatorRoleService.php',
 'src/Application/Service/BookingMutationService.php',
] as $factoryPath) {
 $factorySource=file_get_contents($root.'/'.$factoryPath);
 if (str_contains($factorySource,'fromCurrentConnection')) {
  throw new RuntimeException('Test-only implicit Database factory reintroduced: '.$factoryPath);
 }
}


// BookingService concurrency workers must receive an explicit Database.
$bookingServiceSource=file_get_contents($root.'/src/Application/Service/BookingService.php');
if (str_contains($bookingServiceSource,'fromCurrentConnection')) {
 throw new RuntimeException('BookingService must not reintroduce an implicit Database factory');
}


// CLI workers compose a single explicit Database and inject owned repositories.
$bookingSmsWorker=file_get_contents($root.'/bin/send-booking-sms.php');
$validityWorker=file_get_contents($root.'/bin/refresh-organization-validity.php');
if (str_contains($bookingSmsWorker,'IntegrationPolicyRepository::fromCurrentConnection()')
    || !str_contains($bookingSmsWorker,'$integrationPolicyRepository=new \\Queue\\Repository\\IntegrationPolicyRepository($database)')
    || !str_contains($bookingSmsWorker,'$bookingRepository=new \\Queue\\Repository\\BookingRepository($database)')
    || str_contains($validityWorker,'OrganizationDirectoryRepository::fromCurrentConnection()')
    || !str_contains($validityWorker,'new \\Queue\\Repository\\OrganizationDirectoryRepository($database)')) {
    throw new RuntimeException('CLI workers must explicitly compose and inject their shared Database');
}


// Dashboard identity and organization reads must share its composed request Database.
$dashboardControllerSource=file_get_contents($root.'/src/Application/Controller/DashboardController.php');
foreach ([
    '\\requireUser($this->database)',
    '\\managingOrgs((int) $u[\'id\'], $this->database)',
    '\\operatorOrganizations((int) $u[\'id\'], $this->database)',
] as $requiredCall) {
    if (!str_contains($dashboardControllerSource,$requiredCall)) {
        throw new RuntimeException('Dashboard must reuse the request Database for identity/organization reads: '.$requiredCall);
    }
}

$identityHelpersSource=file_get_contents($root.'/src/core/identity.php');
if (!str_contains($identityHelpersSource,'function managingOrgs(int $userId, ?\\Queue\\Infrastructure\\Database $database = null)')
    || !str_contains($identityHelpersSource,'function operatorOrganizations(int $user, ?\\Queue\\Infrastructure\\Database $database = null)')
    || !str_contains($identityHelpersSource,'$user = currentUser($database);')
    || !str_contains($identityHelpersSource,'new \\Queue\\Repository\\IdentityRepository($database)')) {
    throw new RuntimeException('Identity organization helpers must accept and reuse the request Database');
}

$issuedReceiptService=file_get_contents($root.'/src/Application/Service/IssuedReceiptService.php');
$receiptPdfService=file_get_contents($root.'/src/Application/Service/ReceiptPdfService.php');
$receptionView=file_get_contents($root.'/src/views/partials/reception.php');
if(!str_contains($issuedReceiptService,"'booking','payment','settlement','refund'")
 || !str_contains($issuedReceiptService,"'refund_total_irr'")
 || !str_contains($issuedReceiptService,"'external_reference'")
 || !str_contains($receiptPdfService,"'refund' => 'استرداد تأییدشده'")
 || !str_contains($receiptPdfService,'جزئیات استردادهای ثبت‌شده')
 || !str_contains($receptionView,"\$balance['refund_recorded_irr']??0")
 || !str_contains($receptionView,'value="refund"')) {
 throw new RuntimeException('M11 confirmed refund receipt, immutable evidence and conditional issuance contract failed');
}
$receiptPdfService=file_get_contents($root.'/src/Application/Service/ReceiptPdfService.php');
$receiptControllerPdf=file_get_contents($root.'/src/Application/Controller/ReceiptController.php');
$receiptViewPdf=file_get_contents($root.'/src/views/receipt.php');
if(!str_contains($receiptPdfService,"SetDirectionality('rtl')")
 || !str_contains($receiptPdfService,"'default_font' => 'dejavusans'")
 || !str_contains($receiptPdfService,'type="QR"')
 || !str_contains($receiptControllerPdf,"format'] ?? '') === 'pdf'")
 || !str_contains($receiptControllerPdf,'Content-Type: application/pdf')
 || !str_contains($receiptViewPdf,'data-receipt-pdf-download')) {
 throw new RuntimeException('M11 downloadable Persian PDF, RTL font, signed QR and download route contract failed');
}
