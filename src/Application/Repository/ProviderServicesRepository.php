<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class ProviderServicesRepository
{
    public function __construct(private readonly Database $database) {}


    public function managedProviderServices(int $org): array {
        \requireManage($org);
        return $this->database->query(
            'SELECT ps.*,p.full_name,s.name AS service_name,s.fee_irr,
                    COALESCE(ps.fee_override_irr,s.fee_irr) AS effective_fee,
                    h.change_type AS last_change_type,h.previous_fee_override_irr AS last_previous_fee,
                    h.new_fee_override_irr AS last_new_fee,h.previous_active AS last_previous_active,
                    h.new_active AS last_new_active,h.reason AS last_reason,h.changed_at AS last_changed_at,
                    CONCAT(changed_by.first_name,\' \',changed_by.last_name) AS last_changed_by
             FROM provider_services ps
             JOIN service_providers p ON p.id=ps.provider_id
             JOIN service_types s ON s.id=ps.service_id
             LEFT JOIN provider_service_assignment_history h
               ON h.id=(SELECT MAX(h2.id) FROM provider_service_assignment_history h2
                        WHERE h2.organization_id=? AND h2.provider_id=ps.provider_id
                          AND h2.service_id=ps.service_id)
             LEFT JOIN users changed_by ON changed_by.id=h.changed_by
             WHERE p.organization_id=? AND s.organization_id=?
             ORDER BY p.full_name,s.name',
            [$org,$org,$org]
        )->fetchAll();
    }
}
