<?php
declare(strict_types=1);

function refreshOrganizationValidity(): int
{
    $today=(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    // Preserve manual suspension independently of the effective date status.
    return query('UPDATE organizations SET is_active=(manual_enabled=1 AND (valid_from IS NULL OR valid_from<=?) AND (valid_until IS NULL OR valid_until>=?)) WHERE is_active<>(manual_enabled=1 AND (valid_from IS NULL OR valid_from<=?) AND (valid_until IS NULL OR valid_until>=?))',[$today,$today,$today,$today])->rowCount();
}

function saveOrganizationValidity(int $org,array $input): void
{
    superadmin();
    $from=$input['valid_from']??'';$until=$input['valid_until']??'';
    $unlimited=($input['unlimited']??'')==='1';
    if(!is_string($from)||!validDate($from)||(!$unlimited&&(!is_string($until)||!validDate($until)||$until<$from)))abort(422,'بازه اعتبار نامعتبر است.');
    $pdo=db();$pdo->beginTransaction();
    try{
        if(!query('SELECT id FROM organizations WHERE id=? AND parent_id IS NULL FOR UPDATE',[$org])->fetchColumn())abort(404,'شرکت اصلی یافت نشد.');
        $today=date('Y-m-d');$end=$unlimited?null:$until;
        query('UPDATE organizations SET valid_from=?,valid_until=?,is_active=(manual_enabled=1 AND ?<=? AND (? IS NULL OR ?>=?)) WHERE id=?',[$from,$end,$from,$today,$end,$end,$today,$org]);
        audit('organization.validity_changed',$org,['valid_from'=>$from,'valid_until'=>$end]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
