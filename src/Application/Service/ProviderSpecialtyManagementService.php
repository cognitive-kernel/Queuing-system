<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M04: dedicated owner for manager catalog mutations; authorization and audit stay tenant-scoped. */
final class ProviderSpecialtyManagementService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

/**
 * Specialty vocabulary belongs to the unit, not the parent organization.
 * Provider links are checked against the same unit inside one transaction.
 */
public function execute(int $org,string $action,array $input): void {
    \requireManage($org);
    $pdo=$this->database->connection();
    $pdo->beginTransaction();
    try {
        if(!$this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn())\abort(404,'واحد یافت نشد.');
        if(in_array($action,['specialty_create','specialty_edit'],true)) {
            $name=$input['name']??null;
            if(!is_string($name)||trim($name)===''||mb_strlen(trim($name))>150)\abort(422,'عنوان تخصص نامعتبر است.');
            $name=trim($name);
            if($action==='specialty_create') {
                if($this->database->query('SELECT id FROM provider_specialties WHERE organization_id=? AND name=?',[$org,$name])->fetchColumn())\abort(409,'این تخصص قبلاً در واحد ثبت شده است.');
                $this->database->query('INSERT INTO provider_specialties(organization_id,name,active) VALUES(?,?,1)',[$org,$name]);
                $specialty=(int)$pdo->lastInsertId();
            } else {
                $specialty=filter_var($input['specialty_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$specialty||!$this->database->query('SELECT id FROM provider_specialties WHERE id=? AND organization_id=? FOR UPDATE',[$specialty,$org])->fetchColumn())\abort(404,'تخصص یافت نشد.');
                if($this->database->query('SELECT id FROM provider_specialties WHERE organization_id=? AND name=? AND id<>?',[$org,$name,$specialty])->fetchColumn())\abort(409,'این عنوان قبلاً ثبت شده است.');
                $this->database->query('UPDATE provider_specialties SET name=? WHERE id=? AND organization_id=?',[$name,$specialty,$org]);
            }
        } elseif(in_array($action,['specialty_enable','specialty_disable','specialty_assign','specialty_unassign'],true)) {
            $specialty=filter_var($input['specialty_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$specialty)\abort(422,'شناسه تخصص نامعتبر است.');
            $record=$this->database->query('SELECT active FROM provider_specialties WHERE id=? AND organization_id=? FOR UPDATE',[$specialty,$org])->fetch();
            if(!$record)\abort(404,'تخصص متعلق به این واحد نیست.');
            if($action==='specialty_enable'||$action==='specialty_disable') {
                $this->database->query('UPDATE provider_specialties SET active=? WHERE id=? AND organization_id=?',[$action==='specialty_enable'?1:0,$specialty,$org]);
            } else {
                $provider=filter_var($input['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$provider||!$this->database->query('SELECT id FROM service_providers WHERE id=? AND organization_id=? FOR UPDATE',[$provider,$org])->fetchColumn())\abort(404,'شخص متخصص در این واحد یافت نشد.');
                if($action==='specialty_assign') {
                    if(!(int)$record['active'])\abort(409,'تخصص غیرفعال است.');
                    $this->database->query('INSERT IGNORE INTO provider_specialty_assignments(organization_id,provider_id,specialty_id) VALUES(?,?,?)',[$org,$provider,$specialty]);
                } else {
                    $this->database->query('DELETE FROM provider_specialty_assignments WHERE organization_id=? AND provider_id=? AND specialty_id=?',[$org,$provider,$specialty]);
                }
            }
        } else \abort(400,'عملیات تخصص نامعتبر است.');
        \audit('specialty.'.$action,$org,['specialty_id'=>$specialty]);
        $pdo->commit();
    }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

}
