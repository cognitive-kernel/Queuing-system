<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

/**
 * Records an externally completed bank refund against its pending obligation.
 * This service never initiates a bank transfer and never treats a reference
 * without proof as a completed refund.
 */
final class RefundObligationSettlementService
{
    public function __construct(private readonly Database $db) {}

    /** @return array<int,array<string,mixed>> */
    public function queue(int $org, int $limit = 100): array
    {
        \requireFinance($org, $this->db);
        $limit = max(1, min(250, $limit));
        $rows = $this->db->query(
            "SELECT o.id,o.booking_id,o.payment_id,o.amount_irr,o.reason,o.status,
                    o.created_at,b.reference_code,p.customer_id,u.first_name,u.last_name,cba.encrypted_iban
             FROM booking_refund_obligations o
             JOIN booking_payment_intents p ON p.id=o.payment_id
             LEFT JOIN bookings b ON b.id=o.booking_id
             JOIN users u ON u.id=p.customer_id
             LEFT JOIN customer_refund_bank_accounts cba
               ON cba.customer_id=p.customer_id AND cba.organization_id=o.organization_id
             WHERE o.organization_id=?
             ORDER BY FIELD(o.status,'ready_for_payment','awaiting_bank_details','paid','cancelled'),
                      o.created_at,o.id
             LIMIT ".$limit,
            [$org]
        )->fetchAll();
        foreach ($rows as &$row) {
            $row['refund_iban'] = $row['encrypted_iban'] === null
                ? null
                : \Queue\Security\IntegrationSecret::decrypt(
                    (string)$row['encrypted_iban'],
                    $org,
                    'customer-refund-iban:'.(int)$row['customer_id']
                );
            unset($row['encrypted_iban']);
        }
        unset($row);
        return $rows;
    }

    /**
     * Mark an obligation paid only after the external bank transfer is complete
     * and its independent evidence has been recorded.
     */
    public function recordPaid(
        int $org,
        int $obligationId,
        string $externalReference,
        string $proofReference
    ): void {
        $actor = \requireFinance($org, $this->db);
        $externalReference = trim($externalReference);
        $proofReference = trim($proofReference);
        if ($obligationId < 1
            || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $externalReference)
            || !preg_match(
                '#^var/private/refund-proofs/'.preg_quote((string)$org, '#').'/([a-f0-9]{64})\.(pdf|jpg|png)$#D',
                $proofReference,
                $proofMatch
            )) {
            \abort(422, 'شناسه انتقال یا مسیر مدرک استرداد معتبر نیست.');
        }
        $projectRoot = dirname(__DIR__, 3);
        $proofPath = $projectRoot.'/'.$proofReference;
        $proofDirectory = realpath($projectRoot.'/var/private/refund-proofs/'.$org);
        $resolvedProof = realpath($proofPath);
        $proofMime = false;
        if ($resolvedProof !== false && is_file($resolvedProof)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $proofMime = $finfo === false ? false : finfo_file($finfo, $resolvedProof);
            if ($finfo !== false) {
                finfo_close($finfo);
            }
        }
        $expectedMime = match ($proofMatch[2]) {
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
        };
        if ($proofDirectory === false || $resolvedProof === false
            || !str_starts_with($resolvedProof, $proofDirectory.DIRECTORY_SEPARATOR)
            || !is_file($resolvedProof)
            || $proofMime !== $expectedMime
            || !hash_equals($proofMatch[1], (string)hash_file('sha256', $resolvedProof))) {
            \abort(422, 'فایل مدرک استرداد وجود ندارد یا اعتبار آن تأیید نشد.');
        }

        $pdo = $this->db->connection();
        $pdo->beginTransaction();
        try {
            if ($this->db->query(
                'SELECT id FROM organizations WHERE id=? FOR UPDATE', [$org]
            )->fetchColumn() === false) {
                \abort(404, 'واحد وجود ندارد.');
            }
            $obligation = $this->db->query(
                'SELECT o.*,p.payable_irr,p.status AS payment_status,p.paid_at,
                        p.provider_reference,p.organization_id AS payment_org,
                        p.booking_id AS payment_booking
                 FROM booking_refund_obligations o
                 JOIN booking_payment_intents p ON p.id=o.payment_id
                 WHERE o.id=? AND o.organization_id=? FOR UPDATE',
                [$obligationId, $org]
            )->fetch();
            if (!$obligation) {
                \abort(404, 'تعهد استرداد پیدا نشد.');
            }
            if ($obligation['status'] !== 'ready_for_payment') {
                \abort(409, 'این استرداد هنوز آماده پرداخت نیست یا قبلاً تعیین تکلیف شده است.');
            }
            if ((int)$obligation['payment_org'] !== $org
                || (int)$obligation['payment_booking'] !== (int)$obligation['booking_id']
                || !in_array($obligation['payment_status'], ['paid', 'review'], true)
                || $obligation['paid_at'] === null
                || $obligation['provider_reference'] === null) {
                \abort(409, 'مدرک پرداخت اولیه برای این استرداد معتبر نیست.');
            }

            // A bank transfer reference identifies one real-world refund.
            // Prevent the same transfer from being attached to two payments
            // within this organization. The organization row lock above
            // serializes these checks across concurrent settlement requests.
            $duplicateReference = $this->db->query(
                'SELECT r.id
                 FROM booking_payment_refunds r
                 JOIN booking_payment_intents p ON p.id=r.payment_id
                 WHERE p.organization_id=? AND r.external_reference=?
                 LIMIT 1',
                [$org, $externalReference]
            )->fetchColumn();
            if ($duplicateReference !== false) {
                \abort(409, 'شناسه انتقال قبلاً برای استرداد دیگری در این مجموعه ثبت شده است.');
            }

            $alreadyRefunded = (int)$this->db->query(
                'SELECT COALESCE(SUM(amount_irr),0)
                 FROM booking_payment_refunds WHERE payment_id=?',
                [(int)$obligation['payment_id']]
            )->fetchColumn();
            $amount = (int)$obligation['amount_irr'];
            if ($amount < 1 || $alreadyRefunded + $amount > (int)$obligation['payable_irr']) {
                \abort(409, 'مبلغ استرداد از مانده قابل استرداد بیشتر است.');
            }

            $this->db->query(
                'INSERT INTO booking_payment_refunds
                 (payment_id,amount_irr,external_reference,reason)
                 VALUES(?,?,?,?)',
                [
                    (int)$obligation['payment_id'],
                    $amount,
                    $externalReference,
                    'تعهد استرداد شماره '.$obligationId.'؛ '.$obligation['reason'],
                ]
            );
            if ($this->db->query(
                "UPDATE booking_refund_obligations
                 SET status='paid',external_reference=?,proof_reference=?,paid_at=UTC_TIMESTAMP()
                 WHERE id=? AND organization_id=? AND status='ready_for_payment'",
                [$externalReference, $proofReference, $obligationId, $org]
            )->rowCount() !== 1) {
                \abort(409, 'وضعیت تعهد استرداد تغییر کرده است؛ فهرست را تازه‌سازی کنید.');
            }
            $totalRefunded = (int)$this->db->query(
                'SELECT COALESCE(SUM(amount_irr),0)
                 FROM booking_payment_refunds WHERE payment_id=?',
                [(int)$obligation['payment_id']]
            )->fetchColumn();
            if ($totalRefunded === (int)$obligation['payable_irr']) {
                $this->db->query(
                    "UPDATE booking_payment_intents SET status='refunded'
                     WHERE id=? AND status IN ('paid','review')",
                    [(int)$obligation['payment_id']]
                );
            }
            \audit('payment.refund_obligation.paid', $org, [
                'obligation_id' => $obligationId,
                'payment_id' => (int)$obligation['payment_id'],
                'amount_irr' => $amount,
                'external_reference' => $externalReference,
                'proof_reference' => $proofReference,
                'actor_id' => (int)$actor['id'],
            ], $this->db);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }
}
