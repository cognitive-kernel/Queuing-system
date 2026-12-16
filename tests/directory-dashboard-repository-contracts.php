<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';
function mustDirectory(bool $ok,string $why): void{if(!$ok)throw new RuntimeException('Directory/dashboard: '.$why);}
$GLOBALS['allowSystem']=true;
function superadmin(): array{if(!$GLOBALS['allowSystem'])throw new RuntimeException('Forbidden',403);return ['id'=>1];}
final class DirectoryStubStmt extends \PDOStatement {
 public function __construct(private DirectoryStubPDO $pdo,public string $sql){}
 public function execute(?array $params=null):bool {$this->pdo->calls[]=['sql'=>$this->sql,'params'=>$params??[]];return true;}
 public function fetch(int $mode=\PDO::FETCH_DEFAULT,int $cursorOrientation=\PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->pdo->row;}
 public function fetchAll(int $mode=\PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->pdo->rows;}
 public function fetchColumn(int $column=0):mixed{return $this->pdo->column;}
 public function rowCount():int{return 1;}
}
final class DirectoryStubPDO extends \PDO {
 public array $calls=[];
 public array $rows=[];
 public array|false $row=false;
 public mixed $column=7;
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):\PDOStatement|false{return new DirectoryStubStmt($this,$sql);}
}
$pdo=new DirectoryStubPDO();
$db=new \Queue\Infrastructure\Database($pdo);
$repo=new \Queue\Repository\DirectoryRepository($db);
$pdo->rows=[['id'=>8,'name'=>'Test']];
mustDirectory($repo->publicOrganizations()===$pdo->rows,'public listing');
$call=end($pdo->calls);
mustDirectory(str_contains($call['sql'],'o.is_active=1')&&str_contains($call['sql'],'p.is_active=1')&&count($call['params'])===4&&count(array_unique($call['params']))===1,'public results respect own/parent validity dates');
$repo->userDirectory(-15);$call=end($pdo->calls);
mustDirectory(str_contains($call['sql'],'LIMIT 50 OFFSET 0'),'negative offset bounded');
$repo->userDirectory(9999999);$call=end($pdo->calls);
mustDirectory(str_contains($call['sql'],'LIMIT 50 OFFSET 100000'),'large offset bounded');
$pdo->row=['id'=>9,'is_superadmin'=>0,'is_active'=>1];
mustDirectory($repo->directoryUser(9)['id']===9,'user lookup');
$call=end($pdo->calls);mustDirectory($call['params']===[9],'lookup bound user ID');
$repo->toggleDirectoryUser(9);$call=end($pdo->calls);
mustDirectory(str_contains($call['sql'],'session_version=session_version+1')&&str_contains($call['sql'],'is_superadmin=0')&&$call['params']===[9],'admin cannot be toggled and sessions invalidated');
$metrics=new \Queue\Repository\SystemDashboardRepository($db);
$GLOBALS['allowSystem']=false;$pdo->calls=[];
try{$metrics->systemDashboardMetrics();throw new RuntimeException('Unauthorized');}catch(RuntimeException $e){mustDirectory($e->getCode()===403,'superadmin gate');}
mustDirectory(count($pdo->calls)===0,'no metrics before authorization');
$GLOBALS['allowSystem']=true;
$stats=$metrics->systemDashboardMetrics();
mustDirectory($stats===['organizations'=>7,'users'=>7,'appointments'=>7,'nominal'=>'7'],'metrics types');
mustDirectory(count($pdo->calls)===4,'exactly four scalar metrics');
mustDirectory($pdo->calls[2]['params']===[(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d')]&&$pdo->calls[3]['params']===[(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d')],'Tehran date parameter');
echo "M01/M14 directory and dashboard prepared queries, role and offset guards passed\n";
