<?php
declare(strict_types=1);
  if($method!=='POST')abort(405,'روش غیرمجاز');
  $u=requireUser();rateLimit('reserve-ip',30,600);rateLimit('reserve-account',10,600,(string)$u['id']);checkChallenge();
  if(!$u['phone'])abort(403,'برای رزرو حساب مشتری با شماره موبایل لازم است.');
  $org=(int)($_POST['org']??0);$date=(string)($_POST['date']??'');$time=(string)($_POST['time']??'');
  if(!validDate($date)||!validTime($time))abort(422,'تاریخ یا زمان نامعتبر');
  $ref=createBooking($org,$date,$time,(int)$u['id']);
   flash('ok','نوبت ثبت شد. کد رهگیری: '.$ref.' (این ثبت به معنی پرداخت هزینه نیست.)');redirect(route('dashboard'));
