<?php
declare(strict_types=1);
$root=dirname(__DIR__);
require $root.'/src/autoload.php';
$service=new \Queue\Service\ReceiptPdfService();
$receipt=[
 'receipt_number'=>str_repeat('a',32),
 'receipt_type'=>'payment',
 'snapshot'=>[
  'issued_at_utc'=>'2026-12-22 10:00:00','company'=>'مجموعه آزمایشی','unit'=>'واحد مرکزی',
  'customer'=>'کاربر فارسی','provider'=>'ارائه‌دهنده','booking_reference'=>'B-100',
  'appointment_date'=>'2026-12-23','appointment_start'=>'10:30',
  'amounts'=>['fee_irr'=>100000,'discount_irr'=>5000,'net_fee_irr'=>95000,'received_irr'=>95000,'balance_irr'=>0,'overpayment_irr'=>0],
 ],
];
$url='https://example.test/?route=receipt-verify&number='.str_repeat('a',32).'&signature='.str_repeat('b',64);
foreach(['58','80','a4','a5'] as $paper){
 $pdf=$service->render($receipt,$url,$paper);
 if(!str_starts_with($pdf,'%PDF-')||!str_contains($pdf,'%%EOF')||strlen($pdf)<2500){
  throw new RuntimeException('Receipt PDF output is incomplete for paper profile '.$paper);
 }
}
$refundReceipt=[
 'receipt_number'=>str_repeat('c',32),
 'receipt_type'=>'refund',
 'snapshot'=>[
  'issued_at_utc'=>'2026-12-22 10:00:00','company'=>'مجموعه آزمایشی','unit'=>'واحد مرکزی',
  'customer'=>'کاربر فارسی','provider'=>'ارائه‌دهنده','booking_reference'=>'B-100',
  'appointment_date'=>'2026-12-23','appointment_start'=>'10:30',
  'amounts'=>['fee_irr'=>100000,'discount_irr'=>0,'net_fee_irr'=>100000,'received_irr'=>70000,'refunded_irr'=>30000,'balance_irr'=>30000,'overpayment_irr'=>0],
  'refund_total_irr'=>30000,'refund_count'=>2,
  'refunds'=>[
   ['payment_id'=>10,'payment_reference'=>'PAY-10','amount_irr'=>20000,'external_reference'=>'REF-10','reason'=>'استرداد جزئی','recorded_at'=>'2026-12-22 09:00:00'],
   ['payment_id'=>11,'payment_reference'=>'PAY-11','amount_irr'=>10000,'external_reference'=>'REF-11','reason'=>'تکمیل استرداد','recorded_at'=>'2026-12-22 09:30:00'],
  ],
 ],
];
$refundPdf=$service->render($refundReceipt,$url,'a4');
if(!str_starts_with($refundPdf,'%PDF-')||!str_contains($refundPdf,'%%EOF')||strlen($refundPdf)<2500){
 throw new RuntimeException('Confirmed refund receipt PDF output is incomplete.');
}
$invalid=false;
try{$service->render($receipt,$url,'letter');}catch(InvalidArgumentException){$invalid=true;}
if(!$invalid)throw new RuntimeException('Unsupported PDF paper profile must be rejected.');
echo "Persian receipt PDF generation and all four paper profiles passed".PHP_EOL;
