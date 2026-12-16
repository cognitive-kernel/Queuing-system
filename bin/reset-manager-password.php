<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__).'/src/core/init.php';
$username = $argv[1] ?? '';
if ($username === '') {
    fwrite(STDERR, "Usage: php bin/reset-manager-password.php USERNAME\n");
    exit(1);
}
$password = bin2hex(random_bytes(24));
db()->beginTransaction();
try {
    $recovery = new \Queue\Repository\ManagerRecoveryRepository(
        new \Queue\Infrastructure\Database(db())
    );
    if (!$recovery->issue($username, password_hash($password, PASSWORD_DEFAULT))) {
        throw new RuntimeException('Active manager not found');
    }
    query('INSERT INTO audit_logs(action,payload_json) VALUES(?,?)', ['manager.password.cli_reset',json_encode(['username'=>$username],JSON_THROW_ON_ERROR)]);
    db()->commit();
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    fwrite(STDERR, "Recovery failed.\n");
    exit(1);
}
fwrite(STDOUT, "New password (share securely): ".$password."\n");
