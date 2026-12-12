<?php
declare(strict_types=1);
function managedBookings(int $org): array {
 return query("SELECT b.id,b.reference_code,s.slot_date,s.start_time,u.first_name,u.last_name FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN users u ON u.id=b.customer_id WHERE s.organization_id=? AND b.status='confirmed' AND s.slot_date>=? ORDER BY s.slot_date,s.start_time LIMIT 100",[$org,date('Y-m-d')])->fetchAll();
}
