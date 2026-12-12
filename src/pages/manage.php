<?php
declare(strict_types=1);
  require_once dirname(__DIR__).'/services/social-links.php';
  require_once dirname(__DIR__).'/services/organization-profile.php';
  $org=(int)($_GET['org']??0);$u=requireManage($org);$o=findOrg($org);$title=$o['name'];
  if($method==='POST'){
   rateLimit('manage-'.(int)$u['id'],80,3600);$action=(string)($_POST['action']??'');
   if($action==='public_profile'){
    $input=$_POST['public_profile']??null;if(!is_array($input))abort(422,'اطلاعات نامعتبر');
    saveOrganizationProfile($org,$input);flash('ok','مشخصات عمومی ذخیره شد.');redirect(route('manage',['org'=>$org]));
   }elseif($action==='social_links'){
    $input=$_POST['social']??[];if(!is_array($input))abort(422,'اطلاعات نامعتبر');
    saveOrganizationSocialLinks($org,$input);flash('ok','شبکه‌های اجتماعی ذخیره شدند.');redirect(route('manage',['org'=>$org]));
   }elseif($action==='profile'){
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
require_once dirname(__DIR__).'/repositories/organization.php';
$publicProfile=organizationProfile($org);
$profileFields=profileFields();
$mapLinks=organizationMapLinks($publicProfile);
$socialLinks=organizationSocialLinks($org);
$socialPlatforms=socialPlatforms();
$weeklyRules=weeklyRules($org);
$dateOverrides=dateOverrides($org);
$recentBookings=recentBookings($org);
require dirname(__DIR__).'/views/manage.php';
