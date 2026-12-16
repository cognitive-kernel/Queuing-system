<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M14: tenant-authorized reporting; streams preserve complete result sets. */
final class AppointmentReportsRepository
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        $database=new Database(\db());
        return new self($database);
    }

/** Validate reporting tenant scope before any report query. */
public function scope(int $org): array
{
    if ($org === 0) {
        \superadmin();
        return ['', []];
    }
    \requireManage($org);
    \findOrg($org);
    return [' AND (s.organization_id=? OR o.parent_id=?)', [$org, $org]];
}

public function data(int $org,string $from,string $to): array {
 [$scope,$args]=$this->scope($org);
 $period = new \Queue\Domain\ReportPeriod($from, $to);
 $where=' WHERE s.slot_date BETWEEN ? AND ?'.$scope;
 $params=array_merge([$period->from,$period->to],$args);
 $join=' FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id';
 $summary=$this->database->query("SELECT COUNT(*) total, COALESCE(SUM(b.status='confirmed'),0) confirmed, COALESCE(SUM(b.status='cancelled'),0) cancelled, COUNT(DISTINCT b.customer_id) customers, COALESCE(SUM(CASE WHEN b.status='confirmed' THEN b.fee_irr ELSE 0 END),0) nominal".$join.$where,$params)->fetch();
 $groups=$this->database->query("SELECT o.name,COUNT(*) total,COALESCE(SUM(b.status='confirmed'),0) confirmed,COALESCE(SUM(CASE WHEN b.status='confirmed' THEN b.fee_irr ELSE 0 END),0) nominal".$join.$where.' GROUP BY o.id,o.name ORDER BY total DESC',$params)->fetchAll();
 $daily=$this->database->query("SELECT s.slot_date,COUNT(*) total,COALESCE(SUM(b.status='confirmed'),0) confirmed".$join.$where.' GROUP BY s.slot_date ORDER BY s.slot_date',$params)->fetchAll();
 return compact('summary','groups','daily','where','params','join');
}

public function rows(array $r): \PDOStatement {
 return $this->database->query('SELECT o.name,s.slot_date,s.start_time,u.first_name,u.last_name,u.phone,b.reference_code,b.status,b.fee_irr'.$r['join'].' JOIN users u ON u.id=b.customer_id'.$r['where'].' ORDER BY s.slot_date,s.start_time,b.id',$r['params']);
}

}
