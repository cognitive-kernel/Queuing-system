<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M04: dedicated owner for manager catalog mutations; authorization and audit stay tenant-scoped. */
final class ProviderManagementService
{
    public function __construct(private readonly Database $database) {}

private function providerText(array $input,string $key,int $max,bool $required=false): string {
    $v=$input[$key]??'';
    if(!is_string($v)||mb_strlen(trim($v))>$max||($required&&trim($v)===''))\abort(422,'مشخصات ارائه‌دهنده نامعتبر است.');
    return trim($v);
}
public function execute(int $org,string $action,array $input): void {
    \requireManage($org);
    $pdo=$this->database->connection();$pdo->beginTransaction();
    try {
        if($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)\abort(404,'واحد یافت نشد.');
        if($action==='provider_create'){
            $this->database->query('INSERT INTO service_providers(organization_id,full_name,job_title,location_label,active) VALUES(?,?,?,?,1)',[$org,$this->providerText($input,'full_name',150,true),$this->providerText($input,'job_title',150),$this->providerText($input,'location_label',150)]);
            $id=(int)$pdo->lastInsertId();
            // The chosen specialty must belong to this unit; other specialties
            // can be added later without changing the historical job_title.
            $rawSpecialty=$input['specialty_id']??'';
            if($rawSpecialty!==''){
                $specialty=filter_var($rawSpecialty,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$specialty||!$this->database->query('SELECT id FROM provider_specialties WHERE id=? AND organization_id=? AND active=1',[$specialty,$org])->fetchColumn()) {
                    \abort(422,'تخصص انتخاب‌شده متعلق به این واحد نیست.');
                }
                $this->database->query('INSERT INTO provider_specialty_assignments(organization_id,provider_id,specialty_id) VALUES(?,?,?)',[$org,$id,$specialty]);
            }
        }else{
            $id=filter_var($input['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id||!$this->database->query('SELECT id FROM service_providers WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org])->fetchColumn())\abort(404,'ارائه‌دهنده یافت نشد.');
            if($action==='provider_edit'){
                $this->database->query('UPDATE service_providers SET full_name=?,job_title=?,location_label=? WHERE id=? AND organization_id=?',[$this->providerText($input,'full_name',150,true),$this->providerText($input,'job_title',150),$this->providerText($input,'location_label',150),$id,$org]);
            }elseif($action==='provider_enable'||$action==='provider_disable'){
                if($action==='provider_disable' && $this->providerHasFutureBookings($id))\abort(409,'ابتدا نوبت‌های آینده را تعیین تکلیف کنید.');
                $this->database->query('UPDATE service_providers SET active=? WHERE id=? AND organization_id=?',[$action==='provider_enable'?1:0,$id,$org]);
            }elseif(in_array($action,['provider_delete_hours','provider_delete_absence','provider_delete_opening'],true)){
                $row=filter_var($input['row_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$row)\abort(422,'شناسه نامعتبر است.');
                if($action==='provider_delete_hours'){
                    if($this->providerHasFutureBookings($id))\abort(409,'ابتدا نوبت‌های آینده را تعیین تکلیف کنید.');
                    $changed=$this->database->query('DELETE FROM provider_weekly_hours WHERE id=? AND provider_id=?',[$row,$id])->rowCount();
                }elseif($action==='provider_delete_opening'){
                    $changed=$this->database->query('DELETE FROM provider_date_openings WHERE id=? AND provider_id=? AND organization_id=?',[$row,$id,$org])->rowCount();
                }else{
                    $cases=$this->database->query('SELECT DISTINCT booking_id FROM provider_absence_cases WHERE absence_record_id=? AND organization_id=?',[$row,$org])->fetchAll(\PDO::FETCH_COLUMN);
                    $changed=$this->database->query('DELETE FROM provider_absences WHERE id=? AND provider_id=?',[$row,$id])->rowCount();
                    if($changed===1){
                        $bookingRepository=new \Queue\Repository\BookingRepository(new \Queue\Infrastructure\Database($pdo));
                        foreach($cases as $bookingId){
                            $bookingId=(int)$bookingId;
                            if(!$bookingRepository->hasProviderAbsence($bookingId)){
                                $bookingRepository->supersedeReminders($bookingId);
                                $bookingRepository->scheduleReminder($bookingId);
                            }
                        }
                    }
                }
                if($changed!==1)\abort(404,'رکورد یافت نشد.');
            }else{
            if(!$this->database->query('SELECT active FROM service_providers WHERE id=?',[$id])->fetchColumn())\abort(409,'ارائه‌دهنده غیرفعال است.');
            $start=$input['start']??'';$end=$input['end']??'';
            if(!is_string($start)||!is_string($end)||!\validTime($start)||!\validTime($end)||$start >= $end)\abort(422,'بازه زمانی نامعتبر است.');
            if($action==='provider_hours'){
                $day=filter_var($input['weekday']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>6]]);
                $cap=filter_var($input['capacity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]]);
                if($day===false||$cap===false)\abort(422,'روز یا ظرفیت نامعتبر است.');
                if($this->database->query('SELECT id FROM provider_weekly_hours WHERE provider_id=? AND weekday=? AND start_time<? AND end_time>?',[$id,$day,$end,$start])->fetchColumn())\abort(409,'ساعات کاری هم‌پوشانی دارند.');
                $this->database->query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,?)',[$id,$day,$start,$end,$cap]);
            }elseif($action==='provider_opening'){
                $date=$input['date']??'';
                $cap=filter_var($input['capacity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]]);
                if(!is_string($date)||!\validDate($date)||
                    $date<(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d')
                    ||$cap===false)\abort(422,'تاریخ یا ظرفیت ساعت اضافه نامعتبر است.');
                if($this->database->query('SELECT id FROM provider_date_openings WHERE provider_id=? AND opening_date=? AND start_time<? AND end_time>? LIMIT 1',
                    [$id,$date,$end,$start])->fetchColumn())\abort(409,'ساعات اضافه هم‌پوشانی دارند.');
                $this->database->query('INSERT INTO provider_date_openings(organization_id,provider_id,opening_date,start_time,end_time,capacity,note) VALUES(?,?,?,?,?,?,?)',
                    [$org,$id,$date,$start,$end,$cap,$this->providerText($input,'note',250)]);
            }elseif($action==='provider_absence'){
                $date=$input['date']??'';
                if(!is_string($date)||!\validDate($date)||$date<(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'))\abort(422,'تاریخ نامعتبر است.');
                if($this->database->query('SELECT id FROM provider_absences WHERE provider_id=? AND absence_date=? AND start_time<? AND end_time>? LIMIT 1',[$id,$date,$end,$start])->fetchColumn())\abort(409,'بازه عدم حضور با عدم حضور ثبت‌شده هم‌پوشانی دارد.');
                $this->database->query('INSERT INTO provider_absences(provider_id,absence_date,start_time,end_time,reason) VALUES(?,?,?,?,?)',[$id,$date,$start,$end,$this->providerText($input,'reason',250)]);
                $absenceId=(int)$pdo->lastInsertId();
                // Existing queued reminders must be invalidated in the same unit transaction.
                $impacted=$this->database->query("SELECT b.id FROM bookings b
                    JOIN slots s ON s.id=b.slot_id
                    JOIN service_providers p ON p.id=COALESCE(
                        (SELECT latest.provider_id FROM booking_provider_assignments latest
                         WHERE latest.booking_id=b.id ORDER BY latest.id DESC LIMIT 1),b.provider_id)
                       AND p.organization_id=s.organization_id
                    WHERE s.organization_id=? AND p.id=? AND b.status='confirmed'
                      AND s.slot_date=? AND s.start_time<? AND s.end_time>? FOR UPDATE",
                    [$org,$id,$date,$end,$start])->fetchAll(\PDO::FETCH_COLUMN);
                $bookingRepository=new \Queue\Repository\BookingRepository(new \Queue\Infrastructure\Database($pdo));
                $localNow=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s');
                foreach($impacted as $bookingId){
                    $bookingId=(int)$bookingId;
                    $this->database->query('DELETE FROM booking_reminders WHERE booking_id=?',[$bookingId]);
                    $this->database->query("UPDATE booking_sms_outbox SET superseded_at=UTC_TIMESTAMP() WHERE booking_id=? AND event_type IN ('reminder','legacy') AND status IN ('pending','failed','sending') AND superseded_at IS NULL",[$bookingId]);
                    $upcoming=$this->database->query('SELECT 1 FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND TIMESTAMP(s.slot_date,s.end_time)>?',[$bookingId,$localNow])->fetchColumn();
                    if($upcoming) $bookingRepository->enqueueNotification($bookingId,'absence',$date,$start);
                }
                $this->database->query("INSERT INTO provider_absence_cases(organization_id,booking_id,provider_id,absence_record_id,original_date,original_start,original_end,created_at)
                    SELECT s.organization_id,b.id,p.id,x.id,s.slot_date,s.start_time,s.end_time,UTC_TIMESTAMP()
                    FROM provider_absences x
                    JOIN bookings b ON b.status='confirmed'
                    JOIN slots s ON s.id=b.slot_id
                    JOIN service_providers p ON p.id=COALESCE(
                        (SELECT latest.provider_id FROM booking_provider_assignments latest
                         WHERE latest.booking_id=b.id ORDER BY latest.id DESC LIMIT 1),b.provider_id)
                       AND p.organization_id=s.organization_id
                    WHERE p.id=x.provider_id AND x.absence_date=s.slot_date
                      AND x.start_time<s.end_time AND x.end_time>s.start_time
                      AND x.id=? AND s.organization_id=?",[$absenceId,$org]);
            }else \abort(400,'عملیات نامعتبر');
            }
        }
        \audit($action,$org,['provider'=>$id]);$pdo->commit();
    }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

private function providerHasFutureBookings(int $provider): bool {
    $now=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s');
    return (bool)$this->database->query("SELECT b.id FROM bookings b
        JOIN slots s ON s.id=b.slot_id
        JOIN service_providers p ON p.id=COALESCE(
            (SELECT latest.provider_id FROM booking_provider_assignments latest
             WHERE latest.booking_id=b.id ORDER BY latest.id DESC LIMIT 1),b.provider_id)
           AND p.organization_id=s.organization_id
        LEFT JOIN queue_tickets q ON q.booking_id=b.id
        WHERE p.id=? AND b.status='confirmed'
          AND (TIMESTAMP(s.slot_date,s.end_time)>=? OR q.status IN ('waiting','called','serving'))
        LIMIT 1",[$provider,$now])->fetchColumn();
}

}
