<?php
declare(strict_types=1);
// Isolated regression for 4 owned PSR-4 repositories (no MySQL or PSP).
require dirname(__DIR__).'/src/autoload.php';
function mustOwned(bool $ok,string $why): void{if(!$ok)throw new RuntimeException('Owned repositories: '.$why);}
$GLOBALS['allow_manage']=true;$GLOBALS['allow_admin']=true;
$GLOBALS['scopes']=[];
function superadmin(): array{if(!$GLOBALS['allow_admin'])throw new RuntimeException('admin only',403);return ['id'=>1];}
function requireManage(int $org): array{if(!$GLOBALS['allow_manage'])throw new RuntimeException('manager only',403);return ['id'=>1];}
function findOrg(int $org): array{return ['id'=>$org];}
function reportScope(int $org): array{$GLOBALS['scopes'][]=$org;return [' AND s.organization_id=?',[$org]];}
function abort(int $status,string $msg):never{throw new RuntimeException($msg,$status);}
final class OwnedStatement extends PDOStatement{
 public function __construct(private OwnedPDO $pdo,private string $sql){}
 public function execute(?array $params=null):bool {$this->pdo->calls[]=['sql'=>$this->sql,'params'=>$params??[]];return true;}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return array_shift($this->pdo->results)??[];}
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return array_shift($this->pdo->singleRows)??false;}
}
final class OwnedPDO extends PDO {
 public array $calls=[];
 public array $results=[], $singleRows=[];
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):PDOStatement|false{return new OwnedStatement($this,$sql);}
}
$pdo=new OwnedPDO();
$db=new \Queue\Infrastructure\Database($pdo);
$org=new \Queue\Repository\OrganizationDirectoryRepository($db);
$GLOBALS['allow_admin']=false;$pdo->calls=[];
try{$org->adminOrganizations();throw new RuntimeException('admin bypass');}catch(RuntimeException $e){mustOwned($e->getCode()===403,'superadmin guard');}
mustOwned(count($pdo->calls)===0,'no unauthorized administration SQL');
$GLOBALS['allow_admin']=true;
$org->adminOrganizations();
mustOwned(str_contains(end($pdo->calls)['sql'],'LEFT JOIN organizations'),'admin directory includes parent');
$GLOBALS['allow_manage']=false;$pdo->calls=[];
try{$org->updateIdentity(9,'X','Y');throw new RuntimeException('manager bypass');}catch(RuntimeException $e){mustOwned($e->getCode()===403,'tenant edit authorization');}
mustOwned(count($pdo->calls)===0,'no unauthorized tenant mutation');
$GLOBALS['allow_manage']=true;
$org->updateIdentity(9,'Name','Info');
mustOwned(end($pdo->calls)['params']===['Name','Info',9],'update bind values');
$org->weeklyRules(9);$org->dateOverrides(9);$org->recentBookings(9);
mustOwned(end($pdo->calls)['params']===[9],'bounded recent bookings');
$payment=new \Queue\Repository\PaymentReportsRepository($db);
$pdo->calls=[];$pdo->results=[[['id'=>9,'paid_count'=>1]]];
mustOwned(count($payment->summary(9,'2026-12-01','2026-12-16'))===1,'finance summary');
mustOwned(end($pdo->calls)['params']===['2026-12-01','2026-12-16',9,9],'finance summary scoped by tenant and period');
$cursor=$payment->exportRows(9,'2026-12-01','2026-12-16');
mustOwned($cursor instanceof PDOStatement && end($pdo->calls)['params']===['2026-12-01','2026-12-16',9,9],'CSV complete stream and tenant scope');
$history=new \Queue\Repository\PaymentHistoryRepository($db);
$pdo->calls=[];
$history->forCustomer(12);
mustOwned(end($pdo->calls)['params']===[12]&&str_contains(end($pdo->calls)['sql'],'LIMIT 100'),'customer history bounded');
$history->forManager(9,'2026-12-01','2026-12-16');
mustOwned(end($pdo->calls)['params']===['2026-12-01','2026-12-16',9,9]&&str_contains(end($pdo->calls)['sql'],'LIMIT 200'),'manager history scoped');
mustOwned(\Queue\Repository\PaymentHistoryRepository::statusLabel('paid')==='پرداخت تأییدشده','status label retained');
mustOwned(\Queue\Repository\PaymentHistoryRepository::statusLabel('unlisted')==='نامشخص','unknown status protected');
$displays=new \Queue\Repository\QueueDisplaysRepository($db);
$GLOBALS['allow_manage']=false;$pdo->calls=[];
try{$displays->providerAssignments(9);throw new RuntimeException('displays bypass');}catch(RuntimeException $e){mustOwned($e->getCode()===403,'display authorization');}
mustOwned(count($pdo->calls)===0,'no unauthorized display queries');
$GLOBALS['allow_manage']=true;
$pdo->results=[[
 ['display_id'=>40,'provider_id'=>12],['display_id'=>40,'provider_id'=>13],['display_id'=>41,'provider_id'=>14]
]];
$map=$displays->providerAssignments(9);
mustOwned($map===[40=>[12,13],41=>[14]],'provider assignments grouped without truncation');
mustOwned(end($pdo->calls)['params']===[9]&&str_contains(end($pdo->calls)['sql'],'d.organization_id=?'),'display tenant filter');
$displays->providers(9);$displays->displays(9);
mustOwned(end($pdo->calls)['params']===[9],'display list tenant filter');
echo "M01/M10/M13/M14 owned repository access, finance, CSV, tenant and display contracts passed\n";
