<section class="panel"><h2>انواع خدمات</h2><p>خدمت فعال، پس از اتصال به ارائه‌دهنده فعال، در رزرو جدید نمایش داده می‌شود. در نسخه فعلی مدت خدمت باید با مدت بازه تقویم واحد برابر باشد؛ تغییر تعرفه روی سوابق ثبت‌شده اثر ندارد.</p>
<form method="post" class="inline-form"><?=csrfField()?>
<label>نام خدمت<input name="name" maxlength="150" required></label>
<label>کد خدمت (اختیاری)<input name="service_code" maxlength="64" autocomplete="off"></label>
<label>مدت (دقیقه)<input type="number" name="duration_minutes" min="5" max="240" required></label>
<label>تعرفه پایه (ریال)<input type="number" name="fee_irr" min="0" max="1000000000000" required></label>
<button name="action" value="service_create">افزودن خدمت</button></form>
<?php foreach($serviceTypes as $service):?><details><summary><?=esc($service['name'])?> — <?=esc($service['duration_minutes'])?> دقیقه — <?=number_format((int)$service['fee_irr'])?> ریال — <?=$service['active']?'فعال':'غیرفعال'?></summary>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="service_id" value="<?=esc($service['id'])?>">
<label>نام<input name="name" maxlength="150" value="<?=esc($service['name'])?>" required></label>
<label>کد خدمت<input name="service_code" maxlength="64" value="<?=esc($service['service_code']??'')?>" autocomplete="off"></label>
<label>مدت<input type="number" name="duration_minutes" min="5" max="240" value="<?=esc($service['duration_minutes'])?>" required></label>
<label>تعرفه ریال<input type="number" name="fee_irr" min="0" max="1000000000000" value="<?=esc($service['fee_irr'])?>" required></label>
<button name="action" value="service_edit">ذخیره</button></form>
<form method="post"><?=csrfField()?><input type="hidden" name="service_id" value="<?=esc($service['id'])?>"><button name="action" value="<?=$service['active']?'service_disable':'service_enable'?>"><?=$service['active']?'غیرفعال‌سازی':'فعال‌سازی'?></button></form></details><?php endforeach;?>
</section>
