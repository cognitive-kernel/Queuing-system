<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M04: organization-scoped service catalog for the management panel. */
final class ServiceTypesRepository {
 public function __construct(private readonly Database $database) {}
 public static function fromCurrentConnection(): self {return new self(new Database(\db()));}
 public function managed(int $org): array {
  \requireManage($org);
  return $this->database->query('SELECT id,name,duration_minutes,fee_irr,active FROM service_types WHERE organization_id=? ORDER BY name,id',[$org])->fetchAll();
 }
}
