<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** Read-only options and saved overrides for manager-controlled cross-unit matching. */
final class CrossUnitServiceMappingRepository
{
    public function __construct(private readonly Database $database) {}

    public function destinationOptions(array $managedOrganizations, int $sourceOrganization): array
    {
        $ids = [];
        foreach ($managedOrganizations as $organization) {
            $id = (int)($organization['id'] ?? 0);
            if ($id > 0 && $id !== $sourceOrganization) $ids[$id] = $id;
        }
        if (!$ids) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $organizations = $this->database->query(
            "SELECT id,name FROM organizations
             WHERE id IN ($placeholders) AND is_active=1 ORDER BY name,id",
            array_values($ids)
        )->fetchAll();

        $services = $this->database->query(
            "SELECT s.id AS service_id,s.organization_id,s.name AS service_name,s.service_code,
                    s.duration_minutes,s.fee_irr
             FROM service_types s
             WHERE s.organization_id IN ($placeholders) AND s.active=1
             ORDER BY s.organization_id,s.name,s.id",
            array_values($ids)
        )->fetchAll();

        $byOrganization = [];
        foreach ($services as $service) {
            $byOrganization[(int)$service['organization_id']][] = $service;
        }
        $result = [];
        foreach ($organizations as $organization) {
            $id = (int)$organization['id'];
            $result[] = [
                'organization_id' => $id,
                'organization_name' => $organization['name'],
                'services' => $byOrganization[$id] ?? [],
            ];
        }
        return $result;
    }

    public function mappingsForSource(int $sourceOrganization): array
    {
        return $this->database->query(
            'SELECT source_service_id,destination_organization_id,destination_service_id
             FROM organization_service_mappings
             WHERE source_organization_id=?
             ORDER BY source_service_id,destination_organization_id',
            [$sourceOrganization]
        )->fetchAll();
    }
}
