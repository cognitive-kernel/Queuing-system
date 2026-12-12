<?php
declare(strict_types=1);
  echo '<p><a class="btn secondary" href="'.esc(route('manage-bookings',['org'=>$org])).'">مدیریت نوبت‌ها</a></p>';
  echo '<p><a class="btn secondary" href="'.esc(route('reports',['org'=>$org])).'">گزارش عملکرد مجموعه</a></p>';
  echo '<div class="page-head"><h1>مدیریت '.esc($o['name']).'</h1><a class="btn secondary" href="'.esc(route('book',['org'=>$org])).'">صفحه رزرو</a></div>';
  echo '<div class="two-col"><div class="panel"><h2>نام و مشخصات</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="profile"><label>نام نمایشی<input name="name" value="'.esc($o['name']).'" required></label><label>توضیحات<textarea name="description">'.esc($o['description']).'</textarea></label><button class="btn">ذخیره</button></form></div><div class="panel"><h2>لوگوی اختصاصی</h2>';
  if($o['logo_path'])echo '<img class="logo" src="'.esc($o['logo_path']).'" alt="لوگو">';
  echo '<form method="post" enctype="multipart/form-data">'.csrfField().'<input type="hidden" name="action" value="logo"><label>PNG / JPG / WebP<input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp" required></label><button class="btn">آپلود لوگو</button></form></div></div>';
  echo '<div class="two-col"><div class="panel"><h2>ساعت هفتگی</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="weekly"><label>روز هفته<select name="weekday">';
  $days=['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'];
  foreach($days as $i=>$day)echo '<option value="'.$i.'">'.$day.'</option>';
  echo '</select></label>'.fields().'<button class="btn">افزودن ساعت</button></form></div><div class="panel"><h2>روز خاص / تعطیلی</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="override"><label>تاریخ شمسی<div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="'.date('Y-m-d').'"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ</button></div></label><label class="check"><input type="checkbox" name="closed">تعطیل است</label>'.fields().'<button class="btn">ثبت تاریخ</button></form></div></div>';
  echo '<div class="panel"><h2>قوانین هفتگی</h2><div class="table-wrap"><table><tr><th>روز</th><th>بازه</th><th>دقیقه</th><th>ظرفیت</th><th>قیمت ریال</th><th>عملیات</th></tr>';
  foreach($weeklyRules as $r)echo '<tr><td>'.$days[$r['weekday']].'</td><td>'.esc(substr($r['start_time'],0,5)).' تا '.esc(substr($r['end_time'],0,5)).'</td><td>'.$r['slot_minutes'].'</td><td>'.$r['capacity'].'</td><td>'.number_format((int)$r['price_irr']).'</td><td><form method="post">'.csrfField().'<input type="hidden" name="action" value="delete_weekly"><input type="hidden" name="id" value="'.$r['id'].'"><button class="link-button">حذف</button></form></td></tr>';
  echo '</table></div></div><div class="panel"><h2>استثناهای آینده</h2><div class="table-wrap"><table><tr><th>تاریخ</th><th>وضعیت</th><th>شروع</th><th>پایان</th></tr>';
  foreach($dateOverrides as $r)echo '<tr><td data-jdate="'.esc($r['work_date']).'">'.esc($r['work_date']).'</td><td>'.($r['is_closed']?'تعطیل':'باز').'</td><td>'.esc($r['start_time']).'</td><td>'.esc($r['end_time']).'</td></tr>';
  echo '</table></div></div><div class="panel"><h2>نوبت‌های مجموعه</h2><div class="table-wrap"><table><tr><th>مشتری</th><th>موبایل</th><th>تاریخ</th><th>ساعت</th><th>کد رهگیری</th><th>وضعیت</th></tr>';
  foreach($recentBookings as $b)echo '<tr><td>'.esc($b['first_name'].' '.$b['last_name']).'</td><td>'.esc($b['phone']).'</td><td data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</td><td>'.esc(substr($b['start_time'],0,5)).'</td><td>'.esc($b['reference_code']).'</td><td>'.($b['status']==='confirmed'?'تأیید':'لغو').'</td></tr>';
  echo '</table></div></div>';
