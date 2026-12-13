<?php
declare(strict_types=1);

function captchaEnabled(): bool
{
    return config('CAPTCHA_SITE_KEY') !== '' && config('CAPTCHA_SECRET_KEY') !== '';
}

function captchaAction(): string
{
    $route = $_GET['route'] ?? 'home';
    return is_string($route) && preg_match('/^[a-z-]{1,32}$/D', $route) ? $route : 'home';
}

function captchaWidget(): string
{
    if (!captchaEnabled()) {
        return '';
    }
    return '<div class="cf-turnstile" data-sitekey="'.esc(config('CAPTCHA_SITE_KEY')).'" data-action="'.esc(captchaAction()).'"></div>';
}

function verifyCaptcha(): void
{
    if (!captchaEnabled()) {
        if (config('APP_ENV', 'production') !== 'development') {
            abort(503, 'سرویس حفاظت امنیتی تنظیم نشده است.');
        }
        return;
    }
    $token = $_POST['cf-turnstile-response'] ?? '';
    if (!is_string($token) || $token === '' || strlen($token) > 2048) {
        abort(422, 'تأیید امنیتی لازم است.');
    }
    $host = config('CAPTCHA_HOSTNAME');
    if ($host === '') {
        abort(503, 'تنظیمات حفاظت امنیتی ناقص است.');
    }
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query(['secret' => config('CAPTCHA_SECRET_KEY'), 'response' => $token]),
        'timeout' => 6,
        'follow_location' => 0,
        'max_redirects' => 0,
    ]]);
    $raw = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $context);
    if ($raw === false) {
        abort(503, 'سرویس حفاظت امنیتی موقتاً در دسترس نیست.');
    }
    $data = json_decode($raw, true);
    // Booking form is rendered on book and submitted to reserve.
    $expected = captchaAction() === 'reserve' ? 'book' : captchaAction();
    if (!is_array($data) || ($data['success'] ?? false) !== true
        || strcasecmp((string)($data['hostname'] ?? ''), $host) !== 0
        || ($data['action'] ?? '') !== $expected) {
        abort(422, 'تأیید امنیتی ناموفق است.');
    }
}
