<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M02 customer accounts: prepared statements and single-purpose persistence. */
final class CustomerAccountRepository
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function createCustomer(string $mobile,string $first,string $last,string $password): int
    {
        $this->database->query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',[$mobile,$mobile,$first,$last,password_hash($password,PASSWORD_DEFAULT)]);
        return (int)$this->database->connection()->lastInsertId();
    }

    public function byLogin(string $login): array|false
    {
        return $this->database->query('SELECT * FROM users WHERE username=? OR phone=? LIMIT 1',[$login,$login])->fetch();
    }

    public function passwordHash(int $id): string
    {
        return (string)$this->database->query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
    }

    /** Customer-only reset; never change managers or superadmins via SMS. */
    public function resetCustomerPassword(string $mobile,string $password): void
    {
        $this->database->query('UPDATE users SET password_hash=? WHERE phone=? AND is_superadmin=0 AND is_active=1 AND NOT EXISTS (SELECT 1 FROM organization_users ou WHERE ou.user_id=users.id)',[password_hash($password,PASSWORD_DEFAULT),$mobile]);
    }

    public function replacePassword(int $id,string $oldHash,string $newHash): bool
    {
        return $this->database->query('UPDATE users SET password_hash=?, must_change_password=0, recovery_expires_at=NULL WHERE id=? AND password_hash=? AND is_active=1 AND (must_change_password=0 OR recovery_expires_at>UTC_TIMESTAMP())',[$newHash,$id,$oldHash])->rowCount()===1;
    }

    public function recoveryValid(int $id): bool
    {
        return (bool)$this->database->query('SELECT 1 FROM users WHERE id=? AND recovery_expires_at>UTC_TIMESTAMP()',[$id])->fetchColumn();
    }
}
