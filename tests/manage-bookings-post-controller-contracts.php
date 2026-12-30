<?php
declare(strict_types=1);

$source=file_get_contents(dirname(__DIR__).'/src/Application/Controller/ManageBookingsPostController.php');
$entry=file_get_contents(dirname(__DIR__).'/src/Application/Controller/ManageBookingsController.php');
if(!is_string($source)) throw new RuntimeException('M06 POST controller is missing');
$actions=[
 'refer_group','assign_provider','assign_resource','issue_receipt','operator_role','transfer_cross_unit',
 'statement_dispute','manual_payment_link','refund_obligation_paid','statement_import','manual_receipt_review','sms_reconcile',
 'receipt_correction','discount_decision','discount_policy'
];
foreach($actions as $action){
 if(!str_contains($source,$action)) throw new RuntimeException('M06 POST action missing: '.$action);
}
foreach(['checkCsrf()','requireFinance($org,$this->database)','BankStatementImportService','BankStatementDisputeService','RefundObligationSettlementService',
 'ManualReceiptReviewService','ManualReceiptCorrectionService','DiscountApprovalService',
 'ReceptionService','BookingMutationService','ResourceAssignmentService','BookingNotificationsRepository','BookingSmsReconciliationService','CrossUnitBookingTransferService',
 'destination_provider_id','$manualProvider===null?null:(int)$manualProvider',
 'destination_resource_id','$manualResource===null?null:(int)$manualResource',
 'customer_consent','$customerConsentRecorded',
 '(string)($_POST[\'reason\']??\'\')','payment_intent_id','manual_payment_link'] as $contract){
 if(!str_contains($source,$contract)) throw new RuntimeException('M06 POST contract missing: '.$contract);
}
if(!str_contains($source,'account_')
 || !str_contains($source,'reception_')
 || !str_contains($source,"rateLimit('manager-booking',60,600)")){
 throw new RuntimeException('M06 POST routing, rate limit or delegated action families changed');
}
if(!str_contains($source,'\\requireManage($org,$this->database)[\'id\']')
 || !str_contains($source,'use Queue\\Infrastructure\\Database;')
 || !str_contains($source,'private readonly Database $database')
 || !str_contains($entry,'ManageBookingsPostController($database)')
 || str_contains($source,'new \\Queue\\Infrastructure\\Database')
 || str_contains($source,'fromCurrentConnection()')
 || str_contains($source,'\\db()')){
 throw new RuntimeException('M06 POST handler must reuse the route controller injected database');
}
foreach(['ProviderAssignmentService($this->database)','ResourceAssignmentService($this->database)','IssuedReceiptService($this->database)',
 'ReceptionOperatorRoleService($this->database)','BankStatementDisputeService($this->database)','RefundObligationSettlementService($this->database)',
 'BankStatementImportService($this->database)','ManualReceiptReviewService($this->database)',
 'ManualReceiptCorrectionService($this->database)','DiscountApprovalService($this->database)',
 'ReceptionDiscountPolicyService($this->database)','ReceptionAccountManagementService($this->database)',
 'ReceptionService($this->database)','BookingNotificationsRepository($this->database)',
 'BookingMutationService('] as $dependency){
 if(!str_contains($source,$dependency)) throw new RuntimeException('M06 POST dependency must use shared database: '.$dependency);
}
echo "M06 manager POST dispatch and mutation contracts passed\n";
