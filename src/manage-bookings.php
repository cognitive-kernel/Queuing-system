<?php
declare(strict_types=1);
require_once __DIR__.'/services/manage-booking.php';
require_once __DIR__.'/repositories/managed-bookings.php';
require_once __DIR__.'/repositories/booking-notifications.php';
function manageBooking(int $org): void {
 requireManage($org);findOrg($org);
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  rateLimit('manager-booking',60,600);
  $id=(int)($_POST['id']??0);$action=(string)($_POST['action']??'');
  if ($action==='retry_sms') {
   if (!retryOrganizationNotification($org,$id)) abort(409,'پیام قابل ارسال مجدد نیست.');
   audit('booking.sms.retry',$org,['notification'=>$id]);
   flash('ok','پیام در صف ارسال قرار گرفت.');
   redirect(route('manage-bookings',['org'=>$org]));
  }
  changeManagedBooking($org,$id,$action,(string)($_POST['date']??''),(string)($_POST['time']??''));
  flash('ok','تغییر نوبت ثبت شد؛ اطلاع‌رسانی پیامکی در صف ارسال قرار گرفت.');redirect(route('manage-bookings',['org'=>$org]));
 }
 $date=(string)($_GET['date']??date('Y-m-d'));if(!validDate($date))abort(422,'تاریخ نامعتبر');
 $slots=availableSlots($org,$date);
 $calendarDays=[];
 $base=new DateTimeImmutable($date,new DateTimeZone('Asia/Tehran'));
 for($i=0;$i<7;$i++){
  $day=$base->modify('+'.$i.' days')->format('Y-m-d');
  $calendarDays[$day]=availableSlots($org,$day);
 }
 $rows=managedBookings($org);
 $notifications=organizationNotifications($org);
 require __DIR__.'/views/manage-bookings.php';
}
