<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M01: public organization discovery and privileged user directory reads/mutations. */
final class DirectoryRepository
{
    public function __construct(private readonly Database $database) {}
    public static function fromCurrentConnection(): self {
        return new self(new Database(\db()));
    }

    public function publicOrganizations(): array {
        $today=date('Y-m-d');
        return $this->database->query('SELECT o.* FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.is_active=1 AND (o.valid_from IS NULL OR o.valid_from<=?) AND (o.valid_until IS NULL OR o.valid_until>=?) AND (o.parent_id IS NULL OR (p.is_active=1 AND (p.valid_from IS NULL OR p.valid_from<=?) AND (p.valid_until IS NULL OR p.valid_until>=?))) ORDER BY o.name LIMIT 100',[$today,$today,$today,$today])->fetchAll();
    }

    public function userDirectory(int $offset): array {
        $offset=max(0,min(100000,$offset));
        // A bounded and integer-normalized OFFSET is the only interpolated value.
        return $this->database->query('SELECT id,username,first_name,last_name,phone,is_active,is_superadmin FROM users ORDER BY id DESC LIMIT 50 OFFSET '.$offset)->fetchAll();
    }

    public function directoryUser(int $id): array|false {
        return $this->database->query('SELECT id,is_superadmin,is_active FROM users WHERE id=?',[$id])->fetch();
    }

    public function toggleDirectoryUser(int $id): void {
        $this->database->query('UPDATE users SET is_active=1-is_active, session_version=session_version+1 WHERE id=? AND is_superadmin=0',[$id]);
    }
}
