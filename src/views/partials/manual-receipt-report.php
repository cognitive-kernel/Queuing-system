<section class="panel">
<h2>گزارش دریافت‌های دستی، اصلاحات و مغایرت‌های بررسی داخلی</h2>
<p>مبالغ به ریال و بر اساس تاریخ نوبت هستند. «پذیرفته‌شده» فقط تأیید داخلی حسابداری است و به معنای تأیید قطعی بانک یا تحقق واریز نیست. دریافت نقدی نیز اظهار صندوق است.</p>
<p><a class="btn secondary" href="<?=esc(route('reports',['org'=>$org,'from'=>$from,'to'=>$to,'format'=>'manual-receipts-csv']))?>">دانلود تمام دریافت‌های دستی بازه (CSV برای Excel)</a></p>
<div class="table-wrap">
<table><thead><tr>
<th>واحد</th><th>روش</th><th>تعداد</th><th>مبلغ اولیه</th><th>اصلاحات</th><th>پذیرفته‌شده داخلی</th><th>در انتظار بررسی</th><th>ردشده</th>
</tr></thead><tbody>
<?php foreach($manualReceiptReport as $item):?>
<tr>
<td><?=esc($item['name'])?></td>
<td><?=esc(['cash'=>'نقد ثبت‌شده','pos'=>'کارتخوان','transfer'=>'واریز'][$item['method']]??$item['method'])?></td>
<td><?=number_format((int)$item['receipt_count'])?></td>
<td><?=number_format((int)$item['gross_irr'])?></td>
<td><?=number_format((int)$item['corrected_irr'])?></td>
<td><?=number_format((int)$item['accepted_irr'])?></td>
<td><?=number_format((int)$item['pending_irr'])?></td>
<td><?=number_format((int)$item['rejected_irr'])?></td>
</tr>
<?php endforeach;?>
<?php if(!$manualReceiptReport):?><tr><td colspan="8">دریافت دستی در این بازه ثبت نشده است.</td></tr><?php endif;?>
</tbody></table>
</div>
<p>دریافت‌های تأییدشده توسط درگاه آنلاین در گزارش پرداخت آنلاین جداگانه نمایش داده می‌شوند. تطبیق خودکار با صورتحساب بانک، واردکردن فایل بانکی و تعیین تکلیف مغایرت حقیقی همچنان تکمیل نشده‌اند.</p>
</section>
