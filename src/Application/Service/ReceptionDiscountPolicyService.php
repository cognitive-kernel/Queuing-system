<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\ReceptionAccountRepository;

/** M09: tenant-scoped reception discount policy with serialized writes and audit. */
final class ReceptionDiscountPolicyService
{
    public function __construct(private readonly Database $database) {}

    public function save(int $org, array $input): void
    {
        \requireManage($org);
        $percent=filter_var($input['max_percent']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);
        $direct=filter_var($input['direct_percent']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);
        if($percent===false || $direct===false || $direct>$percent)
            \abort(422,'سقف تخفیف یا اختیار مستقیم نامعتبر است.');
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            (new ReceptionAccountRepository($this->database))->context($org,true);
            $this->database->query(
                'INSERT INTO reception_discount_policies(organization_id,max_percent,direct_percent) VALUES(?,?,?) ON DUPLICATE KEY UPDATE max_percent=VALUES(max_percent),direct_percent=VALUES(direct_percent)',
                [$org,$percent,$direct]
            );
            \audit('reception.discount_policy',$org,['max_percent'=>$percent,'direct_percent'=>$direct]);
            $pdo->commit();
        } catch(\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
