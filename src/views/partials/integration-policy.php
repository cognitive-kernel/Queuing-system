<?php declare(strict_types=1); ?>
<section class="panel"><h2>سیاست سرویس‌های زیرمجموعه</h2>
<?php if($integrationPolicy['parent_id']===null): ?>
<form method="post"><?=csrfField()?><input type="hidden" name="action" value="integration_policy">
<?php foreach(['sms'=>'سامانه پیامکی','payment'=>'درگاه پرداخت'] as $kind=>$label): $field=$kind.'_child_policy'; ?>
<label><?=esc($label)?><select name="<?=esc($field)?>"><?php foreach(['central'=>'متمرکز و اجباری','independent'=>'مستقل','mixed'=>'انتخاب آزاد زیرمجموعه'] as $value=>$name): ?><option value="<?=esc($value)?>" <?=$integrationPolicy[$field]===$value?'selected':''?>><?=esc($name)?></option><?php endforeach; ?></select></label>
<?php endforeach; ?><button class="btn">ذخیره سیاست</button></form>
<?php else: ?><p>سیاست پیامک: <?=esc(['central'=>'متمرکز','independent'=>'مستقل','mixed'=>'ترکیبی'][$integrationPolicy['parent_sms_policy']])?> | سیاست پرداخت: <?=esc(['central'=>'متمرکز','independent'=>'مستقل','mixed'=>'ترکیبی'][$integrationPolicy['parent_payment_policy']])?></p><?php endif; ?></section>
