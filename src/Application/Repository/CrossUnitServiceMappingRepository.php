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

        $providersByService = [];
        $resourcesByService = [];
        $serviceIds = array_map(static fn(array $service): int => (int)$service['service_id'], $services);
        if ($serviceIds) {
            $serviceMarks = implode(',', array_fill(0, count($serviceIds), '?'));
            $providerRows = $this->database->query(
                "SELECT ps.service_id,p.id,p.full_name,p.job_title,
                        COALESCE(ps.fee_override_irr,s.fee_irr) AS fee_irr
                 FROM provider_services ps
                 JOIN service_providers p ON p.id=ps.provider_id
                 JOIN service_types s ON s.id=ps.service_id
                 WHERE ps.service_id IN ($serviceMarks)
                   AND ps.active=1 AND p.active=1 AND s.active=1
                   AND p.organization_id=s.organization_id
                 ORDER BY ps.service_id,COALESCE(ps.fee_override_irr,s.fee_irr),p.id",
                $serviceIds
            )->fetchAll();
            foreach ($providerRows as $provider) {
                $providersByService[(int)$provider['service_id']][] = $provider;
            }

            $resourceRows = $this->database->query(
                "SELECT rs.service_id,r.id,r.name,r.resource_type,r.capacity
                 FROM resource_services rs
                 JOIN bookable_resources r
                   ON r.id=rs.resource_id AND r.organization_id=rs.organization_id
                 JOIN service_types s
                   ON s.id=rs.service_id AND s.organization_id=rs.organization_id AND s.active=1
                 WHERE rs.service_id IN ($serviceMarks)
                   AND r.active=1
                 ORDER BY rs.service_id,r.name,r.id",
                $serviceIds
            )->fetchAll();
            foreach ($resourceRows as $resource) {
                $resourcesByService[(int)$resource['service_id']][] = $resource;
            }
        }

        $byOrganization = [];
        foreach ($services as $service) {
            $serviceId = (int)$service['service_id'];
            $service['providers'] = $providersByService[$serviceId] ?? [];
            $service['resources'] = $resourcesByService[$serviceId] ?? [];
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
