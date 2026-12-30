<section class="panel"><h2>خدمات و تعرفه اختصاصی ارائه‌دهندگان</h2><p>تعرفه خالی یعنی تعرفه پایه خدمت؛ صفر یعنی رایگان. این تنظیمات فقط برای رزروهای جدید اعمال می‌شوند؛ تغییرات با مقدار قبلی و جدید، مدیر و زمان ثبت می‌شوند و نوبت‌های موجود بازنویسی نمی‌شوند.</p>
<form method="post" class="inline-form"><?=csrfField()?>
<label>ارائه‌دهنده<select name="provider_id" required><?php foreach($providers as $p):?><option value="<?=esc($p['id'])?>"><?=esc($p['full_name'])?></option><?php endforeach;?></select></label>
<label>خدمت<select name="service_id" required><?php foreach($serviceTypes as $s):?><option value="<?=esc($s['id'])?>"><?=esc($s['name'])?></option><?php endforeach;?></select></label>
<label>تعرفه اختصاصی ریال<input type="number" name="fee_override_irr" min="0" max="1000000000000"></label>
<label>وضعیت<select name="active"><option value="1">فعال</option><option value="0">غیرفعال</option></select></label>
<button name="action" value="provider_service_save">ثبت یا به‌روزرسانی</button></form>
<?php foreach($providerServices as $ps):?><details><summary><?=esc($ps['full_name'])?> — <?=esc($ps['service_name'])?> — <?=number_format((int)$ps['effective_fee'])?> ریال</summary>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="provider_id" value="<?=esc($ps['provider_id'])?>"><input type="hidden" name="service_id" value="<?=esc($ps['service_id'])?>">
<label>تعرفه اختصاصی<input type="number" name="fee_override_irr" min="0" max="1000000000000" value="<?=esc($ps['fee_override_irr'])?>"></label>
<label>وضعیت<select name="active"><option value="1" <?=$ps['active']?'selected':''?>>فعال</option><option value="0" <?=$ps['active']?'':'selected'?>>غیرفعال</option></select></label>
<label>علت تغییر (الزامی)<input name="reason" minlength="5" maxlength="500" required placeholder="علت تغییر تعرفه یا وضعیت"></label><button name="action" value="provider_service_save">ذخیره</button></form></details><?php endforeach;?></section>
