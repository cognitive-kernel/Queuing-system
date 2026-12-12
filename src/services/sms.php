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
    $sender = match (smsProvider()) {
        'webhook' => new \Queue\Infrastructure\Sms\WebhookSender(),
        'kavenegar' => new \Queue\Infrastructure\Sms\KavenegarSender(),
        default => abort(503, 'سرویس پیامک تنظیم نشده است.')
    };
    $sender->send($mobile, $code);
}
