<?php
declare(strict_types=1);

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
                $usage=query(
                    "SELECT COALESCE(MAX(active_count),0) FROM (
                       SELECT COUNT(*) AS active_count
                       FROM bookings b JOIN slots sl ON sl.id=b.slot_id
                       WHERE b.resource_id=? AND b.status='confirmed'
                         AND TIMESTAMP(sl.slot_date,sl.end_time)>?
                       GROUP BY sl.slot_date,sl.start_time
                    ) AS x",
                    [$id,(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s')]
                )->fetchColumn();
                if((int)$usage>$capacity)abort(409,'کاهش ظرفیت با نوبت‌های ثبت‌شده سازگار نیست.');
                query('UPDATE bookable_resources SET name=?,resource_type=?,capacity=? WHERE id=? AND organization_id=?',[$name,$type,$capacity,$id,$org]);
            }
        }elseif(in_array($action,['resource_enable','resource_disable','resource_service_attach','resource_service_detach'],true)){
            $id=filter_var($input['resource_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id)abort(422,'شناسه منبع نامعتبر است.');
            $active=query('SELECT active FROM bookable_resources WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org])->fetchColumn();
            if($active===false)abort(404,'منبع متعلق به این واحد نیست.');
            if($action==='resource_enable'||$action==='resource_disable'){
                query('UPDATE bookable_resources SET active=? WHERE id=? AND organization_id=?',[$action==='resource_enable'?1:0,$id,$org]);
            }else{
                $service=filter_var($input['service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$service||!query('SELECT id FROM service_types WHERE id=? AND organization_id=? FOR UPDATE',[$service,$org])->fetchColumn())abort(422,'خدمت متعلق به این واحد نیست.');
                if($action==='resource_service_attach'){
                    query('INSERT IGNORE INTO resource_services(organization_id,resource_id,service_id) VALUES(?,?,?)',[$org,$id,$service]);
                }else{
                    query('DELETE FROM resource_services WHERE organization_id=? AND resource_id=? AND service_id=?',[$org,$id,$service]);
                }
            }
        }else abort(422,'عملیات منبع نامعتبر است.');
        audit('resource.'.$action,$org,['resource_id'=>$id]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
