<section class="panel">
<h1>رسید ثبت استرداد اشتراک</h1>
<p>شماره رسید: SUB-R-<?=esc($refund['id'])?></p>
<p>رسید پرداخت اولیه: SUB-<?=esc($refund['payment_id'])?></p>
<p>شرکت: <?=esc($refund['company_name'])?></p>
<?php if($refund['historical_backfill']):?><p>نام شرکت از نسخه تاریخی رسید پرداخت گرفته شده است.</p><?php endif;?>
<p>مبلغ استرداد: <?=number_format((int)$refund['amount_irr'])?> ریال</p>
<p>مرجع بانکی ثبت‌شده: <?=esc($refund['external_reference'])?></p>
<p>علت: <?=esc($refund['reason'])?></p>
<p>زمان ثبت در سامانه (UTC): <?=esc($refund['recorded_at'])?></p>
<p>این سند ثبت استرداد خارجی توسط مدیر سامانه است، نه تأیید مستقل بانک یا فاکتور مالیاتی. برای چاپ یا PDF از چاپ مرورگر استفاده کنید.</p>
<a href="<?=esc($receiptBack)?>">بازگشت به رسید پرداخت</a>
</section>
