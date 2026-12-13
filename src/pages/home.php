<?php
declare(strict_types=1);
  $title='مجموعه‌ها';
require_once dirname(__DIR__).'/repositories/directory.php';
$organizations=publicOrganizations();
require dirname(__DIR__).'/views/home.php';
