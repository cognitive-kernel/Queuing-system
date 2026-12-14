<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Domain\DiscountPolicy;
use Queue\Infrastructure\Database;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * An approval never mutates an old financial record: it appends exactly one
 * immutable discount after rechecking the unit policy and current balance.
 * Call under the same organization lock used by ReceptionService.
 */
final class DiscountApprovalService
{
    public function __construct(private readonly Database $db) {}

    /** @return array{amount:int,reason:string,token:string} */
    public static function validatedRequest(int $fee, array $input): array
    {
        $quantity=filter_var($input['amount']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $mode=$input['discount_mode']??'amount';
        $token=$input['request_token']??null;
        $reason=$input['reason']??null;
        if(!in_array($mode,['amount','percent'],true) || !$quantity
            || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D',$token)
            || !is_string($reason) || trim($reason)==='' || strlen($reason)>500
            || !preg_match('//u',$reason)) {
            \abort(422,'اطلاعات درخواست تخفیف نامعتبر است.');
        }
        if($mode==='percent'){
            if($quantity>100) \abort(422,'درصد تخفیف نامعتبر است.');
            $quantity=DiscountPolicy::percentage($fee,(int)$quantity);
            if($quantity<1) \abort(422,'مبلغ تخفیف باید مثبت باشد.');
        }
        return ['amount'=>(int)$quantity,'reason'=>trim($reason),'token'=>$token];
    }

    /** Called inside an existing locked reception transaction. */
    public function request(int $org,int $booking,int $actor,int $fee,array $input): void
    {
        $data=self::validatedRequest($fee,$input);
        $balance=(new ReceptionService($this->db))->balance($booking,$fee);
        $policy=$this->policy($org);
        $limit=DiscountPolicy::percentage($fee,$policy['max_percent']);
        $pending=(new ManualCollectionLedger($this->db))->totals($booking)['pending_irr'];
        if($data['amount']>max(0,$limit-$balance['discount_irr'])
            || $data['amount']>max(0,$balance['balance_irr']-$pending)) {
            \abort(422,'مبلغ درخواست بیش از مانده یا سقف تخفیف واحد است.');
        }
        if($this->db->query('SELECT id FROM reception_discount_requests WHERE request_token=?',[$data['token']])->fetchColumn()
            || $this->db->query('SELECT id FROM reception_discounts WHERE request_token=?',[$data['token']])->fetchColumn()) {
            \abort(409,'درخواست تکراری است.');
        }
        // Finance staff may grant only within their personal/direct limit.
        // Managers may also apply a discount immediately up to the unit cap.
        $direct=DiscountPolicy::percentage($fee,$policy['direct_percent']);
        if(\canManage($org) || ($data['amount']<=max(0,$direct-$balance['discount_irr']))) {
            $this->db->query(
                'INSERT INTO reception_discounts(booking_id,amount_irr,reason,actor_id,request_token) VALUES(?,?,?,?,?)',
                [$booking,$data['amount'],$data['reason'],$actor,$data['token']]
            );
            return;
        }
        $this->db->query(
            'INSERT INTO reception_discount_requests(organization_id,booking_id,requested_by,requested_irr,reason,request_token) VALUES(?,?,?,?,?,?)',
            [$org,$booking,$actor,$data['amount'],$data['reason'],$data['token']]
        );
    }

    public function decide(int $org,int $requestId,string $decision,string $reason): void
    {
        $actor=\requireManage($org);
        if(!in_array($decision,['approve','reject'],true) || $requestId<1
            || strlen($reason)>500 || !preg_match('//u',$reason)) {
            \abort(422,'تصمیم نامعتبر است.');
        }
        if($decision==='reject' && trim($reason)==='') \abort(422,'علت رد درخواست الزامی است.');
        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            // Lock organization first, matching ReceptionService ordering.
            if($this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'واحد یافت نشد.');
            $req=$this->db->query(
                'SELECT d.*,r.service_fee_irr,r.attendance,b.status AS booking_status,s.organization_id AS actual_org
                 FROM reception_discount_requests d
                 JOIN booking_receptions r ON r.booking_id=d.booking_id
                 JOIN bookings b ON b.id=d.booking_id
                 JOIN slots s ON s.id=b.slot_id
                 WHERE d.id=? AND d.organization_id=? FOR UPDATE',[$requestId,$org]
            )->fetch();
            if(!$req || (int)$req['actual_org']!==$org) \abort(404,'درخواست یافت نشد.');
            if($req['status']!=='pending') \abort(409,'درخواست قبلاً تعیین تکلیف شده است.');
            if((int)$req['requested_by']===(int)$actor['id']) \abort(403,'تأیید درخواست توسط ثبت‌کننده مجاز نیست.');
            if($decision==='reject'){
                $this->db->query(
                    "UPDATE reception_discount_requests SET status='rejected',decided_by=?,decided_at=UTC_TIMESTAMP(),decision_reason=? WHERE id=? AND status='pending'",
                    [$actor['id'],trim($reason),$requestId]
                );
            } else {
                if($req['booking_status']!=='confirmed' || !in_array($req['attendance'],['arrived','serving'],true))
                    \abort(409,'وضعیت نوبت برای تخفیف مجاز نیست.');
                $fee=(int)$req['service_fee_irr'];
                $balance=(new ReceptionService($this->db))->balance((int)$req['booking_id'],$fee);
                $policy=$this->policy($org);
                $remaining=DiscountPolicy::percentage($fee,$policy['max_percent'])-$balance['discount_irr'];
                $pending=(new ManualCollectionLedger($this->db))->totals((int)$req['booking_id'])['pending_irr'];
                if((int)$req['requested_irr']>max(0,$remaining)
                    || (int)$req['requested_irr']>max(0,$balance['balance_irr']-$pending)) {
                    \abort(409,'مانده یا سقف فعلی برای تأیید تخفیف کافی نیست.');
                }
                $this->db->query(
                    'INSERT INTO reception_discounts(booking_id,amount_irr,reason,actor_id,request_token) VALUES(?,?,?,?,?)',
                    [$req['booking_id'],$req['requested_irr'],$req['reason'],$actor['id'],$req['request_token']]
                );
                $discountId=(int)$pdo->lastInsertId();
                $this->db->query(
                    "UPDATE reception_discount_requests SET status='approved',decided_by=?,decided_at=UTC_TIMESTAMP(),decision_reason=?,applied_discount_id=? WHERE id=? AND status='pending'",
                    [$actor['id'],trim($reason)?:null,$discountId,$requestId]
                );
            }
            \audit('reception.discount_decision',$org,['request_id'=>$requestId,'decision'=>$decision]);
            $pdo->commit();
        }catch(Throwable $e){
            if($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function policy(int $org): array
    {
        $row=$this->db->query(
            'SELECT max_percent,direct_percent FROM reception_discount_policies WHERE organization_id=?',[$org]
        )->fetch();
        return [
            'max_percent'=>$row===false?100:(int)$row['max_percent'],
            'direct_percent'=>$row===false?0:(int)$row['direct_percent'],
        ];
    }

    public function requests(int $org,?int $booking=null): array
    {
        $where=$booking===null?'':' AND d.booking_id=?';
        return $this->db->query(
            "SELECT d.id,d.booking_id,d.requested_by,d.requested_irr,d.reason,d.status,
                    d.decided_by,d.decided_at,d.decision_reason,d.created_at,
                    u.first_name,u.last_name,b.reference_code
             FROM reception_discount_requests d
             JOIN users u ON u.id=d.requested_by
             JOIN bookings b ON b.id=d.booking_id
             JOIN slots s ON s.id=b.slot_id
             WHERE d.organization_id=? AND s.organization_id=?".$where."
             ORDER BY d.id DESC LIMIT 100",
            $booking===null?[$org,$org]:[$org,$org,$booking]
        )->fetchAll();
    }
}
