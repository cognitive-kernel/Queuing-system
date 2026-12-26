<?php
declare(strict_types=1);

// M09 isolated reception route tests. Real roles, finance and SQL are separately integration-tested.
require dirname(__DIR__).'/src/autoload.php';
$GLOBALS['reception_events']=[];
$GLOBALS['reception_authorized']=true;
$GLOBALS['reception_finance']=false;
function checkReception(bool $ok,string $message): void {
 if(!$ok)throw new RuntimeException('Direct reception: '.$message);
}
function requireReception(int $org): array {
 $GLOBALS['reception_events'][]='role:'.$org;
 if(!$GLOBALS['reception_authorized'] || $org<=0) abort(403,'Forbidden organization');
 return ['id'=>17,'organization_id'=>$org];
}
function canOperateFinance(int $org): bool {
 $GLOBALS['reception_events'][]='finance-check:'.$org;
 return (bool)$GLOBALS['reception_finance'];
}
function requireFinance(int $org): void {
 $GLOBALS['reception_events'][]='require-finance:'.$org;
 if(!$GLOBALS['reception_finance']) abort(403,'No financial permission');
}
function rateLimit(string $key,int $limit,int $window,string $identity=''): void {
 $GLOBALS['reception_events'][]='limit:'.$key;
}
function checkCsrf(): void { $GLOBALS['reception_events'][]='csrf'; }
function abort(int $status,string $message): never {
 throw new RuntimeException('abort:'.$message,$status);
}
function redirect(string $url): never { throw new RuntimeException('redirect:'.$url,302); }
function route(string $name,array $params=[]): string {return '/?route='.$name;}
function validDate(string $date): bool {
 return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date);
}
function db(): never {throw new RuntimeException('Unauthorized DB access before validation');}
function dispatchReception(string $method='GET',array $get=[],array $post=[]): array {
 $GLOBALS['reception_events']=[];
 $_GET=$get; $_POST=$post; $title='شروع'; $error=null;
 ob_start();
 try {
  (new \Queue\Controller\ControllerFactory())
   ->create('reception')->render(new \Queue\Http\Request($method,'reception'),$title);
 }catch(RuntimeException $exception){$error=$exception;}
 finally {$html=ob_get_clean();}
 return [$error,$title,$GLOBALS['reception_events'],$html];
}

[$error,$title,$calls]=dispatchReception('GET',['org'=>7,'reception_date'=>'invalid']);
checkReception($error?->getCode()===422&&$title==='پذیرش و دریافت'&&
 $calls===['role:7','finance-check:7'],
 'Invalid reception date must stop before any query, after tenant authorization');
[$error,,$calls]=dispatchReception('POST',[],['org'=>7,'action'=>'unknown_action']);
checkReception($error?->getCode()===403&&
 $calls===['role:7','finance-check:7','limit:reception-operations','csrf'],
 'Unknown mutation must check role, rate and CSRF before denial');
[$error,,$calls]=dispatchReception('POST',[],['org'=>7,'action'=>'reception_unsupported']);
checkReception($error?->getCode()===422&&
 !in_array('require-finance:7',$calls,true),
 'Unknown queue mutation must be denied before finance and service');
[$error,,$calls]=dispatchReception('POST',[],['org'=>7,'action'=>'reception_call','id'=>'invalid']);
checkReception($error?->getCode()===422&&
 in_array('csrf',$calls,true),
 'Invalid booking reference must be rejected before DB access');
[$error,,$calls]=dispatchReception('POST',[],['org'=>7,'action'=>'reception_receipt','id'=>1]);
checkReception($error?->getCode()===403&&
 in_array('require-finance:7',$calls,true),
 'Receipt mutations require explicit finance role');
$GLOBALS['reception_finance']=true;
[$error,,$calls]=dispatchReception('POST',[],['org'=>7,'action'=>'reception_receipt','id'=>'invalid']);
checkReception($error?->getCode()===422&&
 in_array('require-finance:7',$calls,true),
 'Finance privileges do not bypass booking-ID checks');
$GLOBALS['reception_authorized']=false;
[$error,,$calls]=dispatchReception('POST',[],['org'=>8,'action'=>'reception_call','id'=>1]);
checkReception($error?->getCode()===403&&$calls===['role:8'],
 'Unauthorized tenant must be rejected before all financial and queue side effects');
$controllerSource=file_get_contents(dirname(__DIR__).'/src/Application/Controller/ReceptionController.php');
checkReception(str_contains($controllerSource,"\$action==='reception_payment_reconcile_closed_unpaid'")
 && str_contains($controllerSource,'requireFinance($org);')
 && str_contains($controllerSource,'validDate($receptionDate)')
 && str_contains($controllerSource,'PaymentReconciliationService')
 && str_contains($controllerSource,'$paymentReconciliationQueue=$canFinance'),
 'payment reconciliation must be a finance-only reception operation with a scoped queue');
echo "Direct reception controller authorization, CSRF, finance and date checks passed\n";
