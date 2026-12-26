<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';

function checkOutbox(bool $condition,string $message):void{
 if(!$condition)throw new RuntimeException('M07 outbox: '.$message);
}
$GLOBALS['outboxCanManage']=true;
$GLOBALS['outboxAuth']=[];
function requireManage(int $org):array{
 $GLOBALS['outboxAuth'][]=$org;
 if(!$GLOBALS['outboxCanManage'])throw new RuntimeException('Forbidden',403);
 return ['id'=>7];
}
function abort(int $status,string $message):never{throw new RuntimeException($message,$status);}
final class OutboxStatement extends PDOStatement{
 public array $params=[];
 public function __construct(private readonly OutboxPDO $pdo,public readonly string $sql){}
 public function execute(?array $params=null):bool{
  $this->params=$params??[];
  $this->pdo->calls[]=$this;
  if($this->pdo->fail)throw new RuntimeException('SQL failed',500);
  return true;
 }
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{
  return [['id'=>15,'status'=>'failed','attempts'=>5,'sent_at'=>null,'next_attempt_at'=>null,'reference_code'=>'REF-7']];
 }
 public function rowCount():int{return $this->pdo->affected;}
}
final class OutboxPDO extends PDO{
 public array $calls=[];
 public bool $fail=false;
 public int $affected=1;
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):PDOStatement|false{
  return new OutboxStatement($this,$sql);
 }
}
$pdo=new OutboxPDO();
$repo=new \Queue\Repository\BookingNotificationsRepository(new \Queue\Infrastructure\Database($pdo));
$rows=$repo->forOrganization(7);
checkOutbox(count($rows)===1 && $rows[0]['reference_code']==='REF-7','read result preserved');
checkOutbox(count($pdo->calls)===1 && $pdo->calls[0]->params===[7] &&
 str_contains($pdo->calls[0]->sql,'s.organization_id=?') &&
 str_contains($pdo->calls[0]->sql,'LIMIT 100') &&
 str_contains($pdo->calls[0]->sql,'can_reconcile') &&
 str_contains($pdo->calls[0]->sql,'n.superseded_at') &&
 str_contains($pdo->calls[0]->sql,'booking_sms_reconciliation_events'),'scoped capped read with stale-claim, supersession and decision history');
$pdo->calls=[];
checkOutbox($repo->retryFailed(7,15),'failed notification can be retried');
checkOutbox(count($pdo->calls)===1 && $pdo->calls[0]->params===[15,7] &&
 str_contains($pdo->calls[0]->sql,"n.status='failed'") &&
 str_contains($pdo->calls[0]->sql,'superseded_at IS NULL') &&
 str_contains($pdo->calls[0]->sql,"n.status='pending'"),'single tenant-scoped conditional retry');
$pdo->affected=0;$pdo->calls=[];
checkOutbox(!$repo->retryFailed(7,15) && count($pdo->calls)===1,'already claimed, cross-tenant or superseded retry is not reported successful');
$pdo->calls=[];
try{$repo->retryFailed(7,0);throw new RuntimeException('invalid id accepted');}
catch(RuntimeException $e){checkOutbox($e->getCode()===422,'invalid id rejected');}
checkOutbox($pdo->calls===[],'invalid id does not query database');
$GLOBALS['outboxCanManage']=false;$pdo->calls=[];
try{$repo->forOrganization(11);throw new RuntimeException('unauthorized read');}
catch(RuntimeException $e){checkOutbox($e->getCode()===403,'unauthorized read denied');}
try{$repo->retryFailed(11,15);throw new RuntimeException('unauthorized write');}
catch(RuntimeException $e){checkOutbox($e->getCode()===403,'unauthorized retry denied');}
checkOutbox($pdo->calls===[],'denied requests never reach SQL');
$GLOBALS['outboxCanManage']=true;$pdo->fail=true;
try{$repo->retryFailed(7,15);throw new RuntimeException('failure swallowed');}
catch(RuntimeException $e){checkOutbox($e->getCode()===500,'SQL failure propagated');}
echo "M07 booking notification scoped retry, supersession, authorization and read contracts passed\n";
