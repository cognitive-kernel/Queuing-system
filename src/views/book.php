<div class="page-head"><h1><?=esc($o['name'])?></h1><?php if($o['logo_path']):?><img class="logo" src="<?=esc(assetUrl($o['logo_path']))?>" alt="لوگو"><?php endif;?></div>
<p><?=esc($o['description'])?></p>
<?php require __DIR__.'/partials/social-public.php';?>
<div class="panel"><h2>انتخاب روز</h2><form method="get" class="inline-form"><input type="hidden" name="route" value="book"><input type="hidden" name="org" value="<?=$orgId?>"><div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="<?=esc($date)?>"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ شمسی</button></div><button class="btn">نمایش ساعت‌ها</button></form></div>
<div class="panel"><h2>ساعت‌های قابل رزرو</h2>
<?php if(!$customer):?><p class="notice">برای رزرو <a href="<?=esc(route('login'))?>">وارد شوید</a> یا <a href="<?=esc(route('register'))?>">ثبت‌نام کنید</a>.</p><?php endif;?>
<?php if($slots):?>
<form method="post" action="<?=esc(route('reserve'))?>" class="booking-form"><?=csrfField()?><input type="hidden" name="org" value="<?=$orgId?>"><input type="hidden" name="date" value="<?=esc($date)?>">
<div class="slots"><?php foreach($slots as $s):?><label class="slot-choice"><input type="radio" name="time" value="<?=esc($s['start'])?>" required <?=($s['remaining'] && $s['checkout_available'])?'':'disabled'?>><span><strong><?=esc($s['start'])?></strong><?php if(!$s['booking_price']):?><small>تعرفه نامعتبر؛ رزرو غیرفعال</small><?php elseif($s['booking_price']['total_irr']===0):?><small>رزرو و خدمت رایگان</small><?php else:?><small>هزینه کل: <?=number_format($s['booking_price']['total_irr'])?> ریال</small><?php if($s['booking_price']['payable_irr']===0):?><small>رزرو بدون پیش‌پرداخت</small><?php endif;?><small>پرداخت هنگام رزرو (<?=$s['booking_price']['deposit_percent']?>٪): <?=number_format($s['booking_price']['payable_irr'])?> ریال</small><small>مانده هزینه: <?=number_format($s['booking_price']['balance_irr'])?> ریال</small><?php if(!$s['checkout_available']):?><small>پرداخت آنلاین فعلاً غیرفعال است</small><?php endif;?><?php endif;?><small>باقیمانده: <?=$s['remaining']?></small></span></label><?php endforeach;?></div>
<?php if($customer):?><?=challengeField()?><button class="btn">ادامه رزرو نوبت</button><?php endif;?></form>
<?php else:?><div class="empty">برای این روز ساعتی تعریف نشده است.</div><?php endif;?></div>

<?php require __DIR__.'/partials/profile-public.php';?>
