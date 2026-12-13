<section class="card">
<h2>سیاست ارجاع نوبت</h2>
<p>ارجاع پیش‌فرض غیرفعال است. انتقال مستقیم تکی و گروهی قابل اجراست؛ ارجاع توافقی در حال توسعه است.</p>
<form method="post">
<?= csrfField() ?>
<input type="hidden" name="action" value="referral_policy_save">
<?php foreach(['enabled'=>'فعال‌سازی ارجاع','allow_single'=>'ارجاع تکی','allow_group'=>'ارجاع گروهی','allow_direct'=>'ارجاع مستقیم مدیر','allow_consent'=>'ارجاع با رضایت مشتری (آتی)'] as $key=>$label): ?>
<label><input type="checkbox" name="<?= esc($key) ?>" value="1" <?= !empty($referralPolicy[$key])?'checked':'' ?>> <?= esc($label) ?></label>
<?php endforeach; ?>
<button type="submit">ذخیره سیاست ارجاع</button>
</form>
</section>
