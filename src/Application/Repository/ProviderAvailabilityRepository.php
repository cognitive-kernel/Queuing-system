<?php
declare(strict_types=1);
namespace Queue\Repository;

use Queue\Infrastructure\Database;
use DateTimeImmutable;

final class ProviderAvailabilityRepository
{
    public function __construct(private readonly Database $db) {}

    // Caller must hold the organization lock for the entire allocation transaction.
    public function available(int $provider,int $booking,string $date,string $start,string $end,?int $excludeIntent=null): bool
    {
        if($start >= $end) return false;
        $weekday=((int)(new DateTimeImmutable($date))->format('w')+1)%7;
        // Weekly windows and optional one-off date windows extend each
        // other. When both cover the interval, enforce the smaller capacity.
        $weekly=$this->db->query('SELECT MIN(capacity) FROM provider_weekly_hours WHERE provider_id=? AND weekday=? AND start_time<=? AND end_time>=?',[$provider,$weekday,$start,$end])->fetchColumn();
        $dated=$this->db->query('SELECT MIN(capacity) FROM provider_date_openings WHERE provider_id=? AND opening_date=? AND start_time<=? AND end_time>=?',[$provider,$date,$start,$end])->fetchColumn();
        if($weekly===null && $dated===null)return false;
        $capacity=$weekly===null?(int)$dated:($dated===null?(int)$weekly:min((int)$weekly,(int)$dated));
        if($capacity<1)return false;
        if($this->db->query('SELECT id FROM provider_absences WHERE provider_id=? AND absence_date=? AND start_time<? AND end_time>? LIMIT 1',[$provider,$date,$end,$start])->fetchColumn()) return false;
        // Count the latest assignment, with b.provider_id only as the
        // legacy fallback when no assignment history was ever recorded.
        // Old initial-provider rows must not keep occupying the specialist
        // after a genuine referral to another provider.
        $rows=$this->db->query(
            "SELECT s.start_time,s.end_time FROM bookings b
             JOIN slots s ON s.id=b.slot_id
             WHERE b.id<>? AND b.status='confirmed'
               AND s.slot_date=? AND s.start_time<? AND s.end_time>?
               AND COALESCE(
                 (SELECT a.provider_id FROM booking_provider_assignments a
                  WHERE a.booking_id=b.id ORDER BY a.id DESC LIMIT 1),
                 b.provider_id)=?",
            [$booking,$date,$end,$start,$provider]
        )->fetchAll();
        // A verified payment in review remains a liability but its capacity
        // must not be reserved forever. Only unresolved, unverified holds
        // occupy the provider's future schedule.
        $holds=$this->db->query(
            "SELECT s.start_time,s.end_time FROM booking_payment_intents i
             JOIN slots s ON s.id=i.slot_id
             WHERE i.provider_id=? AND i.purpose='booking' AND i.capacity_reserved=1 AND i.status IN ('held','requesting','awaiting','verifying','review')
             AND i.paid_at IS NULL
             AND (? IS NULL OR i.id<>?) AND s.slot_date=? AND s.start_time<? AND s.end_time>?",
            [$provider,$excludeIntent,$excludeIntent,$date,$end,$start]
        )->fetchAll();
        $events=[[$start,1],[$end,-1]];
        foreach($rows as $row){
            $events[]=[max($start,$row['start_time']),1];
            $events[]=[min($end,$row['end_time']),-1];
        }
        foreach($holds as $row){
            $events[]=[max($start,$row['start_time']),1];
            $events[]=[min($end,$row['end_time']),-1];
        }
        usort($events,static fn(array $a,array $b):int=>($a[0]<=>$b[0])?:($a[1]<=>$b[1]));
        $count=0;
        foreach($events as $event){
            $count+=$event[1];
            if($count>(int)$capacity) return false;
        }
        return true;
    }
}
