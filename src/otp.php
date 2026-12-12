<?php
declare(strict_types=1);
function otpEnabled(): bool {return config('SMS_WEBHOOK_URL')!=='';}
function sendOtp(string $mobile): void {
 rateLimit('otp-ip',5,900);rateLimit('otp-mobile-'.hash('sha256',$mobile),3,900);
 $url=config('SMS_WEBHOOK_URL');$token=config('SMS_WEBHOOK_TOKEN');
 if(!str_starts_with($url,'https://')||strlen($token)<24)abort(503,'سرویس پیامک تنظیم نشده است.');
 $code=(string)random_int(100000,999999);
 $payload=json_encode(['mobile'=>$mobile,'code'=>$code],JSON_THROW_ON_ERROR);
 $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\nAuthorization: Bearer ".$token."\r\n",'content'=>$payload,'timeout'=>8,'follow_location'=>0,'ignore_errors'=>true]]);
 $result=@file_get_contents($url,false,$ctx);
 if($result===false||!preg_match('/^HTTP\/\S+ 2\d\d\b/',$http_response_header[0]??''))abort(503,'ارسال پیامک ناموفق بود.');
 $_SESSION['otp']=['mobile'=>$mobile,'hash'=>hash_hmac('sha256',$mobile.'|'.$code,config('APP_KEY')),'expires'=>time()+300,'tries'=>0];
}
function verifyOtp(string $mobile,string $code): void {
 $o=$_SESSION['otp']??null;
 if(!$o||$o['mobile']!==$mobile||$o['expires']<time()||$o['tries']>=5)abort(422,'کد منقضی یا نامعتبر است.');
 $_SESSION['otp']['tries']++;
 if(!preg_match('/^\d{6}$/D',$code)||!hash_equals($o['hash'],hash_hmac('sha256',$mobile.'|'.$code,config('APP_KEY'))))abort(422,'کد پیامک صحیح نیست.');
 unset($_SESSION['otp']);
}
function otpPage(): void {
 if(!otpEnabled())abort(503,'سرویس پیامک فعال نیست.');
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  checkChallenge();$mobile=phone((string)($_POST['mobile']??''));
  if(!$mobile)abort(422,'موبایل نامعتبر است.');
  sendOtp($mobile);flash('ok','کد تأیید ارسال شد.');redirect(route('register'));
 }
 echo '<div class="panel narrow"><h1>دریافت کد تأیید موبایل</h1><form method="post">'.csrfField().'<label>موبایل<input type="tel" name="mobile" required></label>'.challengeField().'<button class="btn">ارسال کد</button></form></div>';
}
