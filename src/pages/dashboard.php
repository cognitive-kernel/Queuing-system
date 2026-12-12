<?php
declare(strict_types=1);
  $u=requireUser();$title='داشبورد';
  echo '<div class="page-head"><h1>سلام، '.esc($u['first_name']).'</h1><a class="btn secondary" href="'.esc(route('home')).'">نوبت جدید</a></div>';
  echo '<p><a class="btn secondary" href="'.esc(route('account')).'">تغییر رمز عبور</a></p>';
  if((int)$u['is_superadmin'])echo '<p><a class="btn secondary" href="'.esc(route('reports')).'">گزارش کل سامانه</a></p>';
  if((int)$u['is_superadmin'])echo '<p><a class="btn secondary" href="'.esc(route('users')).'">مدیریت کاربران</a></p><p><a class="btn" href="'.esc(route('admin')).'">مدیریت کل سایت</a></p>';
  echo '<div class="panel"><h2>مدیریت مجموعه‌های شما</h2><div class="chips">';
  foreach(managingOrgs((int)$u['id']) as $o)echo '<a class="chip" href="'.esc(route('manage',['org'=>$o['id']])).'">'.esc($o['name']).'</a>';
  echo '</div></div><div class="panel"><h2>نوبت‌های من</h2><div class="table-wrap"><table><tr><th>مجموعه</th><th>تاریخ</th><th>ساعت</th><th>هزینه ریال</th><th>کد رهگیری</th><th>وضعیت</th><th>عملیات</th></tr>';
  $rows=query('SELECT b.*,s.slot_date,s.start_time,o.name FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id WHERE b.customer_id=? ORDER BY s.slot_date DESC,s.start_time DESC LIMIT 100',[$u['id']])->fetchAll();
  foreach($rows as $b){
   echo '<tr><td>'.esc($b['name']).'</td><td data-jdate="'.esc($b['slot_date']).'">'.esc($b['slot_date']).'</td><td>'.esc(substr($b['start_time'],0,5)).'</td><td>'.number_format((int)$b['fee_irr']).'</td><td>'.esc($b['reference_code']).'</td><td>'.($b['status']==='confirmed'?'تأیید':'لغو').'</td><td>';
   if($b['status']==='confirmed'&&($b['slot_date'].' '.substr($b['start_time'],0,5))>date('Y-m-d H:i'))echo '<form method="post" action="'.esc(route('cancel')).'">'.csrfField().'<input type="hidden" name="booking_id" value="'.$b['id'].'"><button class="link-button" data-confirm="این نوبت لغو شود؟">لغو</button></form>';
   echo '</td></tr>';
  }
  echo '</table></div></div>';
