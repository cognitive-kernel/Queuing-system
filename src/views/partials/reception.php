<section class="panel" data-ajax-region="reception"><h2>پذیرش و تسویه مشتریان</h2><form method="post"><?=csrfField()?><input type="hidden" name="action" value="discount_policy"><label>سقف مجموع تخفیف واحد (درصد هزینه اولیه)<input type="number" name="max_percent" min="0" max="100" required value="<?=esc($discountLimit)?>"></label><label>حداکثر تخفیف مستقیم مسئول مالی بدون تأیید مدیر (درصد کل هزینه)<input type="number" name="direct_percent" min="0" max="100" required value="<?=esc($discountDirectLimit)?>"></label><button class="btn">ذخیره سقف</button></form>
<div class="panel"><h3>درخواست‌های تخفیف در انتظار تأیید</h3>
<?php foreach($pendingDiscountRequests as $request):if($request['status']!=='pending')continue;?>
<form method="post" class="inline-form"><?=csrfField()?>
<input type="hidden" name="action" value="discount_decision">
<input type="hidden" name="request_id" value="<?=esc($request['id'])?>">
<strong><?=esc($request['reference_code'].' — '.$request['first_name'].' '.$request['last_name'])?></strong>
<span><?=number_format((int)$request['requested_irr'])?> ریال</span>
<span><?=esc($request['reason'])?></span>
<label>علت تصمیم<input name="reason" maxlength="500" placeholder="برای رد درخواست الزامی است"></label>
<button class="btn" name="decision" value="approve" data-confirm="تخفیف با محاسبه مجدد مانده تأیید شود؟">تأیید</button>
<button class="btn secondary" name="decision" value="reject" data-confirm="درخواست رد شود؟">رد درخواست</button>
</form>
<?php endforeach;?>
</div>
<form method="get"><input type="hidden" name="route" value="manage-bookings"><input type="hidden" name="org" value="<?=esc($org)?>"><div class="calendar-field"><input type="hidden" class="iso-date" name="reception_date" value="<?=esc($receptionDate)?>"><button type="button" class="date-trigger" data-calendar>تاریخ پذیرش</button></div><button class="btn">نمایش</button></form>
<?php foreach($receptionRows as $entry): $state=$entry['attendance']??'waiting';$balance=$entry['balance'];?>
<article class="panel"><h3><?=esc($entry['first_name'].' '.$entry['last_name'])?> — <?=esc($entry['start_time'])?></h3>
<?php if($entry['public_number']):?><p>شماره عمومی صف: <?=esc($entry['public_number'])?></p><?php endif;?>
<p>کد نوبت: <?=esc($entry['reference_code'])?> | وضعیت: <?=esc(['waiting'=>'رزروشده','arrived'=>'حاضر','serving'=>'در حال خدمت','completed'=>'پایان یافته','no_show'=>'عدم مراجعه'][$state])?></p>
<p>هزینه: <?=number_format($balance['fee_irr'])?> | تخفیف: <?=number_format($balance['discount_irr'])?> | دریافتی پذیرفته‌شده: <?=number_format($balance['received_irr'])?> | مانده: <?=number_format($balance['balance_irr'])?> | در انتظار بررسی غیرنقدی: <?=number_format($balance['pending_manual_irr']??0)?> ریال</p>
<form method="post"><?=csrfField()?><input type="hidden" name="id" value="<?=esc($entry['id'])?>"><input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>">
<?php if($state==='waiting'):?><button class="btn" name="action" value="reception_arrive">ثبت حضور</button><button class="btn secondary" name="action" value="reception_no_show" data-confirm="عدم مراجعه ثبت شود؟">عدم مراجعه</button><?php endif;?>
<?php if($state==='arrived' && $entry['queue_status']==='waiting'):?><button class="btn" name="action" value="reception_call">فراخوان</button><?php endif;?>
<?php if($state==='arrived' && $entry['queue_status']==='called'):?><button class="btn" name="action" value="reception_recall">فراخوان مجدد</button><button class="btn secondary" name="action" value="reception_requeue">انتهای صف</button><button class="btn secondary" name="action" value="reception_mark_missed" data-confirm="عدم پاسخ پس از فراخوان ثبت شود؟">عدم پاسخ به فراخوان</button><?php endif;?>
<?php if($state==='arrived' && $entry['queue_status']==='missed'):?><p>مشتری هنگام فراخوان پاسخ نداده است؛ وضعیت حضور و سوابق مالی محفوظ است.</p><button class="btn" name="action" value="reception_requeue_missed">بازگرداندن به صف</button><?php endif;?>
<?php if($state==='serving' && $entry['queue_status']==='serving'):?><button class="btn" name="action" value="reception_finish_service">پایان خدمت</button><?php endif;?>
<?php if($state==='arrived' && $entry['queue_status']==='called'):?><button class="btn" name="action" value="reception_serve">شروع خدمت</button><?php endif;?>
<?php if($state==='serving'&&$entry['queue_status']==='finished'&&$balance['balance_irr']===0):?><button class="btn" name="action" value="reception_complete">تسویه و بستن پذیرش</button><?php endif;?></form>
<?php if(in_array($state,['arrived','serving'],true)&&$balance['balance_irr']>0):?>
<form method="post"><?=csrfField()?><input type="hidden" name="id" value="<?=esc($entry['id'])?>"><input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>"><input type="hidden" name="action" value="reception_discount"><input type="hidden" name="request_token" value="<?=bin2hex(random_bytes(32))?>"><label>نوع تخفیف<select name="discount_mode"><option value="amount">مبلغ ریال</option><option value="percent">درصد هزینه اولیه</option></select></label><label>مقدار تخفیف<input type="number" name="amount" min="1" required></label><label>علت تخفیف<input name="reason" maxlength="500" required></label><button class="btn">ثبت تخفیف</button></form>
<form method="post"><?=csrfField()?><input type="hidden" name="id" value="<?=esc($entry['id'])?>"><input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>"><input type="hidden" name="action" value="reception_receipt"><input type="hidden" name="request_token" value="<?=bin2hex(random_bytes(32))?>"><label>مبلغ دریافت (ریال)<input type="number" name="amount" min="1" max="<?=esc($balance['balance_irr'])?>" required></label><label>روش<select name="method"><option value="cash">نقد</option><option value="pos">کارتخوان</option><option value="transfer">واریز</option></select></label><label>حساب یا پایانه<select name="account"><option value="">انتخاب کنید</option><?php foreach($receptionAccounts as $account):?><option value="<?=esc($account['id'])?>"><?=esc($account['method'].' — '.$account['label'].' — '.$account['owner_name'])?></option><?php endforeach;?></select></label><label>شناسه تراکنش (برای کارتخوان و واریز الزامی)<input name="reference" maxlength="128"></label><label>شناسه بانکی تکمیلی<input name="bank_reference" maxlength="128"></label><label>تاریخ و ساعت واقعی دریافت (میلادی، تهران)<input name="paid_at" required placeholder="2026-12-12 10:30" value="<?=esc((new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i'))?>"></label><button class="btn">ثبت دریافت</button></form>
<?php endif;?><div class="panel"><h4>صدور و تاریخچه رسید</h4>
<form method="post"><?=csrfField()?>
<input type="hidden" name="action" value="issue_receipt">
<input type="hidden" name="id" value="<?=esc($entry['id'])?>">
<input type="hidden" name="reception_date" value="<?=esc($receptionDate)?>">
<label>نوع رسید
<select name="receipt_type">
<option value="booking">رزرو نوبت</option>
<?php if($balance['received_irr']>0):?><option value="payment">دریافت ثبت‌شده</option><?php endif;?>
<?php if(($balance['refund_recorded_irr']??0)>0):?><option value="refund">استرداد تأییدشده</option><?php endif;?>
<?php if($balance['balance_irr']===0 && $balance['overpayment_irr']===0):?><option value="settlement">تسویه کامل</option><?php endif;?>
</select></label>
<button class="btn secondary">صدور رسید با اطلاعات ثابت</button>
</form>
<?php foreach($entry['issued_receipts']??[] as $receipt): ?>
<p><a href="<?=esc(route('receipt',['org'=>$org,'number'=>$receipt['receipt_number']]))?>">مشاهده رسید <?=esc($receipt['receipt_number'])?></a> — <?=esc($receipt['receipt_type'])?></p>
<?php endforeach;?>
</div></article><?php endforeach;?><?php if(!$receptionRows):?><p>نوبتی برای این تاریخ وجود ندارد.</p><?php endif;?></section>