<?php
declare(strict_types=1);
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
    if(!move_uploaded_file($file['tmp_name'],dirname(__DIR__,2).'/public'.$path))abort(500,'آپلود ناموفق');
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
