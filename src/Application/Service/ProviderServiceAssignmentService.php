<?php
declare(strict_types=1);

namespace Queue\\Service;

use Queue\\Infrastructure\\Database;

/** M04: authorize provider-specific service pricing and retain immutable change history. */
final class ProviderServiceAssignmentService
{
    public function __construct(private readonly Database $database) {}

    public function save(int $org,array $input): void
    {
        $actor=\\requireManage($org);
        $provider=filter_var($input['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $service=filter_var($input['service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $raw=$input['fee_override_irr']??null;
        $fee=$raw===''?null:filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000000]]);
        $active=$input['active']??null;
        if(!$provider||!$service||$fee===false||!in_array($active,['0','1'],true))
            \\abort(422,'تنظیمات خدمت نامعتبر است.');
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            if($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \\abort(404,'مجموعه یافت نشد.');
            if(!$this->database->query(
                    'SELECT id FROM service_providers WHERE id=? AND organization_id=? FOR UPDATE',[$provider,$org]
                )->fetchColumn()
             || !$this->database->query(
                    'SELECT id FROM service_types WHERE id=? AND organization_id=? FOR UPDATE',[$service,$org]
                )->fetchColumn())
                \\abort(404,'خدمت یا ارائه‌دهنده یافت نشد.');

            $existing=$this->database->query(
                'SELECT fee_override_irr,active FROM provider_services
                 WHERE provider_id=? AND service_id=? FOR UPDATE',
                [$provider,$service]
            )->fetch();
            $previousFee=$existing ? ($existing['fee_override_irr']===null?null:(int)$existing['fee_override_irr']) : null;
            $previousActive=$existing ? (int)$existing['active'] : null;
            $nextFee=$fee===false?null:($fee===null?null:(int)$fee);
            $nextActive=(int)$active;
            $changed=!$existing || $previousFee!==$nextFee || $previousActive!==$nextActive;

            if(!$changed) {
                $pdo->commit();
                return;
            }

            // Do not disable a provider/service pair while future confirmed
            // bookings or unresolved payment holds still depend on it.
            if($nextActive===0){
                $now=(new \\DateTimeImmutable('now',new \\DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s');
                $confirmed=$this->database->query(
                    "SELECT 1 FROM bookings b
                     JOIN slots s ON s.id=b.slot_id
                     WHERE b.service_id=? AND s.organization_id=?
                       AND b.status='confirmed'
                       AND TIMESTAMP(s.slot_date,s.end_time)>?
                       AND COALESCE(
                         (SELECT a.provider_id FROM booking_provider_assignments a
                          WHERE a.booking_id=b.id ORDER BY a.id DESC LIMIT 1),
                         b.provider_id)=? LIMIT 1",
                    [$service,$org,$now,$provider]
                )->fetchColumn();
                $held=$this->database->query(
                    "SELECT 1 FROM booking_payment_intents i
                     JOIN slots s ON s.id=i.slot_id
                     WHERE i.service_id=? AND i.organization_id=? AND i.provider_id=?
                       AND i.purpose='booking' AND i.capacity_reserved=1
                       AND i.status IN ('held','requesting','awaiting','verifying','review')
                       AND i.paid_at IS NULL
                       AND TIMESTAMP(s.slot_date,s.end_time)>? LIMIT 1",
                    [$service,$org,$provider,$now]
                )->fetchColumn();
                if($confirmed!==false || $held!==false)
                    \\abort(409,'این خدمت دارای نوبت یا پرداخت رزروشده آینده برای ارائه‌دهنده است.');
            }

            $reason=trim((string)($input['reason']??''));
            if($existing) {
                $length=preg_match_all('/./us',$reason);
                if($length===false||$length<5||$length>500)
                    \\abort(422,'برای اصلاح تعرفه یا وضعیت، شرح تغییر بین ۵ تا ۵۰۰ نویسه الزامی است.');
                $changeType='updated';
            } else {
                $length=preg_match_all('/./us',$reason);
                if($length===false||$length>500||($length>0&&$length<5))
                    \\abort(422,'شرح ثبت اولیه باید حداکثر ۵۰۰ نویسه و در صورت درج حداقل ۵ نویسه باشد.');
                $reason=$reason===''?null:$reason;
                $changeType='created';
            }

            if($existing) {
                $this->database->query(
                    'UPDATE provider_services SET fee_override_irr=?,active=? WHERE provider_id=? AND service_id=?',
                    [$nextFee,$nextActive,$provider,$service]
                );
            } else {
                $this->database->query(
                    'INSERT INTO provider_services(provider_id,service_id,fee_override_irr,active) VALUES(?,?,?,?)',
                    [$provider,$service,$nextFee,$nextActive]
                );
            }
            $this->database->query(
                'INSERT INTO provider_service_assignment_history
                 (organization_id,provider_id,service_id,previous_fee_override_irr,new_fee_override_irr,
                  previous_active,new_active,change_type,reason,changed_by)
                 VALUES(?,?,?,?,?,?,?,?,?,?)',
                [$org,$provider,$service,$previousFee,$nextFee,$previousActive,$nextActive,
                 $changeType,$reason,(int)$actor['id']]
            );
            \\audit('provider_service.save',$org,[
                'provider_id'=>$provider,'service_id'=>$service,
                'previous_fee_override_irr'=>$previousFee,'fee_override_irr'=>$nextFee,
                'previous_active'=>$previousActive,'active'=>$nextActive,
                'change_type'=>$changeType,'reason'=>$reason
            ]);
            $pdo->commit();
        } catch(\\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
