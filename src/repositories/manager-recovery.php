<?php
declare(strict_types=1);

function issueManagerRecovery(string $username, string $hash): bool
{
    return query('UPDATE users SET password_hash=?, must_change_password=1, recovery_expires_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE) WHERE username=? AND is_active=1 AND (is_superadmin=1 OR EXISTS(SELECT 1 FROM organization_users WHERE user_id=users.id))', [$hash,$username])->rowCount()===1;
}
