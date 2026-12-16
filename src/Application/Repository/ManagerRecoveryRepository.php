<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/**
 * Password resets for active manager/superadmin accounts only.
 * All password hashing, audit records and transaction boundaries remain in the CLI caller.
 */
final class ManagerRecoveryRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    public function issue(string $username, string $passwordHash): bool
    {
        return $this->database->query(
            'UPDATE users SET password_hash=?, must_change_password=1, recovery_expires_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE) WHERE username=? AND is_active=1 AND (is_superadmin=1 OR EXISTS(SELECT 1 FROM organization_users WHERE user_id=users.id))',
            [$passwordHash, $username]
        )->rowCount() === 1;
    }
}
