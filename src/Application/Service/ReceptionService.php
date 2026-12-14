<?php
declare(strict_types=1);
namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Domain\SettlementBalance;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class ReceptionService
{
    public function __construct(private readonly Database $db) {}

    public function execute(int $org,int $booking,string $action,array $input): void
    {
        $actor=in_array($action,['discount','receipt'],true)
            ? \requireFinance($org) : \requireReception($org);
        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            // All reception and queue mutations for a unit share the same
            // organization lock. This serializes admissions, calls and starts,
            // including concurrent requests for different bookings.
            $unit=$this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn();
            if($unit===false) \abort(404,'واحد یافت نشد.');
            $accounts=new \Queue\Repository\ReceptionAccountRepository($this->db);
            $accountContext=$accounts->context($org,true);
            $b=$this->db->query('SELECT b.*,s.slot_date,s.start_time,s.end_time,s.price_irr FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND s.organization_id=? FOR UPDATE',[$booking,$org])->fetch();
            if(!$b || $b['status']!=='confirmed') \abort(409,'نوبت قابل پذیرش نیست.');
            if(in_array($action,['arrive','no_show','call','recall','serve'],true)){
                $conflict=$this->db->query("SELECT a.id FROM booking_provider_assignments a JOIN provider_absences x ON x.provider_id=a.provider_id WHERE a.booking_id=? AND x.absence_date=? AND x.start_time<? AND x.end_time>? AND NOT EXISTS(SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=a.booking_id AND n.id>a.id) LIMIT 1",[$booking,$b['slot_date'],$b['end_time'],$b['start_time']])->fetchColumn();
                if($conflict!==false) \abort(409,'خدمت‌دهنده حضور ندارد؛ ابتدا نوبت را تعیین تکلیف کنید.');
            }
            $now=new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran'));
            $start=new DateTimeImmutable($b['slot_date'].' '.$b['start_time'],new DateTimeZone('Asia/Tehran'));
            $end=new DateTimeImmutable($b['slot_date'].' '.$b['end_time'],new DateTimeZone('Asia/Tehran'));
            $state=$this->db->query('SELECT * FROM booking_receptions WHERE booking_id=? FOR UPDATE',[$booking])->fetch();
            if(!$state){
                if(!in_array($action,['arrive','no_show'],true)) \abort(409,'ابتدا وضعیت مراجعه را ثبت کنید.');
                $fee=(int)$b['fee_irr'];
                // Preserve the booking-time fee; legacy zero fees require explicit reconciliation.
                $this->db->query('INSERT INTO booking_receptions(booking_id,service_fee_irr,updated_by) VALUES(?,?,?)',[$booking,$fee,$actor['id']]);
                $state=['attendance'=>'waiting','service_fee_irr'=>$fee];
            }
            $status=$state['attendance'];
            $queue=new \Queue\Repository\QueueTicketRepository($this->db);
            if($action==='arrive' && $status==='waiting' && $now->format('Y-m-d') >= $b['slot_date']){
                $this->db->query("UPDATE booking_receptions SET attendance='arrived',arrived_at=UTC_TIMESTAMP(),updated_by=? WHERE booking_id=?",[$actor['id'],$booking]);
                $queue->admit($org,$booking,(int)$actor['id']);
            } elseif($action==='no_show' && $status==='waiting' && $now >= $end){
                $this->db->query("UPDATE booking_receptions SET attendance='no_show',closed_at=UTC_TIMESTAMP(),updated_by=? WHERE booking_id=?",[$actor['id'],$booking]);
            } elseif(in_array($action,['call','recall','requeue'],true) && $status==='arrived'){
                $queue->transition($org,$booking,(int)$actor['id'],$action);
            } elseif($action==='serve' && $status==='arrived'){
                $queue->transition($org,$booking,(int)$actor['id'],'serve');
                $this->db->query("UPDATE booking_receptions SET attendance='serving',updated_by=? WHERE booking_id=?",[$actor['id'],$booking]);
            } elseif($action==='finish_service' && $status==='serving'){
                $queue->transition($org,$booking,(int)$actor['id'],'finish');
            } elseif($action==='complete' && $status==='serving'){
                $ticket=$this->db->query('SELECT status FROM queue_tickets WHERE booking_id=?',[$booking])->fetchColumn();
                if($ticket!=='finished') \abort(409,'ابتدا پایان خدمت را ثبت کنید.');
                if($this->balance($booking,(int)$state['service_fee_irr'])['balance_irr']>0) \abort(409,'مانده هزینه باید تسویه شود.');
                $this->db->query("UPDATE booking_receptions SET attendance='completed',closed_at=UTC_TIMESTAMP(),updated_by=? WHERE booking_id=?",[$actor['id'],$booking]);
            } elseif($action==='discount' && in_array($status,['arrived','serving'],true)){
                $this->discount($org,$booking,(int)$actor['id'],(int)$state['service_fee_irr'],$input);
            } elseif($action==='receipt' && in_array($status,['arrived','serving'],true)){
                $this->receipt($org,$booking,(int)$actor['id'],(int)$state['service_fee_irr'],$input,$accounts,$accountContext);
            } else {
                \abort(409,'تغییر وضعیت مجاز نیست.');
            }
            if(in_array($action,['arrive','no_show','complete'],true)){
                $this->db->query('DELETE FROM booking_reminders WHERE booking_id=?',[$booking]);
                $this->db->query("UPDATE booking_sms_outbox SET superseded_at=UTC_TIMESTAMP() WHERE booking_id=? AND event_type='reminder' AND status IN ('pending','failed','sending') AND superseded_at IS NULL",[$booking]);
            }
            \audit('reception.'.$action,$org,['booking'=>$booking]);
            $pdo->commit();
        } catch(Throwable $e){
            if($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function balance(int $booking,int $fee): array
    {
        $discount=(int)$this->db->query('SELECT COALESCE(SUM(amount_irr),0) FROM reception_discounts WHERE booking_id=?',[$booking])->fetchColumn();
        $manual=(int)$this->db->query('SELECT COALESCE(SUM(amount_irr),0) FROM reception_receipts WHERE booking_id=?',[$booking])->fetchColumn();
        // Include every server-verified bank payment linked to this booking,
        // not an arbitrary first intent. Group refunds by payment before
        // totaling, so multiple refund rows cannot multiply a bank charge.
        // Apply booking scope before grouping instead of aggregating the
        // entire refund ledger for every reception balance request.
        $payment=$this->db->query(
            "SELECT COALESCE(SUM(t.payable_irr),0) AS online_irr,
                    COALESCE(SUM(t.refunded_irr),0) AS refunded_irr
             FROM (
                 SELECT p.id,p.payable_irr,
                        COALESCE(SUM(r.amount_irr),0) AS refunded_irr
                 FROM booking_payment_intents p
                 LEFT JOIN booking_payment_refunds r ON r.payment_id=p.id
                 WHERE p.booking_id=? AND p.paid_at IS NOT NULL
                   AND p.provider_reference IS NOT NULL
                   AND p.status IN ('paid','refunded')
                 GROUP BY p.id,p.payable_irr
             ) t",[$booking]
        )->fetch();
        return SettlementBalance::calculate(
            $fee,$discount,(int)$payment['online_irr'],$manual,(int)$payment['refunded_irr']
        );
    }

    private function discount(int $org,int $booking,int $actor,int $fee,array $input): void
    {
        $amount=filter_var($input['amount']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $mode=$input['discount_mode']??'amount';
        $token=$input['request_token']??null;
        if(!in_array($mode,['amount','percent'],true)||!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token)) \abort(422,'درخواست تخفیف نامعتبر است.');
        if($mode==='percent'){
            if(!$amount || $amount>100) \abort(422,'درصد تخفیف نامعتبر است.');
            $amount=\Queue\Domain\DiscountPolicy::percentage($fee,$amount);
        }
        $reason=$input['reason']??null;
        if(!$amount || !is_string($reason) || trim($reason)==='' || !preg_match('//u',$reason) || strlen($reason)>500) {
            \abort(422,'مبلغ و علت تخفیف الزامی است.');
        }
        $balance=$this->balance($booking,$fee);
        $limit=$this->db->query('SELECT max_percent FROM reception_discount_policies WHERE organization_id=?',[$org])->fetchColumn();
        $cap=\Queue\Domain\DiscountPolicy::percentage($fee,$limit===false?100:(int)$limit);
        if($amount>max(0,$cap-$balance['discount_irr'])) \abort(422,'سقف مجموع تخفیف مجاز رعایت نشده است.');
        if($this->db->query('SELECT id FROM reception_discounts WHERE request_token=?',[$token])->fetchColumn()) \abort(409,'این تخفیف قبلاً ثبت شده است.');
        if($amount>$balance['balance_irr']) {
            \abort(422,'تخفیف بیشتر از مانده مجاز نیست؛ ابتدا فرایند استرداد بررسی شود.');
        }
        $this->db->query('INSERT INTO reception_discounts(booking_id,amount_irr,reason,actor_id,request_token) VALUES(?,?,?,?,?)',[$booking,$amount,trim($reason),$actor,$token]);
    }

    private function receipt(int $org,int $booking,int $actor,int $fee,array $input,\Queue\Repository\ReceptionAccountRepository $accounts,array $accountContext): void
    {
        $amount=filter_var($input['amount']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $method=$input['method']??'';
        $token=$input['request_token']??'';
        $reference=trim((string)($input['reference']??''));
        $bankReference=trim((string)($input['bank_reference']??''));
        $date=(string)($input['paid_at']??'');
        $tz=new DateTimeZone('Asia/Tehran');
        $paid=DateTimeImmutable::createFromFormat('!Y-m-d H:i',$date,$tz);
        if(!$amount || !in_array($method,['cash','pos','transfer'],true) || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D',$token) || !$paid || $paid->format('Y-m-d H:i')!==$date || $paid>new DateTimeImmutable('now',$tz) || strlen($reference)>128 || strlen($bankReference)>128) \abort(422,'اطلاعات دریافت نامعتبر است.');
        $account=null;
        if($method!=='cash'){
            $account=(int)($input['account']??0);
            if($reference==='' || !$accounts->permitted($org,$account,$method,$accountContext)) \abort(422,'حساب و شماره پیگیری الزامی است.');
        } else {$reference='';$bankReference='';}
        $existing=$this->db->query('SELECT booking_id FROM reception_receipts WHERE request_token=?',[$token])->fetchColumn();
        if($existing!==false) \abort(409,'این درخواست قبلاً ثبت شده است.');
        if($amount>$this->balance($booking,$fee)['balance_irr']) \abort(422,'مبلغ بیشتر از مانده هزینه است.');
        $this->db->query('INSERT INTO reception_receipts(booking_id,method,account_id,amount_irr,transaction_reference,bank_reference,paid_at,actor_id,request_token) VALUES(?,?,?,?,?,?,?,?,?)',[$booking,$method,$account,$amount,$reference?:null,$bankReference?:null,$paid->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),$actor,$token]);
    }
}
