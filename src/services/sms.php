<?php
declare(strict_types=1);

require_once __DIR__.'/sms/webhook.php';
require_once __DIR__.'/sms/kavenegar.php';

function smsProvider(): string
{
    $provider = config('SMS_PROVIDER');
    return $provider !== '' ? $provider : (config('SMS_WEBHOOK_URL') !== '' ? 'webhook' : 'disabled');
}

function deliverSmsCode(string $mobile, string $code): void
{
    match (smsProvider()) {
        'webhook' => deliverWebhookSms($mobile, $code),
        'kavenegar' => deliverKavenegarSms($mobile, $code),
        default => abort(503, 'سرویس پیامک تنظیم نشده است.')
    };
}
