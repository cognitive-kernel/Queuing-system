<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';

function checkM04Owned(bool $ok,string $why): void {
    if(!$ok)throw new RuntimeException('M04 owned resource/provider/specialty: '.$why);
}
$GLOBALS['allowM04Owner']=true;
$GLOBALS['m04Audit']=[];
function requireManage(int $org): array {
    if(!$GLOBALS['allowM04Owner'])throw new RuntimeException('forbidden',403);
    return ['id'=>8];
}
function abort(int $status,string $message): never {
    throw new RuntimeException($message,$status);
}
function audit(string $action,int $org,array $details=[]): void {
    $GLOBALS['m04Audit'][]=[$action,$org,$details];
}
function validDate(string $date): bool {
    return \Queue\Validation\Appointment::date($date);
}
function validTime(string $time): bool {
    return \Queue\Validation\Appointment::time($time);
}
final class M04OwnedStatement extends PDOStatement {
    public array $params=[];
    public function __construct(private M04OwnedPDO $pdo,public string $sql) {}
    public function execute(?array $params=null): bool {
        $this->params=$params??[];
        $this->pdo->calls[]=$this;
        if($this->pdo->failWrite && preg_match('/^(UPDATE|INSERT|DELETE)/',$this->sql))
            throw new RuntimeException('test SQL failure',500);
        return true;
    }
    public function fetchColumn(int $column=0): mixed {
        if(str_starts_with($this->sql,'SELECT id FROM organizations'))return $this->pdo->orgExists?7:false;
        if(str_contains($this->sql,'FROM bookings') && str_contains($this->sql,'resource_id='))return $this->pdo->future?1:false;
        if(str_contains($this->sql,'FROM bookings b') && str_contains($this->sql,'service_providers p') && str_contains($this->sql,'booking_provider_assignments') && str_contains($this->sql,'COALESCE('))return $this->pdo->future?1:false;
        if(str_starts_with($this->sql,'SELECT capacity FROM bookable_resources'))return 2;
        if(str_starts_with($this->sql,'SELECT active FROM bookable_resources'))return $this->pdo->resourceExists?1:false;
        if(str_starts_with($this->sql,'SELECT active FROM service_providers'))return $this->pdo->providerExists?1:false;
        if(str_starts_with($this->sql,'SELECT id FROM provider_specialties WHERE organization_id='))return $this->pdo->duplicate?17:false;
        if(str_starts_with($this->sql,'SELECT id FROM bookable_resources WHERE organization_id='))return $this->pdo->duplicate?17:false;
        if(str_starts_with($this->sql,'SELECT id FROM provider_specialties'))return $this->pdo->specialtyExists?17:false;
        if(str_starts_with($this->sql,'SELECT id FROM bookable_resources'))return $this->pdo->resourceExists?17:false;
        if(str_starts_with($this->sql,'SELECT id FROM service_providers'))return $this->pdo->providerExists?17:false;
        if(str_starts_with($this->sql,'SELECT id FROM service_types'))return $this->pdo->serviceExists?19:false;
        return false;
    }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {
        if(str_starts_with($this->sql,'SELECT active FROM provider_specialties'))return $this->pdo->specialtyExists?['active'=>1]:false;
        return false;
    }
    public function rowCount(): int {return 1;}
}
final class M04OwnedPDO extends PDO {
    public bool $orgExists=true,$providerExists=true,$resourceExists=true,$specialtyExists=true,$serviceExists=true,$duplicate=false,$future=false,$failWrite=false;
    public array $calls=[],$events=[];
    private bool $active=false;
    public function __construct() {}
    public function prepare(string $sql,array $options=[]): PDOStatement|false {
        return new M04OwnedStatement($this,$sql);
    }
    public function lastInsertId(?string $name=null): string|false {return '37';}
    public function beginTransaction(): bool {$this->events[]='begin';$this->active=true;return true;}
    public function commit(): bool {$this->events[]='commit';$this->active=false;return true;}
    public function rollBack(): bool {$this->events[]='rollback';$this->active=false;return true;}
    public function inTransaction(): bool {return $this->active;}
}
$pdo=new M04OwnedPDO();
$db=new \Queue\Infrastructure\Database($pdo);
$specialties=new \Queue\Service\ProviderSpecialtyManagementService($db);
$resources=new \Queue\Service\BookableResourceManagementService($db);
$providers=new \Queue\Service\ProviderManagementService($db);
$specialtyInput=['name'=>' Consultation '];
$resourceInput=['name'=>' Room 1 ','resource_type'=>'room','capacity'=>'2'];
$providerInput=['full_name'=>' Specialist ','job_title'=>'Consultant','location_label'=>'Room 1'];
$GLOBALS['allowM04Owner']=false;
foreach([
    fn()=>$specialties->execute(7,'specialty_create',$specialtyInput),
    fn()=>$resources->execute(7,'resource_create',$resourceInput),
    fn()=>$providers->execute(7,'provider_create',$providerInput),
] as $op) {
    try{$op();throw new RuntimeException('unauthorized mutation succeeded');}
    catch(RuntimeException $e){checkM04Owned($e->getCode()===403,'guard must reject anonymous manager');}
}
checkM04Owned($pdo->calls===[] && $pdo->events===[],'authorization must precede SQL');
$GLOBALS['allowM04Owner']=true;
foreach([
    [$specialties,'specialty_create',$specialtyInput,'INSERT INTO provider_specialties'],
    [$resources,'resource_create',$resourceInput,'INSERT INTO bookable_resources'],
    [$providers,'provider_create',$providerInput,'INSERT INTO service_providers']
] as [$service,$action,$input,$insertSql]) {
    $pdo->calls=[];$pdo->events=[];
    $service->execute(7,$action,$input);
    checkM04Owned($pdo->events===['begin','commit'],'successful mutation commits transaction');
    checkM04Owned($pdo->calls[0]->params===[7]&&str_contains($pdo->calls[0]->sql,'FOR UPDATE'),'tenant row lock');
    checkM04Owned(count(array_filter($pdo->calls,fn($c)=>str_contains($c->sql,$insertSql)))===1,'owned table insert');
    checkM04Owned(count($GLOBALS['m04Audit'])>0,'atomic audit after mutation');
}
$pdo->calls=[];$pdo->events=[];
$specialties->execute(7,'specialty_assign',['specialty_id'=>'17','provider_id'=>'17']);
checkM04Owned(count(array_filter($pdo->calls,fn($c)=>str_contains($c->sql,'provider_specialty_assignments') && $c->params===[7,17,17]))===1,'tenant scoped assignment');
$pdo->calls=[];$pdo->events=[];
$resources->execute(7,'resource_service_attach',['resource_id'=>'17','service_id'=>'19']);
checkM04Owned($pdo->events===['begin','commit'],'resource-service attachment commits atomically');
checkM04Owned(count(array_filter($pdo->calls,fn($c)=>str_contains($c->sql,'resource_services') && $c->params===[7,17,19]))===1,'tenant scoped resource-service attachment');
$attachHistory=array_values(array_filter($pdo->calls,fn($c)=>str_contains($c->sql,'resource_service_mapping_history')));
checkM04Owned(count($attachHistory)===1 && $attachHistory[0]->params===[7,17,19,null,8],
    'resource-service attachment records manager and initial mapping');
$pdo->calls=[];$pdo->events=[];
try{$resources->execute(7,'resource_service_detach',['resource_id'=>'17','service_id'=>'19']);throw new RuntimeException('Resource service detachment without reason accepted');}
catch(RuntimeException $e){checkM04Owned($e->getCode()===422,'resource service detachment requires a reason');}
checkM04Owned($pdo->events===['begin','rollback'] &&
    count(array_filter($pdo->calls,fn($c)=>str_starts_with($c->sql,'DELETE FROM resource_services')) )===0,
    'missing detach reason prevents mapping mutation');
$pdo->calls=[];$pdo->events=[];
$resources->execute(7,'resource_service_detach',['resource_id'=>'17','service_id'=>'19','reason'=>'تغییر نیاز خدمت']);
$detachHistory=array_values(array_filter($pdo->calls,fn($c)=>str_contains($c->sql,'resource_service_mapping_history')));
checkM04Owned($pdo->events===['begin','commit'] && count($detachHistory)===1
    && $detachHistory[0]->params===[7,17,19,'تغییر نیاز خدمت',8],
    'resource-service detachment records required reason and manager');
$pdo->future=true;$pdo->calls=[];$pdo->events=[];
foreach([
    fn()=>$resources->execute(7,'resource_disable',['resource_id'=>'17']),
    fn()=>$providers->execute(7,'provider_disable',['provider_id'=>'17'])
] as $op){
    $pdo->events=[];$pdo->calls=[];
    try{$op();throw new RuntimeException('future allocation mutated');}
    catch(RuntimeException $e){checkM04Owned($e->getCode()===409,'cannot disable with future reservations');}
    checkM04Owned($pdo->events===['begin','rollback'],'reservation conflict rolls back');
}
$pdo->future=false;
foreach([
    [$specialties,'specialty_create',['name'=>'  ']],
    [$resources,'resource_create',['name'=>'A','resource_type'=>'invalid','capacity'=>'2']],
    [$providers,'provider_create',['full_name'=>'']]
] as [$service,$action,$bad]){
    $pdo->events=[];
    try{$service->execute(7,$action,$bad);throw new RuntimeException('invalid mutation accepted');}
    catch(RuntimeException $e){checkM04Owned($e->getCode()===422,'invalid input rejected');}
    checkM04Owned($pdo->events===['begin','rollback'],'validation rollback');
}
$pdo->orgExists=false;
$pdo->calls=[];$pdo->events=[];
try{$providers->execute(7,'provider_create',$providerInput);throw new RuntimeException('nonexistent organization accepted');}
catch(RuntimeException $e){checkM04Owned($e->getCode()===404,'missing tenant fails safely');}
checkM04Owned($pdo->events===['begin','rollback'],'missing organization rollback');
$pdo->orgExists=true;$pdo->failWrite=true;
$audited=count($GLOBALS['m04Audit']);
foreach([
    fn()=>$specialties->execute(7,'specialty_create',$specialtyInput),
    fn()=>$resources->execute(7,'resource_create',$resourceInput),
    fn()=>$providers->execute(7,'provider_create',$providerInput)
] as $op){
    $pdo->events=[];
    try{$op();throw new RuntimeException('SQL failure accepted');}
    catch(RuntimeException $e){checkM04Owned($e->getCode()===500,'write exception surfaced');}
    checkM04Owned($pdo->events===['begin','rollback']&&!$pdo->inTransaction(),'failed SQL rollback');
}
checkM04Owned(count($GLOBALS['m04Audit'])===$audited,'no audit on rolled-back mutation');
echo "M04 owned specialty, provider and resource manager contracts passed\n";
