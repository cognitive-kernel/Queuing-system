<section class="panel" data-ajax-region="manual-reviews">
<h2>بررسی مستقل دریافت‌های کارتخوان و واریزی</h2>
<p>رسید ثبت‌شده تا تصمیم مسئول مستقل، وصول پذیرفته‌شده محسوب نمی‌شود. پذیرش مدیریتی فقط تطبیق دستی اسناد است و تأیید خودکار بانک نیست. تصمیم رد نیز در تاریخچه مالی باقی می‌ماند.</p>
<?php foreach($pendingManualReviews as $pending):?>
<form method="post" class="panel">
<?=csrfField()?>
<input type="hidden" name="action" value="manual_receipt_review">
<input type="hidden" name="receipt_id" value="<?=esc($pending['id'])?>">
<input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>">
<p>نوبت <?=esc($pending['reference_code'])?> — <?=esc($pending['method']==='pos'?'کارتخوان':'واریز بانکی')?> — <?=esc($pending['account_label'])?></p>
<p>مبلغ ثبت‌شده: <?=number_format((int)$pending['amount_irr'])?> ریال | شناسه ثبت‌شده: <?=esc($pending['transaction_reference']??'—')?> | ثبت‌کننده: <?=esc($pending['actor_id'])?></p>
<label>شناسه سند بررسی مستقل<input name="evidence_reference" maxlength="128" placeholder="شماره گزارش تسویه یا سند بانک"></label>
<label>علت و شرح بررسی<input name="reason" maxlength="500" required></label>
<button class="btn" name="decision" value="accepted" data-confirm="بر اساس سند مستقل دریافت را در حسابداری تأیید می‌کنید؟">پذیرش حسابداری</button>
<button class="btn secondary" name="decision" value="rejected" data-confirm="درخواست دریافت رد شود؟">رد دریافت</button>
</form>
<?php endforeach;?>
<?php if(!$pendingManualReviews):?><p>مورد بررسی‌نشده‌ای در فهرست فعلی وجود ندارد.</p><?php endif;?>
</section>
