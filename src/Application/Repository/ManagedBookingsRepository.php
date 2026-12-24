<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;
use DateTimeImmutable;
use DateTimeZone;

/** M06: bounded, tenant-scoped managed bookings and provider assignments. */
final class ManagedBookingsRepository {
 public function __construct(private readonly Database $database) {}
 public function forOrganization(int $org): array {
  \requireManage($org);
  return $this->database->query("SELECT b.id,b.reference_code,b.service_id,b.resource_id,b.fee_irr,s.slot_date,s.start_time,s.end_time,u.first_name,u.last_name,a.provider_name,a.provider_id,r.name AS resource_name FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN users u ON u.id=b.customer_id LEFT JOIN bookable_resources r ON r.id=b.resource_id LEFT JOIN booking_provider_assignments a ON a.booking_id=b.id AND NOT EXISTS(SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=a.booking_id AND n.id>a.id) WHERE s.organization_id=? AND b.status='confirmed' AND s.slot_date>=? ORDER BY s.slot_date,s.start_time LIMIT 100",[$org,(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d')])->fetchAll();
 }
}
