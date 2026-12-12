<?php
declare(strict_types=1);
function otpEnabled(): bool {
 require_once __DIR__.'/sms.php';
 return in_array(smsProvider(),['webhook','kavenegar'],true);
}
function sendOtp(string $mobile,string $purpose='register'): void {
 rateLimit('otp-ip',5,900);rateLimit('otp-mobile',3,900,$mobile);
 unset($_SESSION['otp']);
 $code=(string)random_int(100000,999999);
 deliverSmsCode($mobile,$code);
 $_SESSION['otp']=['purpose'=>$purpose,'mobile'=>$mobile,'hash'=>hash_hmac('sha256',$mobile.'|'.$code,config('APP_KEY')),'expires'=>time()+300,'tries'=>0];
}
function verifyOtp(string $mobile,string $code,string $purpose='register'): void {
 $o=$_SESSION['otp']??null;
 if(!$o||($o['purpose']??'')!==$purpose||$o['mobile']!==$mobile||$o['expires']<time()||$o['tries']>=5)abort(422,'کد منقضی یا نامعتبر است.');
 $_SESSION['otp']['tries']++;
 if(!preg_match('/^\d{6}$/D',$code)||!hash_equals($o['hash'],hash_hmac('sha256',$mobile.'|'.$code,config('APP_KEY'))))abort(422,'کد پیامک صحیح نیست.');
 unset($_SESSION['otp']);
}
