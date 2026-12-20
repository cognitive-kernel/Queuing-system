<?php
declare(strict_types=1);
  echo '<div class="page-head"><h1>سلام، '.esc($u['first_name']).'</h1><a class="btn secondary" href="'.esc(route('home')).'">نوبت جدید</a></div>';
  echo '<p><a class="btn secondary" href="'.esc(route('account')).'">تغییر رمز عبور</a></p>';
  if((int)$u['is_superadmin'])echo '<p><a class="btn secondary" href="'.esc(route('reports')).'">گزارش کل سامانه</a></p>';
  if((int)$u['is_superadmin'])echo '<p><a class="btn secondary" href="'.esc(route('users')).'">مدیریت کاربران</a></p><p><a class="btn" href="'.esc(route('admin')).'">مدیریت کل سایت</a></p>';
  echo '<div class="panel"><h2>مدیریت مجموعه‌های شما</h2><div class="chips">';
  foreach($organizations as $o)echo '<a class="chip" href="'.esc(route('manage',['org'=>$o['id']])).'">'.esc($o['name']).'</a>';
  foreach($organizations as $o)echo '<a class="chip" href="'.esc(route('reports',['org'=>$o['id']])).'">گزارش '.esc($o['name']).'</a><a class="chip" href="'.esc(route('manage-bookings',['org'=>$o['id']])).'">نوبت‌های '.esc($o['name']).'</a>';
  echo '</div></div>';
  if ($operatorOrganizations) {
    echo '<div class="panel"><h2>پذیرش واحدهای مجاز</h2><div class="chips">';
    foreach($operatorOrganizations as $o) {
      echo '<a class="chip" href="'.esc(route('reception',['org'=>$o['id']])).'">پذیرش '.esc($o['name']).'</a>';
    }
    echo '</div></div>';
  }
  echo '<div id="dashboard-workspace" data-partial-root><div data-ajax-region="customer-bookings" tabindex="-1">';
  echo '<div class="panel"><h2>نوبت‌های من</h2><button type="button" class="btn secondary" data-queue-refresh>به‌روزرسانی وضعیت صف</button><span data-queue-refresh-status role="status" aria-live="polite"></span><div class="table-wrap"><table><tr><th>مجموعه</th><th>تاریخ</th><th>ساعت</th><th>هزینه ریال</th><th>کد رهگیری</th><th>وضعیت</th><th>جایگاه صف و انتظار</th><th>عملیات</th></tr>';

  if (!$rows) echo '<tr><td colspan="8">هنوز نوبتی ثبت نشده است.</td></tr>';
  foreach($rows as $b){
   echo '<tr><td>'.esc($b['name']).'</td><td data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</td><td>'.esc(substr($b['start_time'],0,5)).'</td><td>'.number_format((int)$b['fee_irr']).'</td><td>'.esc($b['reference_code']).'</td><td>'.($b['status']==='confirmed'?'تأیید':'لغو').'</td><td>';
   $position=$queuePositions[(int)$b['id']]??null;
   if($b['status']!=='confirmed'||$position===null)echo '—';
   elseif($position['status']==='waiting'){
    echo 'تعداد نفرات جلوتر: '.number_format($position['ahead']);
    if($position['estimated_wait_minutes']!==null)
      echo '<br><small>برآورد انتظار: '.number_format($position['estimated_wait_minutes']).' دقیقه (تقریبی)</small>';
   }
   else echo esc(['called'=>'فراخوان شده','serving'=>'در حال خدمت','missed'=>'عدم پاسخ به فراخوان'][$position['status']]??'نامشخص');
   echo '</td><td>';
   if($b['status']==='confirmed'&&($b['slot_date'].' '.substr($b['start_time'],0,5))>date('Y-m-d H:i'))echo '<form method="post" action="'.esc(route('cancel')).'">'.csrfField().'<input type="hidden" name="booking_id" value="'.$b['id'].'"><button class="link-button" data-confirm="این نوبت لغو شود؟">لغو</button></form>';
   if((int)($b['topup_due']??0)>0)echo '<form method="post" action="'.esc(route('topup')).'">'.csrfField().'<input type="hidden" name="booking_id" value="'.(int)$b['id'].'"><button class="link-button" data-confirm="مانده '.number_format((int)$b['topup_due']).' ریال از طریق درگاه پرداخت شود؟">پرداخت مانده '.number_format((int)$b['topup_due']).' ریال</button></form>';
   echo '</td></tr>';
  }
  echo '</table></div></div>';
  echo '</div><div data-ajax-region="customer-payments" tabindex="-1">';

require __DIR__.'/partials/payment-history.php';
  echo '</div></div>';

foreach($subscriptionCompanies as $company)echo '<p>'.esc($company['name']).' — '.(organizationAcceptsBookings((int)$company['id'])?'رزرو جدید مجاز':'رزرو جدید متوقف؛ سوابق نوبت محفوظ است'). ' <a class="btn" href="'.esc(route('subscription',['org'=>$company['id']])).'">مدیریت اشتراک</a></p>';
