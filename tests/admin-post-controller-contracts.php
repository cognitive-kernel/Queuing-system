<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/src/Application/Controller/AdminController.php');
$handler = file_get_contents($root . '/src/Application/Controller/AdminPostController.php');
$factory = file_get_contents($root . '/src/Application/Controller/ControllerFactory.php');
$manageController = file_get_contents($root . '/src/Application/Controller/ManageController.php');
$identity = file_get_contents($root . '/src/core/identity.php');


if (!str_contains($manageController, 'private readonly \\Closure $databaseFactory')
    || !str_contains($manageController, 'requireManage($org, $database)')
    || !str_contains($manageController, 'findOrg($org, $database)')
    || !str_contains($identity, 'function requireManage(int $orgId, ?\\Queue\\Infrastructure\\Database $database = null)')
    || !str_contains($identity, 'function superadmin(?\\Queue\\Infrastructure\\Database $database = null)')
    || !str_contains($controller, 'private readonly \\Closure $databaseFactory')
    || !str_contains($handler, 'private readonly \\Closure $databaseFactory')
    || str_contains($controller, 'fromCurrentConnection()')
    || str_contains($handler, 'fromCurrentConnection()')
    || str_contains($controller, '\\db()')
    || str_contains($handler, '\\db()')
    || str_contains($controller, 'new \\Queue\\Infrastructure\\Database')
    || str_contains($handler, 'new \\Queue\\Infrastructure\\Database')
    || !str_contains($factory, "'admin' => new AdminController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))")) {
    throw new RuntimeException('M01 admin controllers must receive one lazy Database factory from ControllerFactory');
}

if (!str_contains($controller, 'superadmin($this->database())')
    || !str_contains($controller, 'new AdminPostController(fn (): Database => $this->database()))->handle()')) {
    throw new RuntimeException('Admin controller must authorize superadmin before delegating POST');
}

if (str_contains($controller, 'checkCsrf()') || str_contains($controller, "rateLimit('admin'")) {
    throw new RuntimeException('Admin POST guards must be owned by AdminPostController');
}

$auth = strpos($controller, 'superadmin($this->database())');
$controllerDatabase = strpos($controller, '$this->database()');
$csrf = strpos($handler, 'checkCsrf();');
$rate = strpos($handler, "rateLimit('admin', 60, 3600)");
$allowlist = strpos($handler, 'in_array($action,');
$handlerDatabase = strpos($handler, '$this->database()');
if ($auth === false || $controllerDatabase === false || $controllerDatabase < $auth
    || $csrf === false || $rate === false || $allowlist === false || $handlerDatabase === false
    || !($csrf < $rate && $rate < $allowlist && $allowlist < $handlerDatabase)) {
    throw new RuntimeException('Admin and manage authorization must share the request Database; POST validation precedes further database work');
}

foreach (['org', 'manager', 'subscription_refund', 'subscription_attach_authority', 'subscription_retry', 'subscription_plan', 'validity', 'toggle'] as $action) {
    if (!str_contains($handler, '$action === \'' . $action . '\'')) {
        throw new RuntimeException('Missing admin POST action: ' . $action);
    }
}
foreach (['createOrganization', 'createManager', 'recordRefund', 'attachAuthority', 'retryPayment', 'savePlan', 'saveValidity', 'toggleOrganization'] as $operation) {
    if (!str_contains($handler, $operation)) {
        throw new RuntimeException('Admin operation moved or lost: ' . $operation);
    }
}

echo "Superadmin authorization, lazy Database creation, CSRF/rate-limit ordering and all admin mutation actions verified\n";
