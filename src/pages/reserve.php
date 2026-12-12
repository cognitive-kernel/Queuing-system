<?php
declare(strict_types=1);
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
