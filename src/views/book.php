<div id="book-workspace" data-partial-root data-org="<?=esc($orgId)?>">
<div class="page-head"><h1><?=esc($o['name'])?></h1><?php if($o['logo_path']):?><img class="logo" src="<?=esc(assetUrl($o['logo_path']))?>" alt="لوگو"><?php endif;?></div>
<p><?=esc($o['description'])?></p>
<?php require __DIR__.'/partials/social-public.php';?>
<div data-ajax-region="booking-date" tabindex="-1">
<div class="panel"><h2>انتخاب روز</h2><form method="get" class="inline-form"><input type="hidden" name="route" value="book"><input type="hidden" name="org" value="<?=$orgId?>"><div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="<?=esc($date)?>"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ شمسی</button></div><button class="btn">نمایش ساعت‌ها</button></form></div>
</div><div data-ajax-region="booking-slots" tabindex="-1">
<div class="panel"><h2>ساعت‌های قابل رزرو</h2>
<?php if(!$customer):?><p class="notice">برای رزرو <a href="<?=esc(route('login'))?>">وارد شوید</a> یا <a href="<?=esc(route('register'))?>">ثبت‌نام کنید</a>.</p><?php endif;?>
<?php if($serviceSelectionRequired):?>
<p>خدمت، ارائه‌دهنده و زمان را انتخاب کنید. ظرفیت و مبلغ نهایی در زمان ثبت دوباره بررسی می‌شود.</p>
<?php if($serviceOptions):?>
<form method="post" action="<?=esc(route('reserve'))?>" class="booking-form">
<?=csrfField()?><input type="hidden" name="org" value="<?=$orgId?>"><input type="hidden" name="date" value="<?=esc($date)?>">
<div class="slots">
<?php foreach($serviceOptions as $option):?>
<label class="slot-choice"><input type="radio" name="selection" value="<?=esc($option['time'].'|'.$option['service_id'].'|'.$option['provider_id'].'|'.($option['resource_id']??0))?>" data-ajax-free="<?=((int)$option['price']['payable_irr']===0)?'1':'0'?>" <?= $option['checkout_available']?'required':'disabled'?>>
<span><strong><?=esc($option['time'])?> — <?=esc($option['service_name'])?></strong>
<small>ارائه‌دهنده: <?=esc($option['provider_name'])?><?= $option['room']!==''?' | '.esc($option['room']):'' ?></small>
<?php if($option['resource_id']!==null):?><small>منبع رزرو: <?=esc($option['resource_name'])?></small><?php endif;?>
<?php if($option['specialties']!==''):?><small>تخصص: <?=esc($option['specialties'])?></small><?php endif;?>
<small>مدت خدمت: <?=esc($option['duration'])?> دقیقه</small>
<small>تعرفه خدمت: <?=number_format((int)$option['price']['total_irr'])?> ریال</small>
<small>پرداخت هنگام رزرو: <?=number_format((int)$option['price']['payable_irr'])?> ریال</small>
<?php if(!$option['checkout_available']):?><small>پرداخت آنلاین فعلاً غیرفعال است</small><?php endif;?>
</span></label>
<?php endforeach;?>
</div>
<?php if($customer):?><?=challengeField()?><button class="btn">ادامه رزرو نوبت</button><?php endif;?>
</form>
<?php else:?><div class="empty">برای این روز ارائه‌دهنده و خدمت فعال با ظرفیت آزاد و مدت سازگار یافت نشد.</div><?php endif;?>
<?php elseif($slots):?>
<form method="post" action="<?=esc(route('reserve'))?>" class="booking-form"><?=csrfField()?><input type="hidden" name="org" value="<?=$orgId?>"><input type="hidden" name="date" value="<?=esc($date)?>">
<div class="slots"><?php foreach($slots as $s):?><label class="slot-choice"><input type="radio" name="time" value="<?=esc($s['start'])?>" data-ajax-free="<?=($policy['mode']==='free' && $s['booking_price']!==null && (int)$s['booking_price']['payable_irr']===0)?'1':'0'?>" <?=($s['remaining'] && $s['checkout_available'])?'required':'disabled'?>><span><strong><?=esc($s['start'])?></strong><?php if(!$s['booking_price']):?><small>تعرفه نامعتبر؛ رزرو غیرفعال</small><?php elseif($s['booking_price']['total_irr']===0):?><small>رزرو و خدمت رایگان</small><?php else:?><small>هزینه کل: <?=number_format($s['booking_price']['total_irr'])?> ریال</small><small>پرداخت هنگام رزرو: <?=number_format($s['booking_price']['payable_irr'])?> ریال</small><?php if(!$s['checkout_available']):?><small>پرداخت آنلاین فعلاً غیرفعال است</small><?php endif;?><?php endif;?><small>باقیمانده: <?=$s['remaining']?></small></span></label><?php endforeach;?></div>
<?php if($customer):?><?=challengeField()?><button class="btn">ادامه رزرو نوبت</button><?php endif;?></form>
<?php else:?><div class="empty">برای این روز ساعتی تعریف نشده است.</div><?php endif;?>
</div>

</div>
<?php require __DIR__.'/partials/profile-public.php';?>
</div>
