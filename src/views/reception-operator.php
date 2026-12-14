<section class="panel">
<h1>پذیرش واحد</h1>
<p>عملیات دریافت و تخفیف فقط برای مسئول مالی یا مدیر واحد فعال است.</p>
<form method="get">
<input type="hidden" name="route" value="reception">
<input type="hidden" name="org" value="<?=esc($org)?>">
<label>تاریخ پذیرش<input type="date" name="reception_date" value="<?=esc($receptionDate)?>" required></label>
<button class="btn">نمایش</button>
</form>
</section>
<?php if($canFinance):?>
<section class="panel"><h2>وضعیت درخواست‌های تخفیف</h2>
<?php foreach($discountRequests as $request): ?>
<p>نوبت <?=esc($request['reference_code'])?> — <?=number_format((int)$request['requested_irr'])?> ریال — <?=esc(['pending'=>'در انتظار تأیید مدیر','approved'=>'تأیید شده','rejected'=>'رد شده'][$request['status']]??$request['status'])?></p>
<?php endforeach;?>
</section>
<?php endif;?>
<?php require __DIR__.'/partials/reception-operations.php'; ?>
