<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/autoload.php';

function checkOwnedManage(bool $ok,string $why): void {
    if(!$ok)throw new RuntimeException('M03/M04 owned managers: '.$why);
}
$GLOBALS['ownedManageAllowed']=true;
$GLOBALS['ownedManageAudit']=[];
function requireManage(int $org): array {
    if(!$GLOBALS['ownedManageAllowed'])throw new RuntimeException('forbidden',403);
    return ['id'=>8];
}
function abort(int $status,string $message): never {
    throw new RuntimeException($message,$status);
}
function audit(string $action,int $org,array $details=[]): void {
    $GLOBALS['ownedManageAudit'][]=[$action,$org,$details];
}
function validDate(string $date): bool {
    return \Queue\Validation\Appointment::date($date);
}
function validTime(string $time): bool {
    return \Queue\Validation\Appointment::time($time);
}
final class OwnedManageStatement extends PDOStatement {
    public array $params=[];
    public function __construct(private readonly OwnedManagePDO $pdo,public readonly string $sql) {}
    public function execute(?array $params=null): bool {
        $this->params=$params??[];
        $this->pdo->calls[]=$this;
        if($this->pdo->failWrite && (str_starts_with($this->sql,'UPDATE')||str_starts_with($this->sql,'INSERT')))
            throw new RuntimeException('Write failed',500);
        return true;
    }
    public function fetchColumn(int $column=0): mixed {
        if(str_starts_with($this->sql,'SELECT parent_id FROM organizations'))return $this->pdo->orgExists?$this->pdo->parent:false;
        if(str_starts_with($this->sql,'SELECT id FROM organizations'))return $this->pdo->orgExists?7:false;
        if(str_contains($this->sql,'organization_id=? AND (name=?'))return $this->pdo->duplicate?17:false;
        if(str_starts_with($this->sql,'SELECT id FROM service_types'))return $this->pdo->serviceExists?17:false;
        if(str_starts_with($this->sql,'SELECT 1 FROM bookings b'))return $this->pdo->futureBookings?1:false;
        if(str_starts_with($this->sql,'SELECT 1 FROM booking_payment_intents i'))return $this->pdo->futureHolds?1:false;
        if(str_starts_with($this->sql,'SELECT id FROM organization_breaks'))return $this->pdo->breakExists?21:false;
        return false;
    }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {
        if(str_starts_with($this->sql,'SELECT id,name,service_code,duration_minutes,fee_irr,active FROM service_types'))
            return $this->pdo->serviceExists?['id'=>17,'name'=>'Consultation','service_code'=>'SRV-001','duration_minutes'=>30,'fee_irr'=>150000,'active'=>$this->pdo->serviceActive]:false;
        return false;
    }
    public function rowCount(): int {return $this->pdo->breakExists?1:0;}
}
final class OwnedManagePDO extends PDO {
    public bool $orgExists=true,$serviceExists=true,$breakExists=true,$duplicate=false,$failWrite=false,$futureBookings=false,$futureHolds=false;
    public int $serviceActive=1;
    public mixed $parent=null;
    public array $calls=[],$events=[];
    private bool $active=false;
    public function __construct() {}
    public function prepare(string $sql,array $options=[]): PDOStatement|false {
        return new OwnedManageStatement($this,$sql);
    }
    public function lastInsertId(?string $name=null): string|false {return '37';}
    public function beginTransaction(): bool {
        $this->active=true;$this->events[]='begin';return true;
    }
    public function commit(): bool {
        $this->active=false;$this->events[]='commit';return true;
    }
    public function rollBack(): bool {
        $this->active=false;$this->events[]='rollback';return true;
    }
    public function inTransaction(): bool {return $this->active;}
}
$pdo=new OwnedManagePDO();
$db=new \Queue\Infrastructure\Database($pdo);
$services=new \Queue\Service\ServiceTypeManagementService($db);
$breaks=new \Queue\Service\OrganizationBreakManagementService($db);
$serviceInput=['name'=>' Consultation ','service_code'=>' srv-001 ','duration_minutes'=>'30','fee_irr'=>'150000'];
$breakInput=['title'=>' Lunch ','mode'=>'weekly','weekday'=>'2','start_time'=>'12:00','end_time'=>'12:30'];
$GLOBALS['ownedManageAllowed']=false;
foreach([
 static fn()=>$services->execute(7,'service_create',$serviceInput),
 static fn()=>$breaks->execute(7,'break_create',$breakInput)
] as $op) {
    try{$op();throw new RuntimeException('Unauthorized write succeeded');}
    catch(RuntimeException $e){checkOwnedManage($e->getCode()===403,'manager authorization');}
}
checkOwnedManage($pdo->calls===[] && $pdo->events===[],'role guard precedes SQL');
$GLOBALS['ownedManageAllowed']=true;
$services->execute(7,'service_create',$serviceInput);
checkOwnedManage(count($pdo->calls)===4 && $pdo->events===['begin','commit'],'service create and history are atomic');
checkOwnedManage($pdo->calls[0]->params===[7] && str_contains($pdo->calls[0]->sql,'FOR UPDATE'),'service tenant lock');
checkOwnedManage($pdo->calls[1]->params===[7,'Consultation','SRV-001','SRV-001',0],'scoped uniqueness');
checkOwnedManage($pdo->calls[2]->params===[7,'Consultation','SRV-001',30,150000],'scoped insert values');
checkOwnedManage($pdo->calls[3]->params===[7,37,null,'Consultation',null,'SRV-001',null,30,null,150000,null,1,'created',null,8],
    'initial service catalog state is recorded');
$pdo->calls=[];$pdo->events=[];$pdo->serviceActive=0;
$services->execute(7,'service_enable',['service_id'=>'17','reason'=>'بازگشایی خدمت']);
checkOwnedManage(count($pdo->calls)===4 && $pdo->calls[2]->params===[1,17,7] &&
    $pdo->calls[3]->params[12]==='enabled','enable scoped update and history');
$pdo->calls=[];$pdo->events=[];$pdo->serviceActive=1;
$services->execute(7,'service_edit',array_merge($serviceInput,['service_id'=>'17','fee_irr'=>'160000','reason'=>'اصلاح تعرفه خدمت']));
checkOwnedManage(count($pdo->calls)===5 && $pdo->calls[3]->params===['Consultation','SRV-001',30,160000,17,7] &&
    $pdo->calls[4]->params[12]==='updated','edit scoped update and before/after history');
$pdo->calls=[];$pdo->events=[];
$services->execute(7,'service_disable',['service_id'=>'17','reason'=>'توقف موقت خدمت']);
checkOwnedManage(count($pdo->calls)===6 && $pdo->calls[4]->params===[0,17,7] &&
    $pdo->calls[5]->params[12]==='disabled','disable records history after checking bookings and holds');
$pdo->calls=[];$pdo->events=[];$pdo->futureBookings=true;
try{$services->execute(7,'service_disable',['service_id'=>'17','reason'=>'توقف خدمت']);throw new RuntimeException('Service with future booking disabled');}
catch(RuntimeException $e){checkOwnedManage($e->getCode()===409,'future service booking prevents disable');}
checkOwnedManage($pdo->events===['begin','rollback'],'service disable denial rolls back');
$pdo->futureBookings=false;$pdo->calls=[];$pdo->events=[];$pdo->futureHolds=true;
try{$services->execute(7,'service_disable',['service_id'=>'17','reason'=>'توقف خدمت']);throw new RuntimeException('Service with payment hold disabled');}
catch(RuntimeException $e){checkOwnedManage($e->getCode()===409,'service payment hold prevents disable');}
checkOwnedManage($pdo->events===['begin','rollback'],'service hold denial rolls back');
$pdo->futureHolds=false;
$pdo->calls=[];$pdo->events=[];
$breaks->execute(7,'break_create',$breakInput);
checkOwnedManage(count($pdo->calls)===3 && $pdo->events===['begin','commit'],'break create transaction and locks');
checkOwnedManage($pdo->calls[2]->params===[7,2,null,'12:00','12:30','Lunch'],'break tenant insert');
checkOwnedManage($GLOBALS['ownedManageAudit'][count($GLOBALS['ownedManageAudit'])-1]===['organization.break_create',7,['break_id'=>37]],'break create audit');
$pdo->calls=[];$pdo->events=[];
$breaks->execute(7,'break_edit',array_merge($breakInput,['break_id'=>'21']));
checkOwnedManage(count($pdo->calls)===4 && $pdo->calls[3]->params===[2,null,'12:00','12:30','Lunch',21,7],'scoped break edit');
$pdo->calls=[];$pdo->events=[];
$breaks->execute(7,'break_delete',['break_id'=>'21']);
checkOwnedManage(count($pdo->calls)===3 && $pdo->calls[2]->params===[21,7],'scoped break removal');
$pdo->calls=[];$pdo->events=[];
try{$services->execute(7,'service_create',['name'=>'X','duration_minutes'=>'2','fee_irr'=>'4']);throw new RuntimeException('Invalid duration accepted');}
catch(RuntimeException $e){checkOwnedManage($e->getCode()===422,'duration bounds');}
checkOwnedManage($pdo->events===['begin','rollback'],'invalid service is rolled back');
$pdo->calls=[];$pdo->events=[];
try{$services->execute(7,'service_create',array_merge($serviceInput,['service_code'=>'BAD CODE']));throw new RuntimeException('Invalid service code accepted');}
catch(RuntimeException $e){checkOwnedManage($e->getCode()===422,'service code whitespace rejected');}
checkOwnedManage($pdo->events===['begin','rollback'],'invalid service code is rolled back');
$pdo->calls=[];$pdo->events=[];
try{$breaks->execute(7,'break_create',array_merge($breakInput,['start_time'=>'13:00']));throw new RuntimeException('Backwards break accepted');}
catch(RuntimeException $e){checkOwnedManage($e->getCode()===422,'break time ordering');}
checkOwnedManage($pdo->events===['begin','rollback'],'invalid break is rolled back');
$pdo->calls=[];$pdo->events=[];$pdo->parent=2;
$breaks->execute(7,'break_create',$breakInput);
checkOwnedManage(count($pdo->calls)===4 && $pdo->calls[1]->params===[2] && $pdo->calls[2]->params===[7],'parent and child locking');
$pdo->parent=null;$pdo->orgExists=false;$pdo->calls=[];$pdo->events=[];
foreach([
 static fn()=>$services->execute(7,'service_create',$serviceInput),
 static fn()=>$breaks->execute(7,'break_create',$breakInput)
] as $op) {
    $pdo->calls=[];$pdo->events=[];
    try{$op();throw new RuntimeException('Missing org accepted');}
    catch(RuntimeException $e){checkOwnedManage($e->getCode()===404,'missing org rejected');}
    checkOwnedManage($pdo->events===['begin','rollback'],'missing org rolled back');
}
$pdo->orgExists=true;$pdo->failWrite=true;
$audited=count($GLOBALS['ownedManageAudit']);
foreach([
 static fn()=>$services->execute(7,'service_create',$serviceInput),
 static fn()=>$breaks->execute(7,'break_create',$breakInput)
] as $op) {
    $pdo->calls=[];$pdo->events=[];
    try{$op();throw new RuntimeException('Write failure ignored');}
    catch(RuntimeException $e){checkOwnedManage($e->getCode()===500,'write failure propagated');}
    checkOwnedManage($pdo->events===['begin','rollback'] && !$pdo->inTransaction(),'write failure rolled back');
}
checkOwnedManage(count($GLOBALS['ownedManageAudit'])===$audited,'no audit after failed write');
echo "M03/M04 break and service management authorization, scoped writes, audits and rollback passed\n";
