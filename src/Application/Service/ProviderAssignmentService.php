<?php
declare(strict_types=1);
namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

final class ProviderAssignmentService
{
    public function __construct(private readonly Database $db) {}

    public function assign(int $org,int $booking,int $provider): void
    {
        $this->assignMany($org,[$booking],$provider,false);
    }

    public function assignMany(int $org,array $bookings,int $provider,bool $group=true): void
    {
        $actor=\requireManage($org);
        if(!$bookings || count($bookings)>100) \abort(422,'تعداد نوبت نامعتبر است.');
        foreach($bookings as $id) if(!is_int($id)||$id<1) \abort(422,'شناسه نوبت نامعتبر است.');
        $bookings=array_values(array_unique($bookings));
        sort($bookings,SORT_NUMERIC);
        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            $this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
            if($group){
                $policy=$this->db->query('SELECT enabled,allow_group,allow_direct FROM organization_referral_policies WHERE organization_id=?',[$org])->fetch();
                if(!$policy || !$policy['enabled'] || !$policy['allow_group'] || !$policy['allow_direct']) \abort(403,'ارجاع گروهی مستقیم فعال نیست.');
            }
            foreach($bookings as $booking){
            $b=$this->db->query("SELECT b.id,b.status,s.slot_date,s.start_time,s.end_time,o.name AS unit_name,COALESCE(p.name,o.name) AS company_name FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id LEFT JOIN organizations p ON p.id=o.parent_id WHERE b.id=? AND s.organization_id=? FOR UPDATE",[$booking,$org])->fetch();
            if(!$b || $b['status']!=='confirmed' || $b['slot_date'].' '.substr($b['start_time'],0,5)<=date('Y-m-d H:i')) \abort(409,'نوبت قابل تخصیص نیست.');
            if($this->db->query('SELECT booking_id FROM booking_receptions WHERE booking_id=?',[$booking])->fetchColumn()) \abort(409,'پذیرش نوبت آغاز شده است.');
            $person=$this->db->query('SELECT * FROM service_providers WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',[$provider,$org])->fetch();
            if(!$person) \abort(422,'شخص مجاز در این واحد یافت نشد.');
            if(!(new \Queue\Repository\ProviderAvailabilityRepository($this->db))->available($provider,$booking,$b['slot_date'],$b['start_time'],$b['end_time'])) \abort(409,'شخص در این زمان ظرفیت آزاد ندارد.');
            $previous=$this->db->query('SELECT provider_id FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetchColumn();
            if($group && $previous===false) \abort(409,'نوبت بدون ارائه‌دهنده قابل ارجاع گروهی نیست.');
            if($previous!==false && (int)$previous===$provider) continue;
            if(!$group && $previous!==false){
                $policy=$this->db->query('SELECT enabled,allow_single,allow_direct FROM organization_referral_policies WHERE organization_id=?',[$org])->fetch();
                if(!$policy || !$policy['enabled'] || !$policy['allow_single'] || !$policy['allow_direct']) \abort(403,'ارجاع مستقیم تکی در این واحد فعال نیست.');
            }
            $this->db->query('INSERT INTO booking_provider_assignments(booking_id,provider_id,provider_name,provider_title,location_label,unit_name,company_name,assigned_by) VALUES(?,?,?,?,?,?,?,?)',[$booking,$provider,$person['full_name'],$person['job_title'],$person['location_label'],$b['unit_name'],$b['company_name'],$actor['id']]);
            \audit('booking.provider_assigned',$org,['booking'=>$booking,'provider'=>$provider,'previous'=>$previous===false?null:(int)$previous]);
            }
            $pdo->commit();
        } catch(Throwable $e){
            if($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
