<?php
declare(strict_types=1);

namespace Queue\\Controller;

use Queue\\Infrastructure\\Database;
use Queue\\Payment\\ZarinpalGateway;
use Queue\\Service\\SubscriptionService;

final class SubscriptionReturnController implements Controller
{
    public function __construct(private readonly \\Closure $databaseFactory) {}

    public function render(\\Queue\\Http\\Request $request,string &$title): void
    {
        $title='نتیجه پرداخت اشتراک';
        \\rateLimit('subscription-return',30,600);
        $token=$_GET['token']??'';
        $authority=$_GET['Authority']??'';
        if(!is_string($token)||!is_string($authority)||!preg_match('/^[a-f0-9]{64}$/D',$token)||!preg_match('/^[A-Za-z0-9]{36}$/D',$authority))\\abort(400,'شناسه نامعتبر');
        $confirmed=false;
        try{
            $database=($this->databaseFactory)();
            if(!$database instanceof Database)throw new \\LogicException('Invalid request Database factory');
            $confirmed=(new SubscriptionService($database,new ZarinpalGateway()))->confirm($token,$authority);
        }catch(\\Throwable $e){
            error_log('Subscription payment requires review');
        }
        require dirname(__DIR__,2).'/views/subscription-return.php';
    }
}
