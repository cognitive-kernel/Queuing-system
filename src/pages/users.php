<?php
declare(strict_types=1);
  $admin=superadmin();$title='مدیریت کاربران';
  if($method==='POST'){
   rateLimit('users-admin',30,600);$id=(int)($_POST['id']??0);
   $target=query('SELECT id,is_superadmin,is_active FROM users WHERE id=?',[$id])->fetch();
   if(!$target||$target['is_superadmin']||$id===(int)$admin['id'])abort(403,'تغییر این حساب مجاز نیست.');
   query('UPDATE users SET is_active=1-is_active WHERE id=? AND is_superadmin=0',[$id]);audit('user.toggled',null,['user_id'=>$id]);flash('ok','وضعیت حساب تغییر کرد.');redirect(route('users'));
  }
  $offset=max(0,min(100000,(int)($_GET['offset']??0)));
  echo '<div class="panel"><h1>مدیریت کاربران</h1><div class="table-wrap"><table><tr><th>نام کاربری</th><th>نام</th><th>موبایل</th><th>وضعیت</th><th>عملیات</th></tr>';
  foreach(query('SELECT id,username,first_name,last_name,phone,is_active,is_superadmin FROM users ORDER BY id DESC LIMIT 50 OFFSET '.$offset)->fetchAll() as $v){
   echo '<tr><td>'.esc($v['username']).'</td><td>'.esc($v['first_name'].' '.$v['last_name']).'</td><td>'.esc($v['phone']).'</td><td>'.($v['is_active']?'فعال':'مسدود').'</td><td>';
   if(!$v['is_superadmin'])echo '<form method="post">'.csrfField().'<input type="hidden" name="id" value="'.$v['id'].'"><button class="link-button" data-confirm="وضعیت حساب تغییر کند؟">تغییر وضعیت</button></form>';
   echo '</td></tr>';
  }
  echo '</table></div><a href="'.esc(route('users',['offset'=>max(0,$offset-50)])).'">قبلی</a> | <a href="'.esc(route('users',['offset'=>$offset+50])).'">بعدی</a></div>';
