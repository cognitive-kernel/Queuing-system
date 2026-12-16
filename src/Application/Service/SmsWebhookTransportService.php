<?php
declare(strict_types=1);

namespace Queue\Service;

/** M07: owned SMS transport module, no implicit redirects or swallowed failure. */
final class SmsWebhookTransportService
{
public function send(string $mobile,string $code): void {
 $url=\config('SMS_WEBHOOK_URL');$token=\config('SMS_WEBHOOK_TOKEN');
 if(!str_starts_with($url,'https://')||strlen($token)<24||preg_match('/[\r\n]/',$token))\abort(503,'سرویس پیامک تنظیم نشده است.');
 $payload=json_encode(['mobile'=>$mobile,'code'=>$code],JSON_THROW_ON_ERROR);
 $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\nAuthorization: Bearer ".$token."\r\n",'content'=>$payload,'timeout'=>8,'follow_location'=>0,'max_redirects'=>0,'ignore_errors'=>true]]);
 $result=@file_get_contents($url,false,$ctx);
 if($result===false||!preg_match('/^HTTP\/\S+ 2\d\d\b/',$http_response_header[0]??''))\abort(503,'ارسال پیامک ناموفق بود.');
}

}
