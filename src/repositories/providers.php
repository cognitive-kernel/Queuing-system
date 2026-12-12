<?php
declare(strict_types=1);
function managedProviders(int $org): array {
    requireManage($org);
    return query('SELECT id,full_name,job_title,location_label,active FROM service_providers WHERE organization_id=? ORDER BY full_name,id',[$org])->fetchAll();
}
function managedProviderSchedules(int $org): array {
    requireManage($org);
    return query('SELECT h.*,p.full_name FROM provider_weekly_hours h JOIN service_providers p ON p.id=h.provider_id WHERE p.organization_id=? ORDER BY p.id,h.weekday,h.start_time',[$org])->fetchAll();
}
function managedProviderAbsences(int $org): array {
    requireManage($org);
    return query('SELECT a.*,p.full_name FROM provider_absences a JOIN service_providers p ON p.id=a.provider_id WHERE p.organization_id=? AND a.absence_date>=? ORDER BY a.absence_date,a.start_time',[$org,(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d')])->fetchAll();
}
