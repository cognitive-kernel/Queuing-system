<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
$screen='';$title='نوبتینو';
try {
 $request=\Queue\Http\Request::fromGlobals();
 $method=$request->method;$page=$request->route;
 if($method==='POST')checkCsrf();
 ob_start();
 $routes=require dirname(__DIR__).'/src/routes.php';
 $module=$routes[$page]??null;
 if(!$module)abort(404,'صفحه پیدا نشد.');
 $sessionUser=currentUser();
 if($sessionUser && (int)$sessionUser['must_change_password'] && !in_array($page,['account','logout'],true))redirect(route('account'));
 require dirname(__DIR__).'/src/pages/'.$module.'.php';

 $screen=ob_get_clean();
}catch(Throwable $e){
 if(ob_get_level()>0)ob_end_clean();
 $status=$e instanceof RuntimeException?(int)$e->getCode():500;if($status<400||$status>599)$status=500;
 http_response_code($status);error_log((string)$e);
 $screen='<div class="panel narrow"><h1>خطا '.$status.'</h1><p>'.esc($status===500?'خطای داخلی؛ با مدیر تماس بگیرید.':$e->getMessage()).'</p><a href="'.esc(route('home')).'">صفحه اصلی</a></div>';
}
try{$logged=currentUser();}catch(Throwable $e){$logged=null;}
$notice=$_SESSION['flash']??null;unset($_SESSION['flash']);
require dirname(__DIR__).'/src/views/layout.php';
