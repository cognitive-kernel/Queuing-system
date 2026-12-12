<?php
declare(strict_types=1);

function issueManagerRecovery(string $username, string $hash): bool
{
    return query('UPDATE users SET password_hash=? WHERE username=? AND is_active=1 AND (is_superadmin=1 OR EXISTS(SELECT 1 FROM organization_users WHERE user_id=users.id))', [$hash,$username])->rowCount()===1;
}
