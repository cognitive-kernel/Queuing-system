<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

/**
 * Resolves an ambiguous SMS dispatch only after a manager checks provider evidence.
 * A timeout alone is never treated as proof of non-acceptance.
 */
final class BookingSmsReconciliationService
{
    public function __construct(private readonly Database $db) {}

    /** @return array{notification_id:int,status:string,decision:string,event_id:int} */
    public function reconcile(
        int $org,
        int $notificationId,
        string $decision,
        string $reason,
        string $evidenceReference
    ): array {
        $manager = \requireManage($org, $this->db);
        $reason = trim($reason);
        $evidenceReference = trim($evidenceReference);
        if ($org < 1 || $notificationId < 1
            || !in_array($decision, ['accepted', 'not-accepted'], true)
            || mb_strlen($reason, 'UTF-8') < 5 || mb_strlen($reason, 'UTF-8') > 500
            || !preg_match('//u', $reason)
            || $evidenceReference === '' || strlen($evidenceReference) > 255
            || !preg_match('//u', $evidenceReference)) {
            \abort(422, 'تصمیم، شرح رسیدگی یا شناسه مدرک معتبر نیست.');
        }

        $actorId = (int)($manager['id'] ?? 0);
        if ($actorId < 1) \abort(403, 'کاربر مدیر معتبر نیست.');

        $pdo = $this->db->connection();
        $pdo->beginTransaction();
        try {
            if ($this->db->query(
                'SELECT id FROM organizations WHERE id=? FOR UPDATE', [$org]
            )->fetchColumn() === false) {
                \abort(404, 'واحد وجود ندارد.');
            }

            $notification = $this->db->query(
                "SELECT n.id,n.status,n.attempts,n.claimed_at,n.superseded_at,
                        CASE WHEN n.claimed_at IS NULL OR n.claimed_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE) THEN 1 ELSE 0 END AS can_reconcile
                 FROM booking_sms_outbox n
                 JOIN bookings b ON b.id=n.booking_id
                 JOIN slots s ON s.id=b.slot_id
                 WHERE n.id=? AND s.organization_id=? FOR UPDATE",
                [$notificationId, $org]
            )->fetch();
            if (!$notification) \abort(404, 'پیام متعلق به این واحد نیست.');
            if ($notification['status'] !== 'sending' || (int)$notification['can_reconcile'] !== 1) {
                \abort(409, 'پیام هنوز در حال ارسال است یا قبلاً تعیین تکلیف شده است.');
            }

            $status = $decision === 'accepted' ? 'sent' : 'failed';
            if ($this->db->query(
                "UPDATE booking_sms_outbox
                 SET status=?,claimed_at=NULL,sent_at=IF(?='sent',UTC_TIMESTAMP(),NULL)
                 WHERE id=? AND status='sending'
                   AND (claimed_at IS NULL OR claimed_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE))",
                [$status, $status, $notificationId]
            )->rowCount() !== 1) {
                \abort(409, 'وضعیت ارسال پیام هم‌زمان تغییر کرده است؛ فهرست را تازه‌سازی کنید.');
            }

            $this->db->query(
                'INSERT INTO booking_sms_reconciliation_events
                 (notification_id,organization_id,decision,reason,evidence_reference,
                  attempts,claimed_at,decided_by)
                 VALUES(?,?,?,?,?,?,?,?)',
                [
                    $notificationId, $org, $decision, $reason, $evidenceReference,
                    (int)$notification['attempts'], $notification['claimed_at'], $actorId,
                ]
            );
            $eventId = (int)$pdo->lastInsertId();

            \audit('booking.sms.reconciled', $org, [
                'notification_id' => $notificationId,
                'decision' => $decision,
                'status' => $status,
                'event_id' => $eventId,
                'evidence_reference' => $evidenceReference,
            ], $this->db);

            $pdo->commit();
            return [
                'notification_id' => $notificationId,
                'status' => $status,
                'decision' => $decision,
                'event_id' => $eventId,
            ];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}
