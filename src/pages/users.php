<?php
declare(strict_types=1);
  require_once dirname(__DIR__).'/repositories/directory.php';
  $admin=superadmin();$title='مدیریت کاربران';
  if($method==='POST'){
   rateLimit('users-admin',30,600);$id=(int)($_POST['id']??0);
   $target=directoryUser($id);
   if(!$target||$target['is_superadmin']||$id===(int)$admin['id'])abort(403,'تغییر این حساب مجاز نیست.');
   toggleDirectoryUser($id);audit('user.toggled',null,['user_id'=>$id]);flash('ok','وضعیت حساب تغییر کرد.');redirect(route('users'));
  }
  $offset=max(0,min(100000,(int)($_GET['offset']??0)));
require_once dirname(__DIR__).'/repositories/directory.php';
$users=userDirectory($offset);
require dirname(__DIR__).'/views/users.php';
