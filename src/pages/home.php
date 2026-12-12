<?php
declare(strict_types=1);
  $title='مجموعه‌ها';
  echo '<div class="hero"><span>سامانه نوبت‌دهی آنلاین</span><h1>نوبت بعدی شما، فقط چند کلیک فاصله دارد</h1><p>مجموعه دلخواه را انتخاب کنید و ساعت مناسب را رزرو کنید.</p></div><div class="grid">';
  foreach(query('SELECT * FROM organizations WHERE is_active=1 ORDER BY name LIMIT 100')->fetchAll() as $o){
   echo '<a class="org-card" href="'.esc(route('book',['org'=>$o['id']])).'"><span class="org-icon">';
   echo $o['logo_path']?'<img src="'.esc($o['logo_path']).'" alt="">':'◈';
   echo '</span><strong>'.esc($o['name']).'</strong><small>'.esc($o['description']).'</small><b>مشاهده نوبت‌ها ←</b></a>';
  }
  echo '</div>';
