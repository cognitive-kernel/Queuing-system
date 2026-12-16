<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M01: tenant-scoped management lists and globally authorized organization administration. */
final class OrganizationDirectoryRepository
{
    public function __construct(private readonly Database $database) {}
    public static function fromCurrentConnection(): self {return new self(new Database(\db()));}

    /** Tehran-local validity for parent and child organizations. */
    public function acceptsBookings(int $org): bool {
        $today=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d');
        return (bool)$this->database->query(
            'SELECT 1 FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.id=? AND o.is_active=1 AND (o.valid_from IS NULL OR o.valid_from<=?) AND (o.valid_until IS NULL OR o.valid_until>=?) AND (o.parent_id IS NULL OR (p.is_active=1 AND (p.valid_from IS NULL OR p.valid_from<=?) AND (p.valid_until IS NULL OR p.valid_until>=?)))',
            [$org,$today,$today,$today,$today]
        )->fetchColumn();
    }
    /** Maintenance CLI reconciles cached active flags with manual policy. */
    public function refreshValidity(): int {
        return $this->database->query('UPDATE organizations SET is_active=manual_enabled WHERE is_active<>manual_enabled')->rowCount();
    }
    /** Root-company validity changes are superadmin-only and transactional. */
    public function saveValidity(int $org,array $input): void {
        \superadmin();
        $from=$input['valid_from']??'';
        $until=$input['valid_until']??'';
        $unlimited=($input['unlimited']??'')==='1';
        if(!is_string($from)||!\validDate($from)||(!$unlimited&&(!is_string($until)||!\validDate($until)||$until<$from)))
            \abort(422,'بازه اعتبار نامعتبر است.');
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            if(!$this->database->query('SELECT id FROM organizations WHERE id=? AND parent_id IS NULL FOR UPDATE',[$org])->fetchColumn())
                \abort(404,'شرکت اصلی یافت نشد.');
            $end=$unlimited?null:$until;
            $this->database->query('UPDATE organizations SET valid_from=?,valid_until=?,is_active=manual_enabled WHERE id=?',[$from,$end,$org]);
            \audit('organization.validity_changed',$org,['valid_from'=>$from,'valid_until'=>$end]);
            $pdo->commit();
        }catch(\Throwable $error) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $error;
        }
    }
    public function weeklyRules(int $org): array {
        return $this->database->query('SELECT * FROM weekly_hours WHERE organization_id=? ORDER BY weekday,start_time',[$org])->fetchAll();
    }
    public function dateOverrides(int $org): array {
        return $this->database->query('SELECT * FROM date_overrides WHERE organization_id=? AND work_date>=CURRENT_DATE ORDER BY work_date LIMIT 50',[$org])->fetchAll();
    }
    public function recentBookings(int $org): array {
        return $this->database->query('SELECT b.*,s.slot_date,s.start_time,u.first_name,u.last_name,u.phone FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN users u ON u.id=b.customer_id WHERE s.organization_id=? ORDER BY s.slot_date DESC,s.start_time DESC LIMIT 100',[$org])->fetchAll();
    }
    public function adminOrganizations(): array {
        \superadmin();
        return $this->database->query('SELECT o.*,p.name parent_name FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id ORDER BY o.parent_id,o.name')->fetchAll();
    }
    public function updateIdentity(int $org,string $name,string $description): void {
        \requireManage($org);
        $this->database->query('UPDATE organizations SET name=?,description=? WHERE id=?',[$name,$description,$org]);
    }
}
