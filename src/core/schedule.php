<?php
declare(strict_types=1);
function validDate(string $date): bool {
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    return $d !== false && $d->format('Y-m-d')===$date;
}
function validTime(string $time): bool {
    return (bool)preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time);
}
function toSeconds(string $time): int {
    [$h,$m]=array_map('intval',explode(':',substr($time,0,5)));
    return $h*3600+$m*60;
}
function timeOf(int $seconds): string {
    return sprintf('%02d:%02d',intdiv($seconds,3600),intdiv($seconds%3600,60));
}
function weekday(string $isoDate): int {
    return (((int)(new DateTimeImmutable($isoDate))->format('w'))+1)%7;
}
function availableSlots(int $orgId, string $date): array {
    if (!validDate($date) || $date < date('Y-m-d') || $date > date('Y-m-d',strtotime('+90 days'))) return [];
    $org=findOrg($orgId);
    if (!(int)$org['is_active'] || ($org['parent_id'] && !query('SELECT 1 FROM organizations WHERE id=? AND is_active=1',[$org['parent_id']])->fetchColumn())) return [];
    $ov=query('SELECT * FROM date_overrides WHERE organization_id=? AND work_date=?',[$orgId,$date])->fetch();
    if ($ov && (int)$ov['is_closed']) return [];
    if ($ov) {
        if (!$ov['start_time'] || !$ov['end_time'] || !$ov['slot_minutes'] || !$ov['capacity']) return [];
        $rules=[['start_time'=>$ov['start_time'],'end_time'=>$ov['end_time'],'slot_minutes'=>$ov['slot_minutes'],'capacity'=>$ov['capacity'],'price_irr'=>$ov['price_irr'] ?? 0]];
    } else {
        $rules=query('SELECT * FROM weekly_hours WHERE organization_id=? AND weekday=? ORDER BY start_time',[$orgId,weekday($date)])->fetchAll();
    }
    $existing=query('SELECT start_time,end_time,capacity,price_irr,booked_count FROM slots WHERE organization_id=? AND slot_date=?',[$orgId,$date])->fetchAll();
    $used=[];
    foreach($existing as $s) $used[substr($s['start_time'],0,5)]=$s;
    $output=[];
    $now = new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran'));
    foreach($rules as $r) {
        $start=toSeconds($r['start_time']); $end=toSeconds($r['end_time']); $minutes=(int)$r['slot_minutes'];
        if ($minutes<5 || $minutes>240 || $start >= $end) continue;
        for($t=$start;$t+$minutes*60<=$end;$t+=$minutes*60) {
            $stamp=new DateTimeImmutable($date.' '.timeOf($t),new DateTimeZone('Asia/Tehran'));
            if ($stamp <= $now) continue;
            $time=timeOf($t); $old=$used[$time]??null; $taken=(int)($old['booked_count']??0); $capacity=(int)($old['capacity']??$r['capacity']);
            $finish=timeOf($t+$minutes*60);
            foreach($used as $otherTime=>$other) { if($otherTime!==$time && (int)$other['booked_count']>0 && $otherTime<$finish && substr($other['end_time'],0,5)>$time) continue 2; }
            if($old && substr($old['end_time'],0,5)!==$finish) continue;
            $output[]=['start'=>$time,'end'=>timeOf($t+$minutes*60),'capacity'=>$capacity,'remaining'=>max(0,$capacity-$taken),'price_irr'=>(int)($old['price_irr']??$r['price_irr'])];
            if(count($output)>=150) return $output;
        }
    }
    return $output;
}
