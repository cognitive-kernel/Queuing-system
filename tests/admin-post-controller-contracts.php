<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$controller=file_get_contents($root.'/src/Application/Controller/AdminController.php');
$handler=file_get_contents($root.'/src/Application/Controller/AdminPostController.php');
if(!str_contains($controller,'private readonly Database $database')
 || !str_contains($handler,'private readonly Database $database')
 || str_contains($controller,'fromCurrentConnection()')
 || str_contains($handler,'fromCurrentConnection()')
 || str_contains($handler,'\\db()')
 || str_contains($handler,'new \\Queue\\Infrastructure\\Database')){
 throw new RuntimeException('M01 admin GET/POST controllers must reuse the route-injected database');
}
if(!str_contains($controller,'superadmin();') || !str_contains($controller,'new AdminPostController($this->database))->handle()')) {
    throw new RuntimeException('Admin controller must authorize superadmin before delegating POST');
}
if(str_contains($controller,'checkCsrf()') || str_contains($controller,"rateLimit('admin'")) {
    throw new RuntimeException('Admin POST guards must be owned by AdminPostController');
}
$csrf=strpos($handler,'checkCsrf();');
$rate=strpos($handler,"rateLimit('admin',60,3600)");
$dispatch=strpos($handler,"if(\$action==='org')");
if($csrf===false || $rate===false || $dispatch===false || !($csrf<$rate && $rate<$dispatch)) {
    throw new RuntimeException('Admin POST must apply CSRF and rate limit before action dispatch');
}
foreach(['org','manager','subscription_refund','subscription_attach_authority','subscription_retry','subscription_plan','validity','toggle'] as $action) {
    if(!str_contains($handler,"action==='$action'")) {
        throw new RuntimeException('Missing admin POST action: '.$action);
    }
}
foreach(['createOrganization','createManager','recordRefund','attachAuthority','retryPayment','savePlan','saveValidity','toggleOrganization'] as $operation) {
    if(!str_contains($handler,$operation)) throw new RuntimeException('Admin operation moved or lost: '.$operation);
}
echo "Superadmin POST delegation, guard ordering and all mutation actions verified\n";
