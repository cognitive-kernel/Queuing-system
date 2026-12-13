<?php
declare(strict_types=1);
function managedServiceTypes(int $org): array {
    requireManage($org);
    return query('SELECT id,name,duration_minutes,fee_irr,active FROM service_types WHERE organization_id=? ORDER BY name,id',[$org])->fetchAll();
}
