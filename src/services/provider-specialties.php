<?php
declare(strict_types=1);

/**
 * Specialty vocabulary belongs to the unit, not the parent organization.
 * Provider links are checked against the same unit inside one transaction.
 */
function manageSpecialty(int $org,string $action,array $input): void {
    requireManage($org);
    $pdo=db();
    $pdo->beginTransaction();
    try {
        if(!query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn())abort(404,'واحد یافت نشد.');
        if(in_array($action,['specialty_create','specialty_edit'],true)) {
            $name=$input['name']??null;
            if(!is_string($name)||trim($name)===''||mb_strlen(trim($name))>150)abort(422,'عنوان تخصص نامعتبر است.');
            $name=trim($name);
            if($action==='specialty_create') {
                if(query('SELECT id FROM provider_specialties WHERE organization_id=? AND name=?',[$org,$name])->fetchColumn())abort(409,'این تخصص قبلاً در واحد ثبت شده است.');
                query('INSERT INTO provider_specialties(organization_id,name,active) VALUES(?,?,1)',[$org,$name]);
                $specialty=(int)$pdo->lastInsertId();
            } else {
                $specialty=filter_var($input['specialty_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$specialty||!query('SELECT id FROM provider_specialties WHERE id=? AND organization_id=? FOR UPDATE',[$specialty,$org])->fetchColumn())abort(404,'تخصص یافت نشد.');
                if(query('SELECT id FROM provider_specialties WHERE organization_id=? AND name=? AND id<>?',[$org,$name,$specialty])->fetchColumn())abort(409,'این عنوان قبلاً ثبت شده است.');
                query('UPDATE provider_specialties SET name=? WHERE id=? AND organization_id=?',[$name,$specialty,$org]);
            }
        } elseif(in_array($action,['specialty_enable','specialty_disable','specialty_assign','specialty_unassign'],true)) {
            $specialty=filter_var($input['specialty_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$specialty)abort(422,'شناسه تخصص نامعتبر است.');
            $record=query('SELECT active FROM provider_specialties WHERE id=? AND organization_id=? FOR UPDATE',[$specialty,$org])->fetch();
            if(!$record)abort(404,'تخصص متعلق به این واحد نیست.');
            if($action==='specialty_enable'||$action==='specialty_disable') {
                query('UPDATE provider_specialties SET active=? WHERE id=? AND organization_id=?',[$action==='specialty_enable'?1:0,$specialty,$org]);
            } else {
                $provider=filter_var($input['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$provider||!query('SELECT id FROM service_providers WHERE id=? AND organization_id=? FOR UPDATE',[$provider,$org])->fetchColumn())abort(404,'شخص متخصص در این واحد یافت نشد.');
                if($action==='specialty_assign') {
                    if(!(int)$record['active'])abort(409,'تخصص غیرفعال است.');
                    query('INSERT IGNORE INTO provider_specialty_assignments(organization_id,provider_id,specialty_id) VALUES(?,?,?)',[$org,$provider,$specialty]);
                } else {
                    query('DELETE FROM provider_specialty_assignments WHERE organization_id=? AND provider_id=? AND specialty_id=?',[$org,$provider,$specialty]);
                }
            }
        } else abort(400,'عملیات تخصص نامعتبر است.');
        audit('specialty.'.$action,$org,['specialty_id'=>$specialty]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
