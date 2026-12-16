<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\IntegrationPolicyRepository;

/** M01: only a root company may change child SMS/payment inheritance policy. */
final class ChildIntegrationPolicyService
{
    public function __construct(
        private readonly Database $database,
        private readonly IntegrationPolicyRepository $repository
    ) {}

    public static function fromCurrentConnection(): self
    {
        $database=new Database(\db());
        return new self($database,new IntegrationPolicyRepository($database));
    }

    public function save(int $org,array $input): void
    {
        \requireManage($org);
        $context=$this->repository->context($org);
        if($context['parent_id']!==null)\abort(403,'فقط شرکت مادر مجاز است.');
        $sms=$input['sms_child_policy']??null;
        $payment=$input['payment_child_policy']??null;
        if(!in_array($sms,['central','independent','mixed'],true)
         ||!in_array($payment,['central','independent','mixed'],true))
            \abort(422,'سیاست نامعتبر');

        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            // Revalidate root ownership after locking: a child must never gain root powers via a race.
            $parent=$this->database->query(
                'SELECT parent_id FROM organizations WHERE id=? FOR UPDATE',[$org]
            )->fetchColumn();
            if($parent===false)\abort(404,'مجموعه یافت نشد.');
            if($parent!==null)\abort(403,'فقط شرکت مادر مجاز است.');
            $this->database->query(
                'INSERT INTO organization_integrations(organization_id,sms_child_policy,payment_child_policy) VALUES(?,?,?) ON DUPLICATE KEY UPDATE sms_child_policy=VALUES(sms_child_policy),payment_child_policy=VALUES(payment_child_policy)',
                [$org,$sms,$payment]
            );
            \audit('organization.integration_policy',$org,['sms'=>$sms,'payment'=>$payment]);
            $pdo->commit();
        } catch(\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
