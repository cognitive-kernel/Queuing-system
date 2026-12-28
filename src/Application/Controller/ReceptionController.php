<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;

final class ReceptionController implements Controller
{
    public function __construct(private readonly \Closure $databaseFactory) {}

    public function render(Request $request, string &$title): void
    {
        $module = 'reception';
        $title = 'پذیرش و دریافت';
        $org=(int)($request->method === 'POST' ? ($_POST['org']??0) : ($_GET['org']??0));
        $actor=requireReception($org);
        $canFinance=canOperateFinance($org);
        $database=null;
        $getDatabase=function() use (&$database): Database {
            if (!$database instanceof Database) $database=($this->databaseFactory)();
            return $database;
        };
        if ($request->method === 'POST') {
            rateLimit('reception-operations',60,600);
            checkCsrf();
            $action=(string)($_POST['action']??'');
            if ($action==='walkin_create') {
                rateLimit('reception-walkin',20,600,(string)$actor['id']);
                $database=$getDatabase();
                $result=(new \Queue\Service\WalkInBookingService($database))->create($org,$_POST);
                flash('ok','نوبت حضوری ثبت شد. کد رهگیری: '.$result['reference'].
                      ($result['public_number']?' | شماره صف: '.$result['public_number']:'').
                      ' | هزینه: '.number_format($result['fee_irr']).' ریال (پرداخت ثبت نشده است).');
                redirect(route('reception',['org'=>$org,'reception_date'=>(string)$_POST['walkin_date'],
                                            'walkin_date'=>(string)$_POST['walkin_date']]));
            }
            if ($action==='reception_payment_reconcile_refund') {
                rateLimit('payment-reconciliation',10,600,(string)$actor['id']);
                requireFinance($org);
                $receptionDate=(string)($_POST['reception_date']??'');
                if(!validDate($receptionDate))abort(422,'تاریخ پذیرش نامعتبر است.');
                $paymentId=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$paymentId)abort(422,'شناسه پرداخت نامعتبر است.');
                (new \Queue\Service\PaymentReconciliationService($getDatabase()))
                    ->requireRefundForVerifiedPayment($org,(int)$paymentId,
                        (string)($_POST['reason']??''),(string)($_POST['evidence_reference']??''));
                flash('ok','تعهد استرداد پرداخت تأییدشده ثبت شد؛ اطلاعات بانکی مشتری و پرداخت واقعی از مسیر استرداد پیگیری می‌شود.');
                redirect(route('reception',['org'=>$org,'reception_date'=>$receptionDate]));
            }
            if ($action==='reception_payment_reconcile_closed_unpaid') {
                rateLimit('payment-reconciliation',10,600,(string)$actor['id']);
                requireFinance($org);
                $receptionDate=(string)($_POST['reception_date']??'');
                if(!validDate($receptionDate))abort(422,'تاریخ پذیرش نامعتبر است.');
                $paymentId=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$paymentId)abort(422,'شناسه پرداخت نامعتبر است.');
                (new \Queue\Service\PaymentReconciliationService($getDatabase()))
                    ->closeUnpaid($org,(int)$paymentId,(string)($_POST['reason']??''),(string)($_POST['evidence_reference']??''));
                flash('ok','پرداخت پس از تأیید مدرک عدم وصول بسته شد؛ ظرفیت رزرو در صورت وجود آزاد شد.');
                redirect(route('reception',['org'=>$org,'reception_date'=>$receptionDate]));
            }
            if (!str_starts_with($action,'reception_')) abort(403,'عملیات مدیریتی از مسیر پذیرش مجاز نیست.');
            $kind=substr($action,10);
            if (!in_array($kind,['arrive','no_show','call','recall','requeue','mark_missed','requeue_missed','serve','finish_service','complete','discount','receipt'],true)) {
                abort(422,'عملیات پذیرش نامعتبر است.');
            }
            if (in_array($kind,['discount','receipt'],true)) requireFinance($org);
            $booking=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if (!$booking) abort(422,'شناسه نوبت نامعتبر است.');
            $database=$getDatabase();
            (new \Queue\Service\ReceptionService($database))->execute($org,(int)$booking,$kind,$_POST);
            flash('ok','عملیات پذیرش ثبت شد.');
            redirect(route('reception',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??'')]));
        }
        $date=(string)($_GET['reception_date']??(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'));
        if (!validDate($date)) abort(422,'تاریخ پذیرش نامعتبر است.');
        $receptionDate=$date;
        $walkinDate=(string)($_GET['walkin_date']??(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'));
        if(!validDate($walkinDate))abort(422,'تاریخ انتخاب نوبت حضوری نامعتبر است.');
        $database=$getDatabase();
        $walkinSlots=availableSlots($org,$walkinDate);
        $walkinRepo=new \Queue\Repository\BookingRepository($database);
        $walkinServiceRequired=$walkinRepo->requiresServiceSelection($org);
        $walkinOptions=[];
        if($walkinServiceRequired){
            $policy=(new \Queue\Repository\BookingPricePolicyRepository($database))->forOrganization($org);
            $walkinOptions=(new \Queue\Repository\PublicServiceOfferingsRepository($database))
                ->publicBookingOfferings($org,$walkinDate,$walkinSlots,$policy);
        }

        $receptionRows=(new \Queue\Repository\ReceptionBookingListRepository($database))->forDate($org,$date);
        $paymentService=new \Queue\Service\PaymentReconciliationService($database);
        $paymentReconciliationQueue=$canFinance ? $paymentService->queue($org) : [];
        $verifiedPaymentReviewQueue=$canFinance ? $paymentService->verifiedPaymentsQueue($org) : [];
        $approvalService=new \Queue\Service\DiscountApprovalService($database);
        $discountRequests=$canFinance?$approvalService->requests($org):[];
        $receptionService=new \Queue\Service\ReceptionService($database);
        $receptionAccounts=$canFinance
            ? (new \Queue\Repository\ReceptionAccountRepository($database))->activeAccounts($org)
            : [];
        foreach ($receptionRows as &$entry) {
            $entry['balance']=$receptionService->balance((int)$entry['id'],(int)($entry['service_fee_irr']??$entry['fee_irr']));
        }
        unset($entry);
        require dirname(__DIR__, 2).'/views/reception-operator.php';
    }
}
