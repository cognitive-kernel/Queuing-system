<?php
 echo '<h1>مدیریت نوبت‌ها</h1><div class="panel"><form method="get" class="inline-form"><input type="hidden" name="route" value="manage-bookings"><input type="hidden" name="org" value="'.$org.'"><div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="'.esc($date).'"><button type="button" class="date-trigger" data-calendar>تاریخ مقصد</button></div><label>بازه تقویم<select name="range">';
 foreach(['day'=>'روزانه','week'=>'هفتگی','month'=>'۳۰ روزه'] as $value=>$label)echo '<option value="'.$value.'" '.($range===$value?'selected':'').'>'.$label.'</option>';
 echo '</select></label><button class="btn">نمایش زمان‌های مقصد</button></form></div>';

 require __DIR__.'/partials/manager-calendar.php';
 foreach($rows as $b){
  echo '<div class="panel"><strong>'.esc($b['first_name'].' '.$b['last_name']).'</strong> | <span data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</span> | '.esc($b['start_time']).' | '.esc($b['reference_code']).'<form method="post" class="inline-form">'.csrfField().'<input type="hidden" name="id" value="'.$b['id'].'"><input type="hidden" name="date" value="'.esc($date).'"><label>زمان مقصد<select name="time">';
  foreach($slots as $s)if($s['remaining']>0)echo '<option value="'.esc($s['start']).'">'.esc($s['start']).'</option>';
  echo '</select></label><button class="btn" '.(!$slots?'disabled':'').' name="action" value="move" data-confirm="نوبت جابه‌جا شود؟">جابه‌جایی</button><button class="btn secondary" name="action" value="cancel" data-confirm="نوبت لغو شود؟">لغو</button></form>';
  echo '<p>ارائه‌دهنده: '.esc($b['provider_name']??'تخصیص نیافته').'</p><form method="post" class="inline-form">'.csrfField().'<input type="hidden" name="id" value="'.esc($b['id']).'"><select name="provider_id" required><option value="">انتخاب ارائه‌دهنده</option>';
  foreach($providers as $p)if($p['active'] && (int)$p['id']!==(int)$b['provider_id'])echo '<option value="'.esc($p['id']).'">'.esc($p['full_name']).'</option>';
  echo '</select>';
  if($b['provider_id'])echo '<input type="hidden" name="previous_provider" value="'.esc($b['provider_id']).'"><label><input type="checkbox" required name="consent" value="1"> رضایت مشتری برای این تغییر را دریافت کردم</label>';
  echo '<button class="btn" name="action" value="assign_provider">تخصیص</button></form></div>';
 }

 require __DIR__.'/partials/reception-accounts.php';
 require __DIR__.'/partials/reception.php';
 require __DIR__.'/partials/booking-notifications.php';
