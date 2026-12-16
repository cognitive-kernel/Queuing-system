<?php
declare(strict_types=1);

namespace Queue\Service;


/** M02: single owner for OTP challenge lifecycle and throttling. */
final class OtpService
{
    public function __construct(private readonly ?\Closure $providerResolver=null,private readonly ?\Closure $smsSender=null) {}

public function enabled(): bool {
 $provider=$this->providerResolver===null?SmsCodeDispatchService::provider():($this->providerResolver)();
 return in_array($provider,['webhook','kavenegar'],true);
}
public function send(string $mobile,string $purpose='register'): void {
 \rateLimit('otp-ip',5,900);\rateLimit('otp-mobile',3,900,$mobile);
 unset($_SESSION['otp']);
 $code=(string)random_int(100000,999999);
 if($this->smsSender===null)(new SmsCodeDispatchService())->send($mobile,$code);
 else ($this->smsSender)($mobile,$code);
 $_SESSION['otp']=['purpose'=>$purpose,'mobile'=>$mobile,'hash'=>hash_hmac('sha256',$mobile.'|'.$code,\config('APP_KEY')),'expires'=>time()+300,'tries'=>0];
}
public function verify(string $mobile,string $code,string $purpose='register'): void {
 $o=$_SESSION['otp']??null;
 if(!$o||($o['purpose']??'')!==$purpose||$o['mobile']!==$mobile||$o['expires']<time()||$o['tries']>=5)\abort(422,'کد منقضی یا نامعتبر است.');
 $_SESSION['otp']['tries']++;
 if(!preg_match('/^\d{6}$/D',$code)||!hash_equals($o['hash'],hash_hmac('sha256',$mobile.'|'.$code,\config('APP_KEY'))))\abort(422,'کد پیامک صحیح نیست.');
 unset($_SESSION['otp']);
}

}
