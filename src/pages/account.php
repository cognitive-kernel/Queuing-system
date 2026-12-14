<?php
declare(strict_types=1);
  require_once dirname(__DIR__).'/repositories/accounts.php';
  $u=requireUser();$title='امنیت حساب';
  if($method==='POST'){
   checkCsrf();
   rateLimit('password-change',5,900,(string)$u['id']);
   $old=(string)($_POST['old']??'');$new=(string)($_POST['new']??'');
   $hash=accountPasswordHash((int)$u['id']);
   if(!password_verify($old,$hash))abort(403,'رمز فعلی صحیح نیست.');
   if($new===$old||strlen($new)<12||strlen($new)>72||$new!==($_POST['confirm']??''))abort(422,'رمز جدید باید ۱۲ تا ۷۲ بایت باشد و با تکرار آن یکسان باشد.');
   $next=password_hash($new,PASSWORD_DEFAULT);
   if(!replaceAccountPassword((int)$u['id'],$hash,$next))abort(409,'حساب تغییر کرده است؛ دوباره وارد شوید.');
   session_regenerate_id(true);$_SESSION['password_fingerprint']=passwordFingerprint($next);unset($_SESSION['csrf']);audit('password.changed');flash('ok','رمز تغییر کرد.');redirect(route('account'));
  }
require dirname(__DIR__).'/views/account.php';
