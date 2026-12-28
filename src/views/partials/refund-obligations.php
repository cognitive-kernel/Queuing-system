<section class="panel" data-ajax-region="refund-obligations">
<h2>استردادهای بانکی</h2>
<p>اطلاعات بانکی هنگام انتقال نوبت از مشتری درخواست نمی‌شود. مواردی که هنوز اطلاعات بانکی ندارند در انتظار می‌مانند؛ ثبت پرداخت فقط پس از انتقال واقعی وجه و ثبت مدرک آن مجاز است.</p>
<?php foreach($refundObligations as $refund):?>
<div class="panel">
<p>نوبت <?=esc($refund['reference_code']??'بدون نوبت ثبت‌شده')?> | مشتری: <?=esc(trim($refund['first_name'].' '.$refund['last_name']))?> | مبلغ: <?=number_format((int)$refund['amount_irr'])?> ریال</p>
<p>وضعیت: <?=esc(match($refund['status']){'awaiting_bank_details'=>'در انتظار اطلاعات بانکی مشتری','ready_for_payment'=>'آماده استرداد بانکی','paid'=>'استرداد انجام و ثبت شده','cancelled'=>'لغوشده',default=>'نامشخص'})?></p>
<?php if($refund['refund_iban']):?>
<p>شبای ثبت‌شده مشتری: <bdi dir="ltr"><?=esc($refund['refund_iban'])?></bdi></p>
<?php endif;?>
<?php if($refund['status']==='ready_for_payment'):?>
<form method="post" enctype="multipart/form-data" class="inline-form">
<?=csrfField()?>
<input type="hidden" name="action" value="refund_obligation_paid">
<input type="hidden" name="obligation_id" value="<?=esc($refund['id'])?>">
<label>شناسه انتقال بانکی<input name="external_reference" maxlength="128" pattern="[A-Za-z0-9_-]{1,128}" required></label>
<label>فایل مدرک بانکی (PDF، JPG یا PNG)<input type="file" name="refund_proof" accept="application/pdf,image/jpeg,image/png" required></label>
<button class="btn" data-confirm="آیا وجه واقعاً به حساب مشتری واریز شده و مدرک آن بررسی شده است؟">ثبت استرداد انجام‌شده</button>
</form>
<?php endif;?>
</div>
<?php endforeach;?>
<?php if(!$refundObligations):?><p>تعهد استردادی برای این واحد ثبت نشده است.</p><?php endif;?>
</section>
