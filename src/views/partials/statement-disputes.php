<section class="panel" data-ajax-region="statement-disputes">
<h2>کارتابل رسیدگی به مغایرت صورتحساب</h2>
<p>این صفحه فقط با فایل CSV واردشده توسط مدیر کار می‌کند. تصمیم بررسی داخلی یا پیوند دستی، تأیید وصول وجه توسط بانک نیست. هر تراکنش در این مرحله تنها یک تصمیم نهایی/ثبت‌شده دارد و اسناد اولیه بازنویسی نمی‌شوند.</p>
<?php foreach($statementDisputes as $line):?>
<div class="panel">
<p>حساب: <?=esc($line['account_label'])?> | شناسه بانک: <?=esc($line['external_id'])?> | مبلغ: <?=number_format((int)$line['amount_irr'])?> ریال | وضعیت: <?=esc($line['match_status'])?></p>
<?php if($line['decision']!==null):?>
<p>تصمیم ثبت‌شده: <?=esc($line['decision'])?> | دریافت مرتبط: <?=esc($line['disputed_receipt_id']??'—')?> | پرداخت مرتبط: <?=esc($line['disputed_payment_intent_id']??'—')?> | سند: <?=esc($line['evidence_reference'])?> | توضیح: <?=esc($line['reason'])?></p>
<?php else:?>
<form method="post" class="inline-form">
<?=csrfField()?>
<input type="hidden" name="action" value="statement_dispute">
<input type="hidden" name="statement_line_id" value="<?=esc($line['id'])?>">
<?php if(!empty($line['linkable_receipts'])):?>
<label>دریافت داخلی منطبق با مبلغ و حساب
<select name="receipt_id" required>
<option value="">انتخاب دریافت</option>
<?php foreach($line['linkable_receipts'] as $receipt):?>
<option value="<?=esc($receipt['receipt_id'])?>"><?=esc($receipt['customer_name'])?> | نوبت <?=esc($receipt['booking_reference'])?> | پیگیری <?=esc($receipt['transaction_reference'])?> | <?=esc($receipt['paid_at'])?></option>
<?php endforeach;?>
</select></label>
<?php else:?>
<p class="notice">دریافت داخلی واجد شرایط برای پیوند خودکار پیدا نشد؛ بررسی دستی رسید و مدارک لازم است.</p>
<?php endif;?>
<?php if(!empty($line['linkable_payments'])):?>
<label>پرداخت اینترنتی منطبق با شناسه و مبلغ
<select name="payment_intent_id">
<option value="">انتخاب پرداخت</option>
<?php foreach($line['linkable_payments'] as $payment):?>
<option value="<?=esc($payment['payment_intent_id'])?>">پرداخت #<?=esc($payment['payment_intent_id'])?> | <?=esc($payment['customer_name'])?> | نوبت <?=esc($payment['booking_reference']??'بدون نوبت متصل')?> | <?=esc($payment['provider_reference'])?> | <?=esc($payment['paid_at'])?></option>
<?php endforeach;?>
</select></label>
<?php endif;?>
<label>شناسه مستند رسیدگی<input name="evidence_reference" maxlength="128" required></label>
<label>علت و شرح بررسی<input name="reason" maxlength="500" required></label>
<button class="btn secondary" name="decision" value="investigate" formnovalidate data-confirm="برای این مغایرت درخواست بررسی ثبت شود؟">نیازمند رسیدگی</button>
<button class="btn secondary" name="decision" value="unmatched_final" formnovalidate data-confirm="این تراکنش به عنوان بدون تطبیق ثبت نهایی شود؟">بدون تطبیق نهایی</button>
<button class="btn" name="decision" value="manual_link" formnovalidate <?=empty($line['linkable_receipts'])?'disabled':''?> data-confirm="پیوند دریافت دستی ثبت شود؟">ثبت پیوند دریافت</button>
<button class="btn" name="decision" value="manual_payment_link" formnovalidate <?=empty($line['linkable_payments'])?'disabled':''?> data-confirm="پیوند پرداخت اینترنتی ثبت شود؟ این تصمیم تأیید API بانک نیست.">ثبت پیوند پرداخت اینترنتی</button>
</form>
<?php endif;?>
</div>
<?php endforeach;?>
<?php if(!$statementDisputes):?><p>مغایرتی در ۱۰۰ ردیف اخیر مشاهده نشد.</p><?php endif;?>
<p>رفع مغایرت‌های چندمرحله‌ای، استعلام مستقیم بانک و استردادها هنوز نیازمند توسعه‌اند.</p>
</section>
