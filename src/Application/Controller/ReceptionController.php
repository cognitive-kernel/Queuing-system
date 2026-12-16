<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class ReceptionController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $module = 'reception';
        $title = 'پذیرش و دریافت';
        $org=(int)($request->method === 'POST' ? ($_POST['org']??0) : ($_GET['org']??0));
        $actor=requireReception($org);
        $canFinance=canOperateFinance($org);
        if ($request->method === 'POST') {
            rateLimit('reception-operations',60,600);
            checkCsrf();
            $action=(string)($_POST['action']??'');
            if ($action==='walkin_create') {
                rateLimit('reception-walkin',20,600,(string)$actor['id']);
                $result=(new \Queue\Service\WalkInBookingService(
                    new \Queue\Infrastructure\Database(db())
                ))->create($org,$_POST);
                flash('ok','نوبت حضوری ثبت شد. کد رهگیری: '.$result['reference'].
                      ($result['public_number']?' | شماره صف: '.$result['public_number']:'').
                      ' | هزینه: '.number_format($result['fee_irr']).' ریال (پرداخت ثبت نشده است).');
                redirect(route('reception',['org'=>$org,'reception_date'=>(string)$_POST['walkin_date'],
                                            'walkin_date'=>(string)$_POST['walkin_date']]));
            }
            if (!str_starts_with($action,'reception_')) abort(403,'عملیات مدیریتی از مسیر پذیرش مجاز نیست.');
            $kind=substr($action,10);
            if (!in_array($kind,['arrive','no_show','call','recall','requeue','mark_missed','requeue_missed','serve','finish_service','complete','discount','receipt'],true)) {
                abort(422,'عملیات پذیرش نامعتبر است.');
            }
            if (in_array($kind,['discount','receipt'],true)) requireFinance($org);
            $booking=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if (!$booking) abort(422,'شناسه نوبت نامعتبر است.');
            (new \Queue\Service\ReceptionService(new \Queue\Infrastructure\Database(db())))->execute($org,(int)$booking,$kind,$_POST);
            flash('ok','عملیات پذیرش ثبت شد.');
            redirect(route('reception',['org'=>$org,'reception_date'=>(string)($_POST['reception_date']??'')]));
        }
        $date=(string)($_GET['reception_date']??(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'));
        if (!validDate($date)) abort(422,'تاریخ پذیرش نامعتبر است.');
        $receptionDate=$date;
        $walkinDate=(string)($_GET['walkin_date']??(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'));
        if(!validDate($walkinDate))abort(422,'تاریخ انتخاب نوبت حضوری نامعتبر است.');
        $walkinSlots=availableSlots($org,$walkinDate);
        $walkinRepo=new \Queue\Repository\BookingRepository(new \Queue\Infrastructure\Database(db()));
        $walkinServiceRequired=$walkinRepo->requiresServiceSelection($org);
        $walkinOptions=[];
        if($walkinServiceRequired){
            require_once dirname(__DIR__, 2).'/repositories/public-service-offerings.php';
            $walkinOptions=publicBookingOfferings($org,$walkinDate,$walkinSlots,(new \Queue\Repository\BookingPricePolicyRepository(new \Queue\Infrastructure\Database(\db())))->forOrganization($org));
        }
        
        $receptionRows=(new \Queue\Repository\ReceptionBookingListRepository(new \Queue\Infrastructure\Database(db())))->forDate($org,$date);
        $approvalService=new \Queue\Service\DiscountApprovalService(new \Queue\Infrastructure\Database(db()));
        $discountRequests=$canFinance?$approvalService->requests($org):[];
        $receptionService=new \Queue\Service\ReceptionService(new \Queue\Infrastructure\Database(db()));
        $receptionAccounts=$canFinance
            ? (new \Queue\Repository\ReceptionAccountRepository(new \Queue\Infrastructure\Database(db())))->activeAccounts($org)
            : [];
        foreach ($receptionRows as &$entry) {
            $entry['balance']=$receptionService->balance((int)$entry['id'],(int)($entry['service_fee_irr']??$entry['fee_irr']));
        }
        unset($entry);
        require dirname(__DIR__, 2).'/views/reception-operator.php';
    }
}
