<section class="panel">
<h2>منابع و جایگاه‌های قابل رزرو</h2>
<p>منابع فیزیکی مثل صندلی آرایشگاه، اتاق، کلاس، دستگاه یا جایگاه تعمیرگاه مستقل از اشخاص تعریف می‌شوند. هر منبع می‌تواند به یک یا چند خدمت اختصاص یابد. اگر یک خدمت هیچ منبعی نداشته باشد، رزرو آن بدون منبع انجام می‌شود.</p>
<form method="post" class="inline-form"><?=csrfField()?>
<label>نام منبع<input name="name" maxlength="150" required placeholder="صندلی ۱ یا اتاق مشاوره"></label>
<label>نوع منبع<select name="resource_type"><option value="chair">صندلی</option><option value="room">اتاق / کلاس</option><option value="machine">دستگاه</option><option value="bay">جایگاه</option><option value="other">سایر</option></select></label>
<label>ظرفیت همزمان<input type="number" name="capacity" min="1" max="1000" value="1" required></label>
<button name="action" value="resource_create">ایجاد منبع</button></form>
<?php foreach($bookableResources as $resource):?>
<details><summary><?=esc($resource['name'])?> — ظرفیت <?=esc($resource['capacity'])?> — <?=$resource['active']?'فعال':'غیرفعال'?></summary>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>">
<label>نام<input name="name" value="<?=esc($resource['name'])?>" maxlength="150" required></label>
<label>نوع<select name="resource_type"><?php foreach(['chair'=>'صندلی','room'=>'اتاق / کلاس','machine'=>'دستگاه','bay'=>'جایگاه','other'=>'سایر'] as $type=>$label):?><option value="<?=esc($type)?>" <?=$resource['resource_type']===$type?'selected':''?>><?=esc($label)?></option><?php endforeach;?></select></label>
<label>ظرفیت<input type="number" name="capacity" value="<?=esc($resource['capacity'])?>" min="1" max="1000" required></label>
<button name="action" value="resource_edit">ذخیره</button><button name="action" class="btn secondary" value="<?=$resource['active']?'resource_disable':'resource_enable'?>"><?=$resource['active']?'غیرفعال':'فعال'?>‌سازی</button></form>
<?php foreach($resourceServices as $link):if((int)$link['resource_id']!==(int)$resource['id'])continue;?>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="resource_id" value="<?=esc($resource['id'])?>"><input type="hidden" name="service_id" value="<?=esc($link['service_id'])?>"><span>خدمت: <?=esc($link['service_name'])?></span><button class="btn secondary" name="action" value="resource_service_detach">حذف ارتباط</button></form>
<?php endforeach;?>
</details><?php endforeach;?>
<?php if($bookableResources && $serviceTypes):?>
<h3>اختصاص منبع به خدمت</h3><form method="post" class="inline-form"><?=csrfField()?>
<label>منبع<select name="resource_id" required><?php foreach($bookableResources as $resource):if(!$resource['active'])continue;?><option value="<?=esc($resource['id'])?>"><?=esc($resource['name'])?></option><?php endforeach;?></select></label>
<label>خدمت<select name="service_id" required><?php foreach($serviceTypes as $service):?><option value="<?=esc($service['id'])?>"><?=esc($service['name'])?></option><?php endforeach;?></select></label>
<button name="action" value="resource_service_attach">اتصال منبع و خدمت</button></form>
<?php endif;?>
</section>
