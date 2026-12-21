<?php declare(strict_types=1);
$labels=['total'=>'کل پیام‌ها','pending'=>'در صف','sending'=>'در حال ارسال / نامشخص','sent'=>'پذیرفته‌شده','failed'=>'ناموفق','attempts'=>'تعداد تلاش‌ها'];
?>
<section class="panel">
<h2>گزارش عملکرد پیامک‌ها</h2>
<p><a class="btn secondary" href="<?=esc(route('reports',['org'=>$org,'from'=>$from,'to'=>$to,'format'=>'sms-csv']))?>">دانلود جزئیات کامل پیامک‌ها (CSV)</a></p>
<p>بازه گزارش بر اساس تاریخ فعلی نوبت است. پذیرش سرویس به معنی تحویل قطعی به گوشی نیست.</p>
<div class="grid">
<?php foreach($labels as $key=>$label): ?>
<div class="panel"><small><?=esc($label)?></small><h3><?=number_format((int)$smsReport['summary'][$key])?></h3></div>
<?php endforeach; ?>
</div>
<div class="table-wrap"><table><thead><tr><th>مجموعه</th><?php foreach($labels as $label): ?><th><?=esc($label)?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($smsReport['groups'] as $group): ?><tr><td><?=esc($group['name'])?></td><?php foreach($labels as $key=>$label): ?><td><?=number_format((int)$group[$key])?></td><?php endforeach; ?></tr><?php endforeach; ?>
<?php if(!$smsReport['groups']): ?><tr><td colspan="7">پیامکی در این بازه ثبت نشده است.</td></tr><?php endif; ?>
</tbody></table></div></section>
