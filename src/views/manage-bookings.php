<?php
 echo '<div id="manager-workspace" data-partial-root data-org="'.esc($org).'"><h1>مدیریت نوبت‌ها</h1><div class="panel" data-ajax-region="date-filter"><form method="get" class="inline-form"><input type="hidden" name="route" value="manage-bookings"><input type="hidden" name="org" value="'.$org.'"><div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="'.esc($date).'"><button type="button" class="date-trigger" data-calendar>تاریخ مقصد</button></div><button class="btn">نمایش زمان‌های مقصد</button></form></div>';

 require __DIR__.'/partials/manager-calendar.php';
 require __DIR__.'/partials/group-referral.php';
 echo '<section data-ajax-region="bookings">';
 foreach($rows as $b){
  echo '<div class="panel"><strong>'.esc($b['first_name'].' '.$b['last_name']).'</strong> | <span data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</span> | '.esc($b['start_time']).' | '.esc($b['reference_code']).'<form method="post" class="inline-form">'.csrfField().'<input type="hidden" name="id" value="'.$b['id'].'"><input type="hidden" name="date" value="'.esc($date).'"><label>زمان مقصد<select name="time">';
  foreach($slots as $s)if($s['remaining']>0)echo '<option value="'.esc($s['start']).'">'.esc($s['start']).'</option>';
  echo '</select></label>';
  if(!empty($b['provider_id']))echo '<label><input type="checkbox" name="customer_consent" value="1"> در صورت نیاز به جایگزینی ارائه‌دهنده، رضایت مشتری ثبت شده است</label>';
  echo '<button class="btn" '.(!$slots?'disabled':'').' name="action" value="move" data-confirm="نوبت جابه‌جا شود؟">جابه‌جایی</button><button class="btn secondary" name="action" value="cancel" data-confirm="نوبت لغو شود؟">لغو</button></form>';

  if(!empty($b['service_id'])&&!empty($b['transfer_destinations'])){
   echo '<form method="post" class="inline-form cross-unit-transfer-form">'.csrfField().'<input type="hidden" name="id" value="'.esc($b['id']).'"><label>انتقال به واحد مقصد<select name="destination_organization_id" required><option value="">انتخاب واحد</option>';
   foreach($b['transfer_destinations'] as $destination){
    echo '<option value="'.esc($destination['organization_id']).'">'.esc($destination['organization_name']).' — خدمت: '.esc($destination['service_name']).'</option>';
   }
   echo '</select></label><label>ارائه‌دهنده مقصد (اختیاری)<select name="destination_provider_id" data-cross-unit-provider disabled><option value="">انتخاب خودکار (کم‌هزینه‌ترین ارائه‌دهنده آزاد)</option>';
   foreach($b['transfer_destinations'] as $destination){
    foreach($destination['providers'] as $providerOption){
     echo '<option data-destination="'.esc($destination['organization_id']).'" value="'.esc($providerOption['id']).'">'.esc($providerOption['full_name']).' — '.esc(number_format((int)$providerOption['fee_irr'])).' ریال</option>';
    }
   }
   echo '</select></label><label>منبع فیزیکی مقصد (اختیاری)<select name="destination_resource_id" data-cross-unit-resource disabled><option value="">انتخاب خودکار (منبع آزاد)</option>';
   foreach($b['transfer_destinations'] as $destination){
    foreach($destination['resources'] as $resourceOption){
     echo '<option data-destination="'.esc($destination['organization_id']).'" value="'.esc($resourceOption['id']).'">'.esc($resourceOption['name']).'</option>';
    }
   }
   echo '</select></label><small>اگر منبعی انتخاب نکنید، سامانه منبع واجد شرایط و آزاد را خودکار انتخاب می‌کند.</small><details><summary>تعیین دستی تاریخ و ساعت (اختیاری)</summary><div class="calendar-field"><input type="hidden" class="iso-date" name="destination_date" value=""><button type="button" class="date-trigger" data-calendar data-clearable>انتخاب تاریخ</button></div><label>ساعت <input type="time" name="destination_time"></label><small>اگر تاریخ و ساعت خالی باشد، نزدیک‌ترین زمان آزاد انتخاب می‌شود. در صورت انتخاب ارائه‌دهنده، فقط همان فرد بررسی خواهد شد.</small></details><label><input type="checkbox" name="customer_consent" value="1" required> تأیید مشتری برای انتقال نوبت به واحد مقصد و تغییرات زمان، ارائه‌دهنده و مبلغ دریافت شده است.</label><input type="hidden" name="action" value="transfer_cross_unit"><button class="btn" data-confirm="پس از ثبت تأیید مشتری، نوبت به واحد مقصد منتقل شود؟">انتقال به واحد مقصد</button></form>';
  }

  echo '<p>ارائه‌دهنده: '.esc($b['provider_name']??'تخصیص نیافته').'</p><form method="post" class="inline-form">'.csrfField().'<input type="hidden" name="id" value="'.esc($b['id']).'"><select name="provider_id" required><option value="">انتخاب ارائه‌دهنده</option>';
  foreach($providers as $p)if($p['active'])echo '<option value="'.esc($p['id']).'">'.esc($p['full_name']).'</option>';
  echo '</select><input type="hidden" name="expected_provider" value="'.esc($b['provider_id']??0).'"><label>علت تغییر ارائه‌دهنده (در صورت تغییر الزامی)<input name="reason" maxlength="500" placeholder="حداقل ۵ نویسه برای تغییر"></label>';
  if(!empty($b['provider_id']))echo '<label><input type="checkbox" name="customer_consent" value="1" required> رضایت مشتری برای تغییر ارائه‌دهنده دریافت شده است</label>';
  echo '<button class="btn" name="action" value="assign_provider">تخصیص</button></form>';
  if(!empty($b['resource_required']) && !empty($b['resource_options'])){
   echo '<p>منبع فعلی: '.esc($b['resource_name']??'تخصیص نیافته').'</p><small>منبع هنگام رزرو به‌صورت خودکار انتخاب می‌شود. در صورت نیاز می‌توانید آن را تغییر دهید؛ فقط منابع فعال، متصل به این خدمت و آزاد در همین بازه زمانی نمایش داده می‌شوند.</small><form method="post" class="inline-form resource-assignment-form">'.csrfField().'<input type="hidden" name="id" value="'.esc($b['id']).'"><input type="hidden" name="expected_resource" value="'.esc($b['resource_id']??0).'"><label>تغییر منبع <select name="resource_id" required><option value="">انتخاب منبع آزاد</option>';
   foreach($b['resource_options'] as $resourceOption){
    $selected=(int)$resourceOption['id']===(int)($b['resource_id']??0)?' selected':'';
    echo '<option value="'.esc($resourceOption['id']).'"'.$selected.'>'.esc($resourceOption['name']).'</option>';
   }
   echo '</select></label><label>علت تغییر منبع (در صورت تغییر الزامی)<input name="reason" maxlength="500" placeholder="حداقل ۵ نویسه برای تغییر"></label><button class="btn" name="action" value="assign_resource">ثبت منبع</button></form>';
  }elseif(!empty($b['resource_required'])){
   echo '<p>منبع فعلی: '.esc($b['resource_name']??'تخصیص نیافته').' — در این زمان منبع واجد شرایط و آزاد یافت نشد.</p>';
  }
  echo '</div>';
 }

 echo '</section>';
 require __DIR__.'/partials/operator-roles.php';
 require __DIR__.'/partials/reception-accounts.php';
 require __DIR__.'/partials/bank-statement-import.php';
 require __DIR__.'/partials/statement-disputes.php';
 require __DIR__.'/partials/refund-obligations.php';
 require __DIR__.'/partials/manual-receipt-reviews.php';
 require __DIR__.'/partials/manual-receipt-corrections.php';
 require __DIR__.'/partials/reception.php';
 require __DIR__.'/partials/booking-notifications.php';

 echo '</div>';
