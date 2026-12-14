<section class="panel"><h2>نمایشگر تلویزیون</h2>
<?php if($newDisplayToken):?><p>کلید نمایشگر فقط یک بار نمایش داده می‌شود؛ آن را در محل امن نگه دارید.</p><a rel="noreferrer" href="<?=esc(route('queue-display').'#'.$newDisplayToken)?>">باز کردن نمایشگر جدید</a><?php endif;?>
<form method="post"><?=csrfField()?><input type="hidden" name="action" value="display_create">
<label>عنوان<input name="display_title" required maxlength="150"></label>
<label>حالت<select name="display_mode"><option value="grid">هم‌زمان</option><option value="slide">اسلایدشو</option><option value="hybrid">ترکیبی</option><option value="single">ثابت</option></select></label>
<label>به‌روزرسانی (ثانیه)<input type="number" name="refresh_seconds" min="2" max="60" value="5" required></label>
<label>مدت اسلاید (ثانیه)<input type="number" name="slide_seconds" min="5" max="60" value="10" required></label>
<label>مدت اعلان (ثانیه)<input type="number" name="announcement_seconds" min="3" max="30" value="8" required></label>
<?php foreach($displayProviders as $provider):?><label><input type="checkbox" name="providers[]" value="<?=esc($provider['id'])?>"><?=esc($provider['full_name'])?></label><?php endforeach;?>
<button class="btn">ایجاد نمایشگر</button></form>
<?php foreach($displays as $display):?>
<article><h3><?=esc($display['title'])?></h3>
<?php if($display['active']):?>
<form method="post"><?=csrfField()?><input type="hidden" name="action" value="display_edit"><input type="hidden" name="display_id" value="<?=esc($display['id'])?>">
<label>عنوان<input name="display_title" value="<?=esc($display['title'])?>" required maxlength="150"></label>
<label>حالت<select name="display_mode"><?php foreach(['grid'=>'هم‌زمان','slide'=>'اسلایدشو','hybrid'=>'ترکیبی','single'=>'ثابت'] as $mode=>$label):?><option value="<?=esc($mode)?>" <?=($display['mode']===$mode?'selected':'')?>><?=esc($label)?></option><?php endforeach;?></select></label>
<label>به‌روزرسانی (ثانیه)<input type="number" name="refresh_seconds" min="2" max="60" value="<?=esc($display['refresh_seconds'])?>" required></label>
<label>مدت اسلاید (ثانیه)<input type="number" name="slide_seconds" min="5" max="60" value="<?=esc($display['slide_seconds'])?>" required></label>
<label>مدت اعلان (ثانیه)<input type="number" name="announcement_seconds" min="3" max="30" value="<?=esc($display['announcement_seconds'])?>" required></label>
<?php foreach($displayProviders as $provider):?><label><input type="checkbox" name="providers[]" value="<?=esc($provider['id'])?>" <?=in_array((int)$provider['id'],$displayAssignments[(int)$display['id']]??[],true)?'checked':''?>><?=esc($provider['full_name'])?></label><?php endforeach;?>
<button class="btn">ذخیره تنظیمات نمایشگر</button></form>
<form method="post"><?=csrfField()?><input type="hidden" name="action" value="display_revoke"><input type="hidden" name="display_id" value="<?=esc($display['id'])?>"><button class="btn secondary">ابطال دسترسی</button></form>
<?php else:?> — غیرفعال<?php endif;?></article>
<?php endforeach;?></section>
