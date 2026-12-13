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

function providerAbsenceConflicts(int $org): array {
    requireManage($org);
    return query("SELECT b.id,b.reference,s.slot_date,s.start_time,s.end_time,p.full_name FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN booking_provider_assignments a ON a.booking_id=b.id JOIN service_providers p ON p.id=a.provider_id WHERE s.organization_id=? AND p.organization_id=? AND b.status='confirmed' AND NOT EXISTS(SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=b.id AND n.id>a.id) AND EXISTS(SELECT 1 FROM provider_absences x WHERE x.provider_id=p.id AND x.absence_date=s.slot_date AND x.start_time<s.end_time AND x.end_time>s.start_time) ORDER BY s.slot_date,s.start_time,b.id",[$org,$org])->fetchAll();
}
