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
