<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';

function accountAssert(bool $ok,string $why): void {
 if(!$ok) throw new RuntimeException('M02 account repository contract: '.$why);
}
class AccountStubStatement extends PDOStatement {
 public function __construct(private AccountStubPDO $owner, public string $sql) {}
 public function execute(?array $params=null): bool {
  $this->owner->queries[]=['sql'=>$this->sql,'params'=>$params??[]];
  return true;
 }
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {return $this->owner->selected;}
 public function fetchColumn(int $column=0): mixed{return $this->owner->column;}
 public function rowCount(): int{return $this->owner->affected;}
}
class AccountStubPDO extends PDO {
 public array $queries=[];
 public array|false $selected=false;
 public mixed $column=null;
 public int $affected=1;
 public function __construct(){}
 public function prepare(string $sql,array $options=[]): PDOStatement|false{return new AccountStubStatement($this,$sql);}
 public function lastInsertId(?string $name=null): string|false{return '52';}
}
$pdo=new AccountStubPDO();
$repo=new \Queue\Repository\CustomerAccountRepository(new \Queue\Infrastructure\Database($pdo));
$created=$repo->createCustomer('09121234567','First','Last','some-strong-password');
accountAssert($created===52,'created ID');
$insert=end($pdo->queries);
accountAssert(str_contains($insert['sql'],'INSERT INTO users(')&&$insert['params'][0]==='09121234567'&&password_verify('some-strong-password',$insert['params'][4]),'strong hashed password and parameterized insert');
$pdo->selected=['id'=>9,'phone'=>'09121234567','is_active'=>1];
accountAssert($repo->byLogin('09121234567')['id']===9,'login read');
$read=end($pdo->queries);
accountAssert(str_contains($read['sql'],'username=? OR phone=?')&&$read['params']===['09121234567','09121234567'],'prepared login selectors');
$pdo->column='old-hash';
accountAssert($repo->passwordHash(9)==='old-hash','password hash read');
$pdo->column=1;
accountAssert($repo->recoveryValid(9),'recovery authorization read');
$repo->resetCustomerPassword('09121234567','longer-secret-password');
$reset=end($pdo->queries);
accountAssert(str_contains($reset['sql'],'is_superadmin=0')&&str_contains($reset['sql'],'NOT EXISTS (SELECT 1 FROM organization_users')&&password_verify('longer-secret-password',$reset['params'][0]),'customer only reset');
$pdo->affected=1;
accountAssert($repo->replacePassword(9,'verified-old','hashed-next'),'CAS password replacement succeeds');
$update=end($pdo->queries);
accountAssert(str_contains($update['sql'],'password_hash=?')&&str_contains($update['sql'],'recovery_expires_at>UTC_TIMESTAMP()')&&$update['params']===['hashed-next',9,'verified-old'],'guarded account mutation');
$pdo->affected=0;
accountAssert(!$repo->replacePassword(9,'stale','new'),'CAS password replacement rejects lost update');
echo "M02 owned customer account creation, hashing, reset, recovery and CAS contracts passed\n";
