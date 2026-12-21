<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/src/core/init.php';
$database=new \Queue\Infrastructure\Database(db());
$repository=new \Queue\Repository\OrganizationDirectoryRepository($database);
echo 'Updated organizations: '.$repository->refreshValidity().PHP_EOL;
