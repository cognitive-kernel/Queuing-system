<section class="panel"><h2>انواع خدمات</h2><p>خدمت فعال، پس از اتصال به ارائه‌دهنده فعال، در رزرو جدید نمایش داده می‌شود. در نسخه فعلی مدت خدمت باید با مدت بازه تقویم واحد برابر باشد؛ تغییر تعرفه روی سوابق ثبت‌شده اثر ندارد.</p>
<form method="post" class="inline-form"><?=csrfField()?>
<label>نام خدمت<input name="name" maxlength="150" required></label>
<label>کد خدمت (اختیاری)<input name="service_code" maxlength="64" autocomplete="off"></label>
<label>مدت (دقیقه)<input type="number" name="duration_minutes" min="5" max="240" required></label>
<label>تعرفه پایه (ریال)<input type="number" name="fee_irr" min="0" max="1000000000000" required></label>
<button name="action" value="service_create">افزودن خدمت</button></form>
<?php foreach($serviceTypes as $service):?><details><summary><?=esc($service['name'])?> — <?=esc($service['duration_minutes'])?> دقیقه — <?=number_format((int)$service['fee_irr'])?> ریال — <?=$service['active']?'فعال':'غیرفعال'?></summary>
<?php if($service['last_changed_at']!==null):?><p>آخرین تغییر: <?=esc($service['last_change_type'])?> — <?=esc($service['last_changed_by'])?> — <?=esc($service['last_changed_at'])?><br>نام: <?=esc($service['last_previous_name']??'—')?> ← <?=esc($service['name'])?>؛ کد: <?=esc($service['last_previous_code']??'—')?> ← <?=esc($service['service_code']??'—')?>؛ مدت: <?=esc($service['last_previous_duration']??'—')?> ← <?=esc($service['duration_minutes'])?> دقیقه؛ تعرفه: <?=$service['last_previous_fee']===null?'—':number_format((int)$service['last_previous_fee']).' ریال'?> ← <?=number_format((int)$service['fee_irr'])?> ریال<?php if($service['last_reason']):?><br>علت: <?=esc($service['last_reason'])?><?php endif;?></p><?php endif;?>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="service_id" value="<?=esc($service['id'])?>">
<label>نام<input name="name" maxlength="150" value="<?=esc($service['name'])?>" required></label>
<label>کد خدمت<input name="service_code" maxlength="64" value="<?=esc($service['service_code']??'')?>" autocomplete="off"></label>
<label>مدت<input type="number" name="duration_minutes" min="5" max="240" value="<?=esc($service['duration_minutes'])?>" required></label>
<label>تعرفه ریال<input type="number" name="fee_irr" min="0" max="1000000000000" value="<?=esc($service['fee_irr'])?>" required></label>
<label>علت اصلاح (الزامی)<input name="reason" minlength="5" maxlength="500" required placeholder="علت تغییر مشخصات خدمت"></label>
<button name="action" value="service_edit">ذخیره</button></form>
<form method="post" class="inline-form"><?=csrfField()?><input type="hidden" name="service_id" value="<?=esc($service['id'])?>">
<label>علت تغییر وضعیت (الزامی)<input name="reason" minlength="5" maxlength="500" required placeholder="علت فعال‌سازی یا غیرفعال‌سازی"></label>
<button name="action" value="<?=$service['active']?'service_disable':'service_enable'?>"><?=$service['active']?'غیرفعال‌سازی':'فعال‌سازی'?></button></form></details><?php endforeach;?>
</section>

<?php if (!empty($crossUnitServiceTargets)): ?>
<section class="panel" data-cross-unit-service-mappings>
<h3>تطبیق خدمات با واحدهای دیگر</h3>
<p>سیستم ابتدا کد خدمت و سپس نام خدمت را خودکار تطبیق می‌دهد. فقط در صورت نیاز، تطبیق دستی را ثبت کنید؛ حذف آن، تطبیق خودکار را دوباره فعال می‌کند.</p>
<?php foreach($serviceTypes as $sourceService): ?>
<details>
<summary><?=esc($sourceService['name'])?><?=!empty($sourceService['service_code'])?' — '.esc($sourceService['service_code']):''?></summary>
<?php foreach($crossUnitServiceTargets as $targetOrganization): ?>
<?php
$existingMapping=null;
foreach($crossUnitServiceMappings as $candidateMapping){
 if((int)$candidateMapping['source_service_id']===(int)$sourceService['id']
  && (int)$candidateMapping['destination_organization_id']===(int)$targetOrganization['organization_id']){
  $existingMapping=$candidateMapping;break;
 }
}
?>
<form method="post" class="inline-form">
<?=csrfField()?>
<input type="hidden" name="service_id" value="<?=esc($sourceService['id'])?>">
<input type="hidden" name="destination_organization_id" value="<?=esc($targetOrganization['organization_id'])?>">
<label><?=esc($targetOrganization['organization_name'])?>
<select name="destination_service_id" required>
<option value="">تطبیق خودکار</option>
<?php foreach($targetOrganization['services'] as $targetService): ?>
<option value="<?=esc($targetService['service_id'])?>" <?=($existingMapping && (int)$existingMapping['destination_service_id']===(int)$targetService['service_id'])?'selected':''?>><?=esc($targetService['service_name'])?><?=!empty($targetService['service_code'])?' — '.esc($targetService['service_code']):''?></option>
<?php endforeach; ?>
</select>
</label>
<label>علت اصلاح/حذف (برای تغییر یا حذف الزامی)<input name="reason" maxlength="500" placeholder="حداقل ۵ نویسه برای اصلاح یا حذف"></label>
<button name="action" value="cross_unit_service_mapping_save" <?=empty($targetOrganization['services'])?'disabled':''?>>ذخیره تطبیق دستی</button>
<?php if($existingMapping): ?>
<button class="btn secondary" name="action" value="cross_unit_service_mapping_remove" formnovalidate>حذف تطبیق دستی</button>
<?php endif; ?>
</form>
<?php endforeach; ?>
</details>
<?php endforeach; ?>
</section>
<?php endif; ?>

<?php if (!empty($crossUnitServiceMappingHistory)): ?>
<section class="panel" data-cross-unit-service-mapping-history>
<h3>سوابق تغییر تطبیق خدمات</h3>
<p>۵۰ تغییر آخر همراه با مقصد قبلی و جدید، علت، مدیر و زمان ثبت نمایش داده می‌شود.</p>
<div class="table-wrap"><table>
<thead><tr><th>خدمت مبدأ</th><th>واحد مقصد</th><th>مقصد قبلی</th><th>مقصد جدید</th><th>عملیات</th><th>علت</th><th>مدیر</th><th>زمان</th></tr></thead>
<tbody>
<?php foreach($crossUnitServiceMappingHistory as $history): ?>
<tr>
<td><?=esc($history['source_service_name']??('شناسه '.$history['source_service_id']))?></td>
<td><?=esc($history['destination_organization_name']??('شناسه '.$history['destination_organization_id']))?></td>
<td><?=esc($history['previous_destination_service_name']??($history['previous_destination_service_id']===null?'—':'شناسه '.$history['previous_destination_service_id']))?></td>
<td><?=esc($history['new_destination_service_name']??($history['new_destination_service_id']===null?'—':'شناسه '.$history['new_destination_service_id']))?></td>
<td><?=esc(match($history['change_type']){'created'=>'ایجاد','updated'=>'اصلاح','removed'=>'حذف',default=>$history['change_type']})?></td>
<td><?=esc($history['reason']??'—')?></td>
<td><?=esc($history['changed_by_name']?:('شناسه '.$history['changed_by']))?></td>
<td><?=esc($history['changed_at'])?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</section>
<?php endif; ?>

