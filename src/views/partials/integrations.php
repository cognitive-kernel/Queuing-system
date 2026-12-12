<?php declare(strict_types=1); ?>
<section class="panel"><h2>تنظیمات پیامک و پرداخت</h2>
<p>این تنظیمات در مرحله آماده‌سازی اتصال هستند؛ دریافت وجه هنوز فعال نشده است.</p>
<form method="post" autocomplete="off"><?=csrfField()?><input type="hidden" name="action" value="integrations">
<?php foreach(['sms_provider'=>['سرویس پیامک',['inherit'=>'ارث‌بری','disabled'=>'غیرفعال','kavenegar'=>'کاوه‌نگار']],'payment_provider'=>['درگاه پرداخت',['inherit'=>'ارث‌بری','disabled'=>'غیرفعال','zarinpal'=>'زرین‌پال']],'booking_mode'=>['نوع رزرو',['inherit'=>'ارث‌بری','free'=>'رایگان','deposit'=>'بیعانه','full'=>'پرداخت کامل']]] as $field=>[$label,$options]): ?>
<label><?=esc($label)?><select name="<?=esc($field)?>"><?php foreach($options as $value=>$name): ?><option value="<?=esc($value)?>" <?=$integrations[$field]===$value?'selected':''?>><?=esc($name)?></option><?php endforeach; ?></select></label>
<?php endforeach; ?>
<label>کلید API پیامک<input type="password" name="sms_key" autocomplete="new-password" placeholder="<?=$integrations['sms_saved']?'ذخیره شده؛ خالی بماند':'کلید جدید'?>"></label>
<label>شماره فرستنده<input name="sms_sender" value="<?=esc($integrations['sms_sender'])?>"></label>
<label>شناسه پذیرنده درگاه<input type="password" name="merchant" autocomplete="new-password" placeholder="<?=$integrations['payment_saved']?'ذخیره شده؛ خالی بماند':'شناسه جدید'?>"></label>
<label>درصد بیعانه<input type="number" name="deposit_percent" min="1" max="100" value="<?=esc((int)$integrations['deposit_percent'])?>" required></label>
<button class="btn">ذخیره تنظیمات</button></form></section>
