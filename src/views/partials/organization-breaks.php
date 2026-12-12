<section class="panel"><h2>زمان‌های استراحت و توقف رزرو</h2>
<p>استراحت شرکت برای واحدها نیز اعمال می‌شود. نوبت‌های قبلی و پرداخت‌های در جریان خودکار لغو نمی‌شوند. قبل از تغییر، نوبت‌های موجود را بررسی کنید.</p>
<form method="post" class="inline-form"><?=csrfField()?>
<label>عنوان<input name="title" maxlength="150" required placeholder="نماز یا ناهار"></label>
<label>نوع<select name="mode"><option value="weekly">هفتگی</option><option value="date">تاریخ خاص</option></select></label>
<label>روز هفته<select name="weekday"><?php foreach(['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'] as $i=>$day):?><option value="<?=$i?>"><?=esc($day)?></option><?php endforeach;?></select></label>
<div class="calendar-field"><input type="hidden" class="iso-date" name="break_date" value="<?=esc(date('Y-m-d'))?>"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ خاص</button></div>
<label>شروع<input type="time" name="start_time" required></label><label>پایان<input type="time" name="end_time" required></label>
<button class="btn" name="action" value="break_create">افزودن استراحت</button></form>
<div class="table-wrap"><table><thead><tr><th>عنوان</th><th>مالک</th><th>روز</th><th>شروع</th><th>پایان</th><th>عملیات</th></tr></thead><tbody>
<?php foreach($breaks as $b):?><tr><td><?=esc($b['title'])?></td><td><?=esc($b['owner_name'])?></td><td><?=esc($b['break_date']===null?['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'][(int)$b['weekday']]:\Queue\Domain\PersianDate::format($b['break_date']))?></td><td><?=esc(substr($b['start_time'],0,5))?></td><td><?=esc(substr($b['end_time'],0,5))?></td><td><?php if((int)$b['organization_id']===$org):?><form method="post"><?=csrfField()?><input type="hidden" name="break_id" value="<?=esc($b['id'])?>"><button name="action" value="break_delete">حذف</button></form><?php else:?>ارث‌بری از شرکت<?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div></section>
