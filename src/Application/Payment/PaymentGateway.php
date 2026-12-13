<?php
declare(strict_types=1);
namespace Queue\Payment;

interface PaymentGateway
{
    public function request(string $merchant,int $amount,string $callback): string;
    public function verify(string $merchant,int $amount,string $authority): string;
    public function redirectUrl(string $authority): string;
}
