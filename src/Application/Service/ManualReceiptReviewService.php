<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

/**
 * Independent internal review of manually entered POS/transfers.
 * This is accounting attestation, NOT proof from a bank or PSP.
 */
final class ManualReceiptReviewService
{
    public function __construct(private readonly Database $db) {}

    public function decide(int $org,int $receiptId,string $decision,array $input): void
    {
        $manager=\requireManage($org);
        $reason=$input['reason']??null;
        $evidence=$input['evidence_reference']??null;
        if($receiptId<1 || !in_array($decision,['accepted','rejected'],true)
            || !is_string($reason) || trim($reason)==='' || strlen($reason)>500
            || !preg_match('//u',$reason)
            || !is_string($evidence) || strlen($evidence)>128 || !preg_match('//u',$evidence)) {
            \abort(422,'اطلاعات بررسی مالی نامعتبر است.');
        }
        $evidence=trim($evidence);
        if($decision==='accepted' && $evidence==='') {
            \abort(422,'شناسه سند بررسی مستقل الزامی است.');
        }
        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            // Acquire the organization lock before the row: identical to
            // ReceptionService and ManualReceiptCorrectionService.
            if($this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'واحد وجود ندارد.');
            $receipt=$this->db->query(
                "SELECT r.id,r.booking_id,r.method,r.actor_id,
                        b.status booking_status,br.attendance
                 FROM reception_receipts r
                 JOIN booking_receptions br ON br.booking_id=r.booking_id
                 JOIN bookings b ON b.id=r.booking_id
                 JOIN slots s ON s.id=b.slot_id
                 WHERE r.id=? AND s.organization_id=? FOR UPDATE",[$receiptId,$org]
            )->fetch();
            if(!$receipt) \abort(404,'دریافت متعلق به این واحد نیست.');
            if($receipt['method']==='cash') \abort(422,'دریافت نقدی نیازمند تأیید غیرنقدی نیست.');
            if($this->db->query(
                'SELECT id FROM reception_receipt_reviews WHERE receipt_id=?',
                [$receiptId]
            )->fetchColumn()!==false) \abort(409,'این دریافت قبلاً بررسی شده است.');
            if($decision==='accepted'){
                // Never attest the original value after a partial correction.
                if($this->db->query(
                    'SELECT id FROM reception_receipt_corrections WHERE receipt_id=? LIMIT 1',
                    [$receiptId]
                )->fetchColumn()!==false)
                    \abort(409,'دریافت اصلاح‌شده قابل تأیید نیست؛ رد یا بررسی مستقل لازم است.');
                if((int)$manager['id']===(int)$receipt['actor_id'])
                    \abort(403,'ثبت‌کننده نمی‌تواند دریافت خودش را تأیید کند.');
                if($receipt['booking_status']!=='confirmed'
                    || !in_array($receipt['attendance'],['arrived','serving'],true)) {
                    \abort(409,'دریافت در پذیرش بسته قابل تأیید نیست.');
                }
            }
            $this->db->query(
                'INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,evidence_reference,reason) VALUES(?,?,?,?,?)',
                [$receiptId,$decision,$manager['id'],$evidence?:null,trim($reason)]
            );
            \audit('reception.receipt_review',$org,
                ['receipt_id'=>$receiptId,'booking_id'=>$receipt['booking_id'],'decision'=>$decision]);
            $pdo->commit();
        }catch(Throwable $e){
            if($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function pending(int $org): array
    {
        \requireManage($org);
        return $this->db->query(
            "SELECT r.id,r.booking_id,r.method,r.amount_irr,r.transaction_reference,r.bank_reference,
                    r.paid_at,r.actor_id,b.reference_code,ca.label account_label
             FROM reception_receipts r
             JOIN bookings b ON b.id=r.booking_id
             JOIN slots s ON s.id=b.slot_id
             JOIN reception_payment_accounts ca ON ca.id=r.account_id
             LEFT JOIN reception_receipt_reviews d ON d.receipt_id=r.id
             WHERE s.organization_id=? AND r.method IN ('pos','transfer') AND d.id IS NULL
             ORDER BY r.id DESC LIMIT 100",[$org]
        )->fetchAll();
    }
}
