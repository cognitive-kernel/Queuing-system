<h2>ثبت نوبت حضوری توسط منشی</h2>
<p>مشتری موجود با شماره موبایل پیدا می‌شود؛ برای شماره جدید، نام و نام خانوادگی الزامی است. نوبت تنها در بازه دارای ظرفیت ایجاد می‌شود. بدهی خدمت ثبت می‌شود، اما پرداختی تأییدشده ایجاد نمی‌شود.</p>
<form method="get" class="walkin-date-form">
<input type="hidden" name="route" value="reception">
<input type="hidden" name="org" value="<?=esc($org)?>">
<input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>">
<label>روز نوبت
<input type="date" name="walkin_date" value="<?=esc($walkinDate)?>" required></label>
<button class="btn secondary">نمایش بازه‌های آزاد</button>
</form>
<form method="post" class="walkin-create-form" action="<?=esc(route('reception',['org'=>$org]))?>">
<?=csrfField()?>
<input type="hidden" name="action" value="walkin_create">
<input type="hidden" name="org" value="<?=esc($org)?>">
<input type="hidden" name="walkin_date" value="<?=esc($walkinDate)?>">
<input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>">
<input type="hidden" name="request_token" value="<?=bin2hex(random_bytes(32))?>">
<div class="walkin-person">
<label>موبایل مشتری (الزامی)
<input name="walkin_phone" type="tel" inputmode="tel" autocomplete="off" placeholder="09123456789" maxlength="20" required></label>
<label>نام (برای مشتری جدید)
<input name="walkin_first" maxlength="90" autocomplete="off"></label>
<label>نام خانوادگی (برای مشتری جدید)
<input name="walkin_last" maxlength="90" autocomplete="off"></label>
</div>
<?php if($walkinServiceRequired):?>
<p>خدمت، ارائه‌دهنده، منبع (در صورت نیاز) و ساعت آزاد را انتخاب کنید.</p>
<div class="walkin-choices">
<?php foreach($walkinOptions as $option):?>
<label class="walkin-choice"><input type="radio" name="selection" required value="<?=esc($option['time'].'|'.$option['service_id'].'|'.$option['provider_id'].'|'.($option['resource_id']??0))?>">
<span><strong><?=esc($option['time'].' — '.$option['service_name'])?></strong>
<small>ارائه‌دهنده: <?=esc($option['provider_name'])?></small>
<?php if($option['resource_id']!==null):?><small>منبع: <?=esc($option['resource_name'])?></small><?php endif;?>
<small>هزینه خدمت: <?=number_format((int)$option['price']['total_irr'])?> ریال</small></span></label>
<?php endforeach;?>
</div>
<?php elseif($walkinSlots):?>
<p>این واحد هنوز خدمت و ارائه‌دهنده اختصاصی تعریف نکرده است؛ یکی از ساعت‌های آزاد را انتخاب کنید.</p>
<div class="walkin-choices">
<?php foreach($walkinSlots as $slot):if((int)$slot['remaining']<1)continue;?>
<label class="walkin-choice"><input type="radio" name="time" required value="<?=esc($slot['start'])?>">
<span><?=esc($slot['start'])?> — ظرفیت باقی‌مانده: <?=esc($slot['remaining'])?>
— تعرفه: <?=number_format((int)$slot['price_irr'])?> ریال</span></label>
<?php endforeach;?>
</div>
<?php endif;?>
<?php if($walkinDate===(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d')):?>
<label class="walkin-arrive"><input type="checkbox" name="attend_now" value="1" checked>
مشتری اکنون حاضر است؛ هم‌زمان در صف پذیرش قرار بگیرد</label>
<?php else:?><p>برای نوبت آینده، حضور بعداً از قسمت پذیرش ثبت می‌شود.</p><?php endif;?>
<?php if(($walkinServiceRequired && $walkinOptions) || (!$walkinServiceRequired && array_filter($walkinSlots,static fn($s)=>$s['remaining']>0))):?>
<button class="btn" type="submit">ثبت نوبت حضوری</button>
<?php else:?><p class="notice">در تاریخ انتخابی ظرفیت آزاد و معتبر وجود ندارد؛ تاریخ یا برنامه کاری را تغییر دهید.</p><?php endif;?>
</form>
