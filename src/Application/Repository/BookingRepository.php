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
        $parent=$this->database->query('SELECT parent_id FROM organizations WHERE id=?',[$id])->fetchColumn();
        if($parent===false)return false;
        $today=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d');
        $sql='SELECT id FROM organizations WHERE id=? AND is_active=1 AND (valid_from IS NULL OR valid_from<=?) AND (valid_until IS NULL OR valid_until>=?) FOR UPDATE';
        if($parent!==null && !$this->database->query($sql,[$parent,$today,$today])->fetchColumn())return false;
        return (bool)$this->database->query($sql,[$id,$today,$today])->fetchColumn();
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
        return (bool)$this->database->query("SELECT 1 FROM booking_payment_intents WHERE slot_id=? AND customer_id=? AND purpose='booking' AND status IN ('held','requesting','awaiting','verifying','review')",[$slot,$customer])->fetchColumn();
    }

    public function insert(int $slot, int $customer, int $fee, string $reference, ?int $service = null, ?int $provider = null, ?int $resource = null): int
    {
        $this->database->query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,service_id,provider_id,resource_id) VALUES(?,?,?,?,?,?,?)', [$slot,$customer,$fee,$reference,$service,$provider,$resource]);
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

    public function move(int $id, int $slot, ?int $resourceId = null): void
    {
        $this->database->query('UPDATE bookings SET slot_id=?,resource_id=? WHERE id=?', [$slot,$resourceId,$id]);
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
        $this->database->query("UPDATE booking_sms_outbox SET superseded_at=UTC_TIMESTAMP() WHERE booking_id=? AND event_type IN ('reminder','legacy','absence') AND status IN ('pending','failed','sending') AND superseded_at IS NULL",[$id]);
    }

    /**
     * Invalidate unsent appointment information when the booking changes.
     * Sent messages are immutable history; pending/failed/in-flight messages
     * are marked superseded and skipped by workers that honor superseded_at.
     */
    public function supersedeAppointmentNotifications(int $id): void
    {
        $this->database->query(
            "UPDATE booking_sms_outbox SET superseded_at=UTC_TIMESTAMP()
             WHERE booking_id=? AND event_type IN ('created','move','reassigned','absence','reminder','legacy')
               AND status IN ('pending','failed','sending') AND superseded_at IS NULL",
            [$id]
        );
    }

    // Only the most recent provider assignment may determine an absence conflict.
    // Do not allow legacy unassigned bookings when the tenant has an active
    // service offering. The posted choice is always revalidated server-side.
    public function requiresServiceSelection(int $organization): bool
    {
        return (bool)$this->database->query(
            'SELECT 1 FROM provider_services ps JOIN service_types s ON s.id=ps.service_id
             JOIN service_providers p ON p.id=ps.provider_id
             WHERE s.organization_id=? AND p.organization_id=?
             AND s.active=1 AND p.active=1 AND ps.active=1 LIMIT 1',
            [$organization,$organization]
        )->fetchColumn();
    }

    // Service/provider selection must be checked while holding the organization row lock.
    // The chosen service and provider are a fixed pair; legacy bookings can omit both.
    public function selectedService(?int $service, ?int $provider, int $organization): ?array
    {
        if ($service===null && $provider===null) {
            if ($this->requiresServiceSelection($organization)) \abort(422,'انتخاب خدمت و ارائه‌دهنده الزامی است.');
            return null;
        }
        if ($service===null || $provider===null) \abort(422,'خدمت و ارائه‌دهنده باید با هم انتخاب شوند.');
        $row=$this->database->query(
            'SELECT s.id AS service_id,s.name AS service_name,s.duration_minutes,
                    p.id AS provider_id,p.full_name,p.job_title,p.location_label,
                    COALESCE(ps.fee_override_irr,s.fee_irr) AS fee_irr
             FROM service_types s JOIN provider_services ps ON ps.service_id=s.id AND ps.active=1
             JOIN service_providers p ON p.id=ps.provider_id AND p.active=1
             WHERE s.id=? AND p.id=? AND s.organization_id=? AND p.organization_id=? AND s.active=1',
            [$service,$provider,$organization,$organization]
        )->fetch();
        if (!$row) \abort(409,'خدمت یا ارائه‌دهنده در این واحد فعال نیست.');
        return $row;
    }

    // Store the initial assignment with immutable provider and unit labels.
    public function recordProviderAssignment(int $booking, array $choice, int $actor, int $org): void
    {
        $names=$this->database->query(
            'SELECT o.name AS unit_name,COALESCE(p.name,o.name) AS company_name
             FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.id=?',[$org]
        )->fetch();
        if (!$names) \abort(409,'واحد یافت نشد.');
        $this->database->query(
            'INSERT INTO booking_provider_assignments
             (booking_id,provider_id,provider_name,provider_title,location_label,unit_name,company_name,assigned_by)
             VALUES(?,?,?,?,?,?,?,?)',
            [$booking,(int)$choice['provider_id'],$choice['full_name'],$choice['job_title'],$choice['location_label'],
             $names['unit_name'],$names['company_name'],$actor]
        );
    }

    /** Record the resource chosen during booking or transfer in the append-only assignment ledger. */
    public function recordResourceAssignment(
        int $booking,
        int $organization,
        ?int $previousResource,
        ?int $newResource,
        int $actor,
        string $method = 'automatic',
        ?string $reason = null
    ): void {
        if ($newResource === null) return;
        if ($booking < 1 || $organization < 1 || $actor < 1
            || !in_array($method, ['automatic', 'manual'], true)) {
            \\abort(422, 'اطلاعات ثبت سابقه تخصیص منبع معتبر نیست.');
        }
        $reason = $reason === null ? null : trim($reason);
        if ($reason !== null && (mb_strlen($reason, 'UTF-8') < 5 || mb_strlen($reason, 'UTF-8') > 500)) {
            \\abort(422, 'علت تغییر منبع باید بین ۵ تا ۵۰۰ نویسه باشد.');
        }
        $this->database->query(
            'INSERT INTO booking_resource_assignment_history
             (organization_id,booking_id,previous_resource_id,new_resource_id,changed_by,selection_method,reason)
             VALUES(?,?,?,?,?,?,?)',
            [$organization, $booking, $previousResource, $newResource, $actor, $method, $reason]
        );
    }

    public function hasProviderAbsence(int $id): bool
    {
        return (bool)$this->database->query(
            "SELECT 1 FROM bookings b
             JOIN slots s ON s.id=b.slot_id
             JOIN booking_provider_assignments a ON a.booking_id=b.id
             JOIN service_providers p ON p.id=a.provider_id AND p.organization_id=s.organization_id
             JOIN provider_absences x ON x.provider_id=p.id AND x.absence_date=s.slot_date
              AND x.start_time<s.end_time AND x.end_time>s.start_time
             WHERE b.id=? AND NOT EXISTS (
               SELECT 1 FROM booking_provider_assignments newer
               WHERE newer.booking_id=a.booking_id AND newer.id>a.id
             ) LIMIT 1", [$id]
        )->fetchColumn();
    }

    public function scheduleReminder(int $id): void
    {
        $this->database->query('DELETE FROM booking_reminders WHERE booking_id=?',[$id]);
        $row=$this->database->query("SELECT s.slot_date,s.start_time,r.minutes_before FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organization_reminders r ON r.organization_id=s.organization_id WHERE b.id=? AND b.status='confirmed' AND r.minutes_before>0",[$id])->fetch();
        if (!$row || $this->hasProviderAbsence($id)) return;
        $start=new \DateTimeImmutable($row['slot_date'].' '.$row['start_time'],new \DateTimeZone('Asia/Tehran'));
        $due=$start->modify('-'.(int)$row['minutes_before'].' minutes')->setTimezone(new \DateTimeZone('UTC'));
        if ($due->getTimestamp()<=time()) return;
        $this->database->query('INSERT INTO booking_reminders(booking_id,due_at) VALUES(?,?)',[$id,$due->format('Y-m-d H:i:s')]);
    }
}
