<?php
declare(strict_types=1);
namespace Queue\Payment;

final class ZarinpalGateway implements PaymentGateway
{
    private function call(string $operation,array $payload): array
    {
        $ch=curl_init('https://api.zarinpal.com/pg/v4/payment/'.$operation.'.json');
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        try{
            $body=curl_exec($ch);
            if($body===false||curl_getinfo($ch,CURLINFO_HTTP_CODE)!==200)throw new \RuntimeException('Unknown gateway outcome');
            $response=json_decode($body,true,512,JSON_THROW_ON_ERROR);
            if(!is_array($response))throw new \RuntimeException('Invalid gateway response');
            return $response;
        }finally{curl_close($ch);}
    }

    public function request(string $merchant,int $amount,string $callback): string
    {
        if($amount<=0||!filter_var($callback,FILTER_VALIDATE_URL)||parse_url($callback,PHP_URL_SCHEME)!=='https')throw new \InvalidArgumentException('Invalid payment request');
        $response=$this->call('request',['merchant_id'=>$merchant,'amount'=>$amount,'currency'=>'IRR','callback_url'=>$callback,'description'=>'Appointment booking']);
        $authority=$response['data']['authority']??'';
        if(($response['data']['code']??null)!==100||!is_string($authority)||!preg_match('/^[A-Za-z0-9]{36}$/D',$authority))throw new \RuntimeException('Payment request not confirmed');
        return $authority;
    }

    public function verify(string $merchant,int $amount,string $authority): string
    {
        $response=$this->call('verify',['merchant_id'=>$merchant,'amount'=>$amount,'authority'=>$authority]);
        $reference=$response['data']['ref_id']??null;
        if(!in_array($response['data']['code']??null,[100,101],true)||!is_scalar($reference)||!preg_match('/^[0-9]+$/D',(string)$reference))throw new \RuntimeException('Payment not verified');
        return (string)$reference;
    }

    public function redirectUrl(string $authority): string
    {
        if(!preg_match('/^[A-Za-z0-9]{36}$/D',$authority))throw new \InvalidArgumentException('Invalid authority');
        return 'https://www.zarinpal.com/pg/StartPay/'.$authority;
    }
}
