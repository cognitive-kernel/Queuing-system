<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$controller=file_get_contents($root.'/src/Application/Controller/SubscriptionController.php');
$return=file_get_contents($root.'/src/Application/Controller/SubscriptionReturnController.php');
$factory=file_get_contents($root.'/src/Application/Controller/ControllerFactory.php');
$assert=static function(bool $ok,string $message): void {
    if(!$ok)throw new RuntimeException('Subscription request Database contract: '.$message);
};
$assert(str_contains($controller,'private readonly \\Closure $databaseFactory'),'subscription controller must receive a lazy factory');
$assert(!str_contains($controller,'fromCurrentConnection')&&!str_contains($controller,'new \\Queue\\Infrastructure\\Database('),'subscription controller must not create hidden connections');
$assert(str_contains($controller,'new SubscriptionRecordsRepository($database)'),'subscription reads must use the request Database');
$assert(str_contains($controller,'new SubscriptionService($database,new ZarinpalGateway())'),'subscription checkout must reuse the same request Database');
$assert(strpos($controller,'($this->databaseFactory)()')<strpos($controller,'\\requireUser($database)'),'authenticate through the request Database without opening a hidden connection');
$assert(str_contains($return,'private readonly \\Closure $databaseFactory'),'payment return must receive a lazy factory');
$assert(!str_contains($return,'new \\Queue\\Infrastructure\\Database('),'payment return must not create hidden connections');
$assert(strpos($return,"preg_match('/^[a-f0-9]{64}$/D'")<strpos($return,'($this->databaseFactory)()'),'validate callback identifiers before opening the Database');
$assert(str_contains($return,'new SubscriptionService($database,new ZarinpalGateway())'),'payment confirmation must use the injected Database');
$assert(str_contains($factory,"'subscription' => new SubscriptionController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))"),'subscription factory wiring');
$assert(str_contains($factory,"'subscription-return' => new SubscriptionReturnController(static fn() => new \\Queue\\Infrastructure\\Database(\\db()))"),'payment return factory wiring');
echo "M20 subscription controllers use one lazy request-scoped Database after guards\\n";
echo "M20 subscription controllers use one lazy request-scoped Database after guards\n";