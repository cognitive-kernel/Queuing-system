<?php
declare(strict_types=1);
  echo '<div class="two-col"><div class="panel"><h2>ساعت هفتگی</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="weekly"><label>روز هفته<select name="weekday">';
  $days=['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'];
  foreach($days as $i=>$day)echo '<option value="'.$i.'">'.$day.'</option>';
  echo '</select></label>'.fields().'<button class="btn">افزودن ساعت</button></form></div><div class="panel"><h2>روز خاص / تعطیلی</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="override"><label>تاریخ شمسی<div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="'.date('Y-m-d').'"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ</button></div></label><label class="check"><input type="checkbox" name="closed">تعطیل است</label>'.fields().'<button class="btn">ثبت تاریخ</button></form></div></div>';
