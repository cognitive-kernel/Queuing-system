<?php
declare(strict_types=1);
require_once __DIR__.'/autoload.php';
date_default_timezone_set('Asia/Tehran');
require_once __DIR__.'/core/config.php';
require_once __DIR__.'/core/http.php';
require_once __DIR__.'/core/identity.php';
require_once __DIR__.'/repositories/organization-validity.php';
require_once __DIR__.'/core/schedule.php';
require_once __DIR__.'/core/protection.php';
require_once __DIR__.'/core/audit.php';
require_once __DIR__.'/services/booking.php';
