<?php
declare(strict_types=1);
function createCustomer(string $mobile,string $first,string $last,string $password): int {
    query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',[$mobile,$mobile,$first,$last,password_hash($password,PASSWORD_DEFAULT)]);
    return (int)db()->lastInsertId();
}
function accountByLogin(string $login): array|false {
    return query('SELECT * FROM users WHERE username=? OR phone=? LIMIT 1',[$login,$login])->fetch();
}
function accountPasswordHash(int $id): string {
    return (string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
}
function resetCustomerPassword(string $mobile,string $password): void {
    query('UPDATE users SET password_hash=? WHERE phone=? AND is_superadmin=0 AND is_active=1 AND NOT EXISTS (SELECT 1 FROM organization_users ou WHERE ou.user_id=users.id)',[password_hash($password,PASSWORD_DEFAULT),$mobile]);
}

function replaceAccountPassword(int $id,string $oldHash,string $newHash): bool {
 return query('UPDATE users SET password_hash=?, must_change_password=0, recovery_expires_at=NULL WHERE id=? AND password_hash=? AND is_active=1 AND (must_change_password=0 OR recovery_expires_at>UTC_TIMESTAMP())',[$newHash,$id,$oldHash])->rowCount()===1;
}

function accountRecoveryValid(int $id): bool {
 return (bool)query('SELECT 1 FROM users WHERE id=? AND recovery_expires_at>UTC_TIMESTAMP()',[$id])->fetchColumn();
}
