<section class="panel" data-ajax-region="manual-corrections">
<h2>اصلاح دریافت‌های دستی ثبت‌شده</h2>
<p>اصلاح فقط خطای ثبت حسابداری را خنثی می‌کند؛ تأیید استرداد وجه نقد یا بانکی نیست. اصل دریافت و همه اصلاحات برای حسابرسی باقی می‌مانند.</p>
<?php foreach($manualReceipts as $receipt):?>
<div class="panel">
<p>دریافت شماره <?=esc($receipt['id'])?> — نوبت <?=esc($receipt['booking_id'])?>
 — <?=esc($receipt['method'])?> — مبلغ اولیه <?=number_format((int)$receipt['amount_irr'])?> ریال
 — اصلاح‌شده <?=number_format((int)$receipt['corrected_irr'])?> ریال
 — خالص <?=number_format((int)$receipt['net_irr'])?> ریال
 — وضعیت: <?=esc(['cash_recorded'=>'نقد ثبت‌شده','pending'=>'غیرنقدی در انتظار بررسی','accepted'=>'پذیرفته‌شده توسط مدیر (تأیید بانکی نیست)','rejected'=>'ردشده'][$receipt['review_state']]??$receipt['review_state'])?></p>
<?php if((int)$receipt['net_irr']>0):?>
<form method="post" class="inline-form"><?=csrfField()?>
<input type="hidden" name="action" value="receipt_correction">
<input type="hidden" name="receipt_id" value="<?=esc($receipt['id'])?>">
<input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>">
<input type="hidden" name="request_token" value="<?=bin2hex(random_bytes(32))?>">
<label>مبلغ اصلاح (ریال)<input type="number" name="amount" min="1" max="<?=esc($receipt['net_irr'])?>" required></label>
<label>علت اصلاح<input name="reason" maxlength="500" required></label>
<button class="btn secondary" data-confirm="اصلاح دریافت به‌صورت برگشت اصلاحی بدون حذف سابقه ثبت شود؟">ثبت برگشت اصلاحی</button>
</form>
<?php endif;?>
</div>
<?php endforeach;?>
</section>
