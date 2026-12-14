<?php
declare(strict_types=1);
  echo '<div id="admin-workspace" data-partial-root><h1>مدیریت کل سامانه</h1><div data-ajax-region="admin-onboarding" tabindex="-1"><div class="two-col"><div class="panel"><h2>ایجاد شرکت / زیرمجموعه</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="org"><label>نام<input name="name" required></label><label>شناسه لاتین یکتا<input name="slug" required pattern="[a-z0-9-]{3,110}"></label><label>شرکت مادر<select name="parent"><option value="0">شرکت مستقل</option>';
  foreach($orgs as $o)if(!$o['parent_id'])echo '<option value="'.$o['id'].'">'.esc($o['name']).'</option>';
  echo '</select></label><button class="btn">ایجاد مجموعه</button></form></div><div class="panel"><h2>ایجاد مدیر اختصاصی</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="manager"><label>مجموعه<select name="org">';
  foreach($orgs as $o)echo '<option value="'.$o['id'].'">'.esc($o['name']).'</option>';
  echo '</select></label><label>نام کاربری<input name="username" required pattern="[a-zA-Z0-9_.-]{4,80}"></label><div class="form-grid"><label>نام<input name="first" required></label><label>نام خانوادگی<input name="last" required></label></div><label>رمز اولیه<input type="password" name="password" minlength="12" required></label><button class="btn">ایجاد مدیر</button></form></div></div></div>';
  echo '<div data-ajax-region="admin-org-list" tabindex="-1"><div class="panel"><h2>فهرست شرکت‌ها و واحدها</h2><div class="table-wrap"><table><tr><th>عنوان</th><th>والد</th><th>وضعیت</th><th>مدیریت</th></tr>';
  foreach($orgs as $o)echo '<tr><td>'.esc($o['name']).'</td><td>'.esc($o['parent_name']??'اصلی').'</td><td>'.($o['is_active']?'فعال':'غیرفعال').'</td><td><a href="'.esc(route('manage',['org'=>$o['id']])).'">تنظیمات</a> <form method="post" class="inline">'.csrfField().'<input type="hidden" name="action" value="toggle"><input type="hidden" name="org" value="'.$o['id'].'"><button class="link-button">تغییر وضعیت</button></form></td></tr>';
  echo '</table></div></div></div>';

 echo '<div data-ajax-region="admin-validity" tabindex="-1">';
 require __DIR__.'/partials/organization-validity.php';
 echo '</div>';

 echo '<div data-ajax-region="admin-subscription-plans" tabindex="-1">';
 require __DIR__.'/partials/subscription-plans.php';
 echo '</div>';

require __DIR__.'/partials/subscription-revenue.php';

 echo '</div>';
