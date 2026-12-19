<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M04: authorize and persist provider-specific service price overrides. */
final class ProviderServiceAssignmentService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function save(int $org,array $input): void
    {
        \requireManage($org);
        $provider=filter_var($input['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $service=filter_var($input['service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $raw=$input['fee_override_irr']??null;
        $fee=$raw===''?null:filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000000]]);
        $active=$input['active']??null;
        if(!$provider||!$service||$fee===false||!in_array($active,['0','1'],true))
            \abort(422,'تنظیمات خدمت نامعتبر است.');
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            if($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'مجموعه یافت نشد.');
            if(!$this->database->query(
                    'SELECT id FROM service_providers WHERE id=? AND organization_id=? FOR UPDATE',[$provider,$org]
                )->fetchColumn()
             || !$this->database->query(
                    'SELECT id FROM service_types WHERE id=? AND organization_id=? FOR UPDATE',[$service,$org]
                )->fetchColumn())
                \abort(404,'خدمت یا ارائه‌دهنده یافت نشد.');
            // A disabled provider/service combination would invalidate future
            // confirmed appointments and payment holds that already allocated it.
            // The organization lock serializes this against new allocations.
            if($active==='0'){
                $now=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s');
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
                    \abort(409,'این خدمت دارای نوبت یا پرداخت رزروشده آینده برای ارائه‌دهنده است.');
            }
            $this->database->query(
                'INSERT INTO provider_services(provider_id,service_id,fee_override_irr,active) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE fee_override_irr=VALUES(fee_override_irr),active=VALUES(active)',
                [$provider,$service,$fee,(int)$active]
            );
            \audit('provider_service.save',$org,[
                'provider_id'=>$provider,'service_id'=>$service,'fee_override_irr'=>$fee,'active'=>(int)$active
            ]);
            $pdo->commit();
        } catch(\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
