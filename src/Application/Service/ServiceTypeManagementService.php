<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M04: scoped service catalog mutations with transactional audit. */
final class ServiceTypeManagementService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function execute(int $org,string $action,array $input): void
    {
        \requireManage($org);
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            if($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'مجموعه یافت نشد.');
            $id=null;
            if($action!=='service_create'){
                $id=filter_var($input['service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$id||!$this->database->query(
                    'SELECT id FROM service_types WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org]
                )->fetchColumn())\abort(404,'خدمت یافت نشد.');
            }
            if(in_array($action,['service_create','service_edit'],true)){
                $name=$input['name']??null;
                $duration=filter_var($input['duration_minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>5,'max_range'=>240]]);
                $fee=filter_var($input['fee_irr']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000000]]);
                if(!is_string($name)||mb_strlen(trim($name))<1||mb_strlen(trim($name))>150
                 ||$duration===false||$fee===false)
                    \abort(422,'مشخصات خدمت نامعتبر است.');
                $name=trim($name);
                if($this->database->query(
                    'SELECT id FROM service_types WHERE organization_id=? AND name=? AND id<>?',[$org,$name,$id??0]
                )->fetchColumn())\abort(409,'نام خدمت تکراری است.');
                if($action==='service_create'){
                    $this->database->query(
                        'INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,?,?)',
                        [$org,$name,$duration,$fee]
                    );
                    $id=(int)$pdo->lastInsertId();
                } else {
                    $this->database->query(
                        'UPDATE service_types SET name=?,duration_minutes=?,fee_irr=? WHERE id=? AND organization_id=?',
                        [$name,$duration,$fee,$id,$org]
                    );
                }
            } elseif(in_array($action,['service_enable','service_disable'],true)){
                $this->database->query(
                    'UPDATE service_types SET active=? WHERE id=? AND organization_id=?',
                    [$action==='service_enable'?1:0,$id,$org]
                );
            } else \abort(400,'عملیات نامعتبر.');
            \audit($action,$org,['service_id'=>$id]);
            $pdo->commit();
        } catch(\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
