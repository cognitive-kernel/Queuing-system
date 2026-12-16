<?php
declare(strict_types=1);

namespace Queue\Service;

/** M07: owned SMS transport module, no implicit redirects or swallowed failure. */
final class SmsCodeDispatchService
{

public static function provider(): string
{
    $provider = \config('SMS_PROVIDER');
    return $provider !== '' ? $provider : (\config('SMS_WEBHOOK_URL') !== '' ? 'webhook' : 'disabled');
}

public function send(string $mobile, string $code): void
{
    $sender = match (self::provider()) {
        'webhook' => new \Queue\Infrastructure\Sms\WebhookSender(),
        'kavenegar' => new \Queue\Infrastructure\Sms\KavenegarSender(),
        default => \abort(503, 'سرویس پیامک تنظیم نشده است.')
    };
    $sender->send($mobile, $code);
}

}
