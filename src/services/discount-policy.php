<?php
declare(strict_types=1);
function saveDiscountPolicy(int $org,array $input): void
{
    requireManage($org);
    $percent=filter_var($input['max_percent']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);
    if($percent===false) abort(422,'سقف تخفیف نامعتبر است.');
    $pdo=db();$pdo->beginTransaction();
    try {
        $repo=new \Queue\Repository\ReceptionAccountRepository(new \Queue\Infrastructure\Database($pdo));
        $repo->context($org,true);
        query('INSERT INTO reception_discount_policies(organization_id,max_percent) VALUES(?,?) ON DUPLICATE KEY UPDATE max_percent=VALUES(max_percent)',[$org,$percent]);
        audit('reception.discount_policy',$org,['max_percent'=>$percent]);
        $pdo->commit();
    } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
