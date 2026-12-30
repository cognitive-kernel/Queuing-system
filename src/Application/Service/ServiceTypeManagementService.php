<?php
declare(strict_types=1);

namespace Queue\\Service;

use Queue\\Infrastructure\\Database;

/** M04: scoped service catalog changes with immutable matching and booking history. */
final class ServiceTypeManagementService
{
    public function __construct(private readonly Database $database) {}

    public function execute(int $org,string $action,array $input): void
    {
        $actor=\\requireManage($org);
        if(!in_array($action,['service_create','service_edit','service_enable','service_disable'],true))
            \\abort(400,'عملیات نامعتبر.');
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            if($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \\abort(404,'مجموعه یافت نشد.');

            $id=null;
            $existing=null;
            if($action!=='service_create'){
                $id=filter_var($input['service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$id) \\abort(404,'خدمت یافت نشد.');
                $existing=$this->database->query(
                    'SELECT id,name,service_code,duration_minutes,fee_irr,active
                     FROM service_types WHERE id=? AND organization_id=? FOR UPDATE',
                    [$id,$org]
                )->fetch();
                if(!$existing) \\abort(404,'خدمت یافت نشد.');
            }

            if($action==='service_create' || $action==='service_edit'){
                $name=$input['name']??null;
                $rawCode=$input['service_code']??'';
                if(!is_string($rawCode)) \\abort(422,'کد خدمت نامعتبر است.');
                $code=trim($rawCode);
                $code=$code===''?null:mb_strtoupper($code,'UTF-8');
                if($code!==null && (mb_strlen($code)>64 || preg_match('/[\\x00-\\x20]/u',$code)))
                    \\abort(422,'کد خدمت باید حداکثر ۶۴ نویسه و بدون فاصله باشد.');
                $duration=filter_var($input['duration_minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>5,'max_range'=>240]]);
                $fee=filter_var($input['fee_irr']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000000]]);
                if(!is_string($name)||mb_strlen(trim($name))<1||mb_strlen(trim($name))>150
                 ||$duration===false||$fee===false)
                    \\abort(422,'مشخصات خدمت نامعتبر است.');
                $name=trim($name);
                if($this->database->query(
                    'SELECT id FROM service_types
                     WHERE organization_id=? AND (name=? OR (? IS NOT NULL AND service_code=?)) AND id<>?',
                    [$org,$name,$code,$code,$id??0]
                )->fetchColumn()) \\abort(409,'نام یا کد خدمت تکراری است.');

                if($action==='service_create'){
                    $this->database->query(
                        'INSERT INTO service_types(organization_id,name,service_code,duration_minutes,fee_irr) VALUES(?,?,?,?,?)',
                        [$org,$name,$code,$duration,$fee]
                    );
                    $id=(int)$pdo->lastInsertId();
                    $previous=null;
                    $next=['name'=>$name,'service_code'=>$code,'duration_minutes'=>(int)$duration,'fee_irr'=>(int)$fee,'active'=>1];
                    $changeType='created';
                    $reason=null;
                } else {
                    $previous=[
                        'name'=>(string)$existing['name'],
                        'service_code'=>$existing['service_code'],
                        'duration_minutes'=>(int)$existing['duration_minutes'],
                        'fee_irr'=>(int)$existing['fee_irr'],
                        'active'=>(int)$existing['active'],
                    ];
                    $next=['name'=>$name,'service_code'=>$code,'duration_minutes'=>(int)$duration,
                        'fee_irr'=>(int)$fee,'active'=>(int)$existing['active']];
                    if($previous===$next){
                        $pdo->commit();
                        return;
                    }
                    $reason=self::changeReason((string)($input['reason']??''));
                    $changeType='updated';
                    $this->database->query(
                        'UPDATE service_types SET name=?,service_code=?,duration_minutes=?,fee_irr=? WHERE id=? AND organization_id=?',
                        [$name,$code,$duration,$fee,$id,$org]
                    );
                }
            } else {
                $previous=[
                    'name'=>(string)$existing['name'],
                    'service_code'=>$existing['service_code'],
                    'duration_minutes'=>(int)$existing['duration_minutes'],
                    'fee_irr'=>(int)$existing['fee_irr'],
                    'active'=>(int)$existing['active'],
                ];
                $next=$previous;
                $next['active']=$action==='service_enable'?1:0;
                if($previous['active']===$next['active']){
                    $pdo->commit();
                    return;
                }
                $reason=self::changeReason((string)($input['reason']??''));
                if($action==='service_disable'){
                    $now=(new \\DateTimeImmutable('now',new \\DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s');
                    $confirmed=$this->database->query(
                        "SELECT 1 FROM bookings b JOIN slots s ON s.id=b.slot_id
                         WHERE b.service_id=? AND s.organization_id=? AND b.status='confirmed'
                           AND TIMESTAMP(s.slot_date,s.end_time)>? LIMIT 1",
                        [$id,$org,$now]
                    )->fetchColumn();
                    $held=$this->database->query(
                        "SELECT 1 FROM booking_payment_intents i JOIN slots s ON s.id=i.slot_id
                         WHERE i.service_id=? AND i.organization_id=? AND i.purpose='booking'
                           AND i.capacity_reserved=1 AND i.paid_at IS NULL
                           AND i.status IN ('held','requesting','awaiting','verifying','review')
                           AND TIMESTAMP(s.slot_date,s.end_time)>? LIMIT 1",
                        [$id,$org,$now]
                    )->fetchColumn();
                    if($confirmed!==false || $held!==false)
                        \\abort(409,'این خدمت دارای نوبت آینده یا پرداخت رزروشده است؛ ابتدا آن‌ها را تعیین تکلیف کنید.');
                }
                $changeType=$action==='service_enable'?'enabled':'disabled';
                $this->database->query(
                    'UPDATE service_types SET active=? WHERE id=? AND organization_id=?',
                    [$next['active'],$id,$org]
                );
            }

            $this->database->query(
                'INSERT INTO service_type_change_history
                 (organization_id,service_id,previous_name,new_name,previous_service_code,new_service_code,
                  previous_duration_minutes,new_duration_minutes,previous_fee_irr,new_fee_irr,
                  previous_active,new_active,change_type,reason,changed_by)
                 VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$org,$id,$previous['name']??null,$next['name'],$previous['service_code']??null,$next['service_code'],
                 $previous['duration_minutes']??null,$next['duration_minutes'],$previous['fee_irr']??null,
                 $next['fee_irr'],$previous['active']??null,$next['active'],$changeType,$reason,(int)$actor['id']]
            );
            \\audit($action,$org,[
                'service_id'=>$id,'previous'=>$previous,'new'=>$next,
                'change_type'=>$changeType,'reason'=>$reason
            ]);
            $pdo->commit();
        } catch(\\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }

    private static function changeReason(string $reason): string
    {
        $reason=trim($reason);
        $length=preg_match_all('/./us',$reason);
        if($length===false||$length<5||$length>500)
            \\abort(422,'برای اصلاح یا تغییر وضعیت خدمت، شرح ۵ تا ۵۰۰ نویسه‌ای الزامی است.');
        return $reason;
    }
}
