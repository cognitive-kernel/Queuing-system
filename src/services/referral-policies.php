<?php
declare(strict_types=1);
function saveReferralPolicy(int $org,array $input): void {
    requireManage($org);
    $values=[];
    foreach(['enabled','allow_single','allow_group','allow_direct','allow_consent'] as $key){
        $value=$input[$key]??'0';
        if(!in_array($value,['0','1'],true))abort(422,'سیاست ارجاع نامعتبر است.');
        $values[]=(int)$value;
    }
    $pdo=db();$pdo->beginTransaction();
    try{
        query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        query('INSERT INTO organization_referral_policies(organization_id,enabled,allow_single,allow_group,allow_direct,allow_consent) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),allow_single=VALUES(allow_single),allow_group=VALUES(allow_group),allow_direct=VALUES(allow_direct),allow_consent=VALUES(allow_consent)',array_merge([$org],$values));
        audit('referral.policy_saved',$org,['settings'=>$values]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
