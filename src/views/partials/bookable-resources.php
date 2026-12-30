<section class="panel">
<h2>منابع و جایگاه‌های قابل رزرو</h2>
<p>منابع فیزیکی مثل صندلی آرایشگاه، اتاق، کلاس، دستگاه یا جایگاه تعمیرگاه مستقل از اشخاص تعریف می‌شوند. هر منبع می‌تواند به یک یا چند خدمت اختصاص یابد. اگر یک خدمت هیچ منبعی نداشته باشد، رزرو آن بدون منبع انجام می‌شود.</p>
<form method="post" class="inline-form"><?=csrfField()?>
<label>نام منبع<input name="name" maxlength="150" required placeholder="صندلی ۱ یا اتاق مشاوره"></label>
<label>نوع منبع<select name="resource_type"><option value="chair">صندلی</option><option value="room">اتاق / کلاس</option><option value="machine">دستگاه</option><option value="bay">جایگاه</option><option value="other">سایر</option></select></label>
<label>ظرفیت همزمان<input type="number" name="capacity" min="1" max="1000" value="1" required></label>
<button name="action" value="resource_create">ایجاد منبع</button></form>
<?php foreach($bookableResources as $resource):?>
<details><summary><?=esc($resource['name'])?> — ظرفیت <?=esc($resource['capacity'])?> — <?=$resource['active']?'فعال':'غیرفعال'?></summary>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>">
<label>نام<input name="name" value="<?=esc($resource['name'])?>" maxlength="150" required></label>
<label>نوع<select name="resource_type"><?php foreach(['chair'=>'صندلی','room'=>'اتاق / کلاس','machine'=>'دستگاه','bay'=>'جایگاه','other'=>'سایر'] as $type=>$label):?><option value="<?=esc($type)?>" <?=$resource['resource_type']===$type?'selected':''?>><?=esc($label)?></option><?php endforeach;?></select></label>
<label>ظرفیت<input type="number" name="capacity" value="<?=esc($resource['capacity'])?>" min="1" max="1000" required></label>
<button name="action" value="resource_edit">ذخیره</button><button name="action" class="btn secondary" value="<?=$resource['active']?'resource_disable':'resource_enable'?>"><?=$resource['active']?'غیرفعال':'فعال'?>‌سازی</button></form>
<?php foreach($resourceServices as $link):if((int)$link['resource_id']!==(int)$resource['id'])continue;?>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>"><input type="hidden" name="service_id" value="<?=esc($link['service_id'])?>"><span>خدمت: <?=esc($link['service_name'])?></span><label>علت حذف (الزامی)<input name="reason" minlength="5" maxlength="500" required placeholder="علت قطع ارتباط منبع و خدمت"></label><button class="btn secondary" name="action" value="resource_service_detach">حذف ارتباط</button></form>
<?php endforeach;?>
<h3>ساعات کاری مستقل منبع</h3>
<p>اگر ساعت اختصاصی تعیین نشده باشد، این منبع از تقویم واحد پیروی می‌کند. پس از تعریف اولین ساعت هفتگی، فقط بازه‌های تعریف‌شده مجاز هستند. برای بازگشت به تقویم واحد، همه ساعات اختصاصی را حذف کنید.</p>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>">
<label>روز هفته<select name="weekday"><?php foreach([0=>'شنبه',1=>'یکشنبه',2=>'دوشنبه',3=>'سه‌شنبه',4=>'چهارشنبه',5=>'پنجشنبه',6=>'جمعه'] as $day=>$dayName):?><option value="<?=$day?>"><?=esc($dayName)?></option><?php endforeach;?></select></label>
<label>شروع<input type="time" name="start" required></label><label>پایان<input type="time" name="end" required></label>
<button name="action" value="resource_hours_add">افزودن ساعت کاری</button></form>
<?php foreach($resourceHours as $hours):if((int)$hours['resource_id']!==(int)$resource['id'])continue;?>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>"><input type="hidden" name="row_id" value="<?=esc($hours['id'])?>">
<span><?=esc([0=>'شنبه',1=>'یکشنبه',2=>'دوشنبه',3=>'سه‌شنبه',4=>'چهارشنبه',5=>'پنجشنبه',6=>'جمعه'][(int)$hours['weekday']])?> — <?=esc(substr($hours['start_time'],0,5))?> تا <?=esc(substr($hours['end_time'],0,5))?></span>
<button class="btn secondary" name="action" value="resource_hours_delete">حذف ساعت</button></form>
<?php endforeach;?>
<h3>ساعت اضافه در تاریخ مشخص</h3>
<p>ساعات اضافه در تاریخ انتخاب‌شده به تقویم منبع افزوده می‌شوند؛ ساعات واحد و شخص خدمت‌دهنده باید همچنان مجاز باشند. تعطیلی منبع اولویت دارد.</p>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>">
<label>تاریخ شمسی<div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="<?=esc((new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d'))?>"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ شمسی</button></div></label>
<label>شروع<input type="time" name="start" required></label><label>پایان<input type="time" name="end" required></label>
<label>توضیح<input name="reason" maxlength="250"></label>
<button name="action" value="resource_opening_add">ثبت ساعت اضافه</button></form>
<?php foreach($resourceDateOpenings as $opening):if((int)$opening['resource_id']!==(int)$resource['id'])continue;?>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>"><input type="hidden" name="row_id" value="<?=esc($opening['id'])?>">
<span><?=esc(\Queue\Domain\PersianDate::format($opening['opening_date']))?> — <?=esc(substr($opening['start_time'],0,5))?> تا <?=esc(substr($opening['end_time'],0,5))?> <?=esc($opening['note'])?></span>
<button class="btn secondary" name="action" value="resource_opening_delete">حذف ساعت اضافه</button></form>
<?php endforeach;?>
<h3>تعطیلی / عدم دسترسی منبع</h3>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>">
<label>تاریخ شمسی<div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="<?=esc((new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d'))?>"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ شمسی</button></div></label>
<label>شروع<input type="time" name="start" required></label><label>پایان<input type="time" name="end" required></label>
<label>علت<input name="reason" maxlength="250"></label>
<button name="action" value="resource_absence_add">ثبت تعطیلی</button></form>
<?php foreach($resourceAbsences as $absence):if((int)$absence['resource_id']!==(int)$resource['id'])continue;?>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>"><input type="hidden" name="row_id" value="<?=esc($absence['id'])?>">
<span><?=esc(\Queue\Domain\PersianDate::format($absence['absence_date']))?> — <?=esc(substr($absence['start_time'],0,5))?> تا <?=esc(substr($absence['end_time'],0,5))?> <?=esc($absence['reason'])?></span>
<button class="btn secondary" name="action" value="resource_absence_delete">حذف تعطیلی</button></form>
<?php endforeach;?>
</details><?php endforeach;?>
<?php if($bookableResources && $serviceTypes):?>
<h3>اختصاص منبع به خدمت</h3><form method="post" class="inline-form"><?=csrfField()?>
<label>منبع<select name="resource_id" required><?php foreach($bookableResources as $resource):if(!$resource['active'])continue;?><option value="<?=esc($resource['id'])?>"><?=esc($resource['name'])?></option><?php endforeach;?></select></label>
<label>خدمت<select name="service_id" required><?php foreach($serviceTypes as $service):?><option value="<?=esc($service['id'])?>"><?=esc($service['name'])?></option><?php endforeach;?></select></label>
<label>توضیح (اختیاری)<input name="reason" minlength="5" maxlength="500" placeholder="دلیل اتصال"></label>
<button name="action" value="resource_service_attach">اتصال منبع و خدمت</button></form>
<?php endif;?>
<?php if(!empty($resourceServiceHistory)):?><section class="panel" data-resource-service-history><h3>سوابق اتصال منبع و خدمت</h3><div class="table-wrap"><table><thead><tr><th>منبع</th><th>خدمت</th><th>عملیات</th><th>علت</th><th>مدیر</th><th>زمان</th></tr></thead><tbody>
<?php foreach($resourceServiceHistory as $history):?><tr><td><?=esc($history['resource_name']??('شناسه '.$history['resource_id']))?></td><td><?=esc($history['service_name']??('شناسه '.$history['service_id']))?></td><td><?=$history['change_type']==='attached'?'اتصال':'قطع ارتباط'?></td><td><?=esc($history['reason']??'—')?></td><td><?=esc($history['changed_by_name'])?></td><td><?=esc($history['changed_at'])?></td></tr><?php endforeach;?>
</tbody></table></div></section><?php endif;?>
</section>
