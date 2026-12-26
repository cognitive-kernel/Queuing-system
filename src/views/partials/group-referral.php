<?php if(!empty($referralPolicy['enabled']) && !empty($referralPolicy['allow_group']) && !empty($referralPolicy['allow_direct'])): ?>
<section class="panel" data-ajax-region="group-referral">
<h2>ارجاع گروهی مستقیم</h2>
<p>زمان و تعرفه اولیه حفظ می‌شود. در صورت نامعتبر بودن حتی یک نوبت، هیچ انتقالی ثبت نمی‌شود. صلاحیت تخصصی مقصد باید توسط مدیر بررسی شود.</p>
<form method="post">
<?= csrfField() ?>
<input type="hidden" name="action" value="refer_group">
<?php foreach($rows as $b): if(empty($b['provider_id']))continue; ?>
<label><input type="checkbox" name="booking_ids[]" value="<?= esc($b['id']) ?>"><input type="hidden" name="expected_provider[<?= esc($b['id']) ?>]" value="<?= esc($b['provider_id']) ?>"> <?= esc($b['reference_code'].' | '.$b['provider_name'].' | '.$b['slot_date'].' '.$b['start_time']) ?></label>
<?php endforeach; ?>
<label>ارائه‌دهنده مقصد<select name="provider_id" required><option value="">انتخاب کنید</option>
<?php foreach($providers as $p): if(!$p['active'])continue; ?>
<option value="<?= esc($p['id']) ?>"><?= esc($p['full_name']) ?></option>
<?php endforeach; ?>
</select></label>
<label>علت ارجاع گروهی (حداقل ۵ نویسه)<input name="reason" maxlength="500" required></label>
<label><input type="checkbox" name="customer_consent" value="1" required> رضایت مشتریان همه نوبت‌های انتخاب‌شده دریافت و ثبت شده است.</label>
<button class="btn" data-confirm="تمام نوبت‌های انتخاب‌شده منتقل شوند؟">ارجاع گروهی</button>
</form>
</section>
<?php endif; ?>
