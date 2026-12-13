<?php
declare(strict_types=1);

function organizationNotifications(int $org): array
{
    requireManage($org);
    return query('SELECT n.id,n.event_type,n.superseded_at,n.status,n.attempts,n.sent_at,n.next_attempt_at,b.reference_code FROM booking_sms_outbox n JOIN bookings b ON b.id=n.booking_id JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=? ORDER BY n.id DESC LIMIT 100',[$org])->fetchAll();
}

function retryOrganizationNotification(int $org,int $id): bool
{
    requireManage($org);
    return query("UPDATE booking_sms_outbox n JOIN bookings b ON b.id=n.booking_id JOIN slots s ON s.id=b.slot_id SET n.status='pending',n.attempts=0,n.next_attempt_at=UTC_TIMESTAMP() WHERE n.id=? AND s.organization_id=? AND n.status='failed' AND superseded_at IS NULL",[$id,$org])->rowCount()===1;
}
