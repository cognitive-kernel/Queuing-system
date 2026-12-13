<?php
declare(strict_types=1);
  echo '<div class="panel"><h2>قوانین هفتگی</h2><div class="table-wrap"><table><tr><th>روز</th><th>بازه</th><th>دقیقه</th><th>ظرفیت</th><th>قیمت ریال</th><th>عملیات</th></tr>';
  foreach($weeklyRules as $r)echo '<tr><td>'.$days[$r['weekday']].'</td><td>'.esc(substr($r['start_time'],0,5)).' تا '.esc(substr($r['end_time'],0,5)).'</td><td>'.$r['slot_minutes'].'</td><td>'.$r['capacity'].'</td><td>'.number_format((int)$r['price_irr']).'</td><td><form method="post">'.csrfField().'<input type="hidden" name="action" value="delete_weekly"><input type="hidden" name="id" value="'.$r['id'].'"><button class="link-button">حذف</button></form></td></tr>';
  echo '</table></div></div><div class="panel"><h2>استثناهای آینده</h2><div class="table-wrap"><table><tr><th>تاریخ</th><th>وضعیت</th><th>شروع</th><th>پایان</th></tr>';
  foreach($dateOverrides as $r)echo '<tr><td data-jdate="'.esc($r['work_date']).'">'.esc($r['work_date']).'</td><td>'.($r['is_closed']?'تعطیل':'باز').'</td><td>'.esc($r['start_time']).'</td><td>'.esc($r['end_time']).'</td></tr>';
  echo '</table></div></div><div class="panel"><h2>نوبت‌های مجموعه</h2><div class="table-wrap"><table><tr><th>مشتری</th><th>موبایل</th><th>تاریخ</th><th>ساعت</th><th>کد رهگیری</th><th>وضعیت</th></tr>';
  foreach($recentBookings as $b)echo '<tr><td>'.esc($b['first_name'].' '.$b['last_name']).'</td><td>'.esc($b['phone']).'</td><td data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</td><td>'.esc(substr($b['start_time'],0,5)).'</td><td>'.esc($b['reference_code']).'</td><td>'.($b['status']==='confirmed'?'تأیید':'لغو').'</td></tr>';
  echo '</table></div></div>';
