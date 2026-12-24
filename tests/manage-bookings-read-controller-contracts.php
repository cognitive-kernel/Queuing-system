<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$entry=file_get_contents($root.'/src/Application/Controller/ManageBookingsController.php');
$read=file_get_contents($root.'/src/Application/Controller/ManageBookingsReadController.php');
$factory=file_get_contents($root.'/src/Application/Controller/ControllerFactory.php');
$identity=file_get_contents($root.'/src/core/identity.php');
if(!is_string($entry)||!is_string($read)||!is_string($factory)) throw new RuntimeException('M06 manager-bookings controller boundary is incomplete');
$authorization=strpos($entry,'\\requireManage($org, $database)');
$mutation=strpos($entry,'ManageBookingsPostController(');
$render=strpos($entry,'ManageBookingsReadController($database))->render($org)');
if($authorization===false||$mutation===false||$render===false||!($authorization<$mutation&&$mutation<$render)
 || !str_contains($entry,'ManageBookingsPostController($database)')) {
 throw new RuntimeException('M06 request entry must authorize before delegating mutations and read rendering');
}
if(preg_match('/\b(?:query|db)\s*\(/',$entry)) throw new RuntimeException('M06 entry controller must not own SQL or database access');
if(!str_contains($entry,'private readonly \\Closure $databaseFactory') || !str_contains($factory,"'manage-bookings' => new ManageBookingsController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")) {
 throw new RuntimeException('M06 database must be composed once in the controller factory and injected into the route controller');
}
if(!str_contains($identity,'function requireManage(int $orgId, ?\\Queue\\Infrastructure\\Database $database = null)')
 || !str_contains($identity,'function requireFinance(int $org, ?\\Queue\\Infrastructure\\Database $database = null)')) {
 throw new RuntimeException('M02 tenant and finance guards must accept the request-scoped Database');
}
if(!str_contains($read,'private readonly Database $database') || str_contains($read,'new \\Queue\\Infrastructure\\Database') || str_contains($read,'\\db()')) {
 throw new RuntimeException('M06 read controller must use its injected database connection');
}
foreach(['validDate($date)','validDate($receptionDate)',"new \\DateTimeZone('Asia/Tehran')",'availableSlots($org,$date,$this->database)','availableSlots($org,$day,$this->database)','ManagedBookingsRepository($this->database))->forOrganization($org)','ResourceAvailabilityRepository($this->database)','->choices($org,(int)$bookingRow[\\'service_id\\']','ProvidersRepository($this->database)','ReferralPoliciesRepository($this->database)','ReceptionOperatorRoleService($this->database)','BookingNotificationsRepository','ReceptionBookingListRepository','->forDate($org,$receptionDate)','->allForOrganization($org)','ReceptionAccountRepository','DiscountApprovalService','BankStatementImportService','BankStatementDisputeService','RefundObligationSettlementService','IssuedReceiptService','ReceptionService','CrossUnitServiceMappingRepository','destinationOptions(\\managingOrgs((int)$current[\'id\'],$this->database),$org)','transferDestinationOptions',"/views/manage-bookings.php"] as $contract){
 if(!str_contains($read,$contract)) throw new RuntimeException('M06 read/render contract missing: '.$contract);
}
if(str_contains($read,'fromCurrentConnection()')) throw new RuntimeException('M06 read controller must not create hidden database connections');
if(preg_match('/\bquery\s*\(/',$read)) throw new RuntimeException('M06 read controller must delegate SQL to owned repositories');
if(!str_contains($read,"$"."entry['balance']")||!str_contains($read,"$"."entry['issued_receipts']")) throw new RuntimeException('M06 reception row enrichment must remain in the read handler');
echo "M06 manager-bookings authorization, injected database boundary and tenant-scoped read model verified\n";
