<section class="panel" data-ajax-region="payment-reconciliation" tabindex="-1">
<h2>رسیدگی به پرداخت‌های تأییدشده</h2>
<p>اگر درگاه دریافت وجه را تأیید کرده اما نوبت نهایی نشده است، پس از بررسی مدرک بانکی می‌توانید تعهد استرداد ثبت کنید. این کار انتقال وجه انجام نمی‌دهد؛ پرداخت واقعی استرداد جداگانه ثبت می‌شود.</p>
<?php if(!$verifiedPaymentReviewQueue): ?>
<p>پرداخت تأییدشده‌ای که به رسیدگی مالی نیاز داشته باشد وجود ندارد.</p>
<?php else: ?>
<div class="table-wrap"><table>
<thead><tr><th>شناسه پرداخت</th><th>مشتری</th><th>کد نوبت</th><th>مبلغ وصول‌شده</th><th>مرجع درگاه</th><th>رسیدگی</th></tr></thead>
<tbody>
<?php foreach($verifiedPaymentReviewQueue as $payment): ?>
<tr>
<td><?=esc($payment['id'])?></td>
<td><?=esc(trim($payment['first_name'].' '.$payment['last_name']))?></td>
<td><?=esc($payment['reference_code']??'بدون نوبت ثبت‌شده')?></td>
<td><?=number_format((int)$payment['payable_irr'])?> ریال</td>
<td><bdi dir="ltr"><?=esc($payment['provider_reference'])?></bdi></td>
<td>
<form method="post" class="payment-reconciliation-form">
<?=csrfField()?>
<input type="hidden" name="route" value="reception">
<input type="hidden" name="org" value="<?=esc($org)?>">
<input type="hidden" name="action" value="reception_payment_reconcile_refund">
<input type="hidden" name="id" value="<?=esc((int)$payment['id'])?>">
<input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>">
<label>شناسه پرونده/مدرک بررسی<input name="evidence_reference" maxlength="255" required></label>
<label>شرح علت استرداد<input name="reason" minlength="5" maxlength="500" required></label>
<button class="btn secondary" data-confirm="تعهد استرداد برای کل مبلغ وصول‌شده ثبت شود؟">ثبت تعهد استرداد</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<hr>
<h2>پرداخت‌های منقضی و بدون مدرک وصول</h2>
<p>فقط زمانی ثبت کنید که در سوابق درگاه، بسته‌شدن پرداخت بدون دریافت وجه را مستقلاً تأیید کرده‌اید. منقضی‌شدن مهلت به‌تنهایی مدرک عدم وصول نیست.</p>
<?php if(!$paymentReconciliationQueue): ?>
<p>پرداخت منقضیِ بدون شواهد بانکی برای رسیدگی وجود ندارد.</p>
<?php else: ?>
<div class="table-wrap"><table>
<thead><tr><th>شناسه پرداخت</th><th>کد نوبت</th><th>نوع</th><th>وضعیت</th><th>مبلغ درخواستی</th><th>مهلت</th><th>رسیدگی</th></tr></thead>
<tbody>
<?php foreach($paymentReconciliationQueue as $payment): ?>
<tr>
<td><?=esc($payment['id'])?></td>
<td><?=esc($payment['reference_code']??'—')?></td>
<td><?=esc($payment['purpose']==='booking'?'رزرو نوبت':'شارژ')?></td>
<td><?=esc($payment['status']==='review'?'نیازمند بررسی':'در انتظار پرداخت')?></td>
<td><?=number_format((int)$payment['payable_irr'])?> ریال</td>
<?php $expiryLocal=(new DateTimeImmutable($payment['expires_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Tehran')); ?>
<td><span data-jdate="<?=esc($expiryLocal->format('Y-m-d'))?>"><?=esc($expiryLocal->format('Y-m-d'))?></span> <?=esc($expiryLocal->format('H:i'))?> تهران</td>
<td>
<form method="post" class="payment-reconciliation-form">
<?=csrfField()?>
<input type="hidden" name="route" value="reception">
<input type="hidden" name="org" value="<?=esc($org)?>">
<input type="hidden" name="action" value="reception_payment_reconcile_closed_unpaid">
<input type="hidden" name="id" value="<?=esc((int)$payment['id'])?>">
<input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>">
<label>شناسه مدرک درگاه<input name="evidence_reference" maxlength="255" required placeholder="شماره پیگیری یا مرجع استعلام"></label>
<label>شرح بررسی<input name="reason" minlength="5" maxlength="500" required></label>
<button class="btn secondary" data-confirm="<?=esc($payment['purpose']==='booking' && (int)$payment['capacity_reserved']===1?'پرداخت بدون وصول تأیید و ظرفیت رزرو آزاد شود؟':'پرداخت بدون وصول تأیید و بسته شود؟')?>">ثبت بسته‌شدن بدون وصول</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section>
