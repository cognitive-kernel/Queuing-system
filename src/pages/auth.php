<?php
declare(strict_types=1);
  if(currentUser())redirect(route('dashboard'));
  $register=$page==='register';$title=$register?'ثبت‌نام':'ورود';
  if($method==='POST'){
   rateLimit($page,$register?5:10,$register?3600:900);checkChallenge();
   if($register){
    $first=trim((string)($_POST['first']??''));$last=trim((string)($_POST['last']??''));$mobile=phone((string)($_POST['mobile']??''));$pass=(string)($_POST['password']??'');
    if(mb_strlen($first)<2||mb_strlen($first)>90||mb_strlen($last)<2||mb_strlen($last)>90||!$mobile||(strlen($pass)<12||strlen($pass)>72))abort(422,'نام، نام خانوادگی، موبایل و رمز حداقل ۱۲ کاراکتری الزامی است.');
    if(otpEnabled())verifyOtp($mobile,(string)($_POST['otp']??''));elseif(config('APP_ENV','production')!=='development')abort(503,'ثبت نام تا تنظیم سرویس پیامک غیرفعال است.');
    try{query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',[$mobile,$mobile,$first,$last,password_hash($pass,PASSWORD_DEFAULT)]);}
    catch(PDOException $e){if($e->getCode()==='23000')abort(409,'این موبایل قبلاً ثبت شده است.');throw $e;}
    $id=(int)db()->lastInsertId();
   }else{
    $login=trim((string)($_POST['login']??''));$login=phone($login)??$login;
    rateLimit('login-account',15,900,mb_strtolower($login));
    $u=query('SELECT * FROM users WHERE username=? OR phone=? LIMIT 1',[$login,$login])->fetch();
    if(!$u||!(int)$u['is_active']||!password_verify((string)($_POST['password']??''),$u['password_hash']))abort(401,'اطلاعات ورود صحیح نیست.');
    $id=(int)$u['id'];
   }
   session_regenerate_id(true);$_SESSION['user_id']=$id;$_SESSION['last_activity']=time();$_SESSION['password_fingerprint']=passwordFingerprint((string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn());unset($_SESSION['csrf']);
   redirect(route('dashboard'));
  }
require dirname(__DIR__).'/views/auth.php';
