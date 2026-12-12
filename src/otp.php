<?php
declare(strict_types=1);
function otpEnabled(): bool {return config('SMS_WEBHOOK_URL')!=='';}
function sendOtp(string $mobile,string $purpose='register'): void {
 rateLimit('otp-ip',5,900);rateLimit('otp-mobile-'.hash('sha256',$mobile),3,900);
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
function otpPage(): void {
 if(!otpEnabled())abort(503,'سرویس پیامک فعال نیست.');
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  checkChallenge();$mobile=phone((string)($_POST['mobile']??''));
  if(!$mobile)abort(422,'موبایل نامعتبر است.');
  sendOtp($mobile);flash('ok','کد تأیید ارسال شد.');redirect(route('register'));
 }
 echo '<div class="panel narrow"><h1>دریافت کد تأیید موبایل</h1><form method="post">'.csrfField().'<label>موبایل<input type="tel" name="mobile" required></label>'.challengeField().'<button class="btn">ارسال کد</button></form></div>';
}

function resetPage(): void {
 if(!otpEnabled())abort(503,'سرویس پیامک فعال نیست.');
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  checkChallenge();$mobile=phone((string)($_POST['mobile']??''));
  if(!$mobile)abort(422,'موبایل نامعتبر است.');
  if(($_POST['action']??'')==='send'){
   sendOtp($mobile,'reset');flash('ok','درخواست ارسال کد ثبت شد.');redirect(route('reset'));
  }
  rateLimit('reset-ip',8,900);
  $new=(string)($_POST['password']??'');
  if(strlen($new)<12||strlen($new)>72||$new!==($_POST['confirm']??''))abort(422,'رمز جدید یا تکرار آن نامعتبر است.');
  verifyOtp($mobile,(string)($_POST['otp']??''),'reset');
  query('UPDATE users SET password_hash=? WHERE phone=? AND is_superadmin=0 AND is_active=1 AND NOT EXISTS (SELECT 1 FROM organization_users ou WHERE ou.user_id=users.id)',[password_hash($new,PASSWORD_DEFAULT),$mobile]);
  $_SESSION=[];session_regenerate_id(true);flash('ok','در صورت وجود حساب مشتری فعال، رمز تغییر کرد.');redirect(route('login'));
 }
 echo '<div class="panel narrow"><h1>بازیابی رمز مشتری</h1><form method="post">'.csrfField().'<input type="hidden" name="action" value="send"><label>موبایل<input name="mobile" type="tel" required></label>'.challengeField().'<button class="btn">ارسال کد</button></form></div><div class="panel narrow"><form method="post">'.csrfField().'<input type="hidden" name="action" value="reset"><label>موبایل<input name="mobile" type="tel" required></label><label>کد پیامک<input name="otp" inputmode="numeric" required></label><label>رمز جدید<input type="password" name="password" minlength="12" required></label><label>تکرار رمز<input type="password" name="confirm" required></label>'.challengeField().'<button class="btn">تغییر رمز</button></form></div>';
}
