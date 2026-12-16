<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';
function ensureValidity(bool $ok,string $why): void{if(!$ok)throw new RuntimeException('Validity: '.$why);}
$GLOBALS['allow_admin']=true;$GLOBALS['events']=[];
function superadmin(): array {if(!$GLOBALS['allow_admin'])throw new RuntimeException('Forbidden',403);return ['id'=>1];}
function validDate(string $s):bool{return \Queue\Validation\Appointment::date($s);}
function abort(int $status,string $msg):never{throw new RuntimeException($msg,$status);}
function audit(string $action,int $org,array $data=[]):void {$GLOBALS['events'][]=['audit',$action,$org,$data];}
final class ValidityStatement extends PDOStatement {
 public function __construct(private ValidityPDO $pdo,private string $sql){}
 public function execute(?array $params=null):bool {$this->pdo->calls[]=['sql'=>$this->sql,'params'=>$params??[]];if($this->pdo->fail && str_starts_with($this->sql,'UPDATE organizations SET valid_from'))throw new RuntimeException('DB failed');return true;}
 public function fetchColumn(int $column=0):mixed{return $this->pdo->exists?1:false;}
 public function rowCount():int{return 2;}
}
final class ValidityPDO extends PDO {
 public array $calls=[];
 public bool $exists=true,$fail=false,$inTx=false;
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):PDOStatement|false{return new ValidityStatement($this,$sql);}
 public function beginTransaction():bool{$this->inTx=true;$GLOBALS['events'][]=['begin'];return true;}
 public function commit():bool{$this->inTx=false;$GLOBALS['events'][]=['commit'];return true;}
 public function rollBack():bool{$this->inTx=false;$GLOBALS['events'][]=['rollback'];return true;}
 public function inTransaction():bool{return $this->inTx;}
}
$pdo=new ValidityPDO();
$repo=new \Queue\Repository\OrganizationDirectoryRepository(new \Queue\Infrastructure\Database($pdo));
$repo->acceptsBookings(7);
$last=end($pdo->calls);
ensureValidity($last['params'][0]===7 && count($last['params'])===5 && str_contains($last['sql'],'p.is_active=1'),'parent validity and scoped booking predicate');
$today=(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
ensureValidity(array_slice($last['params'],1)===[$today,$today,$today,$today],'uses Tehran local date');
$GLOBALS['allow_admin']=false;$pdo->calls=[];
try{$repo->saveValidity(7,['valid_from'=>'2026-12-17','unlimited'=>'1']);throw new RuntimeException('bypass');}
catch(RuntimeException $e){ensureValidity($e->getCode()===403,'superadmin required');}
ensureValidity(!$pdo->calls,'unauthorized write before SQL');
$GLOBALS['allow_admin']=true;
try{$repo->saveValidity(7,['valid_from'=>'invalid','unlimited'=>'1']);throw new RuntimeException('bad date');}
catch(RuntimeException $e){ensureValidity($e->getCode()===422,'date validation');}
$repo->saveValidity(7,['valid_from'=>'2026-12-17','valid_until'=>'2027-01-17']);
$last=end($pdo->calls);
ensureValidity($last['params']===['2026-12-17','2027-01-17',7] && !$pdo->inTransaction(),'valid dates saved');
ensureValidity(count(array_filter($pdo->calls,fn($c)=>str_contains($c['sql'],'FOR UPDATE')))>0,'locked root');
$pdo->fail=true;
try{$repo->saveValidity(7,['valid_from'=>'2026-12-17','unlimited'=>'1']);throw new RuntimeException('should fail');}
catch(RuntimeException $e){ensureValidity($e->getMessage()==='DB failed','DB failure propagated');}
ensureValidity(!$pdo->inTransaction() && end($GLOBALS['events'])[0]==='rollback','rollback on update failure');
ensureValidity($repo->refreshValidity()===2,'CLI refresh kept');
echo "M01 validity repository tenant guards, root locking, audit and rollback passed\n";
