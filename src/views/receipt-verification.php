<?php
declare(strict_types=1);
$labels=['fee_irr'=>'هزینه خدمت','net_fee_irr'=>'خالص هزینه','received_irr'=>'دریافتی خالص'];
$types=['booking'=>'رزرو','payment'=>'دریافت','settlement'=>'تسویه'];
?>
<article class="panel">
<h1>اعتبارسنجی رسید</h1>
<p role="status">امضای دیجیتال رسید معتبر است.</p>
<p>شماره رسید: <?=esc($verification['receipt_number'])?></p>
<p>نوع: <?=esc($types[$verification['receipt_type']]??$verification['receipt_type'])?></p>
<p>زمان صدور ثبت‌شده: <?=esc($verification['issued_at'])?> UTC</p>
<p>مجموعه: <?=esc($verification['company'])?> / <?=esc($verification['unit'])?></p>
<div class="table-wrap"><table><tbody>
<?php foreach($labels as $key=>$label):?><tr><th><?=esc($label)?></th><td><?=number_format((int)$verification['amounts'][$key])?> ریال</td></tr><?php endforeach;?>
</tbody></table></div>
<p>این صفحه فقط اصالت صدور و تغییرنکردن شناسه رسید را بررسی می‌کند؛ تأیید پرداخت یا تسویه بانکی نیست.</p>
</article>
