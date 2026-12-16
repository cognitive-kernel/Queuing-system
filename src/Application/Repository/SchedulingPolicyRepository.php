<?php
declare(strict_types=1);

namespace Queue\Repository;

use DateTimeImmutable;
use LogicException;
use Queue\Infrastructure\Database;

/** M03: tenant scheduling read/write and horizon calculations. */
final class SchedulingPolicyRepository
{
    public function __construct(private readonly Database $database) {}

    public function forOrganization(int $org): array
    {
        return $this->database->query(
            'SELECT * FROM organization_scheduling_policy WHERE organization_id=?',[$org]
        )->fetch() ?: ['horizon_value'=>90,'horizon_unit'=>'day','minimum_notice_minutes'=>0,'gap_minutes'=>0];
    }

    public static function bounds(array $p,DateTimeImmutable $now): array
    {
        $value=(int)$p['horizon_value'];
        $unit=$p['horizon_unit'];
        if(!in_array($unit,['hour','day','week','month'],true))throw new LogicException('Invalid horizon');
        $max=$now->modify('+'.$value.' '.$unit);
        return [$now->modify('+'.(int)$p['minimum_notice_minutes'].' minutes'),$max];
    }

    public function save(int $org,array $input): void
    {
        \requireManage($org);
        $unit=$input['horizon_unit']??'';
        $limits=['hour'=>8760,'day'=>365,'week'=>52,'month'=>12];
        if(!is_string($unit)||!isset($limits[$unit]))\abort(422,'واحد زمانی نامعتبر');
        $v=filter_var($input['horizon_value']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>$limits[$unit]]]);
        $notice=filter_var($input['minimum_notice_minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>525600]]]);
        $gap=filter_var($input['gap_minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>240]]]);
        if($v===false||$notice===false||$gap===false)\abort(422,'مقادیر زمان‌بندی نامعتبر');
        $pdo=$this->database->connection();$pdo->beginTransaction();
        try{
            if($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'مجموعه یافت نشد.');
            $this->database->query(
                'INSERT INTO organization_scheduling_policy(organization_id,horizon_value,horizon_unit,minimum_notice_minutes,gap_minutes) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE horizon_value=VALUES(horizon_value),horizon_unit=VALUES(horizon_unit),minimum_notice_minutes=VALUES(minimum_notice_minutes),gap_minutes=VALUES(gap_minutes)',
                [$org,$v,$unit,$notice,$gap]);
            \audit('organization.scheduling_policy',$org,['value'=>$v,'unit'=>$unit,'notice'=>$notice,'gap'=>$gap]);
            $pdo->commit();
        }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
}
