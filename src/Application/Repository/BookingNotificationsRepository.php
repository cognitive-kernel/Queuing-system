<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** Tenant-scoped booking notification outbox, owned by M07. */
final class BookingNotificationsRepository
{
    public function __construct(private readonly Database $database) {}

    /** @return array<int,array<string,mixed>> */
    public function forOrganization(int $organizationId): array
    {
        \requireManage($organizationId);
        return $this->database->query(
            'SELECT n.id,n.status,n.attempts,n.sent_at,n.next_attempt_at,b.reference_code FROM booking_sms_outbox n JOIN bookings b ON b.id=n.booking_id JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=? ORDER BY n.id DESC LIMIT 100',
            [$organizationId]
        )->fetchAll();
    }

    /**
     * Only failed, non-superseded outbox messages can be requeued.
     * A tenant bound UPDATE and affected-row count make competing retries safe.
     */
    public function retryFailed(int $organizationId, int $notificationId): bool
    {
        \requireManage($organizationId);
        if ($notificationId <= 0) \abort(422,'شناسه پیام نامعتبر است.');
        return $this->database->query(
            "UPDATE booking_sms_outbox n JOIN bookings b ON b.id=n.booking_id JOIN slots s ON s.id=b.slot_id SET n.status='pending',n.attempts=0,n.next_attempt_at=UTC_TIMESTAMP() WHERE n.id=? AND s.organization_id=? AND n.status='failed' AND superseded_at IS NULL",
            [$notificationId,$organizationId]
        )->rowCount() === 1;
    }
}
