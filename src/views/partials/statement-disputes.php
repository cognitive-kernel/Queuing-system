<section class="panel" data-ajax-region="statement-disputes">
<h2>کارتابل تطبیق و مغایرت صورت‌حساب</h2>
<p>تطبیق‌های قطعی به‌صورت خودکار انجام می‌شوند. در صورت مشاهده اشتباه، مدیر مجاز می‌تواند مقصد تطبیق را اصلاح یا آن را باز کند؛ فایل واردشده تغییر نمی‌کند و سابقه هر اصلاح ثبت می‌شود. تصمیم بررسی داخلی به‌تنهایی تأیید وصول وجه توسط بانک نیست.</p>
<?php foreach($statementDisputes as $line):?>
<div class="panel">
<p>حساب: <?=esc($line['account_label'])?> | شناسه بانک: <?=esc($line['external_id'])?> | مبلغ: <?=number_format((int)$line['amount_irr'])?> ریال | وضعیت: <?=esc($line['match_status'])?></p>
<?php if($line['match_status']==='matched' || !empty($line['has_match_revisions'])):?>
<p>تطبیق فعلی: دریافت #<?=esc($line['receipt_id']??'—')?> | پرداخت اینترنتی #<?=esc($line['payment_intent_id']??'—')?> | استرداد #<?=esc($line['refund_obligation_id']??'—')?></p>
<form method="post" class="inline-form">
<?=csrfField()?>
<input type="hidden" name="action" value="statement_match_revision">
<input type="hidden" name="statement_line_id" value="<?=esc($line['id'])?>">
<label>دریافت جایگزین (خالی = حذف پیوند)
<select name="revision_receipt_id">
<option value="">بدون دریافت</option>
<?php foreach($line['linkable_receipts'] as $receipt):?>
<option value="<?=esc($receipt['receipt_id'])?>"><?=esc($receipt['customer_name'])?> | نوبت <?=esc($receipt['booking_reference'])?> | پیگیری <?=esc($receipt['transaction_reference'])?> | <?=esc($receipt['paid_at'])?></option>
<?php endforeach;?>
</select></label>
<label>پرداخت اینترنتی جایگزین (خالی = بدون پرداخت)
<select name="revision_payment_intent_id">
<option value="">بدون پرداخت اینترنتی</option>
<?php foreach($line['linkable_payments'] as $payment):?>
<option value="<?=esc($payment['payment_intent_id'])?>">پرداخت #<?=esc($payment['payment_intent_id'])?> | <?=esc($payment['customer_name'])?> | <?=esc($payment['provider_reference'])?> | <?=esc($payment['paid_at'])?></option>
<?php endforeach;?>
</select></label>
<label>استرداد بانکی جایگزین (خالی = بدون استرداد)
<select name="revision_refund_obligation_id">
<option value="">بدون استرداد</option>
<?php foreach($line['linkable_refunds'] as $refund):?>
<option value="<?=esc($refund['refund_obligation_id'])?>">استرداد #<?=esc($refund['refund_obligation_id'])?> | <?=esc($refund['customer_name'])?> | <?= $refund['booking_reference'] !== null ? 'نوبت '.esc($refund['booking_reference']) : 'بدون نوبت مرتبط' ?> | <?=number_format((int)$refund['amount_irr'])?> ریال | <?=esc($refund['external_reference'])?></option>
<?php endforeach;?>
</select></label>
<label>شناسه مستند رسیدگی<input name="evidence_reference" maxlength="128" required></label>
<label>علت اصلاح<input name="reason" maxlength="500" required></label>
<label><input type="checkbox" name="unlink_match" value="1"> این تطبیق را حذف و برای بررسی مجدد باز کن</label>
<button class="btn" data-confirm="اصلاح تطبیق با ثبت سابقه انجام شود؟">ثبت اصلاح تطبیق</button>
</form>
<?php elseif($line['decision']!==null):?>
<p>تصمیم ثبت‌شده: <?=esc($line['decision'])?> | دریافت مرتبط: <?=esc($line['disputed_receipt_id']??'—')?> | پرداخت مرتبط: <?=esc($line['disputed_payment_intent_id']??'—')?> | استرداد مرتبط: <?=esc($line['disputed_refund_obligation_id']??'—')?> | سند: <?=esc($line['evidence_reference'])?> | توضیح: <?=esc($line['reason'])?></p>
<form method="post" class="inline-form">
<?=csrfField()?>
<input type="hidden" name="action" value="statement_dispute_reopen">
<input type="hidden" name="statement_line_id" value="<?=esc($line['id'])?>">
<label>شناسه مستند بازبینی<input name="evidence_reference" maxlength="128" required></label>
<label>علت بازکردن تصمیم<input name="reason" maxlength="500" required></label>
<button class="btn secondary" data-confirm="تصمیم قبلی با حفظ سابقه باز شود تا بررسی تازه انجام دهید؟">بازکردن تصمیم و بررسی مجدد</button>
</form>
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
<?php elseif(empty($line['linkable_payments']) && empty($line['linkable_refunds'])):?>
<p class="notice">مقصد واجد شرایطی برای پیوند دستی پیدا نشد؛ شناسه و مبلغ دقیق و بررسی مستقل لازم است.</p>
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
<?php if(!empty($line['linkable_refunds'])):?>
<label>استرداد انجام‌شده منطبق با شناسه و مبلغ برداشت
<select name="refund_obligation_id" required>
<option value="">انتخاب استرداد</option>
<?php foreach($line['linkable_refunds'] as $refund):?>
<option value="<?=esc($refund['refund_obligation_id'])?>">استرداد #<?=esc($refund['refund_obligation_id'])?> | <?=esc($refund['customer_name'])?> | <?= $refund['booking_reference'] !== null ? 'نوبت '.esc($refund['booking_reference']) : 'بدون نوبت مرتبط' ?> | <?=number_format((int)$refund['amount_irr'])?> ریال | <?=esc($refund['external_reference'])?></option>
<?php endforeach;?>
</select></label>
<?php endif;?>
<label>شناسه مستند رسیدگی<input name="evidence_reference" maxlength="128" required></label>
<label>علت و شرح بررسی<input name="reason" maxlength="500" required></label>
<button class="btn secondary" name="decision" value="investigate" formnovalidate data-confirm="برای این مغایرت درخواست بررسی ثبت شود؟">نیازمند رسیدگی</button>
<button class="btn secondary" name="decision" value="unmatched_final" formnovalidate data-confirm="این تراکنش به عنوان بدون تطبیق ثبت نهایی شود؟">بدون تطبیق نهایی</button>
<button class="btn" name="decision" value="manual_link" formnovalidate <?=empty($line['linkable_receipts'])?'disabled':''?> data-confirm="پیوند دریافت دستی ثبت شود؟">ثبت پیوند دریافت</button>
<button class="btn" name="decision" value="manual_payment_link" formnovalidate <?=empty($line['linkable_payments'])?'disabled':''?> data-confirm="پیوند پرداخت اینترنتی ثبت شود؟ این تصمیم تأیید API بانک نیست.">ثبت پیوند پرداخت اینترنتی</button>
<button class="btn" name="decision" value="manual_refund_link" formnovalidate <?=empty($line['linkable_refunds'])?'disabled':''?> data-confirm="پیوند برداشت بانکی به استرداد پرداخت‌شده ثبت شود؟">ثبت پیوند استرداد</button>
</form>
<?php endif;?>
</div>
<?php endforeach;?>
<?php if(!$statementDisputes):?><p>مغایرت یا تطبیق قابل بازبینی در ۱۰۰ ردیف اخیر وجود ندارد.</p><?php endif;?>
<p>استردادهای انجام‌شده نیز با شناسه انتقال و مبلغ دقیق تطبیق داده می‌شوند؛ موارد مبهم برای بررسی مدیر باقی می‌مانند.</p>
</section>
