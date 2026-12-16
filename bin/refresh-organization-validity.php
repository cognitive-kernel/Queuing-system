<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/src/core/init.php';
echo 'Updated organizations: '.\Queue\Repository\OrganizationDirectoryRepository::fromCurrentConnection()->refreshValidity().PHP_EOL;
