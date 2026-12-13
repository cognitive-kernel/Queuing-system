<?php
declare(strict_types=1);
function otpPage(): void {
 if(!otpEnabled())abort(503,'سرویس پیامک فعال نیست.');
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  checkChallenge();$mobile=phone((string)($_POST['mobile']??''));
  if(!$mobile)abort(422,'موبایل نامعتبر است.');
  sendOtp($mobile);flash('ok','کد تأیید ارسال شد.');redirect(route('register'));
 }
 require dirname(__DIR__).'/views/otp.php';
}
