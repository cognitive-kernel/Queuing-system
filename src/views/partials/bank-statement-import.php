<section class="panel" data-ajax-region="bank-statements">
<h2>ورود و تطبیق صورت‌حساب دستی بانک / کارتخوان</h2>
<p>فقط CSV استخراج‌شده از گزارش بانک یا پایانه را وارد کنید. ورود فایل به معنی تأیید اصالت آن توسط بانک نیست؛ تطبیق صرفاً زمانی رخ می‌دهد که شناسه تراکنش، مبلغ و حساب/روش دریافت دقیقاً یکسان باشند. فایل‌های تکراری یا شناسه‌های قبلاً واردشده کاملاً رد می‌شوند.</p>
<form method="post" enctype="multipart/form-data" class="inline-form">
<?=csrfField()?>
<input type="hidden" name="action" value="statement_import">
<label>حساب / پایانه مقصد
<select name="account_id" required>
<option value="">انتخاب حساب</option>
<?php foreach($allReceptionAccounts as $account):?>
<option value="<?=esc($account['id'])?>"><?=esc($account['label'])?> (<?=esc($account['method'])?>)</option>
<?php endforeach;?>
</select></label>
<label>نام منبع گزارش<input name="source_label" maxlength="128" required placeholder="نام بانک یا پایانه و بازه گزارش"></label>
<label>صورت‌حساب CSV (حداکثر ۲ مگابایت)<input type="file" name="statement_csv" accept=".csv,text/csv" required></label>
<button class="btn" data-confirm="ردیف‌های این صورت‌حساب به صورت سوابق مستقل و دائمی ثبت شوند؟">ثبت صورت‌حساب</button>
</form>
<p>قالب CSV: <code>external_id,amount_irr,posted_at,description</code>. مبلغ به ریال وارد می‌شود: عدد مثبت برای واریز و عدد منفی برای برداشت (مانند استرداد یا کارمزد). مبلغ صفر مجاز نیست. تاریخ UTC با قالب <code>YYYY-MM-DD HH:MM:SS</code> و شناسه تراکنش باید در هر حساب یکتا باشد. واریزها فقط با دریافت/پرداخت ورودی و برداشت‌ها فقط با استرداد پرداخت‌شده و دارای مدرک، بر اساس شناسه و مبلغ دقیق تطبیق می‌شوند.</p>
<div class="table-wrap">
<table><thead><tr><th>حساب</th><th>شناسه خارجی</th><th>جهت</th><th>مبلغ ریال</th><th>تاریخ ثبت بانک (UTC)</th><th>نتیجه تطبیق</th><th>شناسه مقصد تطبیق</th></tr></thead><tbody>
<?php foreach($statementLines as $line):?>
<tr>
<td><?=esc($line['account_label'])?></td>
<td><?=esc($line['external_id'])?></td>
<td><?=($line['direction']??'credit')==='debit'?'برداشت':'واریز'?></td>\n<td><?=number_format((int)$line['amount_irr'])?></td>
<td><?=esc($line['posted_at'])?></td>
<td><?=esc(['matched'=>'شناسه/مبلغ مطابق','ambiguous'=>'چند تطبیق محتمل','unmatched'=>'بدون تطبیق'][$line['match_status']]??$line['match_status'])?></td>
<td><?=esc($line['receipt_id']??($line['payment_intent_id']!==null?'پرداخت #'.$line['payment_intent_id']:($line['refund_obligation_id']!==null?'استرداد #'.$line['refund_obligation_id']:'—')))?></td>
</tr>
<?php endforeach;?>
<?php if(!$statementLines):?><tr><td colspan="7">صورت‌حسابی وارد نشده است.</td></tr><?php endif;?>
</tbody></table>
</div>
<p>سوابق نمایش‌داده‌شده فقط ۱۰۰ ردیف آخر همین واحد است. تطبیق استردادهای خروجی با شناسه و مبلغ دقیق و مدرک ثبت‌شده انجام می‌شود. کارمزدهای بانکی هنوز مقصد تطبیق مستقل ندارند و باید جداگانه بررسی شوند.</p>
</section>
