<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Infrastructure\Database;

/**
 * Own manager-booking mutations separately from the read/render controller.
 * Existing action services retain authorization, tenant, CSRF and transaction rules.
 */
final class ManageBookingsPostController
{
    public function __construct(private readonly Database $database)
    {
    }

    public function handle(int $org): void
    {
                  \rateLimit('manager-booking',60,600);
                  $id=(int)($_POST['id']??0);$action=(string)($_POST['action']??'');

                  if ($action==='transfer_cross_unit') {
                   \checkCsrf();
                   $destination=filter_var($_POST['destination_organization_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if(!$destination) \abort(422,'واحد مقصد معتبر انتخاب کنید.');
                   $date=trim((string)($_POST['destination_date']??''));
                   $time=trim((string)($_POST['destination_time']??''));
                   if(($date==='')!==($time==='')) \abort(422,'برای انتخاب دستی، تاریخ و ساعت را هر دو وارد کنید.');
                   $providerRaw=trim((string)($_POST['destination_provider_id']??''));
                   $manualProvider=$providerRaw===''?null:filter_var($providerRaw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if($providerRaw!==''&&(!$manualProvider||$manualProvider<1))\abort(422,'ارائه‌دهنده مقصد معتبر نیست.');
                   $resourceRaw=trim((string)($_POST['destination_resource_id']??''));
                   $manualResource=$resourceRaw===''?null:filter_var($resourceRaw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if($resourceRaw!==''&&(!$manualResource||$manualResource<1))\abort(422,'منبع فیزیکی مقصد معتبر نیست.');
                   $customerConsentRecorded=($_POST['customer_consent']??'')==='1';
                   $result=(new \Queue\Service\CrossUnitBookingTransferService(
                       $this->database, \availableSlots(...), \audit(...)
                   ))->transfer($org,$id,(int)$destination,$date===''?null:$date,$time===''?null:$time,
                       $manualProvider===null?null:(int)$manualProvider,
                       $manualResource===null?null:(int)$manualResource,
                       $customerConsentRecorded);
                   $message='نوبت با موفقیت به واحد مقصد منتقل شد.';
                   if((int)$result['top_up_required_irr']>0) $message.=' مانده تعرفه مقصد از طریق گزینه پرداخت مانده در حساب مشتری قابل پرداخت است.';
                   if((int)$result['refund_required_irr']>0) $message.=' تعهد استرداد مازاد پرداخت در واحد مبدأ ثبت شد.';
                   \flash('ok',$message);
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }

                  if ($action==='refer_group') {
                   \checkCsrf();
                   $provider=filter_var($_POST['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   $ids=$_POST['booking_ids']??null;
                   if(!$provider||!is_array($ids)||!$ids||count($ids)>100)\abort(422,'انتخاب نامعتبر است.');
                   $bookings=[];
                   foreach($ids as $raw){
                    $id=filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    if(!$id)\abort(422,'شناسه نوبت نامعتبر است.');
                    $bookings[]=$id;
                   }
                   $expected=$_POST['expected_provider']??null;
                   if(!is_array($expected))\abort(422,'نسخه تخصیص نامعتبر است.');
                   $expectedIds=[];
                   foreach($bookings as $bookingId){
                    $raw=$expected[$bookingId]??null;
                    if(!is_scalar($raw) || !preg_match('/^(0|[1-9][0-9]*)$/D',(string)$raw))\abort(422,'نسخه تخصیص نامعتبر است.');
                    $expectedIds[$bookingId]=(int)$raw;
                   }
                   $consent=($_POST['customer_consent']??'')==='1';
                   $reason=(string)($_POST['reason']??'');
                   (new \Queue\Service\ProviderAssignmentService($this->database))->assignMany($org,$bookings,$provider,true,$consent,$expectedIds,$reason);
                   \flash('ok','ارجاع گروهی ثبت شد.');\redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='assign_resource') {
                   \checkCsrf();
                   $resource=filter_var($_POST['resource_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   $expected=filter_var($_POST['expected_resource']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                   if(!$resource || $expected===false || $expected===null) \abort(422,'منبع انتخاب‌شده معتبر نیست.');
                   (new \Queue\Service\ResourceAssignmentService($this->database))
                       ->assign($org,$id,(int)$resource,(int)$expected,(string)($_POST['reason']??''));
                   \flash('ok','منبع نوبت با موفقیت تغییر کرد.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='assign_provider') {
                   \checkCsrf();
                   $provider=filter_var($_POST['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if(!$provider)\abort(422,'ارائه‌دهنده نامعتبر است.');
                   $expected=filter_var($_POST['expected_provider']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                   if($expected===false || $expected===null)\abort(422,'نسخه تخصیص نامعتبر است.');
                   $consent=($_POST['customer_consent']??'')==='1';
                   (new \Queue\Service\ProviderAssignmentService($this->database))->assign($org,$id,$provider,$consent,(int)$expected,(string)($_POST['reason']??''));
                   \flash('ok','ارائه‌دهنده تخصیص یافت.');\redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='issue_receipt') {
                   \requireFinance($org,$this->database);
                   \checkCsrf();
                   $type=(string)($_POST['receipt_type']??'booking');
                   $receiptService=new \Queue\Service\IssuedReceiptService($this->database);
                   $number=$receiptService->issue($org,$id,$type,(int)\requireManage($org,$this->database)['id']);
                   \flash('ok','رسید صادر شد: '.$number);
                   \redirect(\route('manage-bookings',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??'')]));
                  }
                  if ($action==='operator_role') {
                   \checkCsrf();
                   
                   (new \Queue\Service\ReceptionOperatorRoleService($this->database))->change($org,$_POST);
                   \flash('ok','دسترسی عملیاتی به‌روزرسانی شد.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='refund_obligation_paid') {
                   \requireFinance($org,$this->database);
                   \checkCsrf();
                   $obligation=filter_var($_POST['obligation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if(!$obligation) \abort(422,'شناسه تعهد استرداد نامعتبر است.');
                   $upload=$_FILES['refund_proof']??null;
                   if(!is_array($upload) || (int)($upload['error']??-1)!==UPLOAD_ERR_OK
                       || !is_uploaded_file((string)($upload['tmp_name']??''))
                       || (int)($upload['size']??0)<1 || (int)($upload['size']??0)>5242880) {
                    \abort(422,'فایل مدرک بانکی معتبر تا سقف پنج مگابایت انتخاب کنید.');
                   }
                   $finfo=finfo_open(FILEINFO_MIME_TYPE);
                   $mime=$finfo===false?false:finfo_file($finfo,(string)$upload['tmp_name']);
                   if($finfo!==false) finfo_close($finfo);
                   $extension=match($mime){
                    'application/pdf'=>'pdf',
                    'image/jpeg'=>'jpg',
                    'image/png'=>'png',
                    default=>null
                   };
                   if($extension===null) \abort(422,'فرمت مدرک باید PDF، JPG یا PNG باشد.');
                   $hash=hash_file('sha256',(string)$upload['tmp_name']);
                   if(!is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D',$hash))
                    \abort(422,'خواندن فایل مدرک بانکی ناموفق بود.');
                   $root=dirname(__DIR__,3);
                   $directory=$root.'/var/private/refund-proofs/'.$org;
                   if(!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory))
                    \abort(500,'مسیر امن نگهداری مدرک ایجاد نشد.');
                   if(!chmod($directory,0700))
                    \abort(500,'دسترسی امن پوشه مدرک قابل تنظیم نیست.');
                   $relative='var/private/refund-proofs/'.$org.'/'.$hash.'.'.$extension;
                   $target=$root.'/'.$relative;
                   $created=false;
                   try {
                    if(!is_file($target)) {
                     if(!move_uploaded_file((string)$upload['tmp_name'],$target))
                      \abort(500,'ذخیره امن مدرک استرداد ناموفق بود.');
                     if(!chmod($target,0600)) {
                      unlink($target);
                      \abort(500,'دسترسی امن فایل مدرک قابل تنظیم نیست.');
                     }
                     $created=true;
                    }
                    (new \Queue\Service\RefundObligationSettlementService($this->database))->recordPaid(
                     $org,(int)$obligation,(string)($_POST['external_reference']??''),$relative
                    );
                   } catch (\Throwable $error) {
                    if($created && is_file($target)) unlink($target);
                    throw $error;
                   }
                   \flash('ok','استرداد خارجی با ثبت شناسه انتقال و فایل مدرک آن ثبت شد.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='statement_match_revision') {
                   \checkCsrf();
                   $lineId=filter_var($_POST['statement_line_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   $receiptRaw=trim((string)($_POST['revision_receipt_id']??''));
                   $paymentRaw=trim((string)($_POST['revision_payment_intent_id']??''));
                   $refundRaw=trim((string)($_POST['revision_refund_obligation_id']??''));
                   $receiptId=$receiptRaw===''?null:filter_var($_POST['revision_receipt_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   $paymentIntentId=$paymentRaw===''?null:filter_var($_POST['revision_payment_intent_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   $refundObligationId=$refundRaw===''?null:filter_var($_POST['revision_refund_obligation_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   $unlink=($_POST['unlink_match']??'')==='1';
                   $targets=array_filter([$receiptId,$paymentIntentId,$refundObligationId],static fn($value):bool=>$value!==null);
                   if(!$lineId || ($receiptRaw!=='' && !$receiptId) || ($paymentRaw!=='' && !$paymentIntentId)
                      || ($refundRaw!=='' && !$refundObligationId) || count($targets)>1
                      || (!$targets && !$unlink) || ($unlink && $targets))
                    \abort(422,'یک مقصد معتبر انتخاب کنید یا گزینه بازکردن تطبیق را فعال کنید.');
                   (new \Queue\Service\BankStatementMatchRevisionService($this->database))->revise(
                    $org,(int)$lineId,$receiptId===null?null:(int)$receiptId,
                    $paymentIntentId===null?null:(int)$paymentIntentId,
                    (string)($_POST['reason']??''),(string)($_POST['evidence_reference']??''),
                    $refundObligationId===null?null:(int)$refundObligationId
                   );
                   \flash('ok','اصلاح تطبیق ثبت شد و سابقه قبلی حفظ شد.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='statement_dispute_reopen') {
                   \checkCsrf();
                   $lineId=filter_var($_POST['statement_line_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if(!$lineId) \abort(422,'شناسه مغایرت معتبر نیست.');
                   (new \Queue\Service\BankStatementDisputeRevisionService($this->database))
                       ->reopen($org,(int)$lineId,(string)($_POST['reason']??''),(string)($_POST['evidence_reference']??''));
                   \flash('ok','تصمیم قبلی با حفظ سابقه باز شد؛ اکنون می‌توانید بررسی تازه ثبت کنید.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='statement_dispute') {
                   \checkCsrf();
                   $lineId=filter_var($_POST['statement_line_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   $decision=(string)($_POST['decision']??'');
                   $receiptId=null;
                   $paymentIntentId=null;
                   $refundObligationId=null;
                   if($decision==='manual_link') {
                    $receiptId=filter_var($_POST['receipt_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   }elseif($decision==='manual_payment_link'){
                    $paymentIntentId=filter_var($_POST['payment_intent_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   }elseif($decision==='manual_refund_link'){
                    $refundObligationId=filter_var($_POST['refund_obligation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   }
                   if(!$lineId || ($decision==='manual_link' && !$receiptId)
                      || ($decision==='manual_payment_link' && !$paymentIntentId)
                      || ($decision==='manual_refund_link' && !$refundObligationId))
                    \abort(422,'شناسه مغایرت یا مقصد تطبیق معتبر نیست.');
                   (new \Queue\Service\BankStatementDisputeService($this->database))
                       ->decide($org,(int)$lineId,$decision,$receiptId===null?null:(int)$receiptId,
                           (string)($_POST['reason']??''),(string)($_POST['evidence_reference']??''),
                           $paymentIntentId===null?null:(int)$paymentIntentId,
                           $refundObligationId===null?null:(int)$refundObligationId);
                   \flash('ok','تصمیم بررسی مغایرت با حفظ سابقه ثبت شد.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='statement_import') {
                   \checkCsrf();
                   $account=filter_var($_POST['account_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   $upload=$_FILES['statement_csv']??null;
                   if(!$account || !is_array($upload) || (int)($upload['error']??-1)!==UPLOAD_ERR_OK
                       || !is_uploaded_file((string)($upload['tmp_name']??''))
                       || (int)($upload['size']??0)<1 || (int)($upload['size']??0)>2097152) {
                    \abort(422,'فایل CSV معتبر تا سقف دو مگابایت انتخاب کنید.');
                   }
                   $raw=file_get_contents((string)$upload['tmp_name'],false,null,0,2097153);
                   if($raw===false || strlen($raw)>2097152) \abort(422,'خطا در خواندن فایل صورت‌حساب.');
                   $result=(new \Queue\Service\BankStatementImportService($this->database))
                       ->ingest($org,(int)$account,$raw,(string)($_POST['source_label']??''));
                   \flash('ok','صورت‌حساب ثبت شد: '.(int)$result['inserted'].' ردیف؛ تطبیق قطعی شناسه/مبلغ: '.(int)$result['matched'].'؛ بررسی‌نشده: '.(int)$result['unmatched'].'؛ مبهم: '.(int)$result['ambiguous']);
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='manual_receipt_review') {
                   \checkCsrf();
                   $receiptId=filter_var($_POST['receipt_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if(!$receiptId) \abort(422,'شناسه دریافت نامعتبر است.');
                   (new \Queue\Service\ManualReceiptReviewService($this->database))
                       ->decide($org,(int)$receiptId,(string)($_POST['decision']??''),$_POST);
                   \flash('ok','تصمیم بررسی مستقل دریافت ثبت شد.');
                   \redirect(\route('manage-bookings',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??'')]));
                  }
                  if ($action==='receipt_correction') {
                   \checkCsrf();
                   $receiptId=filter_var($_POST['receipt_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if(!$receiptId) \abort(422,'شناسه دریافت نامعتبر است.');
                   (new \Queue\Service\ManualReceiptCorrectionService($this->database))
                       ->correct($org,(int)$receiptId,$_POST);
                   \flash('ok','اصلاح دریافت بدون حذف سابقه ثبت شد.');
                   \redirect(\route('manage-bookings',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??'')]));
                  }
                  if ($action==='discount_decision') {
                   \checkCsrf();
                   $requestId=filter_var($_POST['request_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if(!$requestId) \abort(422,'شناسه درخواست نامعتبر است.');
                   (new \Queue\Service\DiscountApprovalService($this->database))
                       ->decide($org,(int)$requestId,(string)($_POST['decision']??''),(string)($_POST['reason']??''));
                   \flash('ok','درخواست تخفیف تعیین تکلیف شد.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='discount_policy') {
                   \checkCsrf();(new \Queue\Service\ReceptionDiscountPolicyService($this->database))->save($org,$_POST);
                   \flash('ok','سقف تخفیف ذخیره شد.');\redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if (str_starts_with($action,'account_')) {
                   \checkCsrf();
                   (new \Queue\Service\ReceptionAccountManagementService($this->database))->execute($org,$action,$_POST);
                   \flash('ok','تنظیمات مقصد دریافت ذخیره شد.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if (str_starts_with($action,'reception_')) {
                   \checkCsrf();
                   $service=new \Queue\Service\ReceptionService($this->database);
                   $service->execute($org,$id,substr($action,10),$_POST);
                   \flash('ok','عملیات پذیرش ثبت شد.');
                   \redirect(\route('manage-bookings',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'))]));
                  }
                  if ($action==='sms_reconcile') {
                   \checkCsrf();
                   $decision=(string)($_POST['decision']??'');
                   $reason=(string)($_POST['reason']??'');
                   $evidence=(string)($_POST['evidence_reference']??'');
                   (new \Queue\Service\BookingSmsReconciliationService($this->database))
                       ->reconcile($org,$id,$decision,$reason,$evidence);
                   \flash('ok','نتیجه بررسی پیامک همراه با مدرک و سابقه مدیریتی ثبت شد.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='retry_sms') {
                   if (!(new \Queue\Repository\BookingNotificationsRepository($this->database))->retryFailed($org,$id)) \abort(409,'پیام قابل ارسال مجدد نیست.');
                   \audit('booking.sms.retry',$org,['notification'=>$id]);
                   \flash('ok','پیام در صف ارسال قرار گرفت.');
                   \redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  $database = $this->database;
                  $service = new \Queue\Service\BookingMutationService(
                      $database, new \Queue\Repository\BookingRepository($database),
                      \availableSlots(...), \audit(...)
                  );
                  $customerConsentRecorded=($_POST['customer_consent']??'')==='1';
                  $service->change($org,$id,$action,(string)($_POST['date']??''),(string)($_POST['time']??''),null,$customerConsentRecorded);
                  \flash('ok','تغییر نوبت ثبت شد؛ اطلاع‌رسانی پیامکی در صف ارسال قرار گرفت.');\redirect(\route('manage-bookings',['org'=>$org]));
    }
}
