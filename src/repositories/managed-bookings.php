<?php
declare(strict_types=1);
function managedBookings(int $org): array {
 return query("SELECT b.id,b.reference_code,s.slot_date,s.start_time,u.first_name,u.last_name,a.provider_name,a.provider_id FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN users u ON u.id=b.customer_id LEFT JOIN booking_provider_assignments a ON a.booking_id=b.id AND NOT EXISTS(SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=a.booking_id AND n.id>a.id) WHERE s.organization_id=? AND b.status='confirmed' AND s.slot_date>=? ORDER BY s.slot_date,s.start_time LIMIT 100",[$org,(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d')])->fetchAll();
}
