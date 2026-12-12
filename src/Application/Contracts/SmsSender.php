<?php
declare(strict_types=1);

namespace Queue\Contracts;

interface SmsSender
{
    public function send(string $mobile, string $code): void;
}
