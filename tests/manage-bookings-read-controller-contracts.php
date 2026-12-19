<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$entry=file_get_contents($root.'/src/Application/Controller/ManageBookingsController.php');
$read=file_get_contents($root.'/src/Application/Controller/ManageBookingsReadController.php');
if(!is_string($entry)||!is_string($read)) throw new RuntimeException('M06 manager-bookings controller boundary is incomplete');
$authorization=strpos($entry,'\\requireManage($org)');
$mutation=strpos($entry,'ManageBookingsPostController())->handle($org)');
$render=strpos($entry,'ManageBookingsReadController())->render($org)');
if($authorization===false||$mutation===false||$render===false||!($authorization<$mutation&&$mutation<$render)) {
 throw new RuntimeException('M06 request entry must authorize before delegating mutations and read rendering');
}
if(preg_match('/\b(?:query|db)\s*\(/',$entry)) throw new RuntimeException('M06 entry controller must not own SQL or database access');
foreach(['validDate($date)','validDate($receptionDate)',"new \\DateTimeZone('Asia/Tehran')",'availableSlots($org,$date)','ManagedBookingsRepository::fromCurrentConnection()->forOrganization($org)','BookingNotificationsRepository','ReceptionBookingListRepository','->forDate($org,$receptionDate)','->allForOrganization($org)','ReceptionAccountRepository','DiscountApprovalService','BankStatementImportService','BankStatementDisputeService','IssuedReceiptService','ReceptionService',"/views/manage-bookings.php"] as $contract){
 if(!str_contains($read,$contract)) throw new RuntimeException('M06 read/render contract missing: '.$contract);
}
if(preg_match('/\\bquery\\s*\\(/',$read)) throw new RuntimeException('M06 read controller must delegate SQL to owned repositories');
if(!str_contains($read,'$entry[\'balance\']')||!str_contains($read,'$entry[\'issued_receipts\']')) throw new RuntimeException('M06 reception row enrichment must remain in the read handler');
echo "M06 manager-bookings authorization, read/write boundaries and tenant-scoped read model verified\n";
