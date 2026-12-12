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
    $u=query('SELECT * FROM users WHERE username=? OR phone=? LIMIT 1',[$login,$login])->fetch();
    if(!$u||!(int)$u['is_active']||!password_verify((string)($_POST['password']??''),$u['password_hash']))abort(401,'اطلاعات ورود صحیح نیست.');
    $id=(int)$u['id'];
   }
   session_regenerate_id(true);$_SESSION['user_id']=$id;$_SESSION['last_activity']=time();$_SESSION['password_fingerprint']=passwordFingerprint((string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn());unset($_SESSION['csrf']);
   redirect(route('dashboard'));
  }
  echo '<div class="panel narrow"><h1>'.$title.'</h1><form method="post">'.csrfField();
  if($register)echo '<div class="form-grid"><label>نام<input name="first" maxlength="90" required></label><label>نام خانوادگی<input name="last" maxlength="90" required></label></div><label>موبایل<input name="mobile" type="tel" placeholder="09123456789" required></label>';
  else echo '<label>نام کاربری / موبایل<input name="login" required autocomplete="username"></label>';
  echo '<label>رمز عبور<input type="password" name="password" required '.($register?'minlength="12" autocomplete="new-password"':'autocomplete="current-password"').'></label>';
  if($register&&otpEnabled())echo '<p><a href="'.esc(route('otp')).'">دریافت کد پیامک</a></p><label>کد تأیید<input name="otp" inputmode="numeric" pattern="[0-9]{6}" required></label>';
  if(!$register&&otpEnabled())echo '<p><a href="'.esc(route('reset')).'">فراموشی رمز مشتری</a></p>';
  echo challengeField().'<button class="btn">'.$title.'</button></form>';
  echo '<p><a href="'.esc(route($register?'login':'register')).'">'.($register?'ورود به حساب':'ایجاد حساب مشتری').'</a></p></div>';
