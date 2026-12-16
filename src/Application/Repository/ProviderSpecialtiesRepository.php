<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M04: specialty vocabulary and provider association reads. */
final class ProviderSpecialtiesRepository {
 public function __construct(private readonly Database $database) {}
 public static function fromCurrentConnection(): self {return new self(new Database(\db()));}
 public function managed(int $org): array {
  \requireManage($org);
  return $this->database->query('SELECT id,name,active FROM provider_specialties WHERE organization_id=? ORDER BY name,id',[$org])->fetchAll();
 }
 public function assignments(int $org): array {
  \requireManage($org);
  return $this->database->query('SELECT a.provider_id,a.specialty_id,s.name FROM provider_specialty_assignments a JOIN provider_specialties s ON s.id=a.specialty_id AND s.organization_id=a.organization_id JOIN service_providers p ON p.id=a.provider_id AND p.organization_id=a.organization_id WHERE a.organization_id=? ORDER BY a.provider_id,s.name',[$org])->fetchAll();
 }
}
