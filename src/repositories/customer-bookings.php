<?php
declare(strict_types=1);
function customerBookings(int $customerId): array {
    return query('SELECT b.*,s.slot_date,s.start_time,o.name,a.provider_name,a.location_label,q.public_number,q.status AS queue_status,
        EXISTS(SELECT 1 FROM provider_absences x WHERE x.provider_id=a.provider_id AND x.absence_date=s.slot_date
            AND x.start_time<s.end_time AND x.end_time>s.start_time) AS absent
        FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id
        LEFT JOIN booking_provider_assignments a ON a.booking_id=b.id
            AND NOT EXISTS(SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=b.id AND n.id>a.id)
        LEFT JOIN queue_tickets q ON q.booking_id=b.id AND q.organization_id=o.id WHERE b.customer_id=? ORDER BY s.slot_date DESC,s.start_time DESC LIMIT 100',[$customerId])->fetchAll();
}
