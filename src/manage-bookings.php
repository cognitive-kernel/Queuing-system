<?php
declare(strict_types=1);
require_once __DIR__.'/services/manage-booking.php';
require_once __DIR__.'/repositories/managed-bookings.php';
function manageBooking(int $org): void {
 requireManage($org);findOrg($org);
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  rateLimit('manager-booking',60,600);
  $id=(int)($_POST['id']??0);$action=(string)($_POST['action']??'');
  changeManagedBooking($org,$id,$action,(string)($_POST['date']??''),(string)($_POST['time']??''));
  flash('ok','تغییر نوبت ثبت شد؛ اطلاع‌رسانی پیامکی در صف ارسال قرار گرفت.');redirect(route('manage-bookings',['org'=>$org]));
 }
 $date=(string)($_GET['date']??date('Y-m-d'));if(!validDate($date))abort(422,'تاریخ نامعتبر');
 $slots=availableSlots($org,$date);
 $rows=managedBookings($org);
 require __DIR__.'/views/manage-bookings.php';
}
