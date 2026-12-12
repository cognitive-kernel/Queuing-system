<?php
declare(strict_types=1);
function reportScope(int $org): array {
 if($org===0){superadmin();return ['',[]];}
 requireManage($org);findOrg($org);
 return [' AND s.organization_id=?',[$org]];
}
function reportData(int $org,string $from,string $to): array {
 [$scope,$args]=reportScope($org);
 if(!validDate($from)||!validDate($to)||$from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>366)abort(422,'بازه تاریخ نامعتبر است؛ حداکثر ۳۶۶ روز.');
 $where=' WHERE s.slot_date BETWEEN ? AND ?'.$scope;
 $params=array_merge([$from,$to],$args);
 $join=' FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id';
 $summary=query("SELECT COUNT(*) total, COALESCE(SUM(b.status='confirmed'),0) confirmed, COALESCE(SUM(b.status='cancelled'),0) cancelled, COUNT(DISTINCT b.customer_id) customers, COALESCE(SUM(CASE WHEN b.status='confirmed' THEN b.fee_irr ELSE 0 END),0) nominal".$join.$where,$params)->fetch();
 $groups=query("SELECT o.name,COUNT(*) total,COALESCE(SUM(b.status='confirmed'),0) confirmed,COALESCE(SUM(CASE WHEN b.status='confirmed' THEN b.fee_irr ELSE 0 END),0) nominal".$join.$where.' GROUP BY o.id,o.name ORDER BY total DESC',$params)->fetchAll();
 $daily=query("SELECT s.slot_date,COUNT(*) total,COALESCE(SUM(b.status='confirmed'),0) confirmed".$join.$where.' GROUP BY s.slot_date ORDER BY s.slot_date',$params)->fetchAll();
 return compact('summary','groups','daily','where','params','join');
}
function csvSafe(string $value): string {
 return preg_match('/^[\s\x00-\x1f]*[=+\-@]/u',$value)?"'".$value:$value;
}
function reportPage(int $org): void {
 $from=(string)($_GET['from']??date('Y-m-d',strtotime('-30 days')));
 $to=(string)($_GET['to']??date('Y-m-d',strtotime('+30 days')));
 $r=reportData($org,$from,$to);
 if(($_GET['format']??'')==='csv'){
  rateLimit('report-export',20,600);
  header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="appointments.csv"');header('Cache-Control: no-store');
  $out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
  fputcsv($out,['مجموعه','تاریخ میلادی','ساعت','نام','نام خانوادگی','موبایل','کد رهگیری','وضعیت','مبلغ اسمی ریال'],',','"','');
  $st=query('SELECT o.name,s.slot_date,s.start_time,u.first_name,u.last_name,u.phone,b.reference_code,b.status,b.fee_irr'.$r['join'].' JOIN users u ON u.id=b.customer_id'.$r['where'].' ORDER BY s.slot_date,s.start_time,b.id',$r['params']);
  while($row=$st->fetch())fputcsv($out,array_map(fn($v)=>csvSafe((string)$v),array_values($row)),',','"','');
  fclose($out);exit;
 }
 echo '<h1>گزارش عملکرد نوبت‌ها</h1><div class="panel"><form method="get" class="inline-form"><input type="hidden" name="route" value="reports"><input type="hidden" name="org" value="'.$org.'">';
 foreach(['from'=>'از تاریخ','to'=>'تا تاریخ'] as $key=>$label){$v=$key==='from'?$from:$to;echo '<div><label>'.$label.'</label><div class="calendar-field"><input type="hidden" class="iso-date" name="'.$key.'" value="'.esc($v).'"><button type="button" class="date-trigger" data-calendar data-allow-past>انتخاب تاریخ</button></div></div>';}
 echo '<button class="btn">نمایش گزارش</button><a class="btn secondary" href="'.esc(route('reports',['org'=>$org,'from'=>$from,'to'=>$to,'format'=>'csv'])).'">خروجی CSV برای اکسل</a></form></div><div class="grid">';
 foreach(['total'=>'کل رزروها','confirmed'=>'تأییدشده','cancelled'=>'لغوشده','customers'=>'مشتریان یکتا','nominal'=>'مبلغ اسمی رزرو (ریال)'] as $key=>$label)echo '<div class="panel"><small>'.esc($label).'</small><h2>'.number_format((int)$r['summary'][$key]).'</h2></div>';
 echo '</div><div class="panel"><h2>تفکیک مجموعه</h2><div class="table-wrap"><table><tr><th>مجموعه</th><th>کل</th><th>تأیید</th><th>مبلغ اسمی ریال</th></tr>';
 foreach($r['groups'] as $g)echo '<tr><td>'.esc($g['name']).'</td><td>'.esc($g['total']).'</td><td>'.esc($g['confirmed']).'</td><td>'.number_format((int)$g['nominal']).'</td></tr>';
 echo '</table></div></div><div class="panel"><h2>روند روزانه</h2><div class="table-wrap"><table><tr><th>تاریخ</th><th>کل رزرو</th><th>تأییدشده</th></tr>';
 foreach($r['daily'] as $d)echo '<tr><td data-jdate="'.esc($d['slot_date']).'">'.esc($d['slot_date']).'</td><td>'.esc($d['total']).'</td><td>'.esc($d['confirmed']).'</td></tr>';
 echo '</table></div></div><p>مبلغ اسمی، نشان‌دهنده پرداخت یا درآمد وصول‌شده نیست.</p>';
}
