<?php
declare(strict_types=1);

namespace Queue\Infrastructure\Sms;

use Queue\Contracts\SmsSender;

final class KavenegarSender implements SmsSender
{
    public function send(string $mobile, string $code): void
    {
        (new \Queue\Service\SmsKavenegarTransportService())->send($mobile,$code);
    }
}
