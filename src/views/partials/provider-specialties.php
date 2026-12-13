<section class="panel">
<h2>تخصص‌های این واحد</h2>
<p>برای هر زیرمجموعه، تخصص‌هایی مانند «متخصص قلب»، «کاشت ناخن» یا «تعمیر گیربکس» تعریف کنید. سپس هر تخصص را به یک یا چند شخص ارائه‌دهنده اختصاص دهید. عنوان تخصص با نوع خدمت قابل رزرو متفاوت است.</p>
<form method="post"><?=csrfField()?><label>عنوان تخصص<input name="name" maxlength="150" required placeholder="مثلاً کاشت ناخن"></label><button name="action" value="specialty_create">ثبت تخصص</button></form>
<?php foreach($specialties as $specialty):?>
<div class="inline-form">
<form method="post"><?=csrfField()?><input type="hidden" name="specialty_id" value="<?=esc($specialty['id'])?>"><label>نام تخصص<input name="name" value="<?=esc($specialty['name'])?>" maxlength="150" required></label><button name="action" value="specialty_edit">ویرایش</button><button name="action" value="<?=$specialty['active']?'specialty_disable':'specialty_enable'?>" class="btn secondary"><?=$specialty['active']?'غیرفعال‌سازی':'فعال‌سازی'?></button></form>
</div>
<?php endforeach;?>
<?php if($providers && $specialties):?>
<h3>اختصاص تخصص به شخص ارائه‌دهنده</h3>
<form method="post"><?=csrfField()?>
<label>شخص ارائه‌دهنده<select name="provider_id" required><?php foreach($providers as $person):?><option value="<?=esc($person['id'])?>"><?=esc($person['full_name'])?></option><?php endforeach;?></select></label>
<label>تخصص<select name="specialty_id" required><?php foreach($specialties as $specialty):if(!$specialty['active'])continue;?><option value="<?=esc($specialty['id'])?>"><?=esc($specialty['name'])?></option><?php endforeach;?></select></label>
<button name="action" value="specialty_assign">اختصاص تخصص</button></form>
<?php foreach($providerSpecialties as $assignment):?>
<?php foreach($providers as $person):if((int)$person['id']!==(int)$assignment['provider_id'])continue;?>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="provider_id" value="<?=esc($assignment['provider_id'])?>"><input type="hidden" name="specialty_id" value="<?=esc($assignment['specialty_id'])?>"><span><?=esc($person['full_name'])?> — <?=esc($assignment['name'])?></span><button class="btn secondary" name="action" value="specialty_unassign">حذف ارتباط</button></form>
<?php endforeach;endforeach;?>
<?php endif;?>
</section>
