<?php
declare(strict_types=1);

function managedSpecialties(int $org): array {
    requireManage($org);
    return query('SELECT id,name,active FROM provider_specialties WHERE organization_id=? ORDER BY name,id',[$org])->fetchAll();
}
function managedProviderSpecialties(int $org): array {
    requireManage($org);
    return query('SELECT a.provider_id,a.specialty_id,s.name FROM provider_specialty_assignments a JOIN provider_specialties s ON s.id=a.specialty_id AND s.organization_id=a.organization_id JOIN service_providers p ON p.id=a.provider_id AND p.organization_id=a.organization_id WHERE a.organization_id=? ORDER BY a.provider_id,s.name',[$org])->fetchAll();
}
