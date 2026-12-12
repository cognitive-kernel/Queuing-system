<?php
declare(strict_types=1);
function effectiveBreaks(int $org,string $date): array {
    return query('SELECT b.start_time,b.end_time FROM organization_breaks b JOIN organizations o ON o.id=? WHERE (b.organization_id=o.id OR b.organization_id=o.parent_id) AND (b.break_date=? OR b.weekday=?)',[$org,$date,weekday($date)])->fetchAll();
}
function managedBreaks(int $org): array {
    requireManage($org);
    return query('SELECT b.*,o.name AS owner_name FROM organization_breaks b JOIN organizations o ON o.id=b.organization_id JOIN organizations target ON target.id=? WHERE (b.organization_id=target.id OR b.organization_id=target.parent_id) AND (b.break_date IS NULL OR b.break_date>=?) ORDER BY b.organization_id,b.break_date,b.weekday,b.start_time',[$org,date('Y-m-d')])->fetchAll();
}
