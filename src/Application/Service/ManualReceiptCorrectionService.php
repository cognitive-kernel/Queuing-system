<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

/**
 * Corrects mistaken *recording* of cash/POS/transfer collections.
 * It never represents, initiates, or confirms a real bank/cash refund.
 * Only managers may approve a correction; original entries remain intact.
 */
final class ManualReceiptCorrectionService
{
    public function __construct(private readonly Database $db) {}

    public function correct(int $org,int $receiptId,array $input): void
    {
        $manager=\requireManage($org);
        $amount=filter_var($input['amount']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $token=$input['request_token']??null;
        $reason=$input['reason']??null;
        if(!$amount || $receiptId<1 || !is_string($token)
            || !preg_match('/^[a-f0-9]{64}$/D',$token)
            || !is_string($reason) || trim($reason)==='' || strlen($reason)>500
            || !preg_match('//u',$reason)) {
            \abort(422,'مبلغ، علت و شناسه اصلاح معتبر نیست.');
        }

        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            // Lock unit before receipt, matching ReceptionService ordering.
            if($this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'واحد یافت نشد.');
            $receipt=$this->db->query(
                'SELECT r.id,r.booking_id,r.amount_irr,b.status AS booking_status,
                        br.attendance
                 FROM reception_receipts r
                 JOIN booking_receptions br ON br.booking_id=r.booking_id
                 JOIN bookings b ON b.id=r.booking_id
                 JOIN slots s ON s.id=b.slot_id
                 WHERE r.id=? AND s.organization_id=? FOR UPDATE',
                [$receiptId,$org]
            )->fetch();
            if(!$receipt) \abort(404,'دریافت متعلق به این واحد یافت نشد.');
            // Freeze evidence once reviewed or matched to a statement.
            // Every financial writer locks organization before receipt.
            foreach(['reception_receipt_reviews','reception_statement_lines',
                     'reception_statement_dispute_decisions'] as $table){
                if($this->db->query(
                    'SELECT id FROM '.$table.' WHERE receipt_id=? LIMIT 1',[$receiptId]
                )->fetchColumn()!==false)
                    \abort(409,'دریافت دارای بررسی یا تطبیق مالی است؛ اصلاح مستقیم مجاز نیست.');
            }
            if($this->db->query(
                'SELECT id FROM reception_receipt_corrections WHERE request_token=?',
                [$token]
            )->fetchColumn()!==false) \abort(409,'اصلاح قبلاً ثبت شده است.');

            $corrected=(int)$this->db->query(
                'SELECT COALESCE(SUM(amount_irr),0) FROM reception_receipt_corrections WHERE receipt_id=?',
                [$receiptId]
            )->fetchColumn();
            if($corrected>(int)$receipt['amount_irr']
                || $amount>(int)$receipt['amount_irr']-$corrected) {
                \abort(422,'مبلغ اصلاح از مانده دریافت بیشتر است.');
            }
            // Corrections of completed/cancelled bookings require a separate
            // controlled reopening/refund workflow; never silently reopen one.
            if($receipt['booking_status']!=='confirmed'
                || !in_array($receipt['attendance'],['arrived','serving'],true)) {
                \abort(409,'اصلاح دریافت فقط در پذیرش باز مجاز است.');
            }
            $this->db->query(
                'INSERT INTO reception_receipt_corrections(receipt_id,amount_irr,reason,request_token,requested_by,approved_by) VALUES(?,?,?,?,?,?)',
                [$receiptId,$amount,trim($reason),$token,$manager['id'],$manager['id']]
            );
            \audit('reception.receipt_correction',$org,
                ['receipt_id'=>$receiptId,'booking_id'=>$receipt['booking_id'],'amount_irr'=>$amount]);
            $pdo->commit();
        } catch(Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /** Tenant-scoped immutable receipt and correction history. */
    public function history(int $org,?int $booking=null): array
    {
        $scope=$booking===null?'':' AND r.booking_id=?';
        return $this->db->query(
            "SELECT r.id,r.booking_id,r.method,r.amount_irr,r.transaction_reference,r.paid_at,
                    r.recorded_at,COALESCE(c.corrected_irr,0) corrected_irr,
                    r.amount_irr-COALESCE(c.corrected_irr,0) net_irr,
                    CASE WHEN r.method='cash' THEN 'cash_recorded'
                         ELSE COALESCE(d.decision,'pending') END review_state
             FROM reception_receipts r
             JOIN bookings b ON b.id=r.booking_id
             JOIN slots s ON s.id=b.slot_id
             LEFT JOIN (
                SELECT receipt_id,SUM(amount_irr) corrected_irr
                FROM reception_receipt_corrections GROUP BY receipt_id
             ) c ON c.receipt_id=r.id
             LEFT JOIN reception_receipt_reviews d ON d.receipt_id=r.id
             WHERE s.organization_id=?".$scope."
             ORDER BY r.id DESC LIMIT 100",
            $booking===null?[$org]:[$org,$booking]
        )->fetchAll();
    }
}
