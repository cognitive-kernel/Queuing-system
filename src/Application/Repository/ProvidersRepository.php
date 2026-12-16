<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class ProvidersRepository
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function managedProviders(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT id,full_name,job_title,location_label,active FROM service_providers WHERE organization_id=? ORDER BY full_name,id',[$org])->fetchAll();
    }
    public function managedProviderSchedules(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT h.*,p.full_name FROM provider_weekly_hours h JOIN service_providers p ON p.id=h.provider_id WHERE p.organization_id=? ORDER BY p.id,h.weekday,h.start_time',[$org])->fetchAll();
    }
    public function managedProviderAbsences(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT a.*,p.full_name FROM provider_absences a JOIN service_providers p ON p.id=a.provider_id WHERE p.organization_id=? AND a.absence_date>=? ORDER BY a.absence_date,a.start_time',[$org,(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d')])->fetchAll();
    }

    public function providerAbsenceConflicts(int $org): array {
        \requireManage($org);
        return $this->database->query("SELECT b.id,b.reference_code AS reference,s.slot_date,s.start_time,s.end_time,p.full_name FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN booking_provider_assignments a ON a.booking_id=b.id JOIN service_providers p ON p.id=a.provider_id WHERE s.organization_id=? AND p.organization_id=? AND b.status='confirmed' AND NOT EXISTS(SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=b.id AND n.id>a.id) AND EXISTS(SELECT 1 FROM provider_absences x WHERE x.provider_id=p.id AND x.absence_date=s.slot_date AND x.start_time<s.end_time AND x.end_time>s.start_time) ORDER BY s.slot_date,s.start_time,b.id",[$org,$org])->fetchAll();
    }

    public function providerAbsenceCases(int $org): array {
        \requireManage($org);
        return $this->database->query("SELECT c.*,b.reference_code AS reference,b.status AS booking_status,p.full_name,s.slot_date AS current_slot_date, CASE WHEN b.status='cancelled' THEN 'cancelled' WHEN EXISTS(SELECT 1 FROM booking_provider_assignments a WHERE a.booking_id=b.id AND a.provider_id=c.provider_id AND NOT EXISTS(SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=b.id AND n.id>a.id)) AND EXISTS(SELECT 1 FROM provider_absences x WHERE x.provider_id=c.provider_id AND x.absence_date=s.slot_date AND x.start_time<s.end_time AND x.end_time>s.start_time) THEN 'conflict' ELSE 'review' END AS current_state FROM provider_absence_cases c JOIN bookings b ON b.id=c.booking_id JOIN slots s ON s.id=b.slot_id JOIN service_providers p ON p.id=c.provider_id WHERE c.organization_id=? AND s.organization_id=? AND p.organization_id=c.organization_id ORDER BY c.id DESC",[$org,$org])->fetchAll();
    }

    public function managedProviderDateOpenings(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT d.*,p.full_name FROM provider_date_openings d JOIN service_providers p ON p.id=d.provider_id WHERE d.organization_id=? AND p.organization_id=? AND d.opening_date>=? ORDER BY d.opening_date,d.start_time,d.id',
            [$org,$org,(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d')])->fetchAll();
    }
}
