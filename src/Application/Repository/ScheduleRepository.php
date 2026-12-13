<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class ScheduleRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    public function active(int $id): bool
    {
        return (bool)$this->database->query('SELECT 1 FROM organizations WHERE id=? AND is_active=1', [$id])->fetchColumn();
    }

    public function override(int $id, string $date): array|false
    {
        return $this->database->query('SELECT * FROM date_overrides WHERE organization_id=? AND work_date=?', [$id,$date])->fetch();
    }

    public function rules(int $id, int $weekday): array
    {
        return $this->database->query('SELECT * FROM weekly_hours WHERE organization_id=? AND weekday=? ORDER BY start_time', [$id,$weekday])->fetchAll();
    }

    public function slots(int $id, string $date): array
    {
        return $this->database->query('SELECT start_time,end_time,capacity,price_irr,booked_count FROM slots WHERE organization_id=? AND slot_date=?', [$id,$date])->fetchAll();
    }
}
