<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

/** Own the manager module's GET and POST flows without a legacy function wrapper. */
final class ManageBookingsController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $org = (int) ($_GET['org'] ?? 0);
        
         \requireManage($org);\findOrg($org);
         if($request->method==='POST'){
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
           (new \Queue\Service\ProviderAssignmentService(new \Queue\Infrastructure\Database(\db())))->assignMany($org,$bookings,$provider,true,$consent,$expectedIds);
           \flash('ok','ارجاع گروهی ثبت شد.');\redirect(\route('manage-bookings',['org'=>$org]));
          }
          if ($action==='assign_provider') {
           \checkCsrf();
           $provider=filter_var($_POST['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
           if(!$provider)\abort(422,'ارائه‌دهنده نامعتبر است.');
           $expected=filter_var($_POST['expected_provider']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
           if($expected===false || $expected===null)\abort(422,'نسخه تخصیص نامعتبر است.');
           $consent=($_POST['customer_consent']??'')==='1';
           (new \Queue\Service\ProviderAssignmentService(new \Queue\Infrastructure\Database(\db())))->assign($org,$id,$provider,$consent,(int)$expected);
           \flash('ok','ارائه‌دهنده تخصیص یافت.');\redirect(\route('manage-bookings',['org'=>$org]));
          }
          if ($action==='issue_receipt') {
           \requireFinance($org);
           \checkCsrf();
           $type=(string)($_POST['receipt_type']??'booking');
           $receiptService=new \Queue\Service\IssuedReceiptService(new \Queue\Infrastructure\Database(\db()));
           $number=$receiptService->issue($org,$id,$type,(int)\requireManage($org)['id']);
           \audit('receipt.issue',$org,['booking'=>$id,'number'=>$number,'type'=>$type]);
           \flash('ok','رسید صادر شد: '.$number);
           \redirect(\route('manage-bookings',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??'')]));
          }
          if ($action==='operator_role') {
           \checkCsrf();
           
           \Queue\Service\ReceptionOperatorRoleService::fromCurrentConnection()->change($org,$_POST);
           \flash('ok','دسترسی عملیاتی به‌روزرسانی شد.');
           \redirect(\route('manage-bookings',['org'=>$org]));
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
           (new \Queue\Service\BankStatementDisputeService(new \Queue\Infrastructure\Database(\db())))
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
           $result=(new \Queue\Service\BankStatementImportService(new \Queue\Infrastructure\Database(\db())))
               ->ingest($org,(int)$account,$raw,(string)($_POST['source_label']??''));
           \flash('ok','صورت‌حساب ثبت شد: '.(int)$result['inserted'].' ردیف؛ تطبیق قطعی شناسه/مبلغ: '.(int)$result['matched'].'؛ بررسی‌نشده: '.(int)$result['unmatched'].'؛ مبهم: '.(int)$result['ambiguous']);
           \redirect(\route('manage-bookings',['org'=>$org]));
          }
          if ($action==='manual_receipt_review') {
           \checkCsrf();
           $receiptId=filter_var($_POST['receipt_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
           if(!$receiptId) \abort(422,'شناسه دریافت نامعتبر است.');
           (new \Queue\Service\ManualReceiptReviewService(new \Queue\Infrastructure\Database(\db())))
               ->decide($org,(int)$receiptId,(string)($_POST['decision']??''),$_POST);
           \flash('ok','تصمیم بررسی مستقل دریافت ثبت شد.');
           \redirect(\route('manage-bookings',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??'')]));
          }
          if ($action==='receipt_correction') {
           \checkCsrf();
           $receiptId=filter_var($_POST['receipt_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
           if(!$receiptId) \abort(422,'شناسه دریافت نامعتبر است.');
           (new \Queue\Service\ManualReceiptCorrectionService(new \Queue\Infrastructure\Database(\db())))
               ->correct($org,(int)$receiptId,$_POST);
           \flash('ok','اصلاح دریافت بدون حذف سابقه ثبت شد.');
           \redirect(\route('manage-bookings',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??'')]));
          }
          if ($action==='discount_decision') {
           \checkCsrf();
           $requestId=filter_var($_POST['request_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
           if(!$requestId) \abort(422,'شناسه درخواست نامعتبر است.');
           (new \Queue\Service\DiscountApprovalService(new \Queue\Infrastructure\Database(\db())))
               ->decide($org,(int)$requestId,(string)($_POST['decision']??''),(string)($_POST['reason']??''));
           \flash('ok','درخواست تخفیف تعیین تکلیف شد.');
           \redirect(\route('manage-bookings',['org'=>$org]));
          }
          if ($action==='discount_policy') {
           \checkCsrf();(new \Queue\Service\ReceptionDiscountPolicyService(new \Queue\Infrastructure\Database(\db())))->save($org,$_POST);
           \flash('ok','سقف تخفیف ذخیره شد.');\redirect(\route('manage-bookings',['org'=>$org]));
          }
          if (str_starts_with($action,'account_')) {
           \checkCsrf();
           \Queue\Service\ReceptionAccountManagementService::fromCurrentConnection()->execute($org,$action,$_POST);
           \flash('ok','تنظیمات مقصد دریافت ذخیره شد.');
           \redirect(\route('manage-bookings',['org'=>$org]));
          }
          if (str_starts_with($action,'reception_')) {
           \checkCsrf();
           $service=new \Queue\Service\ReceptionService(new \Queue\Infrastructure\Database(\db()));
           $service->execute($org,$id,substr($action,10),$_POST);
           \flash('ok','عملیات پذیرش ثبت شد.');
           \redirect(\route('manage-bookings',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'))]));
          }
          if ($action==='retry_sms') {
           if (!(new \Queue\Repository\BookingNotificationsRepository(new \Queue\Infrastructure\Database(\db())))->retryFailed($org,$id)) \abort(409,'پیام قابل ارسال مجدد نیست.');
           \audit('booking.sms.retry',$org,['notification'=>$id]);
           \flash('ok','پیام در صف ارسال قرار گرفت.');
           \redirect(\route('manage-bookings',['org'=>$org]));
          }
          $database = new \Queue\Infrastructure\Database(\db());
          $service = new \Queue\Service\BookingMutationService(
              $database, new \Queue\Repository\BookingRepository($database),
              \availableSlots(...), \audit(...)
          );
          $service->change($org,$id,$action,(string)($_POST['date']??''),(string)($_POST['time']??''));
          \flash('ok','تغییر نوبت ثبت شد؛ اطلاع‌رسانی پیامکی در صف ارسال قرار گرفت.');\redirect(\route('manage-bookings',['org'=>$org]));
         }
         $tehranToday=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d');
         $date=(string)($_GET['date']??$tehranToday);if(!\validDate($date))\abort(422,'تاریخ نامعتبر');
         $slots=\availableSlots($org,$date);
         $calendarDays=[];
         $base=new \DateTimeImmutable($date,new \DateTimeZone('Asia/Tehran'));
         for($i=0;$i<7;$i++){
          $day=$base->modify('+'.$i.' days')->format('Y-m-d');
          $calendarDays[$day]=\availableSlots($org,$day);
         }
         $rows=\Queue\Repository\ManagedBookingsRepository::fromCurrentConnection()->forOrganization($org);
         $providers=\Queue\Repository\ProvidersRepository::fromCurrentConnection()->managedProviders($org);
         
         $referralPolicy=\Queue\Repository\ReferralPoliciesRepository::fromCurrentConnection()->policy($org);
         $notifications=(new \Queue\Repository\BookingNotificationsRepository(new \Queue\Infrastructure\Database(\db())))->forOrganization($org);
         $receptionDate=(string)($_GET['reception_date']??(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'));
         if(!\validDate($receptionDate))\abort(422,'تاریخ پذیرش نامعتبر');
         $receptionRows=\query("SELECT b.id,b.reference_code,b.fee_irr,u.first_name,u.last_name,s.start_time,s.end_time,r.attendance,r.service_fee_irr,q.public_number,q.status queue_status FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN users u ON u.id=b.customer_id LEFT JOIN booking_receptions r ON r.booking_id=b.id LEFT JOIN queue_tickets q ON q.booking_id=b.id WHERE s.organization_id=? AND s.slot_date=? AND b.status='confirmed' ORDER BY s.start_time,b.id",[$org,$receptionDate])->fetchAll();
         $allReceptionAccounts=\query('SELECT id,method,label,destination_identifier,active FROM reception_payment_accounts WHERE organization_id=? ORDER BY label',[$org])->fetchAll();
         $accountRepository=new \Queue\Repository\ReceptionAccountRepository(new \Queue\Infrastructure\Database(\db()));
         $accountContext=$accountRepository->context($org);
         $receptionAccounts=$accountRepository->activeAccounts($org);
         $approvalService=new \Queue\Service\DiscountApprovalService(new \Queue\Infrastructure\Database(\db()));
         $discountPolicy=$approvalService->policy($org);
         $discountLimit=$discountPolicy['max_percent'];
         $discountDirectLimit=$discountPolicy['direct_percent'];
         $pendingDiscountRequests=$approvalService->requests($org);
         
         $assignedOperators=\Queue\Service\ReceptionOperatorRoleService::fromCurrentConnection()->assigned($org);
         $receiptCorrections=new \Queue\Service\ManualReceiptCorrectionService(new \Queue\Infrastructure\Database(\db()));
         $manualReceipts=$receiptCorrections->history($org);
         $pendingManualReviews=(new \Queue\Service\ManualReceiptReviewService(new \Queue\Infrastructure\Database(\db())))->pending($org);
         $statementLines=(new \Queue\Service\BankStatementImportService(new \Queue\Infrastructure\Database(\db())))->lines($org);
         $statementDisputes=(new \Queue\Service\BankStatementDisputeService(new \Queue\Infrastructure\Database(\db())))->queue($org);
         $receiptService=new \Queue\Service\IssuedReceiptService(new \Queue\Infrastructure\Database(\db()));
         $receptionService=new \Queue\Service\ReceptionService(new \Queue\Infrastructure\Database(\db()));
         foreach($receptionRows as &$entry){
          $entry['balance']=$receptionService->balance((int)$entry['id'],(int)($entry['service_fee_irr']??$entry['fee_irr']));
          $entry['issued_receipts']=$receiptService->listForManager($org,(int)$entry['id']);
         }unset($entry);
         require dirname(__DIR__, 2).'/views/manage-bookings.php';
        
    }
}
