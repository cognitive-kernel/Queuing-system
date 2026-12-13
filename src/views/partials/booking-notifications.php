<?php declare(strict_types=1); ?>
<section class="panel">
<h2>وضعیت اطلاع‌رسانی پیامکی</h2>
<?php if (!$notifications): ?><p>هنوز پیامکی در صف ثبت نشده است.</p><?php else: ?>
<div class="table-wrap"><table>
<thead><tr><th>کد نوبت</th><th>نوع پیام</th><th>وضعیت</th><th>تلاش‌ها</th><th>عملیات</th></tr></thead>
<tbody>
<?php foreach ($notifications as $n): ?>
<tr><td><?=esc($n['reference_code'])?></td><td><?=esc(['created'=>'ثبت','cancel'=>'لغو','move'=>'انتقال','reminder'=>'یادآوری','absence'=>'غیبت','restored'=>'رفع غیبت','reassigned'=>'تغییر ارائه‌دهنده'][$n['event_type']]??'سایر')?></td><td><?=esc($n['superseded_at']?'منسوخ شده':(['pending'=>'در صف','sending'=>'در حال ارسال یا نیازمند بررسی','sent'=>'پذیرفته‌شده توسط سرویس','failed'=>'ناموفق'][$n['status']]??'نامشخص'))?></td><td><?=esc((int)$n['attempts'])?></td><td>
<?php if (!$n['superseded_at'] && $n['status']==='failed'): ?>
<form method="post"><?=csrfField()?><input type="hidden" name="id" value="<?=esc((int)$n['id'])?>"><button class="btn secondary" name="action" value="retry_sms" data-confirm="ارسال مجدد انجام شود؟">ارسال مجدد</button></form>
<?php endif; ?>
</td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section>
