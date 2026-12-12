<?php
declare(strict_types=1);
  $u=requireUser();$title='داشبورد';
require_once dirname(__DIR__).'/repositories/customer-bookings.php';
$organizations=managingOrgs((int)$u['id']);
$rows=customerBookings((int)$u['id']);
require dirname(__DIR__).'/views/dashboard.php';
