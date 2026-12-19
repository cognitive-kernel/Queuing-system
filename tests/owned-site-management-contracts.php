<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';

function checkM01Services(bool $ok,string $why): void {
 if(!$ok)throw new RuntimeException('M01 owned management: '.$why);
}
$GLOBALS['allowSiteAdmin']=true;$GLOBALS['allowTenantManager']=true;$GLOBALS['m01Audit']=[];
function superadmin(): array {
 if(!$GLOBALS['allowSiteAdmin'])throw new RuntimeException('admin denied',403);
 return ['id'=>11];
}
function requireManage(int $org): array {
 if(!$GLOBALS['allowTenantManager'])throw new RuntimeException('manager denied',403);
 return ['id'=>12];
}
function findOrg(int $org): array {return ['id'=>$org,'name'=>'Unit'];}
function abort(int $status,string $msg): never {throw new RuntimeException($msg,$status);}
function audit(string $action,?int $org,array $details=[]): void {
 $GLOBALS['m01Audit'][]=[$action,$org,$details];
}
final class M01ServiceStatement extends PDOStatement {
 public array $params=[];
 public function __construct(private M01ServicePDO $pdo,public string $sql) {}
 public function execute(?array $params=null): bool {
  $this->params=$params??[];
  $this->pdo->calls[]=$this;
  if($this->pdo->failWrite && preg_match('/^(INSERT|UPDATE|DELETE)/',$this->sql))
   throw new RuntimeException('Write failed',500);
  return true;
 }
 public function fetchColumn(int $column=0): mixed {
  if(str_contains($this->sql,'parent_id IS NULL'))return $this->pdo->rootExists?1:false;
  return 1;
 }
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $orientation=PDO::FETCH_ORI_NEXT,int $offset=0): mixed {
  if(str_contains($this->sql,'SELECT o.parent_id'))return [
   'parent_id'=>$this->pdo->parent,'sms_child_policy'=>'mixed',
   'payment_child_policy'=>'mixed','parent_sms_policy'=>$this->pdo->smsPolicy,
   'parent_payment_policy'=>$this->pdo->paymentPolicy
  ];
  if(str_contains($this->sql,'FROM organization_integrations WHERE organization_id='))return false;
  return ['id'=>7];
 }
 public function rowCount(): int {return 1;}
}
final class M01ServicePDO extends PDO {
 public array $calls=[],$events=[];
 public bool $failWrite=false,$rootExists=true;
 public mixed $parent=null;
 public string $smsPolicy='mixed',$paymentPolicy='mixed';
 private bool $active=false;
 public function __construct(){}
 public function prepare(string $sql,array $options=[]): PDOStatement|false {
  return new M01ServiceStatement($this,$sql);
 }
 public function lastInsertId(?string $name=null): string|false{return '37';}
 public function beginTransaction(): bool{$this->active=true;$this->events[]='begin';return true;}
 public function commit(): bool{$this->active=false;$this->events[]='commit';return true;}
 public function rollBack(): bool{$this->active=false;$this->events[]='rollback';return true;}
 public function inTransaction(): bool{return $this->active;}
}
$GLOBALS['m01Pdo']=new M01ServicePDO();
function db(): PDO{return $GLOBALS['m01Pdo'];}
$pdo=$GLOBALS['m01Pdo'];
$database=new \Queue\Infrastructure\Database($pdo);
$repo=new \Queue\Repository\AdministrationRepository($database);
$site=new \Queue\Service\SiteAdministrationService($database,$repo);
$integration=new \Queue\Service\IntegrationSettingsService($database);
$manager=new \Queue\Service\OrganizationManagementService($database);
$GLOBALS['allowSiteAdmin']=false;$pdo->calls=[];
foreach([
 fn()=>$site->createOrganization('Test company','new-company',0),
 fn()=>$site->createManager('testuser','A','B','strong-password',7),
 fn()=>$site->toggleOrganization(7)
] as $op){
 try{$op();throw new RuntimeException('unauthorized site mutation accepted');}
 catch(RuntimeException $e){checkM01Services($e->getCode()===403,'superadmin guard');}
}
checkM01Services($pdo->calls===[],'role guard precedes SQL');
$GLOBALS['allowSiteAdmin']=true;
$site->createOrganization('Company','company',7);
checkM01Services($pdo->events===['begin','commit'],'organization create atomic');
checkM01Services($pdo->calls[0]->params===[7]&&str_contains($pdo->calls[0]->sql,'FOR UPDATE'),'parent row locked');
checkM01Services($pdo->calls[1]->params===[7,'Company','company'],'organization created with bound tenant');
checkM01Services($GLOBALS['m01Audit'][0][0]==='org.created','create audit');
$pdo->calls=[];$pdo->events=[];$pdo->rootExists=false;
try{$site->createOrganization('Company','company',7);throw new RuntimeException('invalid parent accepted');}
catch(RuntimeException $e){checkM01Services($e->getCode()===422,'only root parent allowed');}
checkM01Services($pdo->events===['begin','rollback'],'invalid parent transaction rolls back');
$pdo->rootExists=true;$pdo->calls=[];$pdo->events=[];
$site->toggleOrganization(7);
checkM01Services($pdo->events===['begin','commit'],'toggle atomic');
checkM01Services($pdo->calls[0]->params===[7]&&str_contains($pdo->calls[0]->sql,'UPDATE organizations'),'toggle scoped to organization');
$pdo->calls=[];$pdo->events=[];
$site->createManager('manager','First','Last','more-than-12-password',7);
checkM01Services($pdo->events===['begin','commit'],'manager insertion/role assignment atomic');
checkM01Services(count($pdo->calls)===2 && $pdo->calls[1]->params===[37,7],'manager granted only requested tenant');
$audited=count($GLOBALS['m01Audit']);$pdo->failWrite=true;
foreach([
 fn()=>$site->createOrganization('Company','company',0),
 fn()=>$site->toggleOrganization(7),
 fn()=>$site->createManager('manager','First','Last','more-than-12-password',7)
] as $op){
 $pdo->events=[];
 try{$op();throw new RuntimeException('SQL write failure accepted');}
 catch(RuntimeException $e){checkM01Services($e->getCode()===500,'SQL errors propagate');}
 checkM01Services($pdo->events===['begin','rollback'],'failed mutation rolls back');
}
checkM01Services(count($GLOBALS['m01Audit'])===$audited,'no successful audit after failed write');
$pdo->failWrite=false;$pdo->calls=[];$pdo->events=[];
$GLOBALS['allowTenantManager']=false;
try{$integration->save(7,['sms_provider'=>'disabled']);throw new RuntimeException('manager denied bypass');}
catch(RuntimeException $e){checkM01Services($e->getCode()===403,'integration manager authorization');}
try{$manager->execute(7,'profile',[],[]);throw new RuntimeException('manager denied bypass');}
catch(RuntimeException $e){checkM01Services($e->getCode()===403,'organization role authorization');}
checkM01Services($pdo->calls===[],'unauthorized tenant makes no SQL query');
$GLOBALS['allowTenantManager']=true;
$valid=[
 'sms_provider'=>'disabled','payment_provider'=>'disabled','booking_mode'=>'free',
 'deposit_percent'=>'30','sms_sender'=>'','sms_key'=>'','merchant'=>''
];
$integration->save(7,$valid);
checkM01Services(count($pdo->calls)===3 && $pdo->calls[0]->params===[7] && $pdo->calls[1]->params===[7],
 'integration policy and saved credential state read in same tenant');
checkM01Services($pdo->calls[2]->params===[7,'disabled','','disabled','free',30,null,null],
 'integration persist bound and no cleartext secrets');
checkM01Services($pdo->events===['begin','commit'],'integrations repository commits audited write');
$pdo->calls=[];$pdo->events=[];$pdo->parent=3;$pdo->smsPolicy='central';
try{$integration->save(7,$valid);throw new RuntimeException('central ownership override accepted');}
catch(RuntimeException $e){checkM01Services($e->getCode()===403,'central SMS policy enforced');}
checkM01Services(count($pdo->calls)===1,'central policy blocks before credential writes');
$pdo->parent=null;
try{$manager->execute(7,'unexpected_action',[],[]);throw new RuntimeException('unknown action accepted');}
catch(RuntimeException $e){checkM01Services($e->getCode()===400,'unknown manager action rejected');}
try{$manager->execute(7,'profile',['name'=>'X','description'=>''],[]);throw new RuntimeException('bad profile accepted');}
catch(RuntimeException $e){checkM01Services($e->getCode()===422,'organization profile validated');}
echo "M01 owned site, integrations and organization management contracts passed\n";
