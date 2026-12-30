<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M04: dedicated owner for manager catalog mutations; authorization and audit stay tenant-scoped. */
final class BookableResourceManagementService
{
    public function __construct(private readonly Database $database) {}


private function resourceHasFutureAllocations(int $resource): bool {
    $now=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s');
    return (bool)$this->database->query(
        "SELECT 1 FROM bookings b JOIN slots s ON s.id=b.slot_id
         WHERE b.resource_id=? AND b.status='confirmed'
           AND TIMESTAMP(s.slot_date,s.end_time)>? LIMIT 1",[$resource,$now]
    )->fetchColumn() || (bool)$this->database->query(
        "SELECT 1 FROM booking_payment_intents i JOIN slots s ON s.id=i.slot_id
         WHERE i.resource_id=? AND i.status IN ('held','requesting','awaiting','verifying','review')
           AND i.paid_at IS NULL AND TIMESTAMP(s.slot_date,s.end_time)>? LIMIT 1",[$resource,$now]
    )->fetchColumn();
}

public function execute(int $org,string $action,array $input): void {
    $actor=\requireManage($org);
    $auditDetails=[];
    $pdo=$this->database->connection();
    $pdo->beginTransaction();
    try {
        if(!$this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn())\abort(404,'واحد یافت نشد.');
        if($action==='resource_create'||$action==='resource_edit'){
            $name=$input['name']??'';
            $type=$input['resource_type']??'other';
            $capacity=filter_var($input['capacity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]]);
            if(!is_string($name)||trim($name)===''||mb_strlen(trim($name))>150||
                !is_string($type)||!in_array($type,['chair','room','machine','bay','other'],true)||!$capacity)\abort(422,'مشخصات منبع نامعتبر است.');
            $name=trim($name);
            if($action==='resource_create'){
                if($this->database->query('SELECT id FROM bookable_resources WHERE organization_id=? AND name=?',[$org,$name])->fetchColumn())\abort(409,'نام منبع تکراری است.');
                $this->database->query('INSERT INTO bookable_resources(organization_id,name,resource_type,capacity) VALUES(?,?,?,?)',[$org,$name,$type,$capacity]);
                $id=(int)$pdo->lastInsertId();
            }else{
                $id=filter_var($input['resource_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$id||!$this->database->query('SELECT id FROM bookable_resources WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org])->fetchColumn())\abort(404,'منبع یافت نشد.');
                if($this->database->query('SELECT id FROM bookable_resources WHERE organization_id=? AND name=? AND id<>?',[$org,$name,$id])->fetchColumn())\abort(409,'نام منبع تکراری است.');
                // Do not change capacity beneath an existing future allocation.
                // Disabling or editing resources with upcoming usage requires
                // resolving the bookings and unsettled holds first.
                if ($this->resourceHasFutureAllocations($id)) {
                    $old=$this->database->query('SELECT capacity FROM bookable_resources WHERE id=? AND organization_id=?',[$id,$org])->fetchColumn();
                    if((int)$old!==$capacity)\abort(409,'تغییر ظرفیت منبع دارای نوبت آینده مجاز نیست.');
                }
                $this->database->query('UPDATE bookable_resources SET name=?,resource_type=?,capacity=? WHERE id=? AND organization_id=?',[$name,$type,$capacity,$id,$org]);
            }
        }elseif(in_array($action,['resource_enable','resource_disable','resource_service_attach','resource_service_detach'],true)){
            $id=filter_var($input['resource_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id)\abort(422,'شناسه منبع نامعتبر است.');
            $active=$this->database->query('SELECT active FROM bookable_resources WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org])->fetchColumn();
            if($active===false)\abort(404,'منبع متعلق به این واحد نیست.');
            if($action==='resource_enable'||$action==='resource_disable'){
                if($action==='resource_disable' && $this->resourceHasFutureAllocations($id))\abort(409,'منبع دارای نوبت آینده قابل غیرفعال‌سازی نیست.');
                $this->database->query('UPDATE bookable_resources SET active=? WHERE id=? AND organization_id=?',[$action==='resource_enable'?1:0,$id,$org]);
            }else{
                $service=filter_var($input['service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$service||!$this->database->query('SELECT id FROM service_types WHERE id=? AND organization_id=? FOR UPDATE',[$service,$org])->fetchColumn())\abort(422,'خدمت متعلق به این واحد نیست.');
                if($action==='resource_service_attach'){
                    $reason=trim((string)($input['reason']??''));
                    $length=preg_match_all('/./us',$reason);
                    if($length===false||$length>500||($length>0&&$length<5)) \abort(422,'شرح اتصال منبع باید در صورت درج بین ۵ تا ۵۰۰ نویسه باشد.');
                    $inserted=$this->database->query(
                        'INSERT IGNORE INTO resource_services(organization_id,resource_id,service_id) VALUES(?,?,?)',
                        [$org,$id,$service]
                    );
                    if($inserted->rowCount()===1){
                        $this->database->query(
                            'INSERT INTO resource_service_mapping_history
                             (organization_id,resource_id,service_id,change_type,reason,changed_by)
                             VALUES(?,?,?,\'attached\',?,?)',
                            [$org,$id,$service,$reason===''?null:$reason,(int)$actor['id']]
                        );
                        $auditDetails=['resource_id'=>$id,'service_id'=>$service,'change_type'=>'attached','reason'=>$reason===''?null:$reason];
                    }
                }else{
                    $reason=trim((string)($input['reason']??''));
                    $length=preg_match_all('/./us',$reason);
                    if($length===false||$length<5||$length>500) \abort(422,'برای حذف ارتباط منبع و خدمت، علت ۵ تا ۵۰۰ نویسه‌ای الزامی است.');
                    if($this->resourceHasFutureAllocations($id)) \abort(409,'برای حذف ارتباط منبع با خدمت ابتدا نوبت‌های آینده را تعیین تکلیف کنید.');
                    $deleted=$this->database->query(
                        'DELETE FROM resource_services WHERE organization_id=? AND resource_id=? AND service_id=?',
                        [$org,$id,$service]
                    );
                    if($deleted->rowCount()===1){
                        $this->database->query(
                            'INSERT INTO resource_service_mapping_history
                             (organization_id,resource_id,service_id,change_type,reason,changed_by)
                             VALUES(?,?,?,\'detached\',?,?)',
                            [$org,$id,$service,$reason,(int)$actor['id']]
                        );
                        $auditDetails=['resource_id'=>$id,'service_id'=>$service,'change_type'=>'detached','reason'=>$reason];
                    }
                }
            }
        }elseif(in_array($action,['resource_opening_add','resource_opening_delete'],true)){
            $id=filter_var($input['resource_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id||!$this->database->query('SELECT id FROM bookable_resources WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org])->fetchColumn())
                \abort(404,'منبع این واحد یافت نشد.');
            if($action==='resource_opening_delete'){
                $row=filter_var($input['row_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$row)\abort(422,'شناسه ساعت اضافه نامعتبر است.');
                if($this->resourceHasFutureAllocations($id))
                    \abort(409,'برای حذف ساعت اضافه ابتدا نوبت‌های آینده منبع را تعیین تکلیف کنید.');
                if($this->database->query('DELETE FROM resource_date_openings WHERE id=? AND resource_id=? AND organization_id=?',[$row,$id,$org])->rowCount()!==1)
                    \abort(404,'ساعت اضافه یافت نشد.');
            }else{
                $date=$input['date']??null;
                $start=$input['start']??null;
                $end=$input['end']??null;
                $note=$input['reason']??'';
                if(!is_string($date)||!\validDate($date)||
                    $date<(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d')||
                    !is_string($start)||!is_string($end)||!\validTime($start)||!\validTime($end)||$start >= $end||
                    !is_string($note)||mb_strlen(trim($note))>250)
                    \abort(422,'مشخصات ساعت اضافه نامعتبر است.');
                if($this->database->query('SELECT id FROM resource_date_openings WHERE resource_id=? AND opening_date=? AND start_time<? AND end_time>? LIMIT 1',[$id,$date,$end,$start])->fetchColumn())
                    \abort(409,'بازه ساعت اضافه همپوشانی دارد.');
                $this->database->query('INSERT INTO resource_date_openings(organization_id,resource_id,opening_date,start_time,end_time,note) VALUES(?,?,?,?,?,?)',[$org,$id,$date,$start,$end,trim($note)]);
            }
        }elseif(in_array($action,['resource_hours_add','resource_hours_delete','resource_absence_add','resource_absence_delete'],true)){
            $id=filter_var($input['resource_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id||!$this->database->query('SELECT id FROM bookable_resources WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org])->fetchColumn())
                \abort(404,'منبع این واحد یافت نشد.');
            if(str_ends_with($action,'_delete')){
                $row=filter_var($input['row_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$row)\abort(422,'شناسه بازه نامعتبر است.');
                if($this->resourceHasFutureAllocations($id))\abort(409,'برای حذف زمان منبع ابتدا نوبت‌های آینده را تعیین تکلیف کنید.');
                if($action==='resource_hours_delete')
                    $changed=$this->database->query('DELETE FROM resource_weekly_hours WHERE id=? AND resource_id=? AND organization_id=?',[$row,$id,$org])->rowCount();
                else
                    $changed=$this->database->query('DELETE FROM resource_absences WHERE id=? AND resource_id=? AND organization_id=?',[$row,$id,$org])->rowCount();
                if($changed!==1)\abort(404,'بازه یافت نشد.');
            }else{
                $start=$input['start']??null;
                $end=$input['end']??null;
                if(!is_string($start)||!is_string($end)||!\validTime($start)||!\validTime($end)||$start >= $end)
                    \abort(422,'بازه زمانی منبع نامعتبر است.');
                if($action==='resource_hours_add'){
                    $day=filter_var($input['weekday']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>6]]);
                    if($day===false)\abort(422,'روز هفته نامعتبر است.');
                    if($this->resourceHasFutureAllocations($id))\abort(409,'برای تغییر برنامه هفتگی ابتدا نوبت‌های آینده را تعیین تکلیف کنید.');
                    if($this->database->query('SELECT id FROM resource_weekly_hours WHERE resource_id=? AND weekday=? AND start_time<? AND end_time>? LIMIT 1',[$id,$day,$end,$start])->fetchColumn())
                        \abort(409,'ساعات منبع همپوشانی دارند.');
                    $this->database->query('INSERT INTO resource_weekly_hours(organization_id,resource_id,weekday,start_time,end_time) VALUES(?,?,?,?,?)',[$org,$id,$day,$start,$end]);
                }else{
                    $date=$input['date']??null;
                    if(!is_string($date)||!\validDate($date)||
                        $date<(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'))
                        \abort(422,'تاریخ تعطیلی منبع نامعتبر است.');
                    if($this->database->query('SELECT id FROM resource_absences WHERE resource_id=? AND absence_date=? AND start_time<? AND end_time>? LIMIT 1',[$id,$date,$end,$start])->fetchColumn())
                        \abort(409,'بازه تعطیلی منبع تکراری یا همپوشان است.');
                    // Prevent silently invalidating already confirmed appointments
                    // or unresolved bank holds. Emergency closure workflow remains separate.
                    if($this->database->query("SELECT 1 FROM bookings bk JOIN slots sl ON sl.id=bk.slot_id WHERE bk.resource_id=? AND bk.status='confirmed' AND sl.slot_date=? AND sl.start_time<? AND sl.end_time>? LIMIT 1",[$id,$date,$end,$start])->fetchColumn()
                       ||$this->database->query("SELECT 1 FROM booking_payment_intents i JOIN slots sl ON sl.id=i.slot_id WHERE i.resource_id=? AND i.status IN ('held','requesting','awaiting','verifying','review') AND i.paid_at IS NULL AND sl.slot_date=? AND sl.start_time<? AND sl.end_time>? LIMIT 1",[$id,$date,$end,$start])->fetchColumn())
                        \abort(409,'منبع دارای نوبت در این بازه است؛ ابتدا نوبت‌ها را تعیین تکلیف کنید.');
                    $reason=$input['reason']??'';
                    if(!is_string($reason)||mb_strlen(trim($reason))>250)\abort(422,'علت تعطیلی نامعتبر است.');
                    $this->database->query('INSERT INTO resource_absences(organization_id,resource_id,absence_date,start_time,end_time,reason) VALUES(?,?,?,?,?,?)',[$org,$id,$date,$start,$end,trim($reason)]);
                }
            }
        }else \abort(422,'عملیات منبع نامعتبر است.');
        \audit('resource.'.$action,$org,$auditDetails ?: ['resource_id'=>$id]);
        $pdo->commit();
    }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

}
