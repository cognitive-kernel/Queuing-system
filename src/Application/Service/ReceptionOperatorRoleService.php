<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M09: manage scoped reception/finance operator grants and revocations. */
final class ReceptionOperatorRoleService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function change(int $org,array $input): void
    {
        $actor=\requireManage($org);
        $user=filter_var($input['user_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $role=(string)($input['role']??'');
        $action=(string)($input['operator_action']??'');
        if(!$user||!in_array($role,['reception','finance'],true)
         ||!in_array($action,['grant','revoke'],true))\abort(422,'نقش یا حساب نامعتبر است.');
        if($user===(int)$actor['id'])\abort(422,'مدیر نیازی به نقش عملیاتی جداگانه ندارد.');

        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            if($this->database->query(
                'SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]
            )->fetchColumn()===false)\abort(404,'واحد یافت نشد.');
            $account=$this->database->query(
                'SELECT id,is_active,is_superadmin,must_change_password FROM users WHERE id=? FOR UPDATE',
                [$user]
            )->fetch();
            if(!$account||!(int)$account['is_active']||(int)$account['is_superadmin']
             ||(int)$account['must_change_password'])
                \abort(422,'این حساب برای نقش عملیاتی مجاز نیست.');

            if($action==='grant'){
                $this->database->query(
                    'INSERT INTO reception_operator_roles(organization_id,user_id,role,granted_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE granted_by=VALUES(granted_by)',
                    [$org,$user,$role,$actor['id']]
                );
            } else {
                $this->database->query(
                    'DELETE FROM reception_operator_roles WHERE organization_id=? AND user_id=? AND role=?',
                    [$org,$user,$role]
                );
            }
            \audit('reception.role.'.$action,$org,['user_id'=>$user,'role'=>$role]);
            $pdo->commit();
        } catch(\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }

    public function assigned(int $org): array
    {
        \requireManage($org);
        return $this->database->query(
            'SELECT a.user_id,a.role,u.username,u.first_name,u.last_name FROM reception_operator_roles a JOIN users u ON u.id=a.user_id WHERE a.organization_id=? ORDER BY u.username,a.role',
            [$org]
        )->fetchAll();
    }
}
