<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M04: organization-scoped service catalog for the management panel. */
final class ServiceTypesRepository {
 public function __construct(private readonly Database $database) {}
 public function managed(int $org): array {
  \requireManage($org);
  return $this->database->query(
   'SELECT s.id,s.name,s.service_code,s.duration_minutes,s.fee_irr,s.active,
           h.change_type AS last_change_type,h.previous_name AS last_previous_name,
           h.previous_service_code AS last_previous_code,h.new_service_code AS last_new_code,
           h.previous_duration_minutes AS last_previous_duration,h.new_duration_minutes AS last_new_duration,
           h.previous_fee_irr AS last_previous_fee,h.new_fee_irr AS last_new_fee,
           h.previous_active AS last_previous_active,h.new_active AS last_new_active,
           h.reason AS last_reason,h.changed_at AS last_changed_at,
           CONCAT(u.first_name,\' \',u.last_name) AS last_changed_by
    FROM service_types s
    LEFT JOIN service_type_change_history h
      ON h.id=(SELECT MAX(h2.id) FROM service_type_change_history h2
               WHERE h2.organization_id=? AND h2.service_id=s.id)
    LEFT JOIN users u ON u.id=h.changed_by
    WHERE s.organization_id=? ORDER BY s.name,s.id',
   [$org,$org]
  )->fetchAll();
 }
}
