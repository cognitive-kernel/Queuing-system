<?php
declare(strict_types=1);
ini_set('session.use_strict_mode','1');
ini_set('display_errors','0');
session_name('queue_session');
session_set_cookie_params(['secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
session_start();
require __DIR__.'/core/init.php';
require __DIR__.'/services/sms.php';
require __DIR__.'/services/otp.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com https://www.openstreetmap.org; img-src 'self' data: https://tile.openstreetmap.org; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'");
require __DIR__.'/core/form-helpers.php';
require __DIR__.'/security/captcha.php';
