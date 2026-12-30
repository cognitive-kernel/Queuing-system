<?php
declare(strict_types=1);
// No database dependency; ensure queue positions never leak from another customer/unit/provider.
require dirname(__DIR__).'/src/autoload.php';
function ensureQueue(bool $ok,string $why): void{if(!$ok)throw new RuntimeException('Customer queue/service: '.$why);}
$GLOBALS['allow_manage']=true;
function requireManage(int $org): array{if(!$GLOBALS['allow_manage'])throw new RuntimeException('Forbidden',403);return ['id'=>7];}
final class QueueStatement extends PDOStatement {
 public function __construct(private QueueTestPDO $pdo,private string $sql){}
 public function execute(?array $params=null):bool {$this->pdo->calls[]=['sql'=>$this->sql,'params'=>$params??[]];return true;}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return array_shift($this->pdo->rows)??[];}
}
final class QueueTestPDO extends PDO {
 public array $calls=[],$rows=[];
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):PDOStatement|false{return new QueueStatement($this,$sql);}
}
$pdo=new QueueTestPDO();$db=new \Queue\Infrastructure\Database($pdo);
$repo=new \Queue\Repository\CustomerBookingsRepository($db);
$pdo->rows=[[['id'=>8,'slot_date'=>'2026-12-17']]];
ensureQueue(count($repo->forCustomer(12))===1,'customer bookings returned');
$last=end($pdo->calls);
ensureQueue($last['params']===[12]&&str_contains($last['sql'],'b.customer_id=?')&&str_contains($last['sql'],'LIMIT 100'),'customer bookings tenant-bound and bounded');
$pdo->rows=[[
 ['booking_id'=>'8','status'=>'waiting','ahead_count'=>'3','estimated_wait_minutes'=>'45'],
 ['booking_id'=>'9','status'=>'called','ahead_count'=>null,'estimated_wait_minutes'=>null],
 ['booking_id'=>'10','status'=>'missed','ahead_count'=>null,'estimated_wait_minutes'=>null],
]];
$positions=$repo->queuePositions(12);
ensureQueue($positions===[
 8=>['status'=>'waiting','ahead'=>3,'estimated_wait_minutes'=>45],
 9=>['status'=>'called','ahead'=>null,'estimated_wait_minutes'=>null],
 10=>['status'=>'missed','ahead'=>null,'estimated_wait_minutes'=>null],
],'queue position and estimated wait map types and statuses');
$last=end($pdo->calls);
ensureQueue($last['params']===[12,12]
 &&str_contains($last['sql'],'customer_booking.customer_id=?')
 &&str_contains($last['sql'],'b.customer_id=?')
 &&str_contains($last['sql'],'ahead.provider_id <=> mine.provider_id')
 &&str_contains($last['sql'],'ahead.organization_id=mine.organization_id')
 &&str_contains($last['sql'],"ahead.status='waiting'")
 &&str_contains($last['sql'],'ahead.id<mine.id')
 &&str_contains($last['sql'],'provider_service')
 &&str_contains($last['sql'],'estimated_wait_minutes'),'NULL-safe provider/unit isolation and provider-scoped wait history');
$catalog=new \Queue\Repository\ServiceTypesRepository($db);
$GLOBALS['allow_manage']=false;$pdo->calls=[];
try{$catalog->managed(9);throw new RuntimeException('manager bypass');}catch(RuntimeException $e){ensureQueue($e->getCode()===403,'service catalog access control');}
ensureQueue(count($pdo->calls)===0,'unauthorized catalog never queries database');
$GLOBALS['allow_manage']=true;
$pdo->rows=[[['id'=>1,'name'=>'Service']]];
ensureQueue(count($catalog->managed(9))===1,'authorized service list');
$last=end($pdo->calls);
ensureQueue($last['params']===[9,9]&&str_contains($last['sql'],'WHERE s.organization_id=?')
 &&str_contains($last['sql'],'h2.organization_id=?'),'service catalog and its change history scoped to organization');
echo "M04/M05 queue position customer isolation and manager service catalog contracts passed\n";
