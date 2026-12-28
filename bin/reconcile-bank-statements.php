<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__).'/src/core/init.php';

$limit = filter_var($argv[1] ?? 5000, FILTER_VALIDATE_INT, [
    'options'=>['min_range'=>1,'max_range'=>5000],
]);
if (!$limit) {
    fwrite(STDERR, "Usage: php bin/reconcile-bank-statements.php [1..5000]\n");
    exit(2);
}

try {
    $db = new \\Queue\\Infrastructure\\Database(db());
    $stats = (new \\Queue\\Service\\BankStatementAutoReconciliationService($db))->run($limit);
    fwrite(STDOUT, json_encode($stats, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Bank statement auto-reconciliation failed: ".$error->getMessage()."\n");
    exit(1);
}
