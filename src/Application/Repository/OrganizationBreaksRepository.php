<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M03: inherited organization breaks with scoped management reads. */
final class OrganizationBreaksRepository
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function effective(int $org,string $date): array
    {
        return $this->database->query('SELECT b.start_time,b.end_time FROM organization_breaks b JOIN organizations o ON o.id=? WHERE (b.organization_id=o.id OR b.organization_id=o.parent_id) AND (b.break_date=? OR b.weekday=?)',[$org,$date,\weekday($date)])->fetchAll();
    }

    public function managed(int $org): array
    {
        \requireManage($org);
        return $this->database->query('SELECT b.*,o.name AS owner_name FROM organization_breaks b JOIN organizations o ON o.id=b.organization_id JOIN organizations target ON target.id=? WHERE (b.organization_id=target.id OR b.organization_id=target.parent_id) AND (b.break_date IS NULL OR b.break_date>=?) ORDER BY b.organization_id,b.break_date,b.weekday,b.start_time',[$org,date('Y-m-d')])->fetchAll();
    }

    public function conflicts(int $org): array
    {
        \requireManage($org);
        return $this->database->query("SELECT s.slot_date,s.start_time,s.end_time,o.name,COUNT(DISTINCT b.id) AS booking_count FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id WHERE b.status='confirmed' AND (o.id=? OR o.parent_id=?) AND TIMESTAMP(s.slot_date,s.end_time)>? AND EXISTS (SELECT 1 FROM organization_breaks x WHERE (x.organization_id=o.id OR x.organization_id=o.parent_id) AND (x.break_date=s.slot_date OR x.weekday=MOD(DAYOFWEEK(s.slot_date),7)) AND x.start_time<s.end_time AND x.end_time>s.start_time) GROUP BY s.id,s.slot_date,s.start_time,s.end_time,o.name ORDER BY s.slot_date,s.start_time LIMIT 100",[$org,$org,date('Y-m-d H:i:s')])->fetchAll();
    }
}
