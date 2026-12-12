<?php
declare(strict_types=1);
function manageBooking(int $org): void {
 requireManage($org);findOrg($org);
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  rateLimit('manager-booking',60,600);
  $id=(int)($_POST['id']??0);$action=(string)($_POST['action']??'');
  db()->beginTransaction();
  try{
   query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
   $b=query('SELECT b.*,s.slot_date,s.start_time FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND s.organization_id=? FOR UPDATE',[$id,$org])->fetch();
   if(!$b||$b['status']!=='confirmed'||($b['slot_date'].' '.substr($b['start_time'],0,5))<=date('Y-m-d H:i'))abort(409,'نوبت قابل تغییر نیست.');
   if($action==='cancel'){
    query("UPDATE bookings SET status='cancelled',cancelled_at=UTC_TIMESTAMP() WHERE id=?",[$id]);
   }elseif($action==='move'){
    $date=(string)($_POST['date']??'');$time=(string)($_POST['time']??'');
    $selected=null;
    foreach(availableSlots($org,$date) as $s)if($s['start']===$time)$selected=$s;
    if(!$selected||$selected['remaining']<1)abort(409,'زمان جدید ظرفیت ندارد.');
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,price_irr) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[$org,$date,$time,$selected['end'],$selected['capacity'],$selected['price_irr']]);
    $sid=(int)db()->lastInsertId();
    if($sid===(int)$b['slot_id'])abort(409,'زمان جدید با زمان قبلی یکسان است.');
    if(query("SELECT 1 FROM bookings WHERE slot_id=? AND customer_id=? AND status='confirmed'",[$sid,$b['customer_id']])->fetchColumn())abort(409,'مشتری در زمان جدید رزرو دارد.');
    if(query('UPDATE slots SET booked_count=booked_count+1 WHERE id=? AND booked_count<capacity',[$sid])->rowCount()!==1)abort(409,'ظرفیت تکمیل شده است.');
    query('UPDATE bookings SET slot_id=? WHERE id=?',[$sid,$id]);
   }else abort(422,'عملیات نامعتبر');
   if(query('UPDATE slots SET booked_count=booked_count-1 WHERE id=? AND booked_count>0',[$b['slot_id']])->rowCount()!==1)abort(409,'عدم تطابق ظرفیت');
   audit('manager.booking.'.$action,$org,['booking'=>$id,'old_slot'=>$b['slot_id'],'new_slot'=>$sid??null]);db()->commit();
  }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
  flash('ok','تغییر نوبت ثبت شد.');redirect(route('manage-bookings',['org'=>$org]));
 }
 $date=(string)($_GET['date']??date('Y-m-d'));if(!validDate($date))abort(422,'تاریخ نامعتبر');
 echo '<h1>مدیریت نوبت‌ها</h1><div class="panel"><form method="get" class="inline-form"><input type="hidden" name="route" value="manage-bookings"><input type="hidden" name="org" value="'.$org.'"><div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="'.esc($date).'"><button type="button" class="date-trigger" data-calendar>تاریخ مقصد</button></div><button class="btn">نمایش زمان‌های مقصد</button></form></div>';
 $slots=availableSlots($org,$date);
 $rows=query("SELECT b.id,b.reference_code,s.slot_date,s.start_time,u.first_name,u.last_name FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN users u ON u.id=b.customer_id WHERE s.organization_id=? AND b.status='confirmed' AND s.slot_date>=? ORDER BY s.slot_date,s.start_time LIMIT 100",[$org,date('Y-m-d')])->fetchAll();
 foreach($rows as $b){
  echo '<div class="panel"><strong>'.esc($b['first_name'].' '.$b['last_name']).'</strong> | <span data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</span> | '.esc($b['start_time']).' | '.esc($b['reference_code']).'<form method="post" class="inline-form">'.csrfField().'<input type="hidden" name="id" value="'.$b['id'].'"><input type="hidden" name="date" value="'.esc($date).'"><label>زمان مقصد<select name="time">';
  foreach($slots as $s)if($s['remaining']>0)echo '<option value="'.esc($s['start']).'">'.esc($s['start']).'</option>';
  echo '</select></label><button class="btn" name="action" value="move" data-confirm="نوبت جابه‌جا شود؟">جابه‌جایی</button><button class="btn secondary" name="action" value="cancel" data-confirm="نوبت لغو شود؟">لغو</button></form></div>';
 }
}
