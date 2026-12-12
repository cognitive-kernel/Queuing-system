<?php
declare(strict_types=1);
  if($method!=='POST')abort(405,'روش غیرمجاز');
  $u=requireUser();rateLimit('reserve-ip',30,600);rateLimit('reserve-account',10,600,(string)$u['id']);checkChallenge();
  if(!$u['phone'])abort(403,'برای رزرو حساب مشتری با شماره موبایل لازم است.');
  $org=(int)($_POST['org']??0);$date=(string)($_POST['date']??'');$time=(string)($_POST['time']??'');
  if(!organizationAcceptsBookings($org))abort(403,'رزرو جدید این مجموعه در دسترس نیست.');
  if(!validDate($date)||!validTime($time))abort(422,'تاریخ یا زمان نامعتبر');
  require_once dirname(__DIR__).'/repositories/booking-price-policy.php';
  require_once dirname(__DIR__).'/repositories/integration-policy.php';
  $policy=bookingPricePolicy($org);
  if($policy['mode']!=='free'){
      if(config('PAYMENT_ENABLED','0')!=='1')abort(503,'پرداخت آنلاین هنوز فعال نیست.');
      $callback=config('PAYMENT_CALLBACK_URL');
      if(!filter_var($callback,FILTER_VALIDATE_URL)||parse_url($callback,PHP_URL_SCHEME)!=='https'||parse_url($callback,PHP_URL_FRAGMENT)!==null)abort(503,'تنظیمات بازگشت پرداخت ناقص است.');
      $database=new \Queue\Infrastructure\Database(db());
      $hold=new \Queue\Service\PaymentHoldService($database,new \Queue\Repository\BookingRepository($database),new \Queue\Repository\PaymentIntentRepository($database),availableSlots(...),bookingPricePolicy(...),effectiveIntegration(...));
      $token=$hold->hold(new \Queue\Domain\BookingRequest($org,(int)$u['id'],$date,$time));
      $checkout=new \Queue\Service\PaymentCheckoutService($database,new \Queue\Payment\ZarinpalGateway());
      redirect($checkout->start($token,(int)$u['id'],$callback));
  }
  $ref=createBooking($org,$date,$time,(int)$u['id']);
   flash('ok','نوبت ثبت شد. کد رهگیری: '.$ref.' (این ثبت به معنی پرداخت هزینه نیست.)');redirect(route('dashboard'));
