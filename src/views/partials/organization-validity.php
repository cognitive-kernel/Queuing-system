<section class="panel"><h2>اعتبار زمانی شرکت‌ها</h2><p>انقضا فقط رزرو جدید را متوقف می‌کند؛ نوبت‌های قبلی برقرار هستند. تاریخ پایان شامل تمام روز است. اعتبار نامحدود مانع مسدودسازی دستی نیست.</p>
<?php foreach($orgs as $company):if($company['parent_id'])continue;?>
<h3><?=esc($company['name'])?></h3><p>وضعیت دستی: <?=$company['manual_enabled']?'مجاز':'مسدود'?> — وضعیت رزرو جدید: <?=organizationAcceptsBookings((int)$company['id'])?'مجاز':'متوقف'?></p>
<form method="post"><?=csrfField()?><input type="hidden" name="action" value="validity"><input type="hidden" name="org" value="<?=esc($company['id'])?>">
<label>شروع اعتبار</label><div class="calendar-field"><input type="hidden" class="iso-date" name="valid_from" value="<?=esc($company['valid_from']??date('Y-m-d'))?>"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ شروع</button></div>
<label>پایان اعتبار</label><div class="calendar-field"><input type="hidden" class="iso-date" name="valid_until" value="<?=esc($company['valid_until']??'')?>"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ پایان</button></div>
<label><input type="checkbox" name="unlimited" value="1" <?=$company['valid_until']===null?'checked':''?>>اعتبار نامحدود (بدون تاریخ پایان)</label><button class="btn">ذخیره اعتبار</button></form>
<?php endforeach;?></section>