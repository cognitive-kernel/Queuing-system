<?php
declare(strict_types=1);
  if($method!=='POST')abort(405,'روش غیرمجاز');$u=requireUser();
  db()->beginTransaction();
  try{
   $b=query('SELECT b.*,s.slot_date,s.start_time,s.organization_id FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND b.customer_id=? FOR UPDATE',[(int)($_POST['booking_id']??0),$u['id']])->fetch();
   if(!$b||$b['status']!=='confirmed'||($b['slot_date'].' '.substr($b['start_time'],0,5))<=date('Y-m-d H:i'))abort(409,'این نوبت قابل لغو نیست.');
   query("UPDATE bookings SET status='cancelled',cancelled_at=UTC_TIMESTAMP() WHERE id=?",[$b['id']]);
   query('UPDATE slots SET booked_count=booked_count-1 WHERE id=? AND booked_count>0',[$b['slot_id']]);
   audit('booking.cancelled',(int)$b['organization_id'],['booking'=>$b['id']]);db()->commit();flash('ok','نوبت لغو شد.');redirect(route('dashboard'));
  }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
