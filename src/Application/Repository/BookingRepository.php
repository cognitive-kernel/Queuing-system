<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;
use Queue\Domain\BookingRequest;

final class BookingRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    public function lockOrganization(int $id): bool
    {
        return (bool)$this->database->query('SELECT id FROM organizations WHERE id=? AND is_active=1 FOR UPDATE', [$id])->fetchColumn();
    }

    public function slot(BookingRequest $request, array $selected): int
    {
        $this->database->query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,price_irr) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)', [$request->organizationId,$request->date,$request->time,$selected['end'],$selected['capacity'],$selected['price_irr']]);
        return (int)$this->database->connection()->lastInsertId();
    }

    public function reserveCapacity(int $id): bool
    {
        return $this->database->query('UPDATE slots SET booked_count=booked_count+1 WHERE id=? AND booked_count<capacity', [$id])->rowCount() === 1;
    }

    public function exists(int $slot, int $customer): bool
    {
        return (bool)$this->database->query("SELECT 1 FROM bookings WHERE slot_id=? AND customer_id=? AND status='confirmed'", [$slot,$customer])->fetchColumn();
    }

    public function insert(int $slot, int $customer, int $fee, string $reference): void
    {
        $this->database->query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)', [$slot,$customer,$fee,$reference]);
    }
}
