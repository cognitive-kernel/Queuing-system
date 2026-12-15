<?php
declare(strict_types=1);
function reportScope(int $org): array {
 if($org===0){superadmin();return ['',[]];}
 requireManage($org);findOrg($org);
 return [' AND (s.organization_id=? OR o.parent_id=?)',[$org,$org]];
}
require_once __DIR__.'/../repositories/reports.php';
require_once __DIR__.'/../repositories/sms-reports.php';
require_once __DIR__.'/../repositories/payment-reports.php';
require_once __DIR__.'/../repositories/payment-history.php';
require_once __DIR__.'/../repositories/manual-receipt-reports.php';
require_once __DIR__.'/../services/report-export.php';
function reportPage(int $org): void {
 $from=(string)($_GET['from']??date('Y-m-d',strtotime('-30 days')));
 $to=(string)($_GET['to']??date('Y-m-d',strtotime('+30 days')));
 reportScope($org);
 // Apply one identical date policy to HTML, CSV and payment export.
 new \Queue\Domain\ReportPeriod($from,$to);
 if(($_GET['format']??'')==='payments-csv'){
  rateLimit('report-export',20,600);
  exportPayments(paymentExportRows($org,$from,$to));
 }
 if(($_GET['format']??'')==='manual-receipts-csv'){
  rateLimit('report-export',20,600);
  exportManualReceipts(manualReceiptReportRows($org,$from,$to));
 }
 $r=reportData($org,$from,$to);
 if(($_GET['format']??'')==='csv'){
  rateLimit('report-export',20,600);
  exportReport($r);
 }
 $smsReport=smsReportData($org,$from,$to);
 $paymentReport=paymentReportData($org,$from,$to);
 $paymentHistory=managerPaymentHistory($org,$from,$to);
 $manualReceiptReport=manualReceiptReportSummary($org,$from,$to);
 $managerPaymentView=true;
 require __DIR__.'/../views/reports.php';
}
