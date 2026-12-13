<?php
declare(strict_types=1);
  echo '<div class="page-head"><h1>سلام، '.esc($u['first_name']).'</h1><a class="btn secondary" href="'.esc(route('home')).'">نوبت جدید</a></div>';
  echo '<p><a class="btn secondary" href="'.esc(route('account')).'">تغییر رمز عبور</a></p>';
  if((int)$u['is_superadmin'])echo '<p><a class="btn secondary" href="'.esc(route('reports')).'">گزارش کل سامانه</a></p>';
  if((int)$u['is_superadmin'])echo '<p><a class="btn secondary" href="'.esc(route('users')).'">مدیریت کاربران</a></p><p><a class="btn" href="'.esc(route('admin')).'">مدیریت کل سایت</a></p>';
  echo '<div class="panel"><h2>مدیریت مجموعه‌های شما</h2><div class="chips">';
  foreach($organizations as $o)echo '<a class="chip" href="'.esc(route('manage',['org'=>$o['id']])).'">'.esc($o['name']).'</a>';
  foreach($organizations as $o)echo '<a class="chip" href="'.esc(route('reports',['org'=>$o['id']])).'">گزارش '.esc($o['name']).'</a><a class="chip" href="'.esc(route('manage-bookings',['org'=>$o['id']])).'">نوبت‌های '.esc($o['name']).'</a>';
  echo '</div></div><div class="panel"><h2>نوبت‌های من</h2><div class="table-wrap"><table><tr><th>مجموعه</th><th>تاریخ</th><th>ساعت</th><th>هزینه ریال</th><th>کد رهگیری</th><th>وضعیت</th><th>عملیات</th></tr>';

  if (!$rows) echo '<tr><td colspan="7">هنوز نوبتی ثبت نشده است.</td></tr>';
  foreach($rows as $b){
   echo '<tr><td>'.esc($b['name']).'</td><td data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</td><td>'.esc(substr($b['start_time'],0,5)).'</td><td>'.number_format((int)$b['fee_irr']).'</td><td>'.esc($b['reference_code']).'</td><td>'.($b['status']==='confirmed'?'تأیید':'لغو');
   if ($b['status']==='confirmed') {
       if ($b['provider_name']) echo '<br>'.esc($b['provider_name'].' '.$b['location_label']);
       if ($b['public_number']) echo '<br>شماره صف <bdi>'.esc($b['public_number']).'</bdi>';
       if ($b['absent'] && !in_array($b['queue_status'],['serving','finished','missed'],true)) {
           echo '<br><strong>غیبت ارائه‌دهنده، لطفاً با پذیرش هماهنگ کنید.</strong>';
       } elseif ($b['queue_status']) {
           echo '<br>'.esc(['waiting'=>'در انتظار','called'=>'فراخوان شده','serving'=>'در حال خدمت','finished'=>'پایان خدمت','missed'=>'عدم حضور'][$b['queue_status']]??'');
       }
   }
   echo '</td><td>';
   if($b['status']==='confirmed'&&!$b['public_number']&&($b['slot_date'].' '.substr($b['start_time'],0,5))>date('Y-m-d H:i'))echo '<form method="post" action="'.esc(route('cancel')).'">'.csrfField().'<input type="hidden" name="booking_id" value="'.$b['id'].'"><button class="link-button" data-confirm="این نوبت لغو شود؟">لغو</button></form>';
   echo '</td></tr>';
  }
  echo '</table></div></div>';

require __DIR__.'/partials/payment-history.php';

foreach($subscriptionCompanies as $company)echo '<p>'.esc($company['name']).' — '.(organizationAcceptsBookings((int)$company['id'])?'رزرو جدید مجاز':'رزرو جدید متوقف؛ سوابق نوبت محفوظ است'). ' <a class="btn" href="'.esc(route('subscription',['org'=>$company['id']])).'">مدیریت اشتراک</a></p>';
