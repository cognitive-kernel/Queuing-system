<section class="panel">
<h1>رسید دریافت وجه اشتراک</h1>
<p>شماره مرجع داخلی: SUB-<?=esc($receipt['id'])?></p>
<p>شرکت (نام ثبت‌شده): <?=esc($receipt['name'])?></p>
<?php if($receipt['historical_backfill']):?><p>رسید تاریخی: نام شرکت در زمان مهاجرت ثبت شده و نام زمان پرداخت قابل تأیید نیست.</p><?php endif;?>
<p>زمان ثبت نسخه رسید (UTC): <?=esc($receipt['captured_at'])?></p>
<p>شناسه شرکت: <?=esc($receipt['organization_id'])?></p>
<p>مدت اشتراک: <?=esc($receipt['months'])?> ماه</p>
<p>مبلغ دریافت‌شده: <?=number_format((int)$receipt['amount_irr'])?> ریال</p>
<p>مرجع بانکی: <?=esc($receipt['provider_reference'])?></p>
<p>زمان تأیید پرداخت (UTC): <?=esc($receipt['paid_at'])?></p>
<p>پایان اعتبار قبلی: <?=esc($receipt['previous_until']===null?'—':\Queue\Domain\PersianDate::format($receipt['previous_until']))?></p>
<p>پایان اعتبار ثبت‌شده: <?=esc($receipt['extended_until']===null?'تمدید تأیید نشده':\Queue\Domain\PersianDate::format($receipt['extended_until']))?></p>
<p>این رسید صرفاً دریافت اولیه وجه را نشان می‌دهد؛ استردادهای بعدی و اعتبار فعلی شرکت در آن منعکس نمی‌شوند. فاکتور رسمی مالیاتی نیست. برای چاپ یا ذخیره PDF از قابلیت چاپ مرورگر استفاده کنید.</p>
<?php if($refundReceipts):?><h2>رسیدهای استرداد مرتبط (جدا از دریافت اولیه)</h2><ul><?php foreach($refundReceipts as $r):?><li><a href="<?=esc(route($refundRoute,array_merge($refundRouteParams,['refund_receipt'=>$r['id']])))?>">SUB-R-<?=esc($r['id'])?> — <?=number_format((int)$r['amount_irr'])?> ریال</a></li><?php endforeach;?></ul><?php endif;?>
<a href="<?=esc($receiptBack)?>">بازگشت</a>
</section>
