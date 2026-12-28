<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Domain\SettlementBalance;
use Throwable;

/**
 * Append-only receipt snapshots. A receipt is a financial record of what was
 * known at issuance; it is not proof of an unverified bank transfer.
 */
final class IssuedReceiptService
{
    public function __construct(
        private readonly Database $db,
        private readonly ?\Closure $audit = null
    ) {}

    public function issue(int $org, int $booking, string $type, int $actor): string
    {
        if (!in_array($type, ['booking','payment','settlement','refund'], true)) {
            \abort(422, 'نوع رسید نامعتبر است.');
        }
        $pdo=$this->db->connection();
        $ownTransaction=!$pdo->inTransaction();
        if ($ownTransaction) $pdo->beginTransaction();
        try {
            // Callers holding the organization lock may issue as part of the
            // reception transaction. Standalone issuance acquires it here.
            $unit=$this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn();
            if ($unit===false) \abort(404, 'واحد یافت نشد.');
            $b=$this->db->query(
                "SELECT b.id,b.reference_code,b.status,b.fee_irr,b.customer_id,b.provider_id,
                        s.slot_date,s.start_time,s.end_time,o.name unit_name,
                        COALESCE(parent.name,o.name) company_name,
                        u.first_name,u.last_name
                 FROM bookings b JOIN slots s ON s.id=b.slot_id
                 JOIN organizations o ON o.id=s.organization_id
                 LEFT JOIN organizations parent ON parent.id=o.parent_id
                 JOIN users u ON u.id=b.customer_id
                 WHERE b.id=? AND s.organization_id=? FOR UPDATE",
                [$booking,$org]
            )->fetch();
            if (!$b) \abort(404, 'نوبت در این واحد یافت نشد.');

            $discount=(int)$this->db->query('SELECT COALESCE(SUM(amount_irr),0) FROM reception_discounts WHERE booking_id=?',[$booking])->fetchColumn();
            $ledger=(new ManualCollectionLedger($this->db))->totals($booking);
            $manual=$ledger['accepted_irr'];
            $paid=$this->db->query(
                "SELECT COALESCE(SUM(p.payable_irr),0) AS collected,
                        COALESCE(SUM(p.refunded),0) AS refunded
                 FROM (
                    SELECT i.id,i.payable_irr,COALESCE(SUM(r.amount_irr),0) refunded
                    FROM booking_payment_intents i
                    LEFT JOIN booking_payment_refunds r ON r.payment_id=i.id
                    WHERE i.booking_id=? AND i.paid_at IS NOT NULL
                      AND i.provider_reference IS NOT NULL
                      AND i.status IN ('paid','refunded')
                    GROUP BY i.id,i.payable_irr
                 ) p",[$booking]
            )->fetch();
            $fee=$this->db->query('SELECT service_fee_irr FROM booking_receptions WHERE booking_id=?',[$booking])->fetchColumn();
            $fee=$fee===false?(int)$b['fee_irr']:(int)$fee;
            $balance=SettlementBalance::calculate($fee,$discount,(int)$paid['collected'],$manual,(int)$paid['refunded']);
            $refundRows=$this->db->query(
                "SELECT r.id,r.amount_irr,r.external_reference,r.reason,r.recorded_at,
                        i.id AS payment_id,i.provider_reference,i.payable_irr,i.status AS payment_status
                 FROM booking_payment_refunds r
                 JOIN booking_payment_intents i ON i.id=r.payment_id
                 WHERE i.booking_id=? AND i.paid_at IS NOT NULL
                   AND i.provider_reference IS NOT NULL
                   AND i.status IN ('paid','refunded','review')
                 ORDER BY r.recorded_at,r.id FOR UPDATE",
                [$booking]
            )->fetchAll();
            $refundTotal=0;
            $refundByPayment=[];
            $recognizedRefundTotal=0;
            foreach($refundRows as $refundRow){
                $amount=(int)$refundRow['amount_irr'];
                $paymentId=(int)$refundRow['payment_id'];
                if($amount<1 || $refundTotal>PHP_INT_MAX-$amount){
                    \abort(409,'دفتر استرداد معتبر نیست.');
                }
                $refundTotal+=$amount;
                $refundByPayment[$paymentId]=($refundByPayment[$paymentId]??0)+$amount;
                if(in_array($refundRow['payment_status'],['paid','refunded'],true)) $recognizedRefundTotal+=$amount;
                if($refundByPayment[$paymentId]>(int)$refundRow['payable_irr']){
                    \abort(409,'مجموع استرداد از مبلغ پرداخت تأییدشده بیشتر است.');
                }
            }
            if($recognizedRefundTotal!==(int)$paid['refunded']){
                \abort(409,'جمع دفتر استرداد با مانده مالی نوبت همخوانی ندارد.');
            }
            if($type==='refund' && $refundTotal<1){
                \abort(409,'برای این نوبت استرداد تأییدشده‌ای ثبت نشده است.');
            }
            if ($type==='payment' && $balance['received_irr']<=0) \abort(409,'دریافت تاییدشده برای صدور رسید وجود ندارد.');
            if ($type==='settlement' && $ledger['pending_irr']>0) \abort(409,'دریافت در انتظار بررسی مالی است.');
            if ($type==='settlement' && ($balance['balance_irr']>0 || $balance['overpayment_irr']>0)) {
                \abort(409, 'تسویه کامل و بدون اضافه دریافت نیست.');
            }
            $person=$this->db->query(
                'SELECT COALESCE(a.provider_name,p.full_name) AS provider_name,
                        COALESCE(a.provider_title,p.job_title) AS provider_title,
                        COALESCE(a.location_label,p.location_label) AS location_label
                 FROM bookings b
                 LEFT JOIN service_providers p ON p.id=b.provider_id
                 LEFT JOIN booking_provider_assignments a
                   ON a.id=(SELECT latest.id FROM booking_provider_assignments latest
                            WHERE latest.booking_id=b.id ORDER BY latest.id DESC LIMIT 1)
                 WHERE b.id=?',
                [$booking]
            )->fetch() ?: null;
            $snapshot=[
                'version'=>1,
                'booking_reference'=>$b['reference_code'],
                'booking_status'=>$b['status'],
                'company'=>$b['company_name'],
                'unit'=>$b['unit_name'],
                'customer'=>$b['first_name'].' '.$b['last_name'],
                'provider'=>$person['provider_name']??null,
                'provider_title'=>$person['provider_title']??null,
                'location'=>$person['location_label']??null,
                'appointment_date'=>$b['slot_date'],
                'appointment_start'=>$b['start_time'],
                'appointment_end'=>$b['end_time'],
                'amounts'=>$balance,
                'refund_total_irr'=>$refundTotal,
                'refund_count'=>count($refundRows),
                'refunds'=>$type==='refund' ? array_map(static fn(array $row): array => [
                    'payment_id'=>(int)$row['payment_id'],
                    'payment_reference'=>(string)$row['provider_reference'],
                    'amount_irr'=>(int)$row['amount_irr'],
                    'external_reference'=>(string)$row['external_reference'],
                    'reason'=>(string)$row['reason'],
                    'recorded_at'=>(string)$row['recorded_at'],
                ],$refundRows) : [],
                'pending_manual_irr'=>$ledger['pending_irr'],
                'manual_review_is_bank_verification'=>false,
                'issued_at_utc'=>gmdate('Y-m-d H:i:s'),
            ];
            $number=bin2hex(random_bytes(16));
            $json=json_encode($snapshot,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            $this->db->query(
                'INSERT INTO issued_receipts(receipt_number,booking_id,receipt_type,snapshot_json,issued_by) VALUES(?,?,?,?,?)',
                [$number,$booking,$type,$json,$actor]
            );
            // Receipt issuance and its audit event are one atomic financial operation.
            if ($this->audit !== null) {
                ($this->audit)('receipt.issue',$org,['booking'=>$booking,'number'=>$number,'type'=>$type]);
            } else {
                \audit('receipt.issue',$org,['booking'=>$booking,'number'=>$number,'type'=>$type]);
            }
            if ($ownTransaction) $pdo->commit();
            return $number;
        } catch(Throwable $e) {
            if ($ownTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function listForManager(int $org, int $booking): array
    {
        return $this->db->query(
            'SELECT r.receipt_number,r.receipt_type,r.issued_at FROM issued_receipts r JOIN bookings b ON b.id=r.booking_id JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=? AND b.id=? ORDER BY r.id DESC',
            [$org,$booking]
        )->fetchAll();
    }

    /** Create a public, tamper-evident verification signature for a receipt number. */
    public function verificationSignature(string $number): string
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $number)) \abort(404, 'رسید یافت نشد.');
        $key = \config('APP_KEY');
        if (strlen($key) < 32) \abort(503, 'کلید امن سامانه برای اعتبارسنجی رسید تنظیم نشده است.');
        return hash_hmac('sha256', 'receipt.verify.v1:'.$number, $key);
    }

    /**
     * Verify a public receipt link and return only non-personal receipt facts.
     * Possession of the signed URL proves issuance, not bank settlement.
     */
    public function verifyPublic(string $number, string $signature): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $number)
            || !preg_match('/^[a-f0-9]{64}$/D', $signature)) {
            \abort(404, 'رسید یافت نشد.');
        }
        if (!hash_equals($this->verificationSignature($number), $signature)) {
            \abort(404, 'رسید یافت نشد.');
        }
        $row = $this->db->query(
            'SELECT receipt_type,issued_at,snapshot_json FROM issued_receipts WHERE receipt_number=?',
            [$number]
        )->fetch();
        if (!$row) \abort(404, 'رسید یافت نشد.');
        $snapshot = json_decode((string)$row['snapshot_json'], true, 512, JSON_THROW_ON_ERROR);
        $amounts = is_array($snapshot['amounts'] ?? null) ? $snapshot['amounts'] : [];
        return [
            'receipt_number' => $number,
            'receipt_type' => (string)$row['receipt_type'],
            'issued_at' => (string)$row['issued_at'],
            'company' => (string)($snapshot['company'] ?? ''),
            'unit' => (string)($snapshot['unit'] ?? ''),
            'amounts' => [
                'fee_irr' => (int)($amounts['fee_irr'] ?? 0),
                'net_fee_irr' => (int)($amounts['net_fee_irr'] ?? 0),
                'received_irr' => (int)($amounts['received_irr'] ?? 0),
                'refund_total_irr' => (int)($snapshot['refund_total_irr'] ?? 0),
                'refund_count' => (int)($snapshot['refund_count'] ?? 0),
            ],
            'manual_review_is_bank_verification' => false,
        ];
    }

    /** Create a public, tamper-evident verification signature for a receipt number. */
    public function readForManager(int $org, string $number): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D',$number)) \abort(404,'رسید یافت نشد.');
        $row=$this->db->query(
            'SELECT r.receipt_number,r.receipt_type,r.issued_at,r.snapshot_json FROM issued_receipts r JOIN bookings b ON b.id=r.booking_id JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=? AND r.receipt_number=?',
            [$org,$number]
        )->fetch();
        if (!$row) \abort(404,'رسید یافت نشد.');
        $row['snapshot']=json_decode($row['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
        unset($row['snapshot_json']);
        return $row;
    }
}
