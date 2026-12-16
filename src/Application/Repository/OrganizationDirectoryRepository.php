<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M01: tenant-scoped management lists and globally authorized organization administration. */
final class OrganizationDirectoryRepository
{
    public function __construct(private readonly Database $database) {}
    public static function fromCurrentConnection(): self {return new self(new Database(\db()));}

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
