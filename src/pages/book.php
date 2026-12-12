<?php
declare(strict_types=1);
  $orgId=(int)($_GET['org']??0);$o=findOrg($orgId);if(!(int)$o['is_active'])abort(404,'مجموعه غیرفعال است.');
  $date=(string)($_GET['date']??date('Y-m-d'));if(!validDate($date))$date=date('Y-m-d');
  $title=$o['name'];$slots=availableSlots($orgId,$date);
  echo '<div class="page-head"><h1>'.esc($o['name']).'</h1>'.($o['logo_path']?'<img class="logo" src="'.esc($o['logo_path']).'" alt="">':'').'</div><p>'.esc($o['description']).'</p>';
  echo '<div class="panel"><h2>انتخاب روز</h2><form method="get" class="inline-form"><input type="hidden" name="route" value="book"><input type="hidden" name="org" value="'.$orgId.'"><div class="calendar-field"><input type="hidden" class="iso-date" name="date" value="'.esc($date).'"><button type="button" class="date-trigger" data-calendar>انتخاب تاریخ شمسی</button></div><button class="btn">نمایش ساعت‌ها</button></form></div>';
  echo '<div class="panel"><h2>ساعت‌های قابل رزرو</h2><div class="slots">';
  foreach($slots as $s)echo '<form method="post" action="'.esc(route('reserve')).'">'.csrfField().'<input type="hidden" name="org" value="'.$orgId.'"><input type="hidden" name="date" value="'.esc($date).'"><input type="hidden" name="time" value="'.esc($s['start']).'">'.challengeField().'<button class="slot" '.($s['remaining']?'':'disabled').'><strong>'.esc($s['start']).'</strong><span>'.number_format($s['price_irr']).' ریال</span><small>باقیمانده: '.$s['remaining'].'</small></button></form>';
  echo '</div>'.(!$slots?'<div class="empty">برای این روز ساعتی تعریف نشده است.</div>':'').'</div>';
  if(!currentUser())echo '<p class="notice">برای ثبت نوبت <a href="'.esc(route('login')).'">وارد شوید</a> یا <a href="'.esc(route('register')).'">ثبت‌نام کنید</a>.</p>';
