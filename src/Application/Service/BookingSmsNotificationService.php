<?php
declare(strict_types=1);

namespace Queue\Service;

/** M07: owned SMS transport module, no implicit redirects or swallowed failure. */
final class BookingSmsNotificationService
{
public function send(string $mobile, string $message, int $id, array $integration): void
{
    $provider = $integration['provider'];
    if ($provider === 'kavenegar') {
        $key = $integration['secret'];
        if (!preg_match('/^[A-Za-z0-9]{20,200}$/D',$key)) throw new \RuntimeException('SMS configuration missing');
        $url = 'https://api.kavenegar.com/v1/'.$key.'/sms/send.json';
        $data = ['receptor'=>$mobile,'message'=>$message];
        if (!empty($integration['sender'])) $data['sender']=$integration['sender'];
        $body = http_build_query($data);
        $headers = "Content-Type: application/x-www-form-urlencoded\r\n";
    } elseif ($provider === 'webhook') {
        $url = \config('SMS_WEBHOOK_URL');
        $token = \config('SMS_WEBHOOK_TOKEN');
        if (!str_starts_with($url,'https://') || strlen($token)<24 || preg_match('/[\r\n]/',$token)) throw new \RuntimeException('SMS configuration missing');
        $body = json_encode(['mobile'=>$mobile,'message'=>$message,'event'=>'booking_changed','idempotency_key'=>'booking-sms-'.$id],JSON_THROW_ON_ERROR);
        $headers = "Content-Type: application/json\r\nAuthorization: Bearer ".$token."\r\n";
    } else {
        throw new \RuntimeException('SMS disabled');
    }
    $context = stream_context_create(['http'=>['method'=>'POST','header'=>$headers,'content'=>$body,'timeout'=>8,'follow_location'=>0,'max_redirects'=>0,'ignore_errors'=>true]]);
    $raw = @file_get_contents($url,false,$context);
    if ($raw===false || !preg_match('/^HTTP\/\S+ 2\d\d\b/',$http_response_header[0]??'')) throw new \RuntimeException('SMS transport failed');
    if ($provider==='kavenegar' && (int)(json_decode($raw,true)['return']['status']??0)!==200) throw new \RuntimeException('SMS rejected');
}

}
