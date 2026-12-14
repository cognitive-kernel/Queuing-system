<?php
 echo '<div id="reports-workspace" data-partial-root data-org="'.esc($org).'"><h1>گزارش عملکرد نوبت‌ها</h1><div class="panel" data-ajax-region="report-filter"><form method="get" class="inline-form"><input type="hidden" name="route" value="reports"><input type="hidden" name="org" value="'.$org.'">';
 foreach(['from'=>'از تاریخ','to'=>'تا تاریخ'] as $key=>$label){$v=$key==='from'?$from:$to;echo '<div><label>'.$label.'</label><div class="calendar-field"><input type="hidden" class="iso-date" name="'.$key.'" value="'.esc($v).'"><button type="button" class="date-trigger" data-calendar data-allow-past>انتخاب تاریخ</button></div></div>';}
 echo '<button class="btn" data-focus-key="report-submit">نمایش گزارش</button><a class="btn secondary" href="'.esc(route('reports',['org'=>$org,'from'=>$from,'to'=>$to,'format'=>'csv'])).'">خروجی CSV برای اکسل</a></form></div><section data-ajax-region="report-results"><div class="grid">';
 foreach(['total'=>'کل رزروها','confirmed'=>'تأییدشده','cancelled'=>'لغوشده','customers'=>'مشتریان یکتا','nominal'=>'مبلغ اسمی رزرو (ریال)'] as $key=>$label)echo '<div class="panel"><small>'.esc($label).'</small><h2>'.number_format((int)$r['summary'][$key]).'</h2></div>';
 echo '</div><div class="panel"><h2>تفکیک مجموعه</h2><div class="table-wrap"><table><tr><th>مجموعه</th><th>کل</th><th>تأیید</th><th>مبلغ اسمی ریال</th></tr>';
 foreach($r['groups'] as $g)echo '<tr><td>'.esc($g['name']).'</td><td>'.esc($g['total']).'</td><td>'.esc($g['confirmed']).'</td><td>'.number_format((int)$g['nominal']).'</td></tr>';
 echo '</table></div></div><div class="panel"><h2>روند روزانه</h2><div class="table-wrap"><table><tr><th>تاریخ</th><th>کل رزرو</th><th>تأییدشده</th></tr>';
 foreach($r['daily'] as $d)echo '<tr><td data-jdate="'.esc($d['slot_date']).'">'.esc($d['slot_date']).'</td><td>'.esc($d['total']).'</td><td>'.esc($d['confirmed']).'</td></tr>';
 echo '</table></div></div><p>مبلغ اسمی، نشان‌دهنده پرداخت یا درآمد وصول‌شده نیست.</p>';

 require __DIR__.'/partials/sms-report.php';

 require __DIR__.'/partials/payment-report.php';
 require __DIR__.'/partials/manual-receipt-report.php';

 require __DIR__.'/partials/payment-history.php';

 echo '</section></div>';
