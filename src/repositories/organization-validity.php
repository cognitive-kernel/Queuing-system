<?php
declare(strict_types=1);

function refreshOrganizationValidity(): int
{
    return query('UPDATE organizations SET is_active=manual_enabled WHERE is_active<>manual_enabled')->rowCount();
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
        $end=$unlimited?null:$until;
        query('UPDATE organizations SET valid_from=?,valid_until=?,is_active=manual_enabled WHERE id=?',[$from,$end,$org]);
        audit('organization.validity_changed',$org,['valid_from'=>$from,'valid_until'=>$end]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function organizationAcceptsBookings(int $org): bool
{
    $today=date('Y-m-d');
    return (bool)query('SELECT 1 FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.id=? AND o.is_active=1 AND (o.valid_from IS NULL OR o.valid_from<=?) AND (o.valid_until IS NULL OR o.valid_until>=?) AND (o.parent_id IS NULL OR (p.is_active=1 AND (p.valid_from IS NULL OR p.valid_from<=?) AND (p.valid_until IS NULL OR p.valid_until>=?)))',[$org,$today,$today,$today,$today])->fetchColumn();
}
