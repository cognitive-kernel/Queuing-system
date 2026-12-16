<?php
declare(strict_types=1);

// Isolated M15/M06 manager password reset repository test: no database or SMS provider.
require dirname(__DIR__).'/src/autoload.php';

final class FakeResetStatement extends PDOStatement
{
    public array $parameters = [];
    public function execute(?array $params = null): bool
    {
        $this->parameters = $params ?? [];
        return true;
    }
    public function rowCount(): int
    {
        return $GLOBALS['reset_affected_rows'];
    }
}
final class FakeResetConnection extends PDO
{
    public ?FakeResetStatement $statement = null;
    public string $sql = '';
    public function __construct() {}
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->sql = $query;
        $this->statement = new FakeResetStatement();
        return $this->statement;
    }
}
function checkReset(bool $ok, string $reason): void
{
    if (!$ok) throw new RuntimeException('Manager reset repository: '.$reason);
}
$pdo = new FakeResetConnection();
$recovery = new \Queue\Repository\ManagerRecoveryRepository(
    new \Queue\Infrastructure\Database($pdo)
);
$GLOBALS['reset_affected_rows'] = 1;
checkReset($recovery->issue('manager.name', 'hashed-secret') === true,
    'Active administrator reset returns success only after one updated row');
checkReset($pdo->statement?->parameters === ['hashed-secret', 'manager.name'],
    'Credentials must be bound, never interpolated into SQL');
checkReset(str_contains($pdo->sql, 'must_change_password=1')
    && str_contains($pdo->sql, 'INTERVAL 30 MINUTE')
    && str_contains($pdo->sql, 'is_active=1')
    && str_contains($pdo->sql, 'is_superadmin=1 OR EXISTS(')
    && str_contains($pdo->sql, 'organization_users WHERE user_id=users.id')
    && !str_contains($pdo->sql, 'hashed-secret')
    && !str_contains($pdo->sql, 'manager.name'),
    'Reset SQL retains short recovery expiry, administrator restriction and parameterization');
$GLOBALS['reset_affected_rows'] = 0;
checkReset($recovery->issue('inactive-or-unknown', 'another-hash') === false,
    'No matching active manager cannot obtain a reset credential');
checkReset($pdo->statement?->parameters === ['another-hash', 'inactive-or-unknown'],
    'Subsequent resets still use bound parameters');
$cli=file_get_contents(dirname(__DIR__).'/bin/reset-manager-password.php');
checkReset(str_contains($cli, 'ManagerRecoveryRepository')
    && str_contains($cli, 'password_hash($password, PASSWORD_DEFAULT)')
    && str_contains($cli, "db()->beginTransaction()")
    && str_contains($cli, "manager.password.cli_reset")
    && str_contains($cli, "db()->rollBack()")
    && !str_contains($cli, '/repositories/manager-recovery.php'),
    'CLI retains hashing, transaction, audit, rollback and module repository');
echo "M15 direct manager recovery repository, parameter safety and CLI contracts passed\n";
