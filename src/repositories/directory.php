<?php
declare(strict_types=1);
function publicOrganizations(): array {
    return query('SELECT o.* FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.is_active=1 AND (o.parent_id IS NULL OR p.is_active=1) ORDER BY o.name LIMIT 100')->fetchAll();
}
function userDirectory(int $offset): array {
    $offset=max(0,min(100000,$offset));
    return query('SELECT id,username,first_name,last_name,phone,is_active,is_superadmin FROM users ORDER BY id DESC LIMIT 50 OFFSET '.$offset)->fetchAll();
}

function directoryUser(int $id): array|false {
    return query('SELECT id,is_superadmin,is_active FROM users WHERE id=?',[$id])->fetch();
}
function toggleDirectoryUser(int $id): void {
    query('UPDATE users SET is_active=1-is_active, session_version=session_version+1 WHERE id=? AND is_superadmin=0',[$id]);
}
