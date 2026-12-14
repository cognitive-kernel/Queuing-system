<section class="panel" data-ajax-region="operator-roles">
<h2>نقش‌های پذیرش و مالی واحد</h2>
<p>نقش پذیرش فقط عملیات حضور و صف را انجام می‌دهد؛ نقش مالی علاوه بر آن دریافت و تخفیف ثبت می‌کند. هیچ‌کدام مجوز مدیریت عمومی نمی‌دهند.</p>
<form method="post">
<?=csrfField()?>
<input type="hidden" name="action" value="operator_role">
<label>شناسه عددی کاربر<input type="number" name="user_id" min="1" required></label>
<label>نقش<select name="role"><option value="reception">پذیرش</option><option value="finance">مالی</option></select></label>
<button class="btn" type="submit" name="operator_action" value="grant">اعطای نقش</button>
</form>
<?php foreach($assignedOperators as $operator):?>
<form method="post" class="inline-form">
<?=csrfField()?>
<input type="hidden" name="action" value="operator_role">
<input type="hidden" name="operator_action" value="revoke">
<input type="hidden" name="user_id" value="<?=esc($operator['user_id'])?>">
<input type="hidden" name="role" value="<?=esc($operator['role'])?>">
<strong><?=esc($operator['first_name'].' '.$operator['last_name'].' — '.$operator['username'])?></strong>
<span><?=esc($operator['role']==='finance'?'مالی':'پذیرش')?></span>
<button class="btn secondary" data-confirm="نقش کاربر لغو شود؟">لغو دسترسی</button>
</form>
<?php endforeach;?>
</section>
