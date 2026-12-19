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
          (new ManageBookingsPostController())->handle($org);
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
