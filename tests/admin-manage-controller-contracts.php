<?php
declare(strict_types=1);

// M01 direct superadmin/tenant-management contracts: guard order without live database.
require dirname(__DIR__).'/src/autoload.php';
require __DIR__.'/support-account-pdo.php';

$GLOBALS['m01_events']=[];
$GLOBALS['m01_superadmin']=false;
$GLOBALS['m01_manage']=false;
$GLOBALS['m01_csrf']=false;
function guardM01(bool $ok,string $reason): void {
 if(!$ok)throw new RuntimeException('M01 direct controllers: '.$reason);
}
function superadmin(?\Queue\Infrastructure\Database $database=null): array {
 $GLOBALS['m01_events'][]='superadmin';
 if(!$GLOBALS['m01_superadmin'])abort(403,'Admin denied');
 return ['id'=>11];
}
function requireManage(int $org,?\Queue\Infrastructure\Database $database=null): array {
 $GLOBALS['m01_events'][]='manage:'.$org;
 $GLOBALS['m01_database_refs'][]=$database;
 if(!$GLOBALS['m01_manage'] || $org<=0)abort(403,'Manage denied');
 return ['id'=>12,'organization_id'=>$org];
}
function findOrg(int $org,?\Queue\Infrastructure\Database $database=null): array {
 $GLOBALS['m01_events'][]='find-org:'.$org;
 $GLOBALS['m01_database_refs'][]=$database;
 if($org<=0)abort(404,'Unknown tenant');
 return ['id'=>$org,'name'=>'مجموعه آزمایشی'];
}
function abort(int $status,string $message): never {
 throw new RuntimeException('abort:'.$message,$status);
}
function checkCsrf(): void {
 $GLOBALS['m01_events'][]='csrf';
 if(!$GLOBALS['m01_csrf'])abort(403,'Missing CSRF');
}
function rateLimit(string $key,int $max,int $seconds,string $identity=''): void {
 $GLOBALS['m01_events'][]='rate:'.$key;
}
function dispatchM01(string $module,string $method,array $get=[],array $post=[]): array {
 $GLOBALS['m01_events']=[];
 $GLOBALS['m01_database_refs']=[];
 AccountTestPdo::$instances=0;
 $_GET=$get;$_POST=$post;$_FILES=[];
 $title='initial';$error=null;
 ob_start();
 try{
  (new \Queue\Controller\ControllerFactory())->create($module)
   ->render(new \Queue\Http\Request($method,$module),$title);
 }catch(RuntimeException $e){$error=$e;}
 finally{$html=ob_get_clean();}
 return [$error,$title,$GLOBALS['m01_events'],$html];
}
[$err,$title,$calls,$html]=dispatchM01('admin','GET');
guardM01($err?->getCode()===403 && $title==='initial' && $calls===['superadmin'] && $html==='' && AccountTestPdo::$instances===1,
 'Unauthorized superadmin GET must reuse one PDO for the session authorization lookup');
[$err,,$calls]=dispatchM01('admin','POST',[],['action'=>'subscription_refund','payment_id'=>4]);
guardM01($err?->getCode()===403 && $calls===['superadmin'] && AccountTestPdo::$instances===1,
 'Unauthorized refund POST must stop before CSRF and financial mutation while reusing the authorization PDO');
$GLOBALS['m01_superadmin']=true;
[$err,,$calls]=dispatchM01('admin','GET',['receipt'=>'invalid']);
guardM01($err?->getCode()===404 && $calls===['superadmin'] && AccountTestPdo::$instances===1,
 'Malformed receipt ID rejected before retrieving financial statement without creating a second PDO');
[$err,,$calls]=dispatchM01('admin','GET',['refund_receipt'=>'invalid']);
guardM01($err?->getCode()===404 && $calls===['superadmin'] && AccountTestPdo::$instances===1,
 'Malformed refund receipt ID rejected before reading financial statement without creating a second PDO');
[$err,,$calls]=dispatchM01('admin','POST',[],['action'=>'toggle','org'=>7]);
guardM01($err?->getCode()===403 && $calls===['superadmin','csrf'],
 'Superadmin mutation requires CSRF before toggle');
$GLOBALS['m01_csrf']=true;
[$err,,$calls]=dispatchM01('admin','POST',[],['action'=>'not_in_allowlist']);
guardM01($err?->getCode()===400 && $calls===['superadmin','csrf','rate:admin'] && AccountTestPdo::$instances===1,
 'Unknown admin mutation rejected after role/CSRF/throttle without creating a second PDO');

[$err,,$calls]=dispatchM01('admin','POST',[],['action'=>'org','name'=>'x','slug'=>'x']);
guardM01($err?->getCode()===422 && $calls===['superadmin','csrf','rate:admin'] && AccountTestPdo::$instances===1,
 'Invalid organization input rejected without creating a second PDO');
[$err,,$calls]=dispatchM01('admin','POST',[],['action'=>'manager','username'=>'x','first'=>'A','last'=>'B','password'=>'short','org'=>7]);
guardM01($err?->getCode()===422 && $calls===['superadmin','csrf','rate:admin'] && AccountTestPdo::$instances===1,
 'Invalid manager input rejected without creating a second PDO');
[$err,,$calls]=dispatchM01('admin','POST',[],['action'=>'subscription_retry','payment_id'=>'invalid']);
guardM01($err?->getCode()===422 && $calls===['superadmin','csrf','rate:admin'] && AccountTestPdo::$instances===1,
 'Invalid payment retry ID rejected without creating a second PDO');
[$err,,$calls]=dispatchM01('admin','POST',[],['action'=>'validity','org'=>'invalid']);
guardM01($err?->getCode()===422 && $calls===['superadmin','csrf','rate:admin'] && AccountTestPdo::$instances===1,
 'Invalid organization validity ID rejected without creating a second PDO');
[$err,,$calls]=dispatchM01('admin','POST',[],['action'=>'toggle','org'=>'invalid']);
guardM01($err?->getCode()===422 && $calls===['superadmin','csrf','rate:admin'] && AccountTestPdo::$instances===1,
 'Invalid organization toggle ID rejected without creating a second PDO');

[$err,,$calls]=dispatchM01('manage','POST',['org'=>7],['action'=>'display_create']);
guardM01($err?->getCode()===403 && $calls===['manage:7'] && AccountTestPdo::$instances===1 && count($GLOBALS['m01_database_refs'])===1,
 'Unauthorized tenant rejected before profile or display mutation');
$GLOBALS['m01_manage']=true;
$GLOBALS['m01_csrf']=false;
[$err,$title,$calls]=dispatchM01('manage','POST',['org'=>7],['action'=>'display_create']);
guardM01($err?->getCode()===403 && $title==='مجموعه آزمایشی'
 && $calls===['manage:7','find-org:7','rate:manage','csrf'] && AccountTestPdo::$instances===1
 && count($GLOBALS['m01_database_refs'])===2 && $GLOBALS['m01_database_refs'][0]===$GLOBALS['m01_database_refs'][1],
 'Authorized tenant still requires CSRF before displaying token');
[$err,,$calls]=dispatchM01('manage','POST',['org'=>7],['action'=>'specialty_create']);
guardM01($err?->getCode()===403 && $calls===['manage:7','find-org:7','rate:manage','csrf'],
 'Specialty mutation requires scoped role and CSRF');
$GLOBALS['m01_manage']=false;
[$err,,$calls]=dispatchM01('manage','GET',['org'=>8]);
guardM01($err?->getCode()===403 && $calls===['manage:8'] && AccountTestPdo::$instances===1 && count($GLOBALS['m01_database_refs'])===1,
 'Cross-tenant view blocked before any database access');

echo "M01 direct admin and manage controller authorization, financial route and CSRF contracts passed\n";
