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
                   (new \Queue\Service\ProviderAssignmentService($this->database))->assignMany($org,$bookings,$provider,true,$consent,$expectedIds);
                   \flash('ok','ارجاع گروهی ثبت شد.');\redirect(\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='assign_provider') {
                   \checkCsrf();
                   $provider=filter_var($_POST['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if(!$provider)\abort(422,'ارائه‌دهنده نامعتبر است.');
                   $expected=filter_var($_POST['expected_provider']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                   if($expected===false || $expected===null)\abort(422,'نسخه تخصیص نامعتبر است.');
                   $consent=($_POST['customer_consent']??'')==='1';
                   (new \Queue\Service\ProviderAssignmentService($this->database))->assign($org,$id,$provider,$consent,(int)$expected);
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
                   \\requireFinance($org,$this->database);
                   \\checkCsrf();
                   $obligation=filter_var($_POST['obligation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   if(!$obligation) \\abort(422,'شناسه تعهد استرداد نامعتبر است.');
                   (new \\Queue\\Service\\RefundObligationSettlementService($this->database))->recordPaid(
                       $org,(int)$obligation,(string)($_POST['external_reference']??''),(string)($_POST['proof_reference']??'')
                   );
                   \\flash('ok','استرداد خارجی با ثبت شناسه انتقال و مدرک آن ثبت شد.');
                   \\redirect(\\route('manage-bookings',['org'=>$org]));
                  }
                  if ($action==='statement_dispute') {
                   \checkCsrf();
                   $lineId=filter_var($_POST['statement_line_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   $decision=(string)($_POST['decision']??'');
                   $receiptId=null;
                   if($decision==='manual_link') {
                    $receiptId=filter_var($_POST['receipt_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                   }
                   if(!$lineId || ($decision==='manual_link' && !$receiptId)) \abort(422,'شناسه مغایرت یا دریافت معتبر نیست.');
                   (new \Queue\Service\BankStatementDisputeService($this->database))
                       ->decide($org,(int)$lineId,$decision,$receiptId===null?null:(int)$receiptId,
                           (string)($_POST['reason']??''),(string)($_POST['evidence_reference']??''));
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
                  $service->change($org,$id,$action,(string)($_POST['date']??''),(string)($_POST['time']??''));
                  \flash('ok','تغییر نوبت ثبت شد؛ اطلاع‌رسانی پیامکی در صف ارسال قرار گرفت.');\redirect(\route('manage-bookings',['org'=>$org]));
    }
}
