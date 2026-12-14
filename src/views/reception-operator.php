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
<?php require __DIR__.'/partials/reception-operations.php'; ?>
