<?php
declare(strict_types=1);

function managedBookableResources(int $org): array {
    requireManage($org);
    return query('SELECT id,name,resource_type,capacity,active FROM bookable_resources WHERE organization_id=? ORDER BY name,id',[$org])->fetchAll();
}
function managedResourceServices(int $org): array {
    requireManage($org);
    return query('SELECT rs.resource_id,rs.service_id,r.name AS resource_name,s.name AS service_name FROM resource_services rs JOIN bookable_resources r ON r.id=rs.resource_id AND r.organization_id=rs.organization_id JOIN service_types s ON s.id=rs.service_id AND s.organization_id=rs.organization_id WHERE rs.organization_id=? ORDER BY r.name,s.name',[$org])->fetchAll();
}
