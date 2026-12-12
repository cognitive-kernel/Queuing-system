<?php
declare(strict_types=1);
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
 $resetPending=isset($_SESSION['otp'])&&($_SESSION['otp']['purpose']??'')==='reset'&&$_SESSION['otp']['expires']>=time();
 require dirname(__DIR__).'/views/reset.php';
}
