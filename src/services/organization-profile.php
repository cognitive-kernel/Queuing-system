<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/repositories/organization-profile.php';
function profileFields(): array {
 return ['legal_name'=>['نام حقوقی',150],'registration_number'=>['شماره ثبت',50],'phone'=>['تلفن تماس عمومی',50],'email'=>['ایمیل عمومی',254],'province'=>['استان',100],'city'=>['شهر',100],'address'=>['نشانی کامل',1000],'postal_code'=>['کد پستی',20],'about'=>['درباره ما',8000]];
}
function validateOrganizationProfile(array $input): array {
 $result=[];
 foreach(profileFields() as $key=>[$label,$max]){
  $value=$input[$key]??'';
  if(!is_string($value)||!mb_check_encoding($value,'UTF-8')||mb_strlen($value)>$max||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$value))abort(422,'مقدار نامعتبر: '.$label);
  $result[$key]=trim($value);
 }
 if($result['email']!==''&&!filter_var($result['email'],FILTER_VALIDATE_EMAIL))abort(422,'ایمیل نامعتبر');
 if($result['phone']!==''&&!preg_match('/^[\p{Nd}+() .-]+$/u',$result['phone']))abort(422,'تلفن نامعتبر');
 foreach(['latitude'=>90,'longitude'=>180] as $key=>$limit){
  $v=$input[$key]??'';
  if(!is_string($v))abort(422,'مختصات نامعتبر');
  $v=trim($v);
  if($v===''){$result[$key]=null;continue;}
  if(!preg_match('/^-?\d{1,3}(?:\.\d{1,6})?$/D',$v)||abs((float)$v)>$limit)abort(422,'مختصات نامعتبر');
  $result[$key]=$v;
 }
 if(($result['latitude']===null)!==($result['longitude']===null))abort(422,'هر دو مختصات را وارد کنید.');
 return $result;
}
function saveOrganizationProfile(int $org,array $input): void {
 requireManage($org);
 persistOrganizationProfile($org,validateOrganizationProfile($input));
}
function organizationMapLinks(array $profile): array {
 if(!isset($profile['latitude'],$profile['longitude']))return [];
 $lat=(string)$profile['latitude'];$lon=(string)$profile['longitude'];
 return ['نقشه OpenStreetMap'=>'https://www.openstreetmap.org/?'.http_build_query(['mlat'=>$lat,'mlon'=>$lon]).'#map=17/'.$lat.'/'.$lon,'مسیریابی Google Maps'=>'https://www.google.com/maps/dir/?'.http_build_query(['api'=>1,'destination'=>$lat.','.$lon])];
}
