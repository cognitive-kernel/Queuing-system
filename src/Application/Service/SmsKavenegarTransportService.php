<?php
declare(strict_types=1);

namespace Queue\Service;

/** M07: owned SMS transport module, no implicit redirects or swallowed failure. */
final class SmsKavenegarTransportService
{
public function send(string $mobile, string $code): void
{
    $key = \config('KAVENEGAR_API_KEY');
    $template = \config('KAVENEGAR_TEMPLATE');
    if (!preg_match('/^[A-Za-z0-9]{20,200}$/D', $key)
        || !preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $template)) {
        \abort(503, 'تنظیمات سرویس پیامک ناقص است.');
    }
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query(['receptor' => $mobile, 'token' => $code, 'template' => $template]),
        'timeout' => 8,
        'follow_location' => 0,
        'max_redirects' => 0,
        'ignore_errors' => true,
    ]]);
    $raw = @file_get_contents('https://api.kavenegar.com/v1/'.$key.'/verify/lookup.json', false, $context);
    $response = $raw === false ? null : json_decode($raw, true);
    if (!preg_match('/^HTTP\/\S+ 2\d\d\b/', $http_response_header[0] ?? '')
        || !is_array($response) || (int)($response['return']['status'] ?? 0) !== 200) {
        \abort(503, 'ارسال پیامک ناموفق بود.');
    }
}

}
