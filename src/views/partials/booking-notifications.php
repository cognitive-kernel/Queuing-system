<?php declare(strict_types=1); ?>
<section class="panel" data-ajax-region="notifications">
<h2>وضعیت اطلاع‌رسانی پیامکی</h2>
<?php if (!$notifications): ?><p>هنوز پیامکی در صف ثبت نشده است.</p><?php else: ?>
<div class="table-wrap"><table>
<thead><tr><th>کد نوبت</th><th>وضعیت</th><th>تلاش‌ها</th><th>عملیات</th></tr></thead>
<tbody>
<?php foreach ($notifications as $n): ?>
<tr><td><?=esc($n['reference_code'])?></td><td><?=esc(['pending'=>'در صف','sending'=>!empty($n['can_reconcile'])?'نیازمند بررسی مدیر':'در حال ارسال','sent'=>'پذیرفته‌شده توسط سرویس','failed'=>'ناموفق'][$n['status']]??'نامشخص')?>
<?php if (!empty($n['last_reconciliation_decision'])): ?><small>رسیدگی دستی: <?=esc($n['last_reconciliation_decision']==='accepted'?'پذیرش تأیید شد':'عدم پذیرش تأیید شد')?>؛ مدرک: <?=esc($n['last_reconciliation_evidence']??'')?>؛ <?=esc($n['last_reconciliation_reason']??'')?></small><?php endif; ?>
</td><td><?=esc((int)$n['attempts'])?></td><td>
<?php if ($n['status']==='sending' && !empty($n['can_reconcile'])): ?>
<form method="post" class="sms-reconciliation-form">
<?=csrfField()?>
<input type="hidden" name="id" value="<?=esc((int)$n['id'])?>">
<input type="hidden" name="action" value="sms_reconcile">
<label>شناسه مدرک تأیید سرویس</label>
<input name="evidence_reference" maxlength="255" required placeholder="شناسه پیگیری یا مرجع بررسی سرویس">
<label>شرح بررسی</label>
<input name="reason" minlength="5" maxlength="500" required>
<button class="btn secondary" name="decision" value="accepted" data-confirm="فقط در صورت مشاهده تأیید پذیرش در پنل سرویس، ثبت کنید.">پذیرش توسط سرویس تأیید شد</button>
<button class="btn secondary" name="decision" value="not-accepted" data-confirm="فقط در صورت مشاهده عدم پذیرش در سوابق سرویس، ثبت کنید.">عدم پذیرش توسط سرویس تأیید شد</button>
</form>
<?php elseif ($n['status']==='failed' && empty($n['superseded_at'])): ?>
<form method="post"><?=csrfField()?><input type="hidden" name="id" value="<?=esc((int)$n['id'])?>"><button class="btn secondary" name="action" value="retry_sms" data-confirm="ارسال مجدد انجام شود؟">ارسال مجدد</button></form>
<?php endif; ?>
</td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section>
