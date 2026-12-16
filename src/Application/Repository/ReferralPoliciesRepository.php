<?php
declare(strict_types=1);
namespace Queue\Repository;
use Queue\Infrastructure\Database;
final class ReferralPoliciesRepository {
    public function __construct(private readonly Database $database) {}
    /** Centralize the legacy database helper outside HTTP controllers. */
    public static function fromCurrentConnection(): self {
        return new self(new Database(\db()));
    }
    public function policy(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT enabled,allow_single,allow_group,allow_direct,allow_consent FROM organization_referral_policies WHERE organization_id=?',[$org])->fetch() ?: array_fill_keys(['enabled','allow_single','allow_group','allow_direct','allow_consent'],0);
    }
    /** Validated and authorized via ReferralPolicyService. */
    public function save(int $org,array $values): void {
        $pdo=$this->database->connection();$pdo->beginTransaction();
        try {
            if($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)\abort(404,'مجموعه یافت نشد.');
            $this->database->query('INSERT INTO organization_referral_policies(organization_id,enabled,allow_single,allow_group,allow_direct,allow_consent) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),allow_single=VALUES(allow_single),allow_group=VALUES(allow_group),allow_direct=VALUES(allow_direct),allow_consent=VALUES(allow_consent)',array_merge([$org],$values));
            \audit('referral.policy_saved',$org,['settings'=>$values]);$pdo->commit();
        }catch(\Throwable $error){if($pdo->inTransaction())$pdo->rollBack();throw $error;}
    }
}
