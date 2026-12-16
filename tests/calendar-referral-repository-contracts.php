<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';
function assertPolicy(bool $condition,string $message):void{if(!$condition)throw new RuntimeException('M03/M21: '.$message);}
$GLOBALS['allowPolicy']=true;$GLOBALS['events']=[];
function requireManage(int $org):array{
 $GLOBALS['events'][]=['auth',$org];
 if(!$GLOBALS['allowPolicy'])throw new RuntimeException('Forbidden',403);
 return ['id'=>10];
}
function abort(int $status,string $message):never{throw new RuntimeException($message,$status);}
function audit(string $action,int $org,array $extra=[]):void{$GLOBALS['events'][]=['audit',$action,$org];}
final class PolicyStatement extends PDOStatement{
 public array $parameters=[];
 public function __construct(private readonly PolicyPDO $connection,public readonly string $sql){}
 public function execute(?array $params=null):bool{
  $this->parameters=$params??[];$this->connection->calls[]=$this;
  if($this->connection->failInsert && str_starts_with($this->sql,'INSERT'))throw new RuntimeException('sql failure',500);
  return true;
 }
 public function fetchColumn(int $column=0):mixed{
  if(str_starts_with($this->sql,'SELECT id FROM organizations'))return $this->connection->exists?7:false;
  if(str_starts_with($this->sql,'SELECT 1 FROM weekly_hours'))return $this->connection->overlap?1:false;
  return false;
 }
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{
  return $this->connection->policy?:false;
 }
}
final class PolicyPDO extends PDO{
 public bool $exists=true,$overlap=false,$failInsert=false;
 public array $policy=[],$calls=[];
 private bool $active=false;
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):PDOStatement|false{return new PolicyStatement($this,$sql);}
 public function beginTransaction():bool{$this->active=true;$GLOBALS['events'][]=['begin'];return true;}
 public function commit():bool{$this->active=false;$GLOBALS['events'][]=['commit'];return true;}
 public function inTransaction():bool{return $this->active;}
 public function rollBack():bool{$this->active=false;$GLOBALS['events'][]=['rollback'];return true;}
}
$pdo=new PolicyPDO();$db=new \Queue\Infrastructure\Database($pdo);
$calendar=new \Queue\Repository\ScheduleRulesRepository($db);
$policy=new \Queue\Repository\ReferralPoliciesRepository($db);
$service=new \Queue\Service\ReferralPolicyService($policy);
$calendar->insertWeeklyRule(7,2,'08:00','12:00',20,3,'100000');
assertPolicy(count($pdo->calls)===3 && $pdo->calls[0]->parameters===[7] &&
 str_contains($pdo->calls[0]->sql,'FOR UPDATE') &&
 $pdo->calls[1]->parameters===[7,2,'12:00','08:00'] &&
 $pdo->calls[2]->parameters===[7,2,'08:00','12:00',20,3,'100000'],'Tenant lock, overlap and weekly parameters');
assertPolicy(end($GLOBALS['events'])===['commit'],'Weekly insert commits');
$pdo->calls=[];$pdo->overlap=true;$GLOBALS['events']=[];
try{$calendar->insertWeeklyRule(7,2,'09:00','10:00',20,3,'100000');throw new RuntimeException('Overlap accepted');}
catch(RuntimeException $e){assertPolicy($e->getCode()===409,'Overlap rejected');}
assertPolicy(count($pdo->calls)===2 && end($GLOBALS['events'])===['rollback'],'Overlap is rolled back without insert');
$pdo->overlap=false;$pdo->exists=false;$pdo->calls=[];$GLOBALS['events']=[];
try{$calendar->deleteWeeklyRule(9,8);throw new RuntimeException('Missing org accepted');}
catch(RuntimeException $e){assertPolicy($e->getCode()===404,'Missing org rejected');}
assertPolicy(count($pdo->calls)===1 && end($GLOBALS['events'])===['rollback'],'Missing org cannot delete');
$pdo->exists=true;$pdo->calls=[];
$calendar->upsertDateOverride(7,'2027-01-02',1,'08:00','12:00',20,5,'2500');
assertPolicy(count($pdo->calls)===2 &&
 $pdo->calls[1]->parameters===[7,'2027-01-02',1,null,null,null,null,null],'Closed date clears capacity/time/price');
$pdo->calls=[];$calendar->deleteWeeklyRule(7,14);
assertPolicy($pdo->calls[1]->parameters===[14,7] && str_contains($pdo->calls[1]->sql,'organization_id=?'),'Weekly delete scoped by tenant');
$pdo->calls=[];$GLOBALS['events']=[];
assertPolicy($policy->policy(7)===array_fill_keys(['enabled','allow_single','allow_group','allow_direct','allow_consent'],0) &&
 $pdo->calls[0]->parameters===[7] && $GLOBALS['events'][0]===['auth',7],'Read guard and default policy');
$pdo->policy=['enabled'=>1,'allow_single'=>1,'allow_group'=>0,'allow_direct'=>1,'allow_consent'=>1];
assertPolicy($policy->policy(7)===$pdo->policy,'Policy read intact');
$GLOBALS['allowPolicy']=false;$pdo->calls=[];
try{$policy->policy(7);throw new RuntimeException('Read authorized');}catch(RuntimeException $e){assertPolicy($e->getCode()===403,'Denied policy read');}
try{$service->save(7,['enabled'=>'1']);throw new RuntimeException('Write authorized');}catch(RuntimeException $e){assertPolicy($e->getCode()===403,'Denied policy write');}
assertPolicy($pdo->calls===[],'Denied caller cannot query');
$GLOBALS['allowPolicy']=true;
foreach([['enabled'=>'2'],['allow_direct'=>2],['allow_consent'=>[]]] as $bad){
 $pdo->calls=[];try{$service->save(7,$bad);throw new RuntimeException('Invalid saved');}
 catch(RuntimeException $e){assertPolicy($e->getCode()===422,'Unsafe policy input rejected');}
 assertPolicy($pdo->calls===[],'Unsafe policy never reaches SQL');
}
$pdo->calls=[];$GLOBALS['events']=[];
$service->save(7,['enabled'=>'1','allow_single'=>'1','allow_group'=>'0','allow_direct'=>'1','allow_consent'=>'1']);
assertPolicy(count($pdo->calls)===2 && $pdo->calls[0]->parameters===[7] &&
 $pdo->calls[1]->parameters===[7,1,1,0,1,1],'Policy upsert binds exact approved booleans');
assertPolicy(end($GLOBALS['events'])===['commit'] &&
 count(array_filter($GLOBALS['events'],fn($e)=>$e[0]==='audit'))===1,'Policy audited and committed once');
$pdo->failInsert=true;$GLOBALS['events']=[];
try{$service->save(7,['enabled'=>'1']);throw new RuntimeException('SQL error hidden');}
catch(RuntimeException $e){assertPolicy($e->getCode()===500,'SQL failure propagated');}
assertPolicy(end($GLOBALS['events'])===['rollback']&&!$pdo->inTransaction(),'Failed policy write rolled back');
echo "M03/M21 tenant-scoped scheduling/referral repositories, permissions, rollback and AJAX contracts passed\n";
