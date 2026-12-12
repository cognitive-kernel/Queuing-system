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
<button class="btn">ذخیره قالب پیامک</button>
</form>
</section>
