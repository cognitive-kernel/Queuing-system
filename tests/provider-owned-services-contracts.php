<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/autoload.php';

function checkProviderOwned(bool $ok,string $why): void {
    if(!$ok)throw new RuntimeException('M04 owned provider services: '.$why);
}
$GLOBALS['providerAllowed']=true;
$GLOBALS['providerAudit']=[];
function requireManage(int $org): array {
    if(!$GLOBALS['providerAllowed'])throw new RuntimeException('Forbidden',403);
    return ['id'=>8];
}
function abort(int $status,string $message): never {
    throw new RuntimeException($message,$status);
}
function audit(string $action,int $org,array $details=[]): void {
    $GLOBALS['providerAudit'][]=[$action,$org,$details];
}
final class ProviderPolicyStatement extends PDOStatement {
    public array $params=[];
    public function __construct(private readonly ProviderPolicyPDO $pdo,public readonly string $sql) {}
    public function execute(?array $params=null): bool {
        $this->params=$params??[];
        $this->pdo->calls[]=$this;
        if($this->pdo->failWrite &&
           (str_starts_with($this->sql,'UPDATE')||str_starts_with($this->sql,'INSERT')))
            throw new RuntimeException('Write failed',500);
        return true;
    }
    public function fetchColumn(int $column=0): mixed {
        if(str_starts_with($this->sql,'SELECT id FROM organizations'))return $this->pdo->orgExists?7:false;
        if(str_starts_with($this->sql,'SELECT id FROM service_providers'))return $this->pdo->providerExists?11:false;
        if(str_starts_with($this->sql,'SELECT id FROM service_types'))return $this->pdo->serviceExists?13:false;
        if(str_starts_with($this->sql,'SELECT 1 FROM bookings b'))return $this->pdo->futureBookings?1:false;
        if(str_starts_with($this->sql,'SELECT 1 FROM booking_payment_intents i'))return $this->pdo->futureHolds?1:false;
        return false;
    }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {
        if(str_starts_with($this->sql,'SELECT fee_override_irr,active FROM provider_services'))
            return $this->pdo->providerServiceExists?['fee_override_irr'=>100000,'active'=>1]:false;
        return $this->pdo->caseExists?['id'=>29,'booking_id'=>39]:false;
    }
}
final class ProviderPolicyPDO extends PDO {
    public bool $orgExists=true,$providerExists=true,$serviceExists=true,$caseExists=true,$failWrite=false,$providerServiceExists=false;
    public bool $futureBookings=false,$futureHolds=false;
    public array $calls=[],$events=[];
    private bool $active=false;
    public function __construct() {}
    public function prepare(string $sql,array $options=[]): PDOStatement|false {
        return new ProviderPolicyStatement($this,$sql);
    }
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
$pdo=new ProviderPolicyPDO();
$db=new \Queue\Infrastructure\Database($pdo);
$contact=new \Queue\Service\ProviderAbsenceContactService($db);
$assignment=new \Queue\Service\ProviderServiceAssignmentService($db);
$note=['case_id'=>'29','contact_note'=>'  Contacted customer  '];
$service=['provider_id'=>'11','service_id'=>'13','fee_override_irr'=>'250000','active'=>'1'];
$GLOBALS['providerAllowed']=false;
foreach([static fn()=>$contact->record(7,$note),static fn()=>$assignment->save(7,$service)] as $op) {
    try{$op();throw new RuntimeException('Unauthorized call succeeded');}
    catch(RuntimeException $e){checkProviderOwned($e->getCode()===403,'role guard');}
}
checkProviderOwned($pdo->calls===[] && $pdo->events===[],'authorization precedes SQL');
$GLOBALS['providerAllowed']=true;
foreach([
 ['case_id'=>'0','contact_note'=>'Enough'],
 ['case_id'=>'29','contact_note'=>'x'],
 ['case_id'=>'29','contact_note'=>str_repeat('x',251)],
 ['case_id'=>[],'contact_note'=>'Enough'],
] as $input) {
    try{$contact->record(7,$input);throw new RuntimeException('Bad contact accepted');}
    catch(RuntimeException $e){checkProviderOwned($e->getCode()===422,'absence input rejected');}
    checkProviderOwned($pdo->calls===[],'invalid absence input has no SQL');
}
foreach([
 ['provider_id'=>'0','service_id'=>'13','fee_override_irr'=>'12','active'=>'1'],
 ['provider_id'=>'11','service_id'=>'0','fee_override_irr'=>'12','active'=>'1'],
 ['provider_id'=>'11','service_id'=>'13','fee_override_irr'=>'-1','active'=>'1'],
 ['provider_id'=>'11','service_id'=>'13','fee_override_irr'=>'1000000000001','active'=>'1'],
 ['provider_id'=>'11','service_id'=>'13','fee_override_irr'=>'12','active'=>'yes'],
 ['provider_id'=>[],'service_id'=>'13','fee_override_irr'=>'12','active'=>'1'],
] as $input) {
    try{$assignment->save(7,$input);throw new RuntimeException('Bad provider setting accepted');}
    catch(RuntimeException $e){checkProviderOwned($e->getCode()===422,'provider setting rejected');}
    checkProviderOwned($pdo->calls===[],'invalid provider input has no SQL');
}
$contact->record(7,$note);
checkProviderOwned(count($pdo->calls)===3 && $pdo->events===['begin','commit'],
    'absence organization lock, case lock and update');
checkProviderOwned($pdo->calls[0]->params===[7] &&
    str_contains($pdo->calls[0]->sql,'FOR UPDATE'),'absence tenant lock');
checkProviderOwned($pdo->calls[1]->params===[29,7] &&
    str_contains($pdo->calls[1]->sql,'organization_id=? FOR UPDATE'),'absence case scoped lock');
checkProviderOwned($pdo->calls[2]->params===['Contacted customer',29,7] &&
    str_contains($pdo->calls[2]->sql,'contacted_at=UTC_TIMESTAMP()'),'absence scoped update');
checkProviderOwned($GLOBALS['providerAudit'][0]===['provider_absence.contact',7,
    ['case_id'=>29,'booking_id'=>39,'note'=>'Contacted customer']],'absence audit');
$pdo->calls=[];$pdo->events=[];
$assignment->save(7,$service);
checkProviderOwned(count($pdo->calls)===6 && $pdo->events===['begin','commit'],
    'provider/service creation and history are atomic');
checkProviderOwned($pdo->calls[1]->params===[11,7] &&
    str_contains($pdo->calls[1]->sql,'organization_id=? FOR UPDATE'),'provider tenant isolation');
checkProviderOwned($pdo->calls[2]->params===[13,7] &&
    str_contains($pdo->calls[2]->sql,'organization_id=? FOR UPDATE'),'service tenant isolation');
checkProviderOwned($pdo->calls[3]->params===[11,13] &&
    str_contains($pdo->calls[3]->sql,'provider_services') && str_contains($pdo->calls[3]->sql,'FOR UPDATE'),
    'provider service row is locked before insert');
checkProviderOwned($pdo->calls[4]->params===[11,13,250000,1] &&
    str_starts_with($pdo->calls[4]->sql,'INSERT INTO provider_services'),'scoped initial rate');
checkProviderOwned($pdo->calls[5]->params===[7,11,13,null,250000,null,1,'created',null,8] &&
    str_starts_with($pdo->calls[5]->sql,'INSERT INTO provider_service_assignment_history'),
    'initial provider service state is recorded');
checkProviderOwned($GLOBALS['providerAudit'][1]===['provider_service.save',7,
    ['provider_id'=>11,'service_id'=>13,'previous_fee_override_irr'=>null,'fee_override_irr'=>250000,
     'previous_active'=>null,'active'=>1,'change_type'=>'created','reason'=>null]],'rate audit includes before/after');
$pdo->providerServiceExists=true;$pdo->calls=[];$pdo->events=[];
try{$assignment->save(7,['provider_id'=>'11','service_id'=>'13','fee_override_irr'=>'300000','active'=>'1']);throw new RuntimeException('Provider service edit without reason accepted');}
catch(RuntimeException $e){checkProviderOwned($e->getCode()===422,'provider service edit requires a reason');}
checkProviderOwned($pdo->events===['begin','rollback'] &&
    count(array_filter($pdo->calls,fn($c)=>str_starts_with($c->sql,'UPDATE provider_services')||str_starts_with($c->sql,'INSERT INTO provider_service_assignment_history')) )===0,
    'missing reason prevents provider service mutation');
$pdo->calls=[];$pdo->events=[];
$assignment->save(7,['provider_id'=>'11','service_id'=>'13','fee_override_irr'=>'','active'=>'0','reason'=>'توقف ارائه خدمت']);
checkProviderOwned(count($pdo->calls)===8,'disabling checks future bookings and holds then records history');
checkProviderOwned(str_contains($pdo->calls[4]->sql,'booking_provider_assignments') &&
    str_contains($pdo->calls[4]->sql,'b.provider_id') &&
    $pdo->calls[4]->params[0]===13 && $pdo->calls[4]->params[1]===7 &&
    $pdo->calls[4]->params[3]===11,'latest assignment and initial provider are protected');
checkProviderOwned(str_contains($pdo->calls[5]->sql,'capacity_reserved=1') &&
    $pdo->calls[5]->params[0]===13 && $pdo->calls[5]->params[1]===7 &&
    $pdo->calls[5]->params[2]===11,'unverified payment holds protect provider-service');
checkProviderOwned($pdo->calls[6]->params===[null,0,11,13] &&
    str_starts_with($pdo->calls[6]->sql,'UPDATE provider_services'),'existing provider service is updated');
checkProviderOwned($pdo->calls[7]->params===[7,11,13,100000,null,1,0,'updated','توقف ارائه خدمت',8],
    'provider service before/after and reason are retained');
$pdo->futureBookings=true;$pdo->calls=[];$pdo->events=[];
$previousAudits=count($GLOBALS['providerAudit']);
try{$assignment->save(7,['provider_id'=>'11','service_id'=>'13','fee_override_irr'=>'','active'=>'0']);
    throw new RuntimeException('Booked service incorrectly disabled');}
catch(RuntimeException $e){checkProviderOwned($e->getCode()===409,'confirmed future provider bookings block disable');}
checkProviderOwned($pdo->events===['begin','rollback'] &&
    count(array_filter($pdo->calls,fn($c)=>str_starts_with($c->sql,'INSERT INTO provider_services')))===0,
    'future-booking denial rolls back without write');
$pdo->futureBookings=false;$pdo->futureHolds=true;$pdo->calls=[];$pdo->events=[];
try{$assignment->save(7,['provider_id'=>'11','service_id'=>'13','fee_override_irr'=>'','active'=>'0']);
    throw new RuntimeException('Held service incorrectly disabled');}
catch(RuntimeException $e){checkProviderOwned($e->getCode()===409,'unresolved provider payment holds block disable');}
checkProviderOwned($pdo->events===['begin','rollback'] &&
    count(array_filter($pdo->calls,fn($c)=>str_starts_with($c->sql,'INSERT INTO provider_services')))===0,
    'held-payment denial rolls back without write');
checkProviderOwned(count($GLOBALS['providerAudit'])===$previousAudits,
    'refused deactivation creates no financial or audit mutation');
$pdo->futureHolds=false;
$pdo->caseExists=false;$pdo->calls=[];$pdo->events=[];
try{$contact->record(7,$note);throw new RuntimeException('Foreign absence case accepted');}
catch(RuntimeException $e){checkProviderOwned($e->getCode()===404,'absent or foreign case blocked');}
checkProviderOwned(count($pdo->calls)===2 && $pdo->events===['begin','rollback'],
    'case not found cannot update');
$pdo->caseExists=true;$pdo->serviceExists=false;$pdo->calls=[];$pdo->events=[];
try{$assignment->save(7,$service);throw new RuntimeException('Foreign service accepted');}
catch(RuntimeException $e){checkProviderOwned($e->getCode()===404,'foreign service blocked');}
checkProviderOwned(count($pdo->calls)===3 && $pdo->events===['begin','rollback'],
    'foreign service cannot insert');
$pdo->serviceExists=true;$pdo->failWrite=true;$pdo->calls=[];$pdo->events=[];
$service['reason']='اصلاح تعرفه ارائه‌دهنده';
$oldAudits=count($GLOBALS['providerAudit']);
foreach([static fn()=>$contact->record(7,$note),static fn()=>$assignment->save(7,$service)] as $op) {
    $pdo->calls=[];$pdo->events=[];
    try{$op();throw new RuntimeException('SQL error hidden');}
    catch(RuntimeException $e){checkProviderOwned($e->getCode()===500,'SQL failure propagated');}
    checkProviderOwned($pdo->events===['begin','rollback']&&!$pdo->inTransaction(),
        'atomic rollback on SQL error');
}
checkProviderOwned(count($GLOBALS['providerAudit'])===$oldAudits,'failed writes never audited');
echo "M04 absence/contact and provider pricing validation, tenant isolation, audit and rollback passed\n";
