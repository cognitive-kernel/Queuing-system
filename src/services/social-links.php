<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/repositories/social-links.php';
function socialPlatforms(): array {
 return [
 'instagram'=>['اینستاگرام',['instagram.com','www.instagram.com']],
 'telegram'=>['تلگرام',['t.me','telegram.me']],
 'whatsapp'=>['واتساپ',['wa.me','api.whatsapp.com','chat.whatsapp.com']],
 'linkedin'=>['لینکدین',['linkedin.com','www.linkedin.com']],
 'youtube'=>['یوتیوب',['youtube.com','www.youtube.com','youtu.be']],
 'x'=>['ایکس',['x.com','www.x.com','twitter.com']],
 'facebook'=>['فیسبوک',['facebook.com','www.facebook.com']],
 'eitaa'=>['ایتا',['eitaa.com']],
 'bale'=>['بله',['ble.ir']],
 'rubika'=>['روبیکا',['rubika.ir']],
 'aparat'=>['آپارات',['aparat.com','www.aparat.com']],
 'website'=>['وب‌سایت',[]]
 ];
}
function validatedSocialLinks(array $input): array {
 $result=[];
 foreach(socialPlatforms() as $key=>[$label,$hosts]){
  $raw=$input[$key]??'';
  if(!is_string($raw))abort(422,'آدرس نامعتبر است.');
  $url=trim($raw);
  if($url==='')continue;
  $p=parse_url($url);
  if(strlen($url)>500||preg_match('/[\x00-\x20\x7f\\\\]/',$url)||!filter_var($url,FILTER_VALIDATE_URL)||!is_array($p)||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['port'])||($hosts&&!in_array(strtolower($p['host']),$hosts,true)))abort(422,'آدرس معتبر HTTPS برای '.$label.' وارد کنید.');
  $result[$key]=$url;
 }
 return $result;
}
function saveOrganizationSocialLinks(int $org,array $input): void {
 requireManage($org);
 replaceSocialLinks($org,validatedSocialLinks($input));
}
