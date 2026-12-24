<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** Shared physical-resource capacity. Caller locks the unit row for mutation. */
final class ResourceAvailabilityRepository
{
    public function __construct(private readonly Database $db) {}

    /** Return only qualified resources with capacity for this exact booking interval. */
    public function choices(int $org,int $service,int $booking,string $date,string $start,string $end): array
    {
        $rows=$this->db->query(
            'SELECT r.id,r.name,r.resource_type,r.capacity
             FROM bookable_resources r
             JOIN resource_services rs ON rs.organization_id=r.organization_id AND rs.resource_id=r.id
             JOIN service_types s ON s.id=rs.service_id AND s.organization_id=rs.organization_id
             WHERE r.organization_id=? AND rs.service_id=? AND r.active=1 AND s.active=1
             ORDER BY r.name,r.id',
            [$org,$service]
        )->fetchAll();
        return array_values(array_filter($rows,fn(array $row):bool=>
            $this->available((int)$row['id'],$booking,$date,$start,$end)
        ));
    }

    /** A service without resource links is intentionally resource-free. */
    public function requiresResource(int $org,int $service): bool
    {
        return (bool)$this->db->query(
            'SELECT 1 FROM resource_services WHERE organization_id=? AND service_id=? LIMIT 1',[$org,$service]
        )->fetchColumn();
    }

    /** Throws if this resource does not belong to the unit or cannot serve the service. */
    public function qualified(int $org,int $service,?int $resource): ?array
    {
        $requires=$this->requiresResource($org,$service);
        if($resource===null){
            if($requires) \abort(422,'انتخاب منبع خدمت الزامی است.');
            return null;
        }
        if(!$requires) \abort(422,'این خدمت به منبع اختصاصی نیاز ندارد.');
        $row=$this->db->query(
            'SELECT r.id,r.name,r.capacity,r.active
             FROM bookable_resources r JOIN resource_services rs
               ON rs.organization_id=r.organization_id AND rs.resource_id=r.id
             JOIN service_types s ON s.id=rs.service_id AND s.organization_id=rs.organization_id
             WHERE r.id=? AND r.organization_id=? AND rs.service_id=? AND s.active=1',
            [$resource,$org,$service]
        )->fetch();
        if(!$row || !(int)$row['active']) \abort(409,'منبع انتخاب‌شده فعال یا متعلق به این خدمت نیست.');
        return $row;
    }

    public function available(int $resource,int $booking,string $date,string $start,string $end,?int $excludeIntent=null): bool
    {
        if($start >= $end) return false;
        $row=$this->db->query('SELECT capacity FROM bookable_resources WHERE id=? AND active=1',[$resource])->fetch();
        if(!$row) return false;
        $capacity=(int)$row['capacity'];
        if($capacity<1) return false;
        // Explicit resource schedule takes precedence over inherited unit
        // working hours. Absence periods always block a conflicting interval.
        $weekday=((int)(new \DateTimeImmutable($date))->format('w')+1)%7;
        $hasSchedule=(bool)$this->db->query(
            'SELECT 1 FROM resource_weekly_hours WHERE resource_id=? LIMIT 1',[$resource]
        )->fetchColumn();
        // A date opening extends only the resource's own operating hours.
        // Closures below always override the added window.
        $weeklyAllowed=(bool)$this->db->query(
            'SELECT 1 FROM resource_weekly_hours WHERE resource_id=? AND weekday=? AND start_time<=? AND end_time>=? LIMIT 1',
            [$resource,$weekday,$start,$end]
        )->fetchColumn();
        $dateAllowed=(bool)$this->db->query(
            'SELECT 1 FROM resource_date_openings WHERE resource_id=? AND opening_date=? AND start_time<=? AND end_time>=? LIMIT 1',
            [$resource,$date,$start,$end]
        )->fetchColumn();
        // A resource with no weekly schedule inherits unit hours unless a
        // date-specific opening is explicitly set for this date. Once dated
        // windows are defined, those windows constrain this date as well.
        $hasDateOpenings=(bool)$this->db->query(
            'SELECT 1 FROM resource_date_openings WHERE resource_id=? AND opening_date=? LIMIT 1',
            [$resource,$date]
        )->fetchColumn();
        if(($hasSchedule || $hasDateOpenings) && !$weeklyAllowed && !$dateAllowed)return false;
        if($this->db->query(
            'SELECT 1 FROM resource_absences WHERE resource_id=? AND absence_date=? AND start_time<? AND end_time>? LIMIT 1',
            [$resource,$date,$end,$start]
        )->fetchColumn())return false;
        $booked=$this->db->query(
            "SELECT s.start_time,s.end_time FROM bookings b
             JOIN slots s ON s.id=b.slot_id
             WHERE b.resource_id=? AND b.id<>? AND b.status='confirmed'
             AND s.slot_date=? AND s.start_time<? AND s.end_time>?",
            [$resource,$booking,$date,$end,$start]
        )->fetchAll();
        $held=$this->db->query(
            "SELECT s.start_time,s.end_time FROM booking_payment_intents i
             JOIN slots s ON s.id=i.slot_id
             WHERE i.resource_id=? AND i.purpose='booking' AND i.capacity_reserved=1 AND i.status IN ('held','requesting','awaiting','verifying','review')
             AND i.paid_at IS NULL
             AND (? IS NULL OR i.id<>?)
             AND s.slot_date=? AND s.start_time<? AND s.end_time>?",
            [$resource,$excludeIntent,$excludeIntent,$date,$end,$start]
        )->fetchAll();
        $events=[[$start,1],[$end,-1]];
        foreach(array_merge($booked,$held) as $used){
            $events[]=[max($start,$used['start_time']),1];
            $events[]=[min($end,$used['end_time']),-1];
        }
        usort($events,static fn(array $a,array $b):int=>($a[0]<=>$b[0])?:($a[1]<=>$b[1]));
        $count=0;
        foreach($events as [$time,$delta]){
            $count+=$delta;
            if($count>$capacity)return false;
        }
        return true;
    }
}
