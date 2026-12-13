<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\BookingRepository;

final class AbsenceNotificationService
{
    public function __construct(private readonly Database $db) {}

    // Called inside the unit transaction, after insertion or before deletion.
    public function affected(int $org, int $absence): array
    {
        return $this->db->query(
            "SELECT b.id, s.slot_date, s.start_time
             FROM provider_absences x
             JOIN service_providers p ON p.id=x.provider_id
             JOIN booking_provider_assignments a ON a.provider_id=p.id
             JOIN bookings b ON b.id=a.booking_id
             JOIN slots s ON s.id=b.slot_id AND s.organization_id=p.organization_id
             WHERE p.organization_id=? AND x.id=? AND b.status='confirmed'
               AND s.slot_date=x.absence_date AND x.start_time<s.end_time AND x.end_time>s.start_time
               AND NOT EXISTS (SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=b.id AND n.id>a.id)
               AND NOT EXISTS (SELECT 1 FROM provider_absences y WHERE y.provider_id=p.id AND y.id<>x.id
                   AND y.absence_date=s.slot_date AND y.start_time<s.end_time AND y.end_time>s.start_time)
               AND NOT EXISTS (SELECT 1 FROM booking_receptions r WHERE r.booking_id=b.id)
               AND TIMESTAMP(s.slot_date,s.end_time)>? FOR UPDATE",
            [$org, $absence, date('Y-m-d H:i:s')]
        )->fetchAll();
    }

    public function notify(array $rows, bool $absent): void
    {
        $repository = new BookingRepository($this->db);
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $repository->supersedeReminders($id);
            if ($absent) {
                $this->db->query('DELETE FROM booking_reminders WHERE booking_id=?', [$id]);
            } else {
                $repository->scheduleReminder($id);
            }
            $repository->enqueueNotification($id, $absent ? 'absence' : 'restored', $row['slot_date'], $row['start_time']);
        }
    }
}
