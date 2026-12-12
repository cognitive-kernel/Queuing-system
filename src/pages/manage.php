<?php
declare(strict_types=1);
  require_once dirname(__DIR__).'/services/social-links.php';
  require_once dirname(__DIR__).'/services/organization-profile.php';
  require_once dirname(__DIR__).'/services/organization-logo.php';
  require_once dirname(__DIR__).'/repositories/schedule-rules.php';
  require_once dirname(__DIR__).'/repositories/organization.php';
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
    updateOrganizationIdentity($org,$name,$desc);
   }elseif($action==='logo'){
    saveOrganizationLogo($org,$_FILES['logo']??null);
   }elseif($action==='weekly'||$action==='override'){
    $start=(string)($_POST['start']??'');$end=(string)($_POST['end']??'');$mins=(int)($_POST['minutes']??0);$cap=(int)($_POST['capacity']??0);$price=(string)($_POST['price']??'');
    if($action==='weekly'){
     $day=(int)($_POST['weekday']??-1);if($day<0||$day>6)abort(422,'روز نامعتبر');rule($start,$end,$mins,$cap,$price);
     insertWeeklyRule($org,$day,$start,$end,$mins,$cap,$price);
    }else{
     $date=(string)($_POST['date']??'');$closed=isset($_POST['closed'])?1:0;
     if(!validDate($date)||$date<date('Y-m-d'))abort(422,'تاریخ نامعتبر');
     if(!$closed)rule($start,$end,$mins,$cap,$price);
     upsertDateOverride($org,$date,$closed,$start,$end,$mins,$cap,$price);
    }
   }elseif($action==='delete_weekly'){
    deleteWeeklyRule($org,(int)($_POST['id']??0));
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
