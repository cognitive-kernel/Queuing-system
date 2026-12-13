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

    public function parentForLock(int $id): ?int
    {
        $parent=$this->database->query('SELECT parent_id FROM organizations WHERE id=?',[$id])->fetchColumn();
        return $parent === null || $parent === false ? null : (int)$parent;
    }

    // Read the hierarchy before BEGIN so the first consistent read follows both locks.
    public function lockOrganization(int $id, ?int $parent): bool
    {
        $today=date('Y-m-d');
        $sql='SELECT id FROM organizations WHERE id=? AND is_active=1 AND (valid_from IS NULL OR valid_from<=?) AND (valid_until IS NULL OR valid_until>=?) FOR UPDATE';
        if($parent!==null && !$this->database->query($sql,[$parent,$today,$today])->fetchColumn())return false;
        if (!$this->database->query($sql,[$id,$today,$today])->fetchColumn()) return false;
        return $this->parentForLock($id) === $parent;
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

    public function hasActivePayment(int $slot,int $customer): bool
    {
        return (bool)$this->database->query("SELECT 1 FROM booking_payment_intents WHERE slot_id=? AND customer_id=? AND status IN ('held','requesting','awaiting','verifying','review')",[$slot,$customer])->fetchColumn();
    }

    public function insert(int $slot, int $customer, int $fee, string $reference): int
    {
        $this->database->query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)', [$slot,$customer,$fee,$reference]);
        return (int)$this->database->connection()->lastInsertId();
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
        $row = $this->database->query('SELECT u.phone,b.reference_code,o.name,o.id AS organization_id,s.slot_date,s.start_time FROM bookings b JOIN users u ON u.id=b.customer_id JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id WHERE b.id=?', [$id])->fetch();
        if (!$row || !$row['phone']) return;
        $template = $this->database->query('SELECT template FROM organization_sms_templates WHERE organization_id=? AND event_type=?',[$row['organization_id'],$action])->fetchColumn();
        $message = \Queue\Domain\NotificationTemplate::render($action,$template===false?null:$template,[
            '{organization}'=>$row['name'],
            '{reference}'=>$row['reference_code'],
            '{date}'=>\Queue\Domain\PersianDate::format($row['slot_date']),
            '{time}'=>substr($row['start_time'],0,5),
        ]);
        $this->database->query('INSERT INTO booking_sms_outbox(booking_id,mobile,message,event_type,next_attempt_at) VALUES(?,?,?,?,UTC_TIMESTAMP())', [$id,$row['phone'],$message,$action]);
    }
    public function supersedeReminders(int $id): void
    {
        $this->database->query("UPDATE booking_sms_outbox SET superseded_at=UTC_TIMESTAMP() WHERE booking_id=? AND event_type IN ('reminder','legacy','absence','restored','reassigned') AND status IN ('pending','failed','sending') AND superseded_at IS NULL",[$id]);
    }

    public function scheduleReminder(int $id): void
    {
        $this->database->query('DELETE FROM booking_reminders WHERE booking_id=?',[$id]);
        $row=$this->database->query("SELECT s.slot_date,s.start_time,r.minutes_before FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organization_reminders r ON r.organization_id=s.organization_id WHERE b.id=? AND b.status='confirmed' AND r.minutes_before>0",[$id])->fetch();
        if (!$row) return;
        $start=new \DateTimeImmutable($row['slot_date'].' '.$row['start_time'],new \DateTimeZone('Asia/Tehran'));
        $due=$start->modify('-'.(int)$row['minutes_before'].' minutes')->setTimezone(new \DateTimeZone('UTC'));
        if ($due->getTimestamp()<=time()) return;
        $this->database->query('INSERT INTO booking_reminders(booking_id,due_at) VALUES(?,?)',[$id,$due->format('Y-m-d H:i:s')]);
    }
}
