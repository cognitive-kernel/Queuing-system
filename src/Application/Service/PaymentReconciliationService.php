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
