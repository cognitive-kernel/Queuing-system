<?php
declare(strict_types=1);
  superadmin();$title='مدیریت سایت';
  if($method==='POST'){
   rateLimit('admin',60,3600);$action=(string)($_POST['action']??'');
   if($action==='org'){
    $name=trim((string)($_POST['name']??''));$slug=strtolower(trim((string)($_POST['slug']??'')));$parent=(int)($_POST['parent']??0);
    if(mb_strlen($name)<2||mb_strlen($name)>150||!preg_match('/^[a-z0-9-]{3,110}$/D',$slug))abort(422,'نام یا شناسه نامعتبر');
    if($parent&&!query('SELECT 1 FROM organizations WHERE id=? AND parent_id IS NULL',[$parent])->fetchColumn())abort(422,'والد باید شرکت اصلی باشد.');
    query('INSERT INTO organizations(parent_id,name,slug) VALUES(?,?,?)',[$parent?:null,$name,$slug]);audit('org.created',(int)db()->lastInsertId());
   }elseif($action==='manager'){
    $name=trim((string)($_POST['username']??''));$first=trim((string)($_POST['first']??''));$last=trim((string)($_POST['last']??''));$pass=(string)($_POST['password']??'');$org=(int)($_POST['org']??0);
    if(!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/D',$name)||mb_strlen($first)<2||mb_strlen($last)<2||(strlen($pass)<12||strlen($pass)>72))abort(422,'اطلاعات مدیر نامعتبر');
    findOrg($org);
    db()->beginTransaction();
    try{
     query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',[$name,$first,$last,password_hash($pass,PASSWORD_DEFAULT)]);
     $id=(int)db()->lastInsertId();query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$id,$org]);audit('manager.created',$org);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
   }elseif($action==='toggle'){
    $org=(int)($_POST['org']??0);findOrg($org);query('UPDATE organizations SET is_active=1-is_active WHERE id=?',[$org]);audit('org.toggled',$org);
   }else abort(400,'عملیات نامعتبر');
   flash('ok','تغییرات ثبت شد.');redirect(route('admin'));
  }
  $orgs=query('SELECT o.*,p.name parent_name FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id ORDER BY o.parent_id,o.name')->fetchAll();
  echo '<h1>مدیریت کل سامانه</h1><div class="two-col"><div class="panel"><h2>ایجاد شرکت / زیرمجموعه</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="org"><label>نام<input name="name" required></label><label>شناسه لاتین یکتا<input name="slug" required pattern="[a-z0-9-]{3,110}"></label><label>شرکت مادر<select name="parent"><option value="0">شرکت مستقل</option>';
  foreach($orgs as $o)if(!$o['parent_id'])echo '<option value="'.$o['id'].'">'.esc($o['name']).'</option>';
  echo '</select></label><button class="btn">ایجاد مجموعه</button></form></div><div class="panel"><h2>ایجاد مدیر اختصاصی</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="manager"><label>مجموعه<select name="org">';
  foreach($orgs as $o)echo '<option value="'.$o['id'].'">'.esc($o['name']).'</option>';
  echo '</select></label><label>نام کاربری<input name="username" required pattern="[a-zA-Z0-9_.-]{4,80}"></label><div class="form-grid"><label>نام<input name="first" required></label><label>نام خانوادگی<input name="last" required></label></div><label>رمز اولیه<input type="password" name="password" minlength="12" required></label><button class="btn">ایجاد مدیر</button></form></div></div>';
  echo '<div class="panel"><h2>فهرست شرکت‌ها و واحدها</h2><div class="table-wrap"><table><tr><th>عنوان</th><th>والد</th><th>وضعیت</th><th>مدیریت</th></tr>';
  foreach($orgs as $o)echo '<tr><td>'.esc($o['name']).'</td><td>'.esc($o['parent_name']??'اصلی').'</td><td>'.($o['is_active']?'فعال':'غیرفعال').'</td><td><a href="'.esc(route('manage',['org'=>$o['id']])).'">تنظیمات</a> <form method="post" class="inline">'.csrfField().'<input type="hidden" name="action" value="toggle"><input type="hidden" name="org" value="'.$o['id'].'"><button class="link-button">تغییر وضعیت</button></form></td></tr>';
  echo '</table></div></div>';
