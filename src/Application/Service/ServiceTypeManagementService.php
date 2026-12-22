<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M04: scoped service catalog mutations with transactional audit. */
final class ServiceTypeManagementService
{
    public function __construct(private readonly Database $database) {}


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
                $rawCode=$input['service_code']??'';
                if(!is_string($rawCode)) \abort(422,'کد خدمت نامعتبر است.');
                $code=trim($rawCode);
                $code=$code===''?null:mb_strtoupper($code,'UTF-8');
                if($code!==null && (mb_strlen($code)>64 || preg_match('/[\\x00-\\x20]/u',$code))) \abort(422,'کد خدمت باید حداکثر ۶۴ نویسه و بدون فاصله باشد.');
                $duration=filter_var($input['duration_minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>5,'max_range'=>240]]);
                $fee=filter_var($input['fee_irr']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000000]]);
                if(!is_string($name)||mb_strlen(trim($name))<1||mb_strlen(trim($name))>150
                 ||$duration===false||$fee===false)
                    \abort(422,'مشخصات خدمت نامعتبر است.');
                $name=trim($name);
                if($this->database->query(
                    'SELECT id FROM service_types
                     WHERE organization_id=? AND (name=? OR (? IS NOT NULL AND service_code=?)) AND id<>?',
                    [$org,$name,$code,$code,$id??0]
                )->fetchColumn())\abort(409,'نام یا کد خدمت تکراری است.');
                if($action==='service_create'){
                    $this->database->query(
                        'INSERT INTO service_types(organization_id,name,service_code,duration_minutes,fee_irr) VALUES(?,?,?,?,?)',
                        [$org,$name,$code,$duration,$fee]
                    );
                    $id=(int)$pdo->lastInsertId();
                } else {
                    $this->database->query(
                        'UPDATE service_types SET name=?,service_code=?,duration_minutes=?,fee_irr=? WHERE id=? AND organization_id=?',
                        [$name,$code,$duration,$fee,$id,$org]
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
