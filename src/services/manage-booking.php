<?php
declare(strict_types=1);
function changeManagedBooking(int $org,int $id,string $action,string $date,string $time): void {
 requireManage($org);
  db()->beginTransaction();
  try{
   query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
   $b=query('SELECT b.*,s.slot_date,s.start_time FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND s.organization_id=? FOR UPDATE',[$id,$org])->fetch();
   if(!$b||$b['status']!=='confirmed'||($b['slot_date'].' '.substr($b['start_time'],0,5))<=date('Y-m-d H:i'))abort(409,'نوبت قابل تغییر نیست.');
   if($action==='cancel'){
    query("UPDATE bookings SET status='cancelled',cancelled_at=UTC_TIMESTAMP() WHERE id=?",[$id]);
   }elseif($action==='move'){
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
}
