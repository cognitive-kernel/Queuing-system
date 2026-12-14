<?php
declare(strict_types=1);

function changeReceptionOperatorRole(int $org,array $input): void
{
    $actor=requireManage($org);
    $user=filter_var($input['user_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $role=(string)($input['role']??'');
    $action=(string)($input['operator_action']??'');
    if (!$user || !in_array($role,['reception','finance'],true)
        || !in_array($action,['grant','revoke'],true)) abort(422,'نقش یا حساب نامعتبر است.');
    if ($user===(int)$actor['id']) abort(422,'مدیر نیازی به نقش عملیاتی جداگانه ندارد.');
    $pdo=db();
    $pdo->beginTransaction();
    try {
        $unit=query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn();
        if ($unit===false) abort(404,'واحد یافت نشد.');
        $account=query('SELECT id,is_active,is_superadmin,must_change_password FROM users WHERE id=? FOR UPDATE',[$user])->fetch();
        if (!$account || !(int)$account['is_active'] || (int)$account['is_superadmin'] || (int)$account['must_change_password']) {
            abort(422,'این حساب برای نقش عملیاتی مجاز نیست.');
        }
        if ($action==='grant') {
            query('INSERT INTO reception_operator_roles(organization_id,user_id,role,granted_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE granted_by=VALUES(granted_by)',
                [$org,$user,$role,$actor['id']]);
        } else {
            query('DELETE FROM reception_operator_roles WHERE organization_id=? AND user_id=? AND role=?',[$org,$user,$role]);
        }
        audit('reception.role.'.$action,$org,['user_id'=>$user,'role'=>$role]);
        $pdo->commit();
    } catch(Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function assignedReceptionOperators(int $org): array
{
    requireManage($org);
    return query('SELECT a.user_id,a.role,u.username,u.first_name,u.last_name FROM reception_operator_roles a
        JOIN users u ON u.id=a.user_id WHERE a.organization_id=? ORDER BY u.username,a.role',[$org])->fetchAll();
}
