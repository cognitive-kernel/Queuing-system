<?php
declare(strict_types=1);
ini_set('session.use_strict_mode','1');
ini_set('display_errors','0');
session_name('queue_session');
session_set_cookie_params(['secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
session_start();
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/reports.php';
require dirname(__DIR__).'/src/manage-bookings.php';
require dirname(__DIR__).'/src/otp.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'");
function phone(string $s): ?string {
 $s=strtr($s,['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
 $s=preg_replace('/[\s-]/','',$s);
 if(str_starts_with($s,'+98'))$s='0'.substr($s,3);
 if(str_starts_with($s,'0098'))$s='0'.substr($s,4);
 return preg_match('/^09\d{9}$/D',$s)?$s:null;
}
function rule(string $start,string $end,int $minutes,int $capacity,string $price): void {
 if(!validTime($start)||!validTime($end)||toSeconds($start)>=toSeconds($end)||$minutes<5||$minutes>240||$capacity<1||$capacity>1000||!ctype_digit($price)||strlen($price)>15)abort(422,'ساعت، مدت نوبت، ظرفیت یا هزینه نامعتبر است.');
}
function fields(): string {
 return '<div class="form-grid"><label>شروع<input type="time" name="start" value="09:00" required></label><label>پایان<input type="time" name="end" value="17:00" required></label><label>مدت نوبت (دقیقه)<input type="number" name="minutes" min="5" max="240" value="30" required></label><label>ظرفیت همزمان<input type="number" name="capacity" min="1" max="1000" value="1" required></label></div><label>هزینه هر نوبت به ریال<input name="price" type="number" min="0" value="0" required></label>';
}
$screen='';$title='نوبتینو';
try {
 $method=$_SERVER['REQUEST_METHOD']??'GET';$page=(string)($_GET['route']??'home');
 if($method==='POST')checkCsrf();
 ob_start();
 if($page==='home'){
  $title='مجموعه‌ها';
  echo '<div class="hero"><span>سامانه نوبت‌دهی آنلاین</span><h1>نوبت بعدی شما، فقط چند کلیک فاصله دارد</h1><p>مجموعه دلخواه را انتخاب کنید و ساعت مناسب را رزرو کنید.</p></div><div class="grid">';
  foreach(query('SELECT * FROM organizations WHERE is_active=1 ORDER BY name LIMIT 100')->fetchAll() as $o){
   echo '<a class="org-card" href="'.esc(route('book',['org'=>$o['id']])).'"><span class="org-icon">';
   echo $o['logo_path']?'<img src="'.esc($o['logo_path']).'" alt="">':'◈';
   echo '</span><strong>'.esc($o['name']).'</strong><small>'.esc($o['description']).'</small><b>مشاهده نوبت‌ها ←</b></a>';
  }
  echo '</div>';
 }elseif($page==='reset'){
  resetPage();
 }elseif($page==='otp'){
  otpPage();
 }elseif($page==='register'||$page==='login'){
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
 }elseif($page==='logout'){
  if($method!=='POST')abort(405,'روش غیرمجاز');$_SESSION=[];session_regenerate_id(true);redirect(route('home'));
 }elseif($page==='account'){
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
  echo '<div class="panel narrow"><h1>تغییر رمز عبور</h1><form method="post">'.csrfField().'<label>رمز فعلی<input type="password" name="old" autocomplete="current-password" required></label><label>رمز جدید<input type="password" name="new" autocomplete="new-password" minlength="12" required></label><label>تکرار رمز جدید<input type="password" name="confirm" autocomplete="new-password" required></label><button class="btn">تغییر رمز</button></form></div>';
 }elseif($page==='users'){
  $admin=superadmin();$title='مدیریت کاربران';
  if($method==='POST'){
   rateLimit('users-admin',30,600);$id=(int)($_POST['id']??0);
   $target=query('SELECT id,is_superadmin,is_active FROM users WHERE id=?',[$id])->fetch();
   if(!$target||$target['is_superadmin']||$id===(int)$admin['id'])abort(403,'تغییر این حساب مجاز نیست.');
   query('UPDATE users SET is_active=1-is_active WHERE id=? AND is_superadmin=0',[$id]);audit('user.toggled',null,['user_id'=>$id]);flash('ok','وضعیت حساب تغییر کرد.');redirect(route('users'));
  }
  $offset=max(0,min(100000,(int)($_GET['offset']??0)));
  echo '<div class="panel"><h1>مدیریت کاربران</h1><div class="table-wrap"><table><tr><th>نام کاربری</th><th>نام</th><th>موبایل</th><th>وضعیت</th><th>عملیات</th></tr>';
  foreach(query('SELECT id,username,first_name,last_name,phone,is_active,is_superadmin FROM users ORDER BY id DESC LIMIT 50 OFFSET '.$offset)->fetchAll() as $v){
   echo '<tr><td>'.esc($v['username']).'</td><td>'.esc($v['first_name'].' '.$v['last_name']).'</td><td>'.esc($v['phone']).'</td><td>'.($v['is_active']?'فعال':'مسدود').'</td><td>';
   if(!$v['is_superadmin'])echo '<form method="post">'.csrfField().'<input type="hidden" name="id" value="'.$v['id'].'"><button class="link-button" data-confirm="وضعیت حساب تغییر کند؟">تغییر وضعیت</button></form>';
   echo '</td></tr>';
  }
  echo '</table></div><a href="'.esc(route('users',['offset'=>max(0,$offset-50)])).'">قبلی</a> | <a href="'.esc(route('users',['offset'=>$offset+50])).'">بعدی</a></div>';
 }elseif($page==='manage-bookings'){
  manageBooking((int)($_GET['org']??0));
 }elseif($page==='reports'){
  reportPage((int)($_GET['org']??0));
 }elseif($page==='dashboard'){
  $u=requireUser();$title='داشبورد';
  echo '<div class="page-head"><h1>سلام، '.esc($u['first_name']).'</h1><a class="btn secondary" href="'.esc(route('home')).'">نوبت جدید</a></div>';
  echo '<p><a class="btn secondary" href="'.esc(route('account')).'">تغییر رمز عبور</a></p>';
  if((int)$u['is_superadmin'])echo '<p><a class="btn secondary" href="'.esc(route('reports')).'">گزارش کل سامانه</a></p>';
  if((int)$u['is_superadmin'])echo '<p><a class="btn secondary" href="'.esc(route('users')).'">مدیریت کاربران</a></p><p><a class="btn" href="'.esc(route('admin')).'">مدیریت کل سایت</a></p>';
  echo '<div class="panel"><h2>مدیریت مجموعه‌های شما</h2><div class="chips">';
  foreach(managingOrgs((int)$u['id']) as $o)echo '<a class="chip" href="'.esc(route('manage',['org'=>$o['id']])).'">'.esc($o['name']).'</a>';
  echo '</div></div><div class="panel"><h2>نوبت‌های من</h2><div class="table-wrap"><table><tr><th>مجموعه</th><th>تاریخ</th><th>ساعت</th><th>هزینه ریال</th><th>کد رهگیری</th><th>وضعیت</th><th>عملیات</th></tr>';
  $rows=query('SELECT b.*,s.slot_date,s.start_time,o.name FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id WHERE b.customer_id=? ORDER BY s.slot_date DESC,s.start_time DESC LIMIT 100',[$u['id']])->fetchAll();
  foreach($rows as $b){
   echo '<tr><td>'.esc($b['name']).'</td><td data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</td><td>'.esc(substr($b['start_time'],0,5)).'</td><td>'.number_format((int)$b['fee_irr']).'</td><td>'.esc($b['reference_code']).'</td><td>'.($b['status']==='confirmed'?'تأیید':'لغو').'</td><td>';
   if($b['status']==='confirmed'&&($b['slot_date'].' '.substr($b['start_time'],0,5))>date('Y-m-d H:i'))echo '<form method="post" action="'.esc(route('cancel')).'">'.csrfField().'<input type="hidden" name="booking_id" value="'.$b['id'].'"><button class="link-button" data-confirm="این نوبت لغو شود؟">لغو</button></form>';
   echo '</td></tr>';
  }
  echo '</table></div></div>';
 }elseif($page==='book'){
  $orgId=(int)($_GET['org']??0);$o=findOrg($orgId);if(!(int)$o['is_active'])abort(404,'مجموعه غیرفعال است.');
  $date=(string)($_GET['date']??date('Y-m-d'));if(!validDate($date))$date=date('Y-m-d');
  $title=$o['name'];$slots=availableSlots($orgId,$date);
  echo '<div class="page-head"><h1>'.esc($o['name']).'</h1>'.($o['logo_path']?'<img class="logo" src="'.esc($o['logo_path']).'" alt="">':'').'</div><p>'.esc($o['description']).'</p>';
  echo '<div class="panel"><h2>انتخاب روز</h2><form method="get" class="inline-form"><input type="hidden" name="route" value="book"><input type="hidden" name="org" value="'.$orgId.'"><div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="'.esc($date).'"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ شمسی</button></div><button class="btn">نمایش ساعت‌ها</button></form></div>';
  echo '<div class="panel"><h2>ساعت‌های قابل رزرو</h2><div class="slots">';
  foreach($slots as $s)echo '<form method="post" action="'.esc(route('reserve')).'">'.csrfField().'<input type="hidden" name="org" value="'.$orgId.'"><input type="hidden" name="date" value="'.esc($date).'"><input type="hidden" name="time" value="'.esc($s['start']).'">'.challengeField().'<button class="slot" '.($s['remaining']?'':'disabled').'><strong>'.esc($s['start']).'</strong><span>'.number_format($s['price_irr']).' ریال</span><small>باقیمانده: '.$s['remaining'].'</small></button></form>';
  echo '</div>'.(!$slots?'<div class="empty">برای این روز ساعتی تعریف نشده است.</div>':'').'</div>';
  if(!currentUser())echo '<p class="notice">برای ثبت نوبت <a href="'.esc(route('login')).'">وارد شوید</a> یا <a href="'.esc(route('register')).'">ثبت‌نام کنید</a>.</p>';
 }elseif($page==='reserve'){
  if($method!=='POST')abort(405,'روش غیرمجاز');
  $u=requireUser();rateLimit('reserve-ip',30,600);rateLimit('reserve-'.(int)$u['id'],10,600);checkChallenge();
  if(!$u['phone'])abort(403,'برای رزرو حساب مشتری با شماره موبایل لازم است.');
  $org=(int)($_POST['org']??0);$date=(string)($_POST['date']??'');$time=(string)($_POST['time']??'');
  if(!validDate($date)||!validTime($time))abort(422,'تاریخ یا زمان نامعتبر');
  db()->beginTransaction();
  try{
   if(!query('SELECT id FROM organizations WHERE id=? AND is_active=1 FOR UPDATE',[$org])->fetch())abort(404,'مجموعه فعال پیدا نشد.');
   $selected=null;
   foreach(availableSlots($org,$date) as $s)if($s['start']===$time){$selected=$s;break;}
   if(!$selected||$selected['remaining']<1)abort(409,'ظرفیت این ساعت تکمیل شده است.');
   query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,price_irr) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[$org,$date,$time,$selected['end'],$selected['capacity'],$selected['price_irr']]);
   $sid=(int)db()->lastInsertId();
   if(query('UPDATE slots SET booked_count=booked_count+1 WHERE id=? AND booked_count<capacity',[$sid])->rowCount()!==1)abort(409,'ظرفیت تکمیل شده است.');
   if(query("SELECT 1 FROM bookings WHERE slot_id=? AND customer_id=? AND status='confirmed'",[$sid,$u['id']])->fetchColumn())abort(409,'شما قبلاً این ساعت را رزرو کرده‌اید.');
   $ref=strtoupper(bin2hex(random_bytes(8)));
   query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',[$sid,$u['id'],$selected['price_irr'],$ref]);
   audit('booking.created',$org,['ref'=>$ref]);db()->commit();
   flash('ok','نوبت ثبت شد. کد رهگیری: '.$ref.' (این ثبت به معنی پرداخت هزینه نیست.)');redirect(route('dashboard'));
  }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
 }elseif($page==='cancel'){
  if($method!=='POST')abort(405,'روش غیرمجاز');$u=requireUser();
  db()->beginTransaction();
  try{
   $b=query('SELECT b.*,s.slot_date,s.start_time,s.organization_id FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND b.customer_id=? FOR UPDATE',[(int)($_POST['booking_id']??0),$u['id']])->fetch();
   if(!$b||$b['status']!=='confirmed'||($b['slot_date'].' '.substr($b['start_time'],0,5))<=date('Y-m-d H:i'))abort(409,'این نوبت قابل لغو نیست.');
   query("UPDATE bookings SET status='cancelled',cancelled_at=UTC_TIMESTAMP() WHERE id=?",[$b['id']]);
   query('UPDATE slots SET booked_count=booked_count-1 WHERE id=? AND booked_count>0',[$b['slot_id']]);
   audit('booking.cancelled',(int)$b['organization_id'],['booking'=>$b['id']]);db()->commit();flash('ok','نوبت لغو شد.');redirect(route('dashboard'));
  }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
 }elseif($page==='admin'){
  superadmin();$title='مدیریت سایت';
  if($method==='POST'){
   rateLimit('admin',60,3600);$action=(string)($_POST['action']??'');
   if($action==='org'){
    $name=trim((string)($_POST['name']??''));$slug=strtolower(trim((string)($_POST['slug']??'')));$parent=(int)($_POST['parent']??0);
    if(mb_strlen($name)<2||mb_strlen($name)>150||!preg_match('/^[a-z0-9-]{3,110}$/D',$slug))abort(422,'نام یا شناسه نامعتبر');
    if($parent&&!query('SELECT 1 FROM organizations WHERE id=? AND parent_id IS NULL',[$parent])->fetchColumn())abort(422,'والد باید شرکت اصلی باشد.');
    query('INSERT INTO organizations(parent_id,name,slug) VALUES(?,?,?)',[$parent?:null,$name,$slug]);audit('org.created',(int)db()->lastInsertId());
   }elseif($action==='manager'){
    $name=trim((string)($_POST['username']??''));$first=trim((string)($_POST['first']??''));$last=trim((string)($_POST['last']??''));$pass=(string)($_POST['password']??'');$org=(int)($_POST['org']??0);
    if(!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/D',$name)||mb_strlen($first)<2||mb_strlen($last)<2||(strlen($pass)<12||strlen($pass)>72))abort(422,'اطلاعات مدیر نامعتبر');
    findOrg($org);
    db()->beginTransaction();
    try{
     query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',[$name,$first,$last,password_hash($pass,PASSWORD_DEFAULT)]);
     $id=(int)db()->lastInsertId();query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$id,$org]);audit('manager.created',$org);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
   }elseif($action==='toggle'){
    $org=(int)($_POST['org']??0);findOrg($org);query('UPDATE organizations SET is_active=1-is_active WHERE id=?',[$org]);audit('org.toggled',$org);
   }else abort(400,'عملیات نامعتبر');
   flash('ok','تغییرات ثبت شد.');redirect(route('admin'));
  }
  $orgs=query('SELECT o.*,p.name parent_name FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id ORDER BY o.parent_id,o.name')->fetchAll();
  echo '<h1>مدیریت کل سامانه</h1><div class="two-col"><div class="panel"><h2>ایجاد شرکت / زیرمجموعه</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="org"><label>نام<input name="name" required></label><label>شناسه لاتین یکتا<input name="slug" required pattern="[a-z0-9-]{3,110}"></label><label>شرکت مادر<select name="parent"><option value="0">شرکت مستقل</option>';
  foreach($orgs as $o)if(!$o['parent_id'])echo '<option value="'.$o['id'].'">'.esc($o['name']).'</option>';
  echo '</select></label><button class="btn">ایجاد مجموعه</button></form></div><div class="panel"><h2>ایجاد مدیر اختصاصی</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="manager"><label>مجموعه<select name="org">';
  foreach($orgs as $o)echo '<option value="'.$o['id'].'">'.esc($o['name']).'</option>';
  echo '</select></label><label>نام کاربری<input name="username" required pattern="[a-zA-Z0-9_.-]{4,80}"></label><div class="form-grid"><label>نام<input name="first" required></label><label>نام خانوادگی<input name="last" required></label></div><label>رمز اولیه<input type="password" name="password" minlength="12" required></label><button class="btn">ایجاد مدیر</button></form></div></div>';
  echo '<div class="panel"><h2>فهرست شرکت‌ها و واحدها</h2><div class="table-wrap"><table><tr><th>عنوان</th><th>والد</th><th>وضعیت</th><th>مدیریت</th></tr>';
  foreach($orgs as $o)echo '<tr><td>'.esc($o['name']).'</td><td>'.esc($o['parent_name']??'اصلی').'</td><td>'.($o['is_active']?'فعال':'غیرفعال').'</td><td><a href="'.esc(route('manage',['org'=>$o['id']])).'">تنظیمات</a> <form method="post" class="inline">'.csrfField().'<input type="hidden" name="action" value="toggle"><input type="hidden" name="org" value="'.$o['id'].'"><button class="link-button">تغییر وضعیت</button></form></td></tr>';
  echo '</table></div></div>';
 }elseif($page==='manage'){
  $org=(int)($_GET['org']??0);$u=requireManage($org);$o=findOrg($org);$title=$o['name'];
  if($method==='POST'){
   rateLimit('manage-'.(int)$u['id'],80,3600);$action=(string)($_POST['action']??'');
   if($action==='profile'){
    $name=trim((string)($_POST['name']??''));$desc=trim((string)($_POST['description']??''));
    if(mb_strlen($name)<2||mb_strlen($name)>150||mb_strlen($desc)>2000)abort(422,'اطلاعات نامعتبر');
    query('UPDATE organizations SET name=?,description=? WHERE id=?',[$name,$desc,$org]);
   }elseif($action==='logo'){
    if(!isset($_FILES['logo'])||$_FILES['logo']['error']!==UPLOAD_ERR_OK)abort(422,'فایل دریافت نشد.');
    $file=$_FILES['logo'];if($file['size']>1048576||$file['size']<1)abort(422,'حداکثر حجم لوگو یک مگابایت است.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$ext=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
    if(!isset($ext[$mime])||!getimagesize($file['tmp_name']))abort(422,'فقط فایل تصویر معتبر پذیرفته می‌شود.');
    $path='/uploads/'.bin2hex(random_bytes(16)).'.'.$ext[$mime];
    if(!move_uploaded_file($file['tmp_name'],__DIR__.$path))abort(500,'آپلود ناموفق');
    query('UPDATE organizations SET logo_path=? WHERE id=?',[$path,$org]);
   }elseif($action==='weekly'||$action==='override'){
    $start=(string)($_POST['start']??'');$end=(string)($_POST['end']??'');$mins=(int)($_POST['minutes']??0);$cap=(int)($_POST['capacity']??0);$price=(string)($_POST['price']??'');
    if($action==='weekly'){
     $day=(int)($_POST['weekday']??-1);if($day<0||$day>6)abort(422,'روز نامعتبر');rule($start,$end,$mins,$cap,$price);
     db()->beginTransaction();
     try { query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
     if(query('SELECT 1 FROM weekly_hours WHERE organization_id=? AND weekday=? AND start_time<? AND end_time>?',[$org,$day,$end,$start])->fetchColumn())abort(409,'بازه کاری با قانون قبلی هم‌پوشانی دارد.');
     query('INSERT INTO weekly_hours(organization_id,weekday,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,?,?,?,?,?)',[$org,$day,$start,$end,$mins,$cap,$price]);db()->commit(); }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
    }else{
     $date=(string)($_POST['date']??'');$closed=isset($_POST['closed'])?1:0;
     if(!validDate($date)||$date<date('Y-m-d'))abort(422,'تاریخ نامعتبر');
     if(!$closed)rule($start,$end,$mins,$cap,$price);
     query('INSERT INTO date_overrides(organization_id,work_date,is_closed,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE is_closed=VALUES(is_closed),start_time=VALUES(start_time),end_time=VALUES(end_time),slot_minutes=VALUES(slot_minutes),capacity=VALUES(capacity),price_irr=VALUES(price_irr)',[$org,$date,$closed,$closed?null:$start,$closed?null:$end,$closed?null:$mins,$closed?null:$cap,$closed?null:$price]);
    }
   }elseif($action==='delete_weekly'){
    query('DELETE FROM weekly_hours WHERE id=? AND organization_id=?',[(int)($_POST['id']??0),$org]);
   }else abort(400,'عملیات نامعتبر');
   audit('organization.'.$action,$org);flash('ok','ذخیره شد؛ رزروهای قبلی خودکار لغو نمی‌شوند.');redirect(route('manage',['org'=>$org]));
  }
  echo '<p><a class="btn secondary" href="'.esc(route('manage-bookings',['org'=>$org])).'">مدیریت نوبت‌ها</a></p>';
  echo '<p><a class="btn secondary" href="'.esc(route('reports',['org'=>$org])).'">گزارش عملکرد مجموعه</a></p>';
  echo '<div class="page-head"><h1>مدیریت '.esc($o['name']).'</h1><a class="btn secondary" href="'.esc(route('book',['org'=>$org])).'">صفحه رزرو</a></div>';
  echo '<div class="two-col"><div class="panel"><h2>نام و مشخصات</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="profile"><label>نام نمایشی<input name="name" value="'.esc($o['name']).'" required></label><label>توضیحات<textarea name="description">'.esc($o['description']).'</textarea></label><button class="btn">ذخیره</button></form></div><div class="panel"><h2>لوگوی اختصاصی</h2>';
  if($o['logo_path'])echo '<img class="logo" src="'.esc($o['logo_path']).'" alt="لوگو">';
  echo '<form method="post" enctype="multipart/form-data">'.csrfField().'<input type="hidden" name="action" value="logo"><label>PNG / JPG / WebP<input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp" required></label><button class="btn">آپلود لوگو</button></form></div></div>';
  echo '<div class="two-col"><div class="panel"><h2>ساعت هفتگی</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="weekly"><label>روز هفته<select name="weekday">';
  $days=['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'];
  foreach($days as $i=>$day)echo '<option value="'.$i.'">'.$day.'</option>';
  echo '</select></label>'.fields().'<button class="btn">افزودن ساعت</button></form></div><div class="panel"><h2>روز خاص / تعطیلی</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="override"><label>تاریخ شمسی<div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="'.date('Y-m-d').'"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ</button></div></label><label class="check"><input type="checkbox" name="closed">تعطیل است</label>'.fields().'<button class="btn">ثبت تاریخ</button></form></div></div>';
  echo '<div class="panel"><h2>قوانین هفتگی</h2><div class="table-wrap"><table><tr><th>روز</th><th>بازه</th><th>دقیقه</th><th>ظرفیت</th><th>قیمت ریال</th><th>عملیات</th></tr>';
  foreach(query('SELECT * FROM weekly_hours WHERE organization_id=? ORDER BY weekday,start_time',[$org])->fetchAll() as $r)echo '<tr><td>'.$days[$r['weekday']].'</td><td>'.esc(substr($r['start_time'],0,5)).' تا '.esc(substr($r['end_time'],0,5)).'</td><td>'.$r['slot_minutes'].'</td><td>'.$r['capacity'].'</td><td>'.number_format((int)$r['price_irr']).'</td><td><form method="post">'.csrfField().'<input type="hidden" name="action" value="delete_weekly"><input type="hidden" name="id" value="'.$r['id'].'"><button class="link-button">حذف</button></form></td></tr>';
  echo '</table></div></div><div class="panel"><h2>استثناهای آینده</h2><div class="table-wrap"><table><tr><th>تاریخ</th><th>وضعیت</th><th>شروع</th><th>پایان</th></tr>';
  foreach(query('SELECT * FROM date_overrides WHERE organization_id=? AND work_date>=CURRENT_DATE ORDER BY work_date LIMIT 50',[$org])->fetchAll() as $r)echo '<tr><td data-jdate="'.esc($r['work_date']).'">'.esc($r['work_date']).'</td><td>'.($r['is_closed']?'تعطیل':'باز').'</td><td>'.esc($r['start_time']).'</td><td>'.esc($r['end_time']).'</td></tr>';
  echo '</table></div></div><div class="panel"><h2>نوبت‌های مجموعه</h2><div class="table-wrap"><table><tr><th>مشتری</th><th>موبایل</th><th>تاریخ</th><th>ساعت</th><th>کد رهگیری</th><th>وضعیت</th></tr>';
  foreach(query('SELECT b.*,s.slot_date,s.start_time,u.first_name,u.last_name,u.phone FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN users u ON u.id=b.customer_id WHERE s.organization_id=? ORDER BY s.slot_date DESC,s.start_time DESC LIMIT 100',[$org])->fetchAll() as $b)echo '<tr><td>'.esc($b['first_name'].' '.$b['last_name']).'</td><td>'.esc($b['phone']).'</td><td data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</td><td>'.esc(substr($b['start_time'],0,5)).'</td><td>'.esc($b['reference_code']).'</td><td>'.($b['status']==='confirmed'?'تأیید':'لغو').'</td></tr>';
  echo '</table></div></div>';
 }else abort(404,'صفحه پیدا نشد.');
 $screen=ob_get_clean();
}catch(Throwable $e){
 if(ob_get_level()>0)ob_end_clean();
 $status=$e instanceof RuntimeException?(int)$e->getCode():500;if($status<400||$status>599)$status=500;
 http_response_code($status);error_log((string)$e);
 $screen='<div class="panel narrow"><h1>خطا '.$status.'</h1><p>'.esc($status===500?'خطای داخلی؛ با مدیر تماس بگیرید.':$e->getMessage()).'</p><a href="'.esc(route('home')).'">صفحه اصلی</a></div>';
}
try{$logged=currentUser();}catch(Throwable $e){$logged=null;}
$notice=$_SESSION['flash']??null;unset($_SESSION['flash']);
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#153255"><title><?=esc($title)?> | نوبتینو</title><link rel="stylesheet" href="/assets/style.css"></head><body>
<header><nav class="container nav"><a class="brand" href="<?=esc(route('home'))?>">◈ نوبتینو</a><div class="navlinks"><a href="<?=esc(route('home'))?>">مجموعه‌ها</a><?php if($logged):?><a href="<?=esc(route('dashboard'))?>">داشبورد</a><form method="post" action="<?=esc(route('logout'))?>"><?=csrfField()?><button class="link-button">خروج</button></form><?php else:?><a href="<?=esc(route('login'))?>">ورود</a><a href="<?=esc(route('register'))?>">ثبت‌نام</a><?php endif;?></div></nav></header>
<main class="container main"><?php if($notice):?><div class="notice"><?=esc($notice['message'])?></div><?php endif;?><?=$screen?></main>
<footer><div class="container">نوبتینو · تمامی زمان‌ها به وقت ایران</div></footer><script src="/assets/jalali.js" defer></script><script src="/assets/app.js" defer></script></body></html>
