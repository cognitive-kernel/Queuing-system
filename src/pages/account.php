<?php
declare(strict_types=1);
  $u=requireUser();$title='امنیت حساب';
  if($method==='POST'){
   rateLimit('password-change-'.(int)$u['id'],5,900);
   $old=(string)($_POST['old']??'');$new=(string)($_POST['new']??'');
   $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$u['id']])->fetchColumn();
   if(!password_verify($old,$hash))abort(403,'رمز فعلی صحیح نیست.');
   if(strlen($new)<12||strlen($new)>72||$new!==($_POST['confirm']??''))abort(422,'رمز جدید باید ۱۲ تا ۷۲ بایت باشد و با تکرار آن یکسان باشد.');
   $next=password_hash($new,PASSWORD_DEFAULT);
   if(query('UPDATE users SET password_hash=? WHERE id=? AND password_hash=?',[$next,$u['id'],$hash])->rowCount()!==1)abort(409,'حساب تغییر کرده است؛ دوباره وارد شوید.');
   session_regenerate_id(true);$_SESSION['password_fingerprint']=passwordFingerprint($next);unset($_SESSION['csrf']);audit('password.changed');flash('ok','رمز تغییر کرد.');redirect(route('account'));
  }
require dirname(__DIR__).'/views/account.php';
