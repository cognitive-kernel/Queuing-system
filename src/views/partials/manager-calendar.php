<section class="panel" data-ajax-region="calendar" id="manager-calendar" data-endpoint="<?=esc(route('manage-bookings',['org'=>$org]))?>">
<h2>تقویم جابه‌جایی هفتگی</h2>
<p>نوبت را انتخاب کنید یا بکشید و روی ساعت آزاد رها کنید.</p>
<form method="post" id="calendar-move-form"><?=csrfField()?><input type="hidden" name="action" value="move"><input type="hidden" name="id"><input type="hidden" name="date"><input type="hidden" name="time"><label><input type="checkbox" name="customer_consent" value="1"> در صورت نیاز به جایگزینی ارائه‌دهنده، رضایت مشتری ثبت شده است</label></form>
<div class="calendar-bookings">
<?php foreach($rows as $booking):?>
<button type="button" class="calendar-booking" draggable="true" data-booking="<?=esc($booking['id'])?>"><?=esc($booking['first_name'].' '.$booking['last_name'])?> | <span data-jdate="<?=esc($booking['slot_date'])?>"><?=esc($booking['slot_date'])?></span> <?=esc($booking['start_time'])?></button>
<?php endforeach;?>
</div>
<div class="calendar-week">
<?php foreach($calendarDays as $day=>$free):?>
<section class="calendar-day"><h3 data-jdate="<?=esc($day)?>"><?=esc($day)?></h3>
<?php foreach($free as $slot):?><button type="button" class="calendar-target" data-date="<?=esc($day)?>" data-time="<?=esc($slot['start'])?>"><?=esc($slot['start'])?> <small>آزاد: <?=esc($slot['remaining'])?></small></button><?php endforeach;?>
<?php if(!$free):?><p>زمان آزاد ندارد</p><?php endif;?>
</section><?php endforeach;?>
</div><p role="status" id="calendar-status" aria-live="polite"></p></section>
