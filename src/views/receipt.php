<?php
declare(strict_types=1);
$s=$receipt['snapshot'];
$amounts=$s['amounts'];
$labels=['fee_irr'=>'هزینه خدمت','discount_irr'=>'تخفیف','net_fee_irr'=>'خالص هزینه','received_irr'=>'دریافتی خالص','balance_irr'=>'مانده','overpayment_irr'=>'اضافه دریافت'];
?>
<article class="panel" data-receipt-number="<?=esc($receipt['receipt_number'])?>">
<h1>رسید <?=esc($receipt['receipt_number'])?></h1>
<p>نوع: <?=esc(['booking'=>'رزرو','payment'=>'دریافت','settlement'=>'تسویه'][$receipt['receipt_type']]??$receipt['receipt_type'])?></p>
<p>زمان صدور ثبت‌شده (UTC): <?=esc($s['issued_at_utc'])?></p>
<p>مجموعه: <?=esc($s['company'])?> / <?=esc($s['unit'])?></p>
<p>مشتری: <?=esc($s['customer'])?></p>
<p>ارائه‌دهنده: <?=esc($s['provider']??'تخصیص نیافته')?></p>
<p>کد نوبت: <?=esc($s['booking_reference'])?></p>
<p>تاریخ نوبت: <?=esc($s['appointment_date'])?> — <?=esc($s['appointment_start'])?></p>
<div class="table-wrap"><table><tbody>
<?php foreach($labels as $key=>$label):?><tr><th><?=esc($label)?></th><td><?=number_format((int)$amounts[$key])?> ریال</td></tr><?php endforeach;?>
</tbody></table></div>
<p>این رسید تصویر ثبت‌شده در زمان صدور است؛ تغییرات بعدی تراکنش‌ها آن را اصلاح نمی‌کند. دریافت دستی، تأیید مستقل بانک نیست.</p>
<p><a href="<?=esc($verificationUrl)?>" rel="noopener">لینک عمومی اعتبارسنجی اصالت رسید</a></p>
<div class="receipt-verification-qr" data-receipt-qr data-verification-url="<?=esc($verificationUrl)?>" aria-label="کد QR اعتبارسنجی رسید">
<p>در حال تولید کد QR محلی…</p>
</div>
<div class="receipt-print-control">
<label for="receipt-paper">اندازه چاپ</label>
<select id="receipt-paper" data-receipt-paper>
<option value="58">حرارتی ۵۸ میلی‌متر</option>
<option value="80">حرارتی ۸۰ میلی‌متر</option>
<option value="a4" selected>A4</option>
<option value="a5">A5</option>
</select>
<button class="btn" type="button" data-receipt-print>چاپ</button>
<a class="btn" data-receipt-pdf-download href="<?=esc(route('receipt',['org'=>$org,'number'=>$receipt['receipt_number'],'format'=>'pdf','paper'=>'a4']))?>">دانلود PDF فارسی</a>
</div>
</article>
