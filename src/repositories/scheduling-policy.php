<?php
declare(strict_types=1);
function schedulingPolicy(int $org): array {
    return query('SELECT * FROM organization_scheduling_policy WHERE organization_id=?',[$org])->fetch() ?: ['horizon_value'=>90,'horizon_unit'=>'day','minimum_notice_minutes'=>0,'gap_minutes'=>0];
}
function schedulingBounds(array $p, DateTimeImmutable $now): array {
    $value=(int)$p['horizon_value'];
    $unit=$p['horizon_unit'];
    if(!in_array($unit,['hour','day','week','month'],true)) throw new LogicException('Invalid horizon');
    $max=$now->modify('+'.$value.' '.$unit);
    return [$now->modify('+'.(int)$p['minimum_notice_minutes'].' minutes'),$max];
}
function saveSchedulingPolicy(int $org,array $input): void {
    requireManage($org);
    $unit=$input['horizon_unit']??'';
    $limits=['hour'=>8760,'day'=>365,'week'=>52,'month'=>12];
    if(!is_string($unit)||!isset($limits[$unit])) abort(422,'واحد زمانی نامعتبر');
    $v=filter_var($input['horizon_value']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>$limits[$unit]]]);
    $notice=filter_var($input['minimum_notice_minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>525600]]);
    $gap=filter_var($input['gap_minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>240]]);
    if($v===false||$notice===false||$gap===false) abort(422,'مقادیر زمان‌بندی نامعتبر');
    $pdo=db();$pdo->beginTransaction();
    try {
        query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        query('INSERT INTO organization_scheduling_policy(organization_id,horizon_value,horizon_unit,minimum_notice_minutes,gap_minutes) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE horizon_value=VALUES(horizon_value),horizon_unit=VALUES(horizon_unit),minimum_notice_minutes=VALUES(minimum_notice_minutes),gap_minutes=VALUES(gap_minutes)',[$org,$v,$unit,$notice,$gap]);
        audit('organization.scheduling_policy',$org,['value'=>$v,'unit'=>$unit,'notice'=>$notice,'gap'=>$gap]);
        $pdo->commit();
    } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
