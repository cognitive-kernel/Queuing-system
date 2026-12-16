<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';

function checkPolicies(bool $ok,string $why):void{
 if(!$ok)throw new RuntimeException('M03/M19/M20 policy contract: '.$why);
}
function abort(int $status,string $message):never{throw new RuntimeException($message,$status);}
function validDate(string $date):bool{return \Queue\Validation\Appointment::date($date);}
$GLOBALS['allowPolicies']=true;$GLOBALS['policyAudit']=[];
function requireManage(int $org):array{
 if(!$GLOBALS['allowPolicies'])throw new RuntimeException('Forbidden',403);
 return ['id'=>8];
}
function audit(string $action,?int $org=null,array $details=[]):void{
 $GLOBALS['policyAudit'][]=[$action,$org,$details];
}
final class PolicyStatement extends PDOStatement{
 public array $params=[];
 public function __construct(private readonly PolicyPDO $connection,public readonly string $sql){}
 public function execute(?array $params=null):bool{
  $this->params=$params??[];
  $this->connection->calls[]=$this;
  if($this->connection->fail)throw new RuntimeException('SQL failed',500);
  return true;
 }
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{
  return $this->connection->row;
 }
 public function fetchColumn(int $column=0):mixed{return $this->connection->exists;}
 public function rowCount():int{return 1;}
}
final class PolicyPDO extends PDO{
 public array $calls=[];
 public array|false $row=false;
 public bool $exists=true;
 public bool $fail=false;
 public int $begins=0,$commits=0,$rollbacks=0;
 private bool $active=false;
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):PDOStatement|false{return new PolicyStatement($this,$sql);}
 public function beginTransaction():bool{$this->begins++;$this->active=true;return true;}
 public function commit():bool{$this->commits++;$this->active=false;return true;}
 public function rollBack():bool{$this->rollbacks++;$this->active=false;return true;}
 public function inTransaction():bool{return $this->active;}
}
$pdo=new PolicyPDO();$db=new \Queue\Infrastructure\Database($pdo);
$pricing=new \Queue\Repository\BookingPricePolicyRepository($db);
$pdo->row=['mode'=>'inherit','percent'=>30,'parent_mode'=>'deposit','parent_percent'=>42];
$policy=$pricing->forOrganization(17);
checkPolicies($policy===['mode'=>'deposit','percent'=>42],'parent policy inheritance');
checkPolicies($pdo->calls[0]->params===[17] && str_contains($pdo->calls[0]->sql,'WHERE o.id=?'),'pricing tenant scope');
$pdo->row=['mode'=>'inherit','percent'=>5,'parent_mode'=>'inherit','parent_percent'=>25];
checkPolicies($pricing->forOrganization(17)===['mode'=>'free','percent'=>25],'root inherited fallback');
$pdo->row=false;
try{$pricing->forOrganization(17);throw new RuntimeException('missing org accepted');}
catch(RuntimeException $e){checkPolicies($e->getMessage()==='Organization not found','unknown organization denied');}
$period=\Queue\Domain\SubscriptionPeriod::fromInput(['sub_from'=>'2026-03-20','sub_to'=>'2026-03-20']);
checkPolicies($period['start']==='2026-03-19 20:30:00' && $period['end']==='2026-03-20 20:30:00','Tehran boundaries converted to UTC with exclusive day end');
[$where,$params]=\Queue\Domain\SubscriptionPeriod::where('p.paid_at',$period);
checkPolicies($where===' AND p.paid_at>=? AND p.paid_at<?'&&$params===[$period['start'],$period['end']],'parameterized subscription period');
try{\Queue\Domain\SubscriptionPeriod::where('p.id OR 1=1',$period);throw new RuntimeException('unsafe column accepted');}
catch(InvalidArgumentException $e){checkPolicies($e->getMessage()==='Invalid period column','invalid interpolation rejected');}
try{\Queue\Domain\SubscriptionPeriod::fromInput(['sub_from'=>'2026-12-20','sub_to'=>'2026-01-01']);throw new RuntimeException('reversed interval accepted');}
catch(RuntimeException $e){checkPolicies($e->getCode()===422,'reversed period rejected');}
$pdo->calls=[];$pdo->row=false;
$scheduling=new \Queue\Repository\SchedulingPolicyRepository($db);
checkPolicies($scheduling->forOrganization(17)===['horizon_value'=>90,'horizon_unit'=>'day','minimum_notice_minutes'=>0,'gap_minutes'=>0],'policy defaults');
checkPolicies($pdo->calls[0]->params===[17],'scheduling scoped read');
$now=new DateTimeImmutable('2026-12-16 12:00:00',new DateTimeZone('Asia/Tehran'));
[$early,$late]=\Queue\Repository\SchedulingPolicyRepository::bounds(['horizon_value'=>2,'horizon_unit'=>'day','minimum_notice_minutes'=>30],$now);
checkPolicies($early->format('Y-m-d H:i')==='2026-12-16 12:30' && $late->format('Y-m-d H:i')==='2026-12-18 12:00','scheduling range');
try{\Queue\Repository\SchedulingPolicyRepository::bounds(['horizon_value'=>2,'horizon_unit'=>'bad','minimum_notice_minutes'=>0],$now);throw new RuntimeException('bad unit accepted');}
catch(LogicException $e){checkPolicies(true,'bad scheduling unit rejected');}
$GLOBALS['allowPolicies']=false;$pdo->calls=[];
try{$scheduling->save(17,['horizon_value'=>'2','horizon_unit'=>'day','minimum_notice_minutes'=>'30','gap_minutes'=>'5']);throw new RuntimeException('unauthorized write');}
catch(RuntimeException $e){checkPolicies($e->getCode()===403,'unauthorized scheduling denied');}
checkPolicies(!$pdo->calls,'unauthorized must never write SQL');
$GLOBALS['allowPolicies']=true;
$input=['horizon_value'=>'2','horizon_unit'=>'day','minimum_notice_minutes'=>'30','gap_minutes'=>'5'];
$pdo->calls=[];$scheduling->save(17,$input);
checkPolicies($pdo->begins===1&&$pdo->commits===1&&$pdo->rollbacks===0,'scheduling transaction committed');
checkPolicies(count($pdo->calls)===2 && $pdo->calls[0]->params===[17] &&
 str_contains($pdo->calls[0]->sql,'FOR UPDATE') && $pdo->calls[1]->params===[17,2,'day',30,5],'org lock followed by scoped upsert');
checkPolicies(count($GLOBALS['policyAudit'])===1 && $GLOBALS['policyAudit'][0][0]==='organization.scheduling_policy','scheduling audit');
$pdo->fail=true;
try{$scheduling->save(17,$input);throw new RuntimeException('SQL error swallowed');}
catch(RuntimeException $e){checkPolicies($e->getCode()===500,'SQL failure propagated');}
checkPolicies($pdo->rollbacks===1,'scheduling rollback on failure');
echo "M03/M19/M20 policy inheritance, Tehran UTC period, authorization, tenant scope and transactions passed\n";
