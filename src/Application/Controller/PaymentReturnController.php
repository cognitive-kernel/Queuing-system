<?php
declare(strict_types=1);
namespace Queue\Controller;

use Queue\Infrastructure\Database;

final class PaymentReturnController implements Controller
{
    public function __construct(private readonly \Closure $databaseFactory) {}

    public function render(\Queue\Http\Request $request,string &$title): void
    {
        $title='نتیجه پرداخت';
        \rateLimit('payment-return',30,600);
        $token=$_GET['token']??'';
        $authority=$_GET['Authority']??'';
        if(!is_string($token)||!is_string($authority)||!preg_match('/^[a-f0-9]{64}$/D',$token)||!preg_match('/^[A-Za-z0-9]{36}$/D',$authority))\abort(400,'شناسه پرداخت نامعتبر است.');
        $confirmed=false;
        try{
            $database=($this->databaseFactory)();
            if(!$database instanceof Database)throw new \LogicException('Invalid request Database factory');
            $service=new \Queue\Service\PaymentConfirmationService($database,new \Queue\Repository\BookingRepository($database),new \Queue\Payment\ZarinpalGateway());
            // Never trust the browser's Status parameter as evidence of payment.
            $service->confirm($token,$authority);
            $confirmed=true;
        }catch(\Throwable $e){
            // Do not expose gateway credentials or payment identifiers in logs.
            error_log('Payment confirmation requires review');
        }
        require dirname(__DIR__,2).'/views/payment-return.php';
    }
}
