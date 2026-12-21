<?php
declare(strict_types=1);
namespace Queue\Controller;

use Queue\Infrastructure\Database;

final class TopUpController implements Controller
{
    public function __construct(private readonly \Closure $databaseFactory) {}

    public function render(\Queue\Http\Request $request,string &$title): void
    {
        if($request->method!=='POST')\abort(405,'روش غیرمجاز');
        $user=\requireUser();
        \rateLimit('topup-ip',15,600);
        \rateLimit('topup-account',6,600,(string)$user['id']);
        if(\config('PAYMENT_ENABLED','0')!=='1')\abort(503,'پرداخت آنلاین غیرفعال است.');
        $callback=\config('PAYMENT_CALLBACK_URL');
        if(!is_string($callback)||!filter_var($callback,FILTER_VALIDATE_URL)
            ||parse_url($callback,PHP_URL_SCHEME)!=='https'
            ||parse_url($callback,PHP_URL_FRAGMENT)!==null)
            \abort(503,'آدرس بازگشت پرداخت معتبر نیست.');
        $booking=filter_var($_POST['booking_id']??null,FILTER_VALIDATE_INT,
            ['options'=>['min_range'=>1]]);
        if(!$booking)\abort(422,'شناسه نوبت نامعتبر است.');
        $db=($this->databaseFactory)();
        if(!$db instanceof Database)throw new \LogicException('Invalid request Database factory');
        $topup=new \Queue\Service\PaymentTopUpService(
            $db,new \Queue\Repository\PaymentIntentRepository($db),(new \Queue\Repository\IntegrationPolicyRepository($db))->effective(...)
        );
        $token=$topup->create((int)$booking,(int)$user['id']);
        $checkout=new \Queue\Service\PaymentCheckoutService(
            $db,new \Queue\Payment\ZarinpalGateway()
        );
        \redirect($checkout->start($token,(int)$user['id'],$callback));
    }
}
