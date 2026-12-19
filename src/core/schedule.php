<?php
declare(strict_types=1);
function validDate(string $date): bool {
    return \Queue\Validation\Appointment::date($date);
}
function validTime(string $time): bool {
    return \Queue\Validation\Appointment::time($time);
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
function availableSlots(int $orgId, string $date, ?\Queue\Infrastructure\Database $database = null): array {
    if (!validDate($date)) return [];
    $database ??= new \Queue\Infrastructure\Database(db());
    $now = new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran'));
    $policy=(new \Queue\Repository\SchedulingPolicyRepository($database))->forOrganization($orgId);
    [$earliest,$latest]=\Queue\Repository\SchedulingPolicyRepository::bounds($policy,$now);
    if($date<$earliest->format('Y-m-d') || $date>$latest->format('Y-m-d')) return [];
    $gap=(int)$policy['gap_minutes']*60;
    $repository = new \Queue\Repository\ScheduleRepository($database);
    $org=findOrg($orgId,$database);
    if (!(int)$org['is_active'] || ($org['parent_id'] && !$repository->active((int)$org['parent_id']))) return [];
    $ov=$repository->override($orgId,$date);
    if ($ov && (int)$ov['is_closed']) return [];
    if ($ov) {
        if (!$ov['start_time'] || !$ov['end_time'] || !$ov['slot_minutes'] || !$ov['capacity']) return [];
        $rules=[['start_time'=>$ov['start_time'],'end_time'=>$ov['end_time'],'slot_minutes'=>$ov['slot_minutes'],'capacity'=>$ov['capacity'],'price_irr'=>$ov['price_irr'] ?? 0]];
    } else {
        $rules=$repository->rules($orgId,weekday($date));
    }
    $breaks=\Queue\Repository\OrganizationBreaksRepository::fromCurrentConnection()->effective($orgId,$date);
    $tariffs=\Queue\Repository\TariffsRepository::fromCurrentConnection()->applicable($orgId,$date);
    $existing=$repository->slots($orgId,$date);
    $used=[];
    foreach($existing as $s) $used[substr($s['start_time'],0,5)]=$s;
    $output=[];
    $now = new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran'));
    foreach($rules as $r) {
        $start=toSeconds($r['start_time']); $end=toSeconds($r['end_time']); $minutes=(int)$r['slot_minutes'];
        if ($minutes<5 || $minutes>240 || $start >= $end) continue;
        for($t=$start;$t+$minutes*60<=$end;$t+=$minutes*60+$gap) {
            $stamp=new DateTimeImmutable($date.' '.timeOf($t),new DateTimeZone('Asia/Tehran'));
            if ($stamp <= $now || $stamp<$earliest || $stamp>$latest) continue;
            $time=timeOf($t); $old=$used[$time]??null; $taken=(int)($old['booked_count']??0); $capacity=(int)($old['capacity']??$r['capacity']);
            $finish=timeOf($t+$minutes*60);
            foreach($breaks as $break) { if(toSeconds($break['start_time'])<$t+$minutes*60 && toSeconds($break['end_time'])>$t) continue 2; }
            foreach($used as $otherTime=>$other) { if($otherTime!==$time && (int)$other['booked_count']>0 && $otherTime<$finish && substr($other['end_time'],0,5)>$time) continue 2; }
            if($old && substr($old['end_time'],0,5)!==$finish) continue;
            // Preserve full slots for display; booking services reject zero remaining capacity.
            $output[]=['start'=>$time,'end'=>timeOf($t+$minutes*60),'capacity'=>$capacity,'remaining'=>max(0,$capacity-$taken),'price_irr'=>\Queue\Domain\TariffResolver::resolve($tariffs,$date,weekday($date),$time,$finish,(int)$r['price_irr'])];
            if(count($output)>=150) return $output;
        }
    }
    return $output;
}
