<?php
declare(strict_types=1);
function reportData(int $org,string $from,string $to): array {
 [$scope,$args]=$org===0?['',[]]:[' AND s.organization_id=?',[$org]];
 if(!validDate($from)||!validDate($to)||$from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>366)abort(422,'بازه تاریخ نامعتبر است؛ حداکثر ۳۶۶ روز.');
 $where=' WHERE s.slot_date BETWEEN ? AND ?'.$scope;
 $params=array_merge([$from,$to],$args);
 $join=' FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id';
 $summary=query("SELECT COUNT(*) total, COALESCE(SUM(b.status='confirmed'),0) confirmed, COALESCE(SUM(b.status='cancelled'),0) cancelled, COUNT(DISTINCT b.customer_id) customers, COALESCE(SUM(CASE WHEN b.status='confirmed' THEN b.fee_irr ELSE 0 END),0) nominal".$join.$where,$params)->fetch();
 $groups=query("SELECT o.name,COUNT(*) total,COALESCE(SUM(b.status='confirmed'),0) confirmed,COALESCE(SUM(CASE WHEN b.status='confirmed' THEN b.fee_irr ELSE 0 END),0) nominal".$join.$where.' GROUP BY o.id,o.name ORDER BY total DESC',$params)->fetchAll();
 $daily=query("SELECT s.slot_date,COUNT(*) total,COALESCE(SUM(b.status='confirmed'),0) confirmed".$join.$where.' GROUP BY s.slot_date ORDER BY s.slot_date',$params)->fetchAll();
 return compact('summary','groups','daily','where','params','join');
}

function reportRows(array $r): PDOStatement {
 return query('SELECT o.name,s.slot_date,s.start_time,u.first_name,u.last_name,u.phone,b.reference_code,b.status,b.fee_irr'.$r['join'].' JOIN users u ON u.id=b.customer_id'.$r['where'].' ORDER BY s.slot_date,s.start_time,b.id',$r['params']);
}
