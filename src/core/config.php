<?php
declare(strict_types=1);
function config(string $name, ?string $default = null): string {
    $value = getenv($name);
    if ($value !== false) return (string)$value;
    static $local = null;
    if ($local === null) {
        $local = [];
        $path = dirname(__DIR__, 2).'/.env';
        if (is_readable($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                if (!preg_match('/^\s*([A-Z][A-Z0-9_]*)\s*=(.*)$/D', $line, $match)) continue;
                $local[$match[1]] = trim($match[2]);
            }
        }
    }
    return $local[$name] ?? $default ?? '';
}
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host='.config('DB_HOST','127.0.0.1').';port='.config('DB_PORT','3306').';dbname='.config('DB_NAME','queuing_system').';charset=utf8mb4';
    $pdo = new PDO($dsn, config('DB_USER'), config('DB_PASS'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}
function query(string $sql, array $params = []): PDOStatement {
    return (new \Queue\Infrastructure\Database(db()))->query($sql, $params);
}
