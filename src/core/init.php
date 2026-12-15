<?php
declare(strict_types=1);

// Central composition root for web and CLI consumers.
// Keep the original initialization order: autoload, timezone, helpers,
// repositories, then services. Require-once prevents duplicate definitions.
require_once dirname(__DIR__).'/autoload.php';
date_default_timezone_set('Asia/Tehran');
require_once __DIR__.'/config.php';
require_once __DIR__.'/http.php';
require_once __DIR__.'/identity.php';
require_once dirname(__DIR__).'/repositories/organization-validity.php';
require_once __DIR__.'/schedule.php';
require_once __DIR__.'/protection.php';
require_once __DIR__.'/audit.php';
require_once dirname(__DIR__).'/services/booking.php';
