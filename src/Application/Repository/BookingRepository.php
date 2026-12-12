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
    public function organizationForCustomer(int $id, int $customer): int
    {
        return (int)$this->database->query('SELECT s.organization_id FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND b.customer_id=?', [$id,$customer])->fetchColumn();
    }

    public function lockForChange(int $id, int $org, ?int $customer = null): array|false
    {
        $sql = 'SELECT b.*,s.slot_date,s.start_time FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND s.organization_id=?';
        $args = [$id,$org];
        if ($customer !== null) {
            $sql .= ' AND b.customer_id=?';
            $args[] = $customer;
        }
        return $this->database->query($sql.' FOR UPDATE', $args)->fetch();
    }

    public function lockForMutation(int $org): bool
    {
        return (bool)$this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE', [$org])->fetchColumn();
    }

    public function cancel(int $id): void
    {
        $this->database->query("UPDATE bookings SET status='cancelled',cancelled_at=UTC_TIMESTAMP() WHERE id=?", [$id]);
    }

    public function move(int $id, int $slot): void
    {
        $this->database->query('UPDATE bookings SET slot_id=? WHERE id=?', [$slot,$id]);
    }

    public function releaseCapacity(int $slot): bool
    {
        return $this->database->query('UPDATE slots SET booked_count=booked_count-1 WHERE id=? AND booked_count>0', [$slot])->rowCount() === 1;
    }
    public function enqueueNotification(int $id, string $action, string $date, string $time): void
    {
        $row = $this->database->query('SELECT u.phone,b.reference_code,o.name FROM bookings b JOIN users u ON u.id=b.customer_id JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id WHERE b.id=?', [$id])->fetch();
        if (!$row || !$row['phone']) return;
        $message = $row['name'].' - نوبت '.$row['reference_code'];
        $message .= $action === 'cancel' ? ' لغو شد.' : ' به تاریخ '.\Queue\Domain\PersianDate::format($date).' ساعت '.$time.' منتقل شد.';
        $this->database->query('INSERT INTO booking_sms_outbox(booking_id,mobile,message) VALUES(?,?,?)', [$id,$row['phone'],$message]);
    }
}
