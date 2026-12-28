<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

/**
 * Manager/finance resolution for expired payment attempts that have no bank
 * verification evidence. Capacity is released only after provider evidence.
 */
final class PaymentReconciliationService
{
    public function __construct(private readonly Database $db) {}

    /** @return array<int,array<string,mixed>> */
    public function queue(int $org, int $limit = 100): array
    {
        \requireFinance($org, $this->db);
        $limit = max(1, min(200, $limit));
        return $this->db->query(
            "SELECT p.id,p.purpose,p.status,p.provider,p.payable_irr,p.expires_at,
                    p.capacity_reserved,s.slot_date,s.start_time,b.reference_code
             FROM booking_payment_intents p
             JOIN slots s ON s.id=p.slot_id AND s.organization_id=p.organization_id
             LEFT JOIN bookings b ON b.id=p.booking_id
             WHERE p.organization_id=?
               AND p.status IN ('review','awaiting')
               AND p.paid_at IS NULL
               AND p.provider_reference IS NULL
               AND p.verification_claim IS NULL
               AND p.expires_at<=UTC_TIMESTAMP()
               AND NOT EXISTS (
                 SELECT 1 FROM booking_payment_verification_evidence e WHERE e.payment_id=p.id
               )
               AND NOT EXISTS (
                 SELECT 1 FROM booking_payment_reconciliation_events r WHERE r.payment_id=p.id
               )
             ORDER BY p.expires_at,p.id
             LIMIT ".$limit,
            [$org]
        )->fetchAll();
    }

    /** @return array<int,array<string,mixed>> */
    public function verifiedPaymentsQueue(int $org, int $limit = 100): array
    {
        \requireFinance($org, $this->db);
        $limit = max(1, min(200, $limit));
        return $this->db->query(
            "SELECT p.id,p.purpose,p.payable_irr,p.booking_id,p.customer_id,
                    p.expires_at,b.reference_code,u.first_name,u.last_name,
                    e.provider_reference,e.observed_at
             FROM booking_payment_intents p
             JOIN booking_payment_verification_evidence e
               ON e.id=(SELECT MAX(e2.id) FROM booking_payment_verification_evidence e2
                        WHERE e2.payment_id=p.id)
             JOIN users u ON u.id=p.customer_id
             LEFT JOIN bookings b ON b.id=p.booking_id
             WHERE p.organization_id=? AND p.status='review'
               AND p.verification_claim IS NULL
               AND NOT EXISTS (
                 SELECT 1 FROM booking_payment_reconciliation_events r WHERE r.payment_id=p.id
               )
             ORDER BY e.observed_at,p.id
             LIMIT ".$limit,
            [$org]
        )->fetchAll();
    }

    /**
     * Convert a bank-verified payment that could not become a booking into an
     * auditable refund obligation. The bank reference comes from immutable
     * verification evidence; the operator supplies the case reference/reason.
     * Any still-owned booking capacity is released in the same transaction.
     *
     * @return array{payment_id:int,obligation_id:int,amount_irr:int,capacity_released:bool,event_id:int}
     */
    public function requireRefundForVerifiedPayment(
        int $org,
        int $paymentId,
        string $reason,
        string $evidenceReference
    ): array {
        $actor = \requireFinance($org, $this->db);
        $reason = trim($reason);
        $evidenceReference = trim($evidenceReference);
        if ($org < 1 || $paymentId < 1
            || mb_strlen($reason, 'UTF-8') < 5 || mb_strlen($reason, 'UTF-8') > 500
            || !preg_match('//u', $reason)
            || $evidenceReference === '' || strlen($evidenceReference) > 255
            || !preg_match('//u', $evidenceReference)) {
            \abort(422, 'شناسه مدرک و شرح رسیدگی معتبر الزامی است.');
        }
        $actorId = (int)($actor['id'] ?? 0);
        if ($actorId < 1) \abort(403, 'کاربر مالی معتبر نیست.');

        $pdo = $this->db->connection();
        $pdo->beginTransaction();
        try {
            if ($this->db->query(
                'SELECT id FROM organizations WHERE id=? FOR UPDATE', [$org]
            )->fetchColumn() === false) {
                \abort(404, 'واحد وجود ندارد.');
            }
            $payment = $this->db->query(
                "SELECT p.id,p.slot_id,p.purpose,p.status,p.booking_id,p.customer_id,
                        p.payable_irr,p.capacity_reserved,p.paid_at,p.provider_reference,
                        e.provider_reference AS evidence_provider_reference,e.observed_at
                 FROM booking_payment_intents p
                 JOIN booking_payment_verification_evidence e
                   ON e.id=(SELECT MAX(e2.id) FROM booking_payment_verification_evidence e2
                            WHERE e2.payment_id=p.id)
                 WHERE p.id=? AND p.organization_id=? AND p.status='review'
                   AND p.verification_claim IS NULL
                   AND NOT EXISTS (
                     SELECT 1 FROM booking_payment_reconciliation_events r WHERE r.payment_id=p.id
                   )
                 FOR UPDATE",
                [$paymentId, $org]
            )->fetch();
            if (!$payment || trim((string)$payment['evidence_provider_reference']) === '') {
                \abort(409, 'پرداخت دارای مدرک وصول معتبر و آماده رسیدگی نیست.');
            }

            $capacityBefore = (int)$payment['capacity_reserved'];
            $capacityReleased = false;
            if ($capacityBefore === 1) {
                if ($payment['purpose'] !== 'booking') {
                    \abort(409, 'پرداخت غیررزروی مالک ظرفیت نوبت نیست.');
                }
                $slot = $this->db->query(
                    'SELECT id,booked_count FROM slots WHERE id=? AND organization_id=? FOR UPDATE',
                    [(int)$payment['slot_id'], $org]
                )->fetch();
                if (!$slot || (int)$slot['booked_count'] < 1
                    || $this->db->query(
                        'UPDATE slots SET booked_count=booked_count-1 WHERE id=? AND organization_id=? AND booked_count>0',
                        [(int)$payment['slot_id'], $org]
                    )->rowCount() !== 1) {
                    \abort(409, 'ظرفیت رزروشده با وضعیت نوبت سازگار نیست؛ آزادسازی متوقف شد.');
                }
                $capacityReleased = true;
            }

            $alreadyRefunded = (int)$this->db->query(
                'SELECT COALESCE(SUM(amount_irr),0) FROM booking_payment_refunds WHERE payment_id=?',
                [$paymentId]
            )->fetchColumn();
            $alreadyObligated = (int)$this->db->query(
                "SELECT COALESCE(SUM(amount_irr),0) FROM booking_refund_obligations
                 WHERE payment_id=? AND status<>'cancelled'",
                [$paymentId]
            )->fetchColumn();
            $amount = (int)$payment['payable_irr'] - $alreadyRefunded - $alreadyObligated;
            if ($amount < 1) \abort(409, 'برای این پرداخت مبلغ قابل استرداد باقی نمانده است.');

            if ($this->db->query(
                "UPDATE booking_payment_intents
                 SET capacity_reserved=0,provider_reference=?,paid_at=COALESCE(paid_at,?)
                 WHERE id=? AND organization_id=? AND status='review'
                   AND verification_claim IS NULL",
                [
                    (string)$payment['evidence_provider_reference'],
                    $payment['observed_at'],
                    $paymentId,
                    $org,
                ]
            )->rowCount() !== 1) {
                \abort(409, 'وضعیت پرداخت هم‌زمان تغییر کرده است؛ فهرست را تازه‌سازی کنید.');
            }

            $this->db->query(
                "INSERT INTO booking_refund_obligations
                 (payment_id,booking_id,organization_id,amount_irr,reason,status)
                 VALUES(?,?,?,?,'verified_payment_reconciliation','awaiting_bank_details')",
                [
                    $paymentId,
                    $payment['booking_id'] === null ? null : (int)$payment['booking_id'],
                    $org,
                    $amount,
                ]
            );
            $obligationId = (int)$pdo->lastInsertId();

            $this->db->query(
                "INSERT INTO booking_payment_reconciliation_events
                 (payment_id,organization_id,decision,reason,evidence_reference,
                  previous_status,capacity_reserved_before,slot_id,decided_by)
                 VALUES(?,?,'refund-required',?,?,?,?,?,?)",
                [
                    $paymentId, $org, $reason, $evidenceReference,
                    $payment['status'], $capacityBefore, (int)$payment['slot_id'], $actorId,
                ]
            );
            $eventId = (int)$pdo->lastInsertId();

            \audit('booking.payment.reconciled.refund_required', $org, [
                'payment_id' => $paymentId,
                'obligation_id' => $obligationId,
                'event_id' => $eventId,
                'amount_irr' => $amount,
                'bank_reference' => (string)$payment['evidence_provider_reference'],
                'evidence_reference' => $evidenceReference,
                'capacity_released' => $capacityReleased,
            ], $this->db);

            $pdo->commit();
            return [
                'payment_id' => $paymentId,
                'obligation_id' => $obligationId,
                'amount_irr' => $amount,
                'capacity_released' => $capacityReleased,
                'event_id' => $eventId,
            ];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    /** @return array{payment_id:int,status:string,capacity_released:bool,event_id:int} */
    public function closeUnpaid(
        int $org,
        int $paymentId,
        string $reason,
        string $evidenceReference
    ): array {
        $actor = \requireFinance($org, $this->db);
        $reason = trim($reason);
        $evidenceReference = trim($evidenceReference);
        if ($org < 1 || $paymentId < 1
            || mb_strlen($reason, 'UTF-8') < 5 || mb_strlen($reason, 'UTF-8') > 500
            || !preg_match('//u', $reason)
            || $evidenceReference === '' || strlen($evidenceReference) > 255
            || !preg_match('//u', $evidenceReference)) {
            \abort(422, 'شناسه مدرک و شرح بررسی معتبر الزامی است.');
        }

        $actorId = (int)($actor['id'] ?? 0);
        if ($actorId < 1) \abort(403, 'کاربر مالی معتبر نیست.');

        $pdo = $this->db->connection();
        $pdo->beginTransaction();
        try {
            if ($this->db->query(
                'SELECT id FROM organizations WHERE id=? FOR UPDATE', [$org]
            )->fetchColumn() === false) {
                \abort(404, 'واحد وجود ندارد.');
            }

            $intent = $this->db->query(
                "SELECT p.id,p.slot_id,p.purpose,p.status,p.capacity_reserved
                 FROM booking_payment_intents p
                 JOIN slots s ON s.id=p.slot_id AND s.organization_id=p.organization_id
                 WHERE p.id=? AND p.organization_id=?
                   AND p.status IN ('review','awaiting')
                   AND p.paid_at IS NULL
                   AND p.provider_reference IS NULL
                   AND p.verification_claim IS NULL
                   AND p.expires_at<=UTC_TIMESTAMP()
                   AND NOT EXISTS (
                     SELECT 1 FROM booking_payment_verification_evidence e
                     WHERE e.payment_id=p.id
                   )
                   AND NOT EXISTS (
                     SELECT 1 FROM booking_payment_reconciliation_events r WHERE r.payment_id=p.id
                   )
                 FOR UPDATE",
                [$paymentId, $org]
            )->fetch();
            if (!$intent) {
                \abort(409, 'پرداخت واجد شرایط نیست؛ شواهد بانکی، claim فعال یا تغییر وضعیت باید بررسی شود.');
            }

            $capacityReleased = false;
            if ($intent['purpose'] === 'booking' && (int)$intent['capacity_reserved'] === 1) {
                if ($this->db->query(
                    'UPDATE slots SET booked_count=booked_count-1 WHERE id=? AND organization_id=? AND booked_count>0',
                    [(int)$intent['slot_id'], $org]
                )->rowCount() !== 1) {
                    \abort(409, 'ظرفیت رزروشده با وضعیت نوبت سازگار نیست؛ آزادسازی متوقف شد.');
                }
                $capacityReleased = true;
            }

            if ($this->db->query(
                "UPDATE booking_payment_intents p
                 SET p.status='failed',p.capacity_reserved=0
                 WHERE p.id=? AND p.organization_id=?
                   AND p.status IN ('review','awaiting')
                   AND p.paid_at IS NULL AND p.provider_reference IS NULL
                   AND p.verification_claim IS NULL
                   AND p.expires_at<=UTC_TIMESTAMP()
                   AND NOT EXISTS (
                     SELECT 1 FROM booking_payment_verification_evidence e
                     WHERE e.payment_id=p.id
                   )
                   AND NOT EXISTS (
                     SELECT 1 FROM booking_payment_reconciliation_events r WHERE r.payment_id=p.id
                   )",
                [$paymentId, $org]
            )->rowCount() !== 1) {
                \abort(409, 'وضعیت پرداخت هم‌زمان تغییر کرده است؛ فهرست را تازه‌سازی کنید.');
            }

            $this->db->query(
                "INSERT INTO booking_payment_reconciliation_events
                 (payment_id,organization_id,decision,reason,evidence_reference,
                  previous_status,capacity_reserved_before,slot_id,decided_by)
                 VALUES(?,?,'closed-unpaid',?,?,?,?,?,?)",
                [
                    $paymentId, $org, $reason, $evidenceReference,
                    $intent['status'], (int)$intent['capacity_reserved'],
                    (int)$intent['slot_id'], $actorId,
                ]
            );
            $eventId = (int)$pdo->lastInsertId();

            \audit('booking.payment.reconciled.closed_unpaid', $org, [
                'payment_id' => $paymentId,
                'event_id' => $eventId,
                'capacity_released' => $capacityReleased,
                'evidence_reference' => $evidenceReference,
            ], $this->db);

            $pdo->commit();
            return [
                'payment_id' => $paymentId,
                'status' => 'failed',
                'capacity_released' => $capacityReleased,
                'event_id' => $eventId,
            ];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}
