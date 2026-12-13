<?php declare(strict_types=1); ?>
<section class="panel">
<h2>قالب پیامک نوبت‌ها</h2>
<p>متغیرهای نام مجموعه {organization} و کد نوبت {reference} الزامی‌اند. برای ثبت و تغییر نوبت، تاریخ {date} و ساعت {time} نیز الزامی‌اند.</p>
<form method="post">
<?=csrfField()?>
<input type="hidden" name="action" value="sms_templates">
<label>ثبت نوبت<textarea name="sms_templates[created]" maxlength="500" required><?=esc($smsTemplates['created'])?></textarea></label>
<label>تغییر نوبت<textarea name="sms_templates[move]" maxlength="500" required><?=esc($smsTemplates['move'])?></textarea></label>
<label>لغو نوبت<textarea name="sms_templates[cancel]" maxlength="500" required><?=esc($smsTemplates['cancel'])?></textarea></label>
<label>غیبت ارائه‌دهنده<textarea name="sms_templates[absence]" maxlength="500" required><?=esc($smsTemplates['absence'])?></textarea></label>
<label>رفع غیبت<textarea name="sms_templates[restored]" maxlength="500" required><?=esc($smsTemplates['restored'])?></textarea></label>
<label>تغییر ارائه‌دهنده<textarea name="sms_templates[reassigned]" maxlength="500" required><?=esc($smsTemplates['reassigned'])?></textarea></label>
<label>یادآوری نوبت<textarea name="sms_templates[reminder]" maxlength="500" required><?=esc($smsTemplates['reminder'])?></textarea></label>
<button class="btn">ذخیره قالب پیامک</button>
</form>
</section>

<section class="panel"><h2>زمان یادآوری نوبت</h2>
<form method="post"><?=csrfField()?><input type="hidden" name="action" value="reminder_settings">
<label>دقیقه قبل از نوبت (صفر: غیرفعال)<input type="number" name="minutes_before" min="0" max="10080" value="<?=esc($reminderMinutes)?>" required></label>
<p>تنظیم جدید برای رزروهای جدید یا جابه‌جا شده اعمال می‌شود.</p><button class="btn">ذخیره</button></form></section>
