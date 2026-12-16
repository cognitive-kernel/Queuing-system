<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';

function checkM02(bool $ok,string $why): void {
 if(!$ok)throw new RuntimeException('M02 identity/OTP owned contracts: '.$why);
}
$GLOBALS['m02Events']=[];$GLOBALS['m02Provider']='webhook';$GLOBALS['m02SmsFail']=false;
function config(string $name,?string $default=null): string {
 return $name==='APP_KEY'?str_repeat('k',48):($default??'');
}
function smsProvider(): string {return $GLOBALS['m02Provider'];}
function rateLimit(string $key,int $max,int $seconds,?string $subject=null): void {
 $GLOBALS['m02Events'][]=['rate',$key,$max,$seconds,$subject];
}
function deliverSmsCode(string $mobile,string $code): void {
 $GLOBALS['m02Events'][]=['sms',$mobile,$code];
 if($GLOBALS['m02SmsFail'])throw new RuntimeException('SMS transport failure',503);
}
function abort(int $status,string $msg): never {throw new RuntimeException($msg,$status);}
final class M02TestStatement extends PDOStatement {
 public array $params=[];
 public function __construct(private M02TestPdo $pdo,public string $sql) {}
 public function execute(?array $params=null): bool {
  $this->params=$params??[];$this->pdo->calls[]=$this;return true;
 }
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $orientation=PDO::FETCH_ORI_NEXT,int $offset=0): mixed {
  return ['id'=>9,'username'=>'test'];
 }
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array {
  return [['id'=>9,'name'=>'Unit']];
 }
 public function fetchColumn(int $column=0): mixed {return 1;}
}
final class M02TestPdo extends PDO {
 public array $calls=[];
 public function __construct(){}
 public function prepare(string $sql,array $options=[]): PDOStatement|false {
  return new M02TestStatement($this,$sql);
 }
}
$pdo=new M02TestPdo();
$repository=new \Queue\Repository\IdentityRepository(new \Queue\Infrastructure\Database($pdo));
$account=$repository->sessionAccount(9);
checkM02($account['id']===9 && end($pdo->calls)->params===[9],'session lookup binds user id');
$repository->allManagedOrganizations();
checkM02(str_contains(end($pdo->calls)->sql,'ORDER BY parent_id'),'managed organizations stable order');
$repository->assignedOrganizations(9);
checkM02(end($pdo->calls)->params===[9] && str_contains(end($pdo->calls)->sql,"ou.role='manager'"),
 'assigned organizations restricted to manager, active parent and child');
checkM02($repository->hasManagerAssignment(7,9),'manager lookup success');
checkM02(end($pdo->calls)->params===[7,9] && str_contains(end($pdo->calls)->sql,'o.parent_id'),
 'manager permission checks both tenant and parent only');
$repository->organizationById(7);
checkM02(end($pdo->calls)->params===[7],'organization lookup binds tenant');
$before=count($pdo->calls);
checkM02(!$repository->hasReceptionOperatorRole(7,9,'superadmin'),'unrecognized reception role rejected');
checkM02(count($pdo->calls)===$before,'invalid role must not query database');
checkM02($repository->hasReceptionOperatorRole(7,9,'finance'),'finance role query allowed');
checkM02(end($pdo->calls)->params===[7,9,'finance']
 && str_contains(end($pdo->calls)->sql,'a.organization_id=?')
 && str_contains(end($pdo->calls)->sql,'u.must_change_password=0'),
 'reception operator is unit-local, active and authenticated');
$repository->operatorOrganizations(9);
checkM02(end($pdo->calls)->params===[9] && str_contains(end($pdo->calls)->sql,'reception_operator_roles'),
 'operator organization list is bound and unit-local');

$otp=new \Queue\Service\OtpService(
 static fn(): string=>$GLOBALS['m02Provider'],
 static function(string $mobile,string $code): void {
   $GLOBALS['m02Events'][]=['sms',$mobile,$code];
   if($GLOBALS['m02SmsFail'])throw new RuntimeException('SMS transport failure',503);
 }
);
$_SESSION=[];
checkM02($otp->enabled(),'configured SMS provider activates OTP');
$GLOBALS['m02Provider']='disabled';
checkM02(!$otp->enabled(),'disabled SMS rejects production registration OTP');
$GLOBALS['m02Provider']='webhook';
$otp->send('09123456789','reset');
$events=$GLOBALS['m02Events'];
$sent=$events[count($events)-1];
checkM02($sent[0]==='sms' && $sent[1]==='09123456789'
 && preg_match('/^[0-9]{6}$/D',$sent[2])===1,'cryptographic 6-digit OTP delivered');
checkM02($events[count($events)-3][1]==='otp-ip'
 && $events[count($events)-2][1]==='otp-mobile','both IP/mobile throttles before outbound delivery');
checkM02(isset($_SESSION['otp']['hash'])&&!array_key_exists('code',$_SESSION['otp'])
 && $_SESSION['otp']['tries']===0,'session stores HMAC not plaintext OTP');
$code=$sent[2];
foreach([
 ['09123456789',$code,'register'],
 ['09123456788',$code,'reset'],
 ['09123456789','000000','reset']
] as [$mobile,$testCode,$purpose]){
 try{$otp->verify($mobile,$testCode,$purpose);throw new RuntimeException('bad OTP was accepted');}
 catch(RuntimeException $e){checkM02($e->getCode()===422,'OTP binds purpose/mobile/code');}
}
$otp->verify('09123456789',$code,'reset');
checkM02(!isset($_SESSION['otp']),'OTP challenge single-use');
try{$otp->verify('09123456789',$code,'reset');throw new RuntimeException('replay accepted');}
catch(RuntimeException $e){checkM02($e->getCode()===422,'replay denied');}
$otp->send('09123456789','register');$code=end($GLOBALS['m02Events'])[2];
for($i=0;$i<5;$i++){
 try{$otp->verify('09123456789','abc','register');throw new RuntimeException('invalid OTP accepted');}
 catch(RuntimeException $e){checkM02($e->getCode()===422,'invalid OTP attempt rejected');}
}
checkM02($_SESSION['otp']['tries']===5,'failed verification counter increments');
try{$otp->verify('09123456789',$code,'register');throw new RuntimeException('five-attempt lock bypass');}
catch(RuntimeException $e){checkM02($e->getCode()===422,'five-attempt threshold enforced');}
$_SESSION['otp']['expires']=time()-1;
try{$otp->verify('09123456789',$code,'register');throw new RuntimeException('expired OTP accepted');}
catch(RuntimeException $e){checkM02($e->getCode()===422,'expiration enforced');}
$GLOBALS['m02SmsFail']=true;
try{$otp->send('09123456789');throw new RuntimeException('SMS transport error masked');}
catch(RuntimeException $e){checkM02($e->getCode()===503,'SMS transport failure propagated');}
checkM02(!isset($_SESSION['otp']),'failed SMS must not leave a valid OTP challenge');
echo "M02 owned identity and OTP binding, throttling, HMAC, replay and failure contracts passed\n";
