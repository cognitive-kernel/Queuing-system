<?php
declare(strict_types=1);

function resourceHasFutureAllocations(int $resource): bool {
    $now=(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s');
    return (bool)query(
        "SELECT 1 FROM bookings b JOIN slots s ON s.id=b.slot_id
         WHERE b.resource_id=? AND b.status='confirmed'
           AND TIMESTAMP(s.slot_date,s.end_time)>? LIMIT 1",[$resource,$now]
    )->fetchColumn() || (bool)query(
        "SELECT 1 FROM booking_payment_intents i JOIN slots s ON s.id=i.slot_id
         WHERE i.resource_id=? AND i.status IN ('held','requesting','awaiting','verifying','review')
           AND i.paid_at IS NULL AND TIMESTAMP(s.slot_date,s.end_time)>? LIMIT 1",[$resource,$now]
    )->fetchColumn();
}

function manageBookableResource(int $org,string $action,array $input): void {
    requireManage($org);
    $pdo=db();
    $pdo->beginTransaction();
    try {
        if(!query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn())abort(404,'واحد یافت نشد.');
        if($action==='resource_create'||$action==='resource_edit'){
            $name=$input['name']??'';
            $type=$input['resource_type']??'other';
            $capacity=filter_var($input['capacity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]]);
            if(!is_string($name)||trim($name)===''||mb_strlen(trim($name))>150||
                !is_string($type)||!in_array($type,['chair','room','machine','bay','other'],true)||!$capacity)abort(422,'مشخصات منبع نامعتبر است.');
            $name=trim($name);
            if($action==='resource_create'){
                if(query('SELECT id FROM bookable_resources WHERE organization_id=? AND name=?',[$org,$name])->fetchColumn())abort(409,'نام منبع تکراری است.');
                query('INSERT INTO bookable_resources(organization_id,name,resource_type,capacity) VALUES(?,?,?,?)',[$org,$name,$type,$capacity]);
                $id=(int)$pdo->lastInsertId();
            }else{
                $id=filter_var($input['resource_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$id||!query('SELECT id FROM bookable_resources WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org])->fetchColumn())abort(404,'منبع یافت نشد.');
                if(query('SELECT id FROM bookable_resources WHERE organization_id=? AND name=? AND id<>?',[$org,$name,$id])->fetchColumn())abort(409,'نام منبع تکراری است.');
                // Do not change capacity beneath an existing future allocation.
                // Disabling or editing resources with upcoming usage requires
                // resolving the bookings and unsettled holds first.
                if (resourceHasFutureAllocations($id)) {
                    $old=query('SELECT capacity FROM bookable_resources WHERE id=? AND organization_id=?',[$id,$org])->fetchColumn();
                    if((int)$old!==$capacity)abort(409,'تغییر ظرفیت منبع دارای نوبت آینده مجاز نیست.');
                }
                query('UPDATE bookable_resources SET name=?,resource_type=?,capacity=? WHERE id=? AND organization_id=?',[$name,$type,$capacity,$id,$org]);
            }
        }elseif(in_array($action,['resource_enable','resource_disable','resource_service_attach','resource_service_detach'],true)){
            $id=filter_var($input['resource_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id)abort(422,'شناسه منبع نامعتبر است.');
            $active=query('SELECT active FROM bookable_resources WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org])->fetchColumn();
            if($active===false)abort(404,'منبع متعلق به این واحد نیست.');
            if($action==='resource_enable'||$action==='resource_disable'){
                if($action==='resource_disable' && resourceHasFutureAllocations($id))abort(409,'منبع دارای نوبت آینده قابل غیرفعال‌سازی نیست.');
                query('UPDATE bookable_resources SET active=? WHERE id=? AND organization_id=?',[$action==='resource_enable'?1:0,$id,$org]);
            }else{
                $service=filter_var($input['service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$service||!query('SELECT id FROM service_types WHERE id=? AND organization_id=? FOR UPDATE',[$service,$org])->fetchColumn())abort(422,'خدمت متعلق به این واحد نیست.');
                if($action==='resource_service_attach'){
                    query('INSERT IGNORE INTO resource_services(organization_id,resource_id,service_id) VALUES(?,?,?)',[$org,$id,$service]);
                }else{
                    if(resourceHasFutureAllocations($id))abort(409,'برای حذف ارتباط منبع با خدمت ابتدا نوبت‌های آینده را تعیین تکلیف کنید.');
                    query('DELETE FROM resource_services WHERE organization_id=? AND resource_id=? AND service_id=?',[$org,$id,$service]);
                }
            }
        }else abort(422,'عملیات منبع نامعتبر است.');
        audit('resource.'.$action,$org,['resource_id'=>$id]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
