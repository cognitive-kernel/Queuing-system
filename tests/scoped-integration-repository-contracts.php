<?php
declare(strict_types=1);
// No database/PSP/SMS network: exercise the exact owned PSR-4 query implementations.
require dirname(__DIR__).'/src/autoload.php';
function ensureScoped(bool $ok,string $why): void {if(!$ok)throw new RuntimeException('Scoped M01/M03/M08/M14: '.$why);}
$GLOBALS['allow_manage']=true;
$GLOBALS['scope_calls']=[];
function requireManage(int $org): array {
 $GLOBALS['scope_calls'][]=['manager',$org];
 if(!$GLOBALS['allow_manage'])throw new RuntimeException('forbidden',403);
 return ['id'=>1];
}
function findOrg(int $org): array {return ['id'=>$org];}
function reportScope(int $org): array {
 $GLOBALS['scope_calls'][]=['scope',$org];
 if($org<1)throw new RuntimeException('invalid report scope',403);
 return [' AND s.organization_id=?',[$org]];
}
function weekday(string $date): int {return 3;}
function config(string $name,string $default=''): string {return $name==='PAYMENT_ENABLED'?'0':$default;}
function abort(int $status,string $message): never {throw new RuntimeException($message,$status);}
final class ScopedTestStatement extends PDOStatement {
 public function __construct(private ScopedTestPDO $pdo,private string $sql){}
 public function execute(?array $params=null): bool {
  $this->pdo->calls[]=['sql'=>$this->sql,'params'=>$params??[]];
  return true;
 }
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {
  return array_shift($this->pdo->fetchRows)??false;
 }
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array {
  return array_shift($this->pdo->allRows)??[];
 }
 public function fetchColumn(int $column=0):mixed{return 1;}
}
final class ScopedTestPDO extends PDO {
 public array $calls=[];
 public array $fetchRows=[];
 public array $allRows=[];
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):PDOStatement|false {return new ScopedTestStatement($this,$sql);}
}
$pdo=new ScopedTestPDO();
$db=new \Queue\Infrastructure\Database($pdo);
$breaks=new \Queue\Repository\OrganizationBreaksRepository($db);
$pdo->allRows=[[['start_time'=>'12:00','end_time'=>'12:30']]];
ensureScoped(count($breaks->effective(12,'2026-12-16'))===1,'parent/child breaks returned');
$last=end($pdo->calls);
ensureScoped($last['params']===[12,'2026-12-16',3]&&str_contains($last['sql'],'o.parent_id'),'effective breaks inherit parent and use bound date');
$GLOBALS['allow_manage']=false;$pdo->calls=[];
try{$breaks->managed(12);throw new RuntimeException('auth bypass');}catch(RuntimeException $e){ensureScoped($e->getCode()===403,'manager authorization');}
ensureScoped(count($pdo->calls)===0,'unauthorized manager reads no SQL');
try{$breaks->conflicts(12);throw new RuntimeException('auth bypass');}catch(RuntimeException $e){ensureScoped($e->getCode()===403,'conflict role guard');}
$GLOBALS['allow_manage']=true;
$pdo->allRows=[[],[]];$breaks->managed(12);$breaks->conflicts(12);
$one=$pdo->calls[0];$two=$pdo->calls[1];
ensureScoped($one['params'][0]===12&&str_contains($one['sql'],'target.parent_id'),'manager scoped inherited breaks');
ensureScoped($two['params'][0]===12&&$two['params'][1]===12&&str_contains($two['sql'],'LIMIT 100'),'conflicts scoped and bounded');
$sms=new \Queue\Repository\SmsReportsRepository($db);
$pdo->calls=[];$GLOBALS['scope_calls']=[];
$pdo->fetchRows=[['total'=>2,'failed'=>1]];
$pdo->allRows=[[['name'=>'Clinic','total'=>2]]];
$report=$sms->forPeriod(12,'2026-12-01','2026-12-15');
ensureScoped((int)$report['summary']['total']===2&&count($report['groups'])===1,'SMS aggregate and group results');
ensureScoped($GLOBALS['scope_calls']===[['manager',12]]&&count($pdo->calls)===2,'one authorization scope and two statements');
foreach($pdo->calls as $stmt)
 ensureScoped($stmt['params']===['2026-12-01','2026-12-15',12,12]&&str_contains($stmt['sql'],'(s.organization_id=? OR o.parent_id=?)'),'tenant/date scope bound to each aggregation');
$pdo->calls=[];
try{$sms->forPeriod(12,'2026-12-15','2026-12-01');throw new RuntimeException('date bypass');}
catch(RuntimeException $e){ensureScoped($e->getCode()===422,'invalid date period');}
ensureScoped(count($pdo->calls)===0,'invalid period before query');
$integration=new \Queue\Repository\IntegrationPolicyRepository($db);
$GLOBALS['allow_manage']=false;$pdo->calls=[];
try{$integration->context(12);throw new RuntimeException('auth bypass');}catch(RuntimeException $e){ensureScoped($e->getCode()===403,'integration context role check');}
ensureScoped(count($pdo->calls)===0,'integration context avoids unauthorized SQL');
$GLOBALS['allow_manage']=true;$pdo->fetchRows=[['parent_id'=>null,'sms_child_policy'=>'mixed','payment_child_policy'=>'mixed']];
ensureScoped($integration->context(12)['parent_id']===null,'integration context returned');
$pdo->calls=[];
try{$integration->effective(12,'sms_provider;DROP TABLE users');throw new RuntimeException('column interpolation');}
catch(InvalidArgumentException $e){ensureScoped(true,'invalid provider kind blocked');}
ensureScoped(count($pdo->calls)===0,'invalid provider kind before SQL');
$pdo->fetchRows=[['parent_id'=>8,'provider'=>'inherit','policy'=>'central'],false];
$effective=$integration->effective(12,'sms');
ensureScoped($effective===['provider'=>'disabled','owner'=>8],'missing inherited credentials remain disabled');
$lookups=array_slice($pdo->calls,-2);
ensureScoped($lookups[0]['params']===[12]&&$lookups[1]['params']===[8]&&str_contains($lookups[1]['sql'],'sms_secret'),'central owner resolves tenant credential without exposing value');
$rows=[['id'=>5,'status'=>'confirmed','fee_irr'=>100,'slot_date'=>'2026-12-31','start_time'=>'10:00']];
\Queue\Service\(new \Queue\Service\CustomerTopUpPresentationService($db))->attach($rows);
ensureScoped(!isset($rows[0]['topup_due']),'disabled payments avoid balance queries and mutations');
echo "M01/M03/M08/M14 scoped repositories, tenant/role, dates and top-up-disabled tests passed\n";
