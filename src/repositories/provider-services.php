<?php
declare(strict_types=1);
function managedProviderServices(int $org): array {
    requireManage($org);
    return query('SELECT ps.*,p.full_name,s.name AS service_name,s.fee_irr,COALESCE(ps.fee_override_irr,s.fee_irr) AS effective_fee FROM provider_services ps JOIN service_providers p ON p.id=ps.provider_id JOIN service_types s ON s.id=ps.service_id WHERE p.organization_id=? AND s.organization_id=? ORDER BY p.full_name,s.name',[$org,$org])->fetchAll();
}
