<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
$screen='';$title='نوبتینو';
try {
 $request=\Queue\Http\Request::fromGlobals();
 $method=$request->method;$page=$request->route;
 (new \Queue\Http\Middleware())->handle($request);
 ob_start();
 $routes=require dirname(__DIR__).'/src/core/routes.php';
 $module=(new \Queue\Http\Router($routes))->resolve($request);
 (new \Queue\Controller\ControllerFactory())->create($module)->render($request, $title);

 $screen=ob_get_clean();
 if(in_array($module,['manage-bookings','manage','account','dashboard','book','reset','reception','users','reports','admin'],true)
   && partialRoute()===$module){
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  $notice=$_SESSION['flash']??null;
  unset($_SESSION['flash']);
  echo json_encode(['html'=>$screen,'notice'=>$notice['message']??null,'notice_type'=>$notice['type']??null],
      JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
  exit;
 }
}catch(Throwable $e){
 if(ob_get_level()>0)ob_end_clean();
 $status=$e instanceof RuntimeException?(int)$e->getCode():500;if($status<400||$status>599)$status=500;
 http_response_code($status);error_log((string)$e);
 $screen='<div class="panel narrow"><h1>خطا '.$status.'</h1><p>'.esc($status===500?'خطای داخلی؛ با مدیر تماس بگیرید.':$e->getMessage()).'</p><a href="'.esc(route('home')).'">صفحه اصلی</a></div>';
 if(partialRoute()!==null){
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode(['error'=>$status===500?'خطای داخلی؛ با مدیر تماس بگیرید.':$e->getMessage()],
    JSON_UNESCAPED_UNICODE);
  exit;
 }
}
try{$logged=currentUser();}catch(Throwable $e){$logged=null;}
$notice=$_SESSION['flash']??null;unset($_SESSION['flash']);
require dirname(__DIR__).'/src/views/layout.php';
