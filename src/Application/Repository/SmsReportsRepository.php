<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Domain\ReportPeriod;
use Queue\Infrastructure\Database;

/** M14: bounded, tenant-scoped delivery statistics for a reporting period. */
final class SmsReportsRepository
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function forPeriod(int $org,string $from,string $to): array
    {
        [$scope,$args]=\Queue\Repository\AppointmentReportsRepository::fromCurrentConnection()->scope($org);
        $period=new ReportPeriod($from,$to);
        $join=' FROM booking_sms_outbox n JOIN bookings b ON b.id=n.booking_id JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id WHERE s.slot_date BETWEEN ? AND ?'.$scope;
        $params=array_merge([$period->from,$period->to],$args);
        $columns="COUNT(*) total,COALESCE(SUM(n.status='pending'),0) pending,COALESCE(SUM(n.status='sending'),0) sending,COALESCE(SUM(n.status='sent'),0) sent,COALESCE(SUM(n.status='failed'),0) failed,COALESCE(SUM(n.attempts),0) attempts";
        return [
            'summary'=>$this->database->query('SELECT '.$columns.$join,$params)->fetch(),
            'groups'=>$this->database->query('SELECT o.name,'.$columns.$join.' GROUP BY o.id,o.name ORDER BY o.name',$params)->fetchAll(),
        ];
    }
}
