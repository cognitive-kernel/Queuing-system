<?php
declare(strict_types=1);
function captchaEnabled(): bool {return config('CAPTCHA_SITE_KEY')!==''&&config('CAPTCHA_SECRET_KEY')!=='';}
function captchaWidget(): string {
 return captchaEnabled()?'<div class="cf-turnstile" data-sitekey="'.esc(config('CAPTCHA_SITE_KEY')).'"></div>':'';
}
function verifyCaptcha(): void {
 if(!captchaEnabled()){
  if(config('APP_ENV','production')!=='development')abort(503,'سرویس حفاظت امنیتی تنظیم نشده است.');
  return;
 }
 $token=$_POST['cf-turnstile-response']??'';
 if(!is_string($token))abort(422,'تأیید امنیتی نامعتبر است.');
 if($token===''||strlen($token)>2048)abort(422,'تأیید امنیتی لازم است.');
 $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/x-www-form-urlencoded\r\n",'content'=>http_build_query(['secret'=>config('CAPTCHA_SECRET_KEY'),'response'=>$token]),'timeout'=>6,'follow_location'=>0,'max_redirects'=>0]]);
 $raw=@file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify',false,$ctx);
 $data=$raw===false?null:json_decode($raw,true);
 $host=config('CAPTCHA_HOSTNAME');
 if(!$host||!is_array($data)||($data['success']??false)!==true||strcasecmp((string)($data['hostname']??''),$host)!==0)abort(422,'تأیید امنیتی ناموفق است.');
}
