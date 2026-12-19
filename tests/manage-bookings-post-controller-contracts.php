<?php
declare(strict_types=1);

$source=file_get_contents(dirname(__DIR__).'/src/Application/Controller/ManageBookingsPostController.php');
if(!is_string($source)) throw new RuntimeException('M06 POST controller is missing');
$actions=[
 'refer_group','assign_provider','issue_receipt','operator_role',
 'statement_dispute','statement_import','manual_receipt_review',
 'receipt_correction','discount_decision','discount_policy'
];
foreach($actions as $action){
 if(!str_contains($source,$action)) throw new RuntimeException('M06 POST action missing: '.$action);
}
foreach(['checkCsrf()','requireFinance($org)','BankStatementImportService','BankStatementDisputeService',
 'ManualReceiptReviewService','ManualReceiptCorrectionService','DiscountApprovalService',
 'ReceptionService','BookingMutationService','BookingNotificationsRepository'] as $contract){
 if(!str_contains($source,$contract)) throw new RuntimeException('M06 POST contract missing: '.$contract);
}
if(!str_contains($source,"str_starts_with($action,'account_')")
 || !str_contains($source,"str_starts_with($action,'reception_')")
 || !str_contains($source,"rateLimit('manager-booking',60,600)")){
 throw new RuntimeException('M06 POST routing, rate limit or delegated action families changed');
}
echo "M06 manager POST dispatch and mutation contracts passed\n";
