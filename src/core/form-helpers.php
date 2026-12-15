<?php
declare(strict_types=1);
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
