<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/autoload.php';

function checkDiscountPolicy(bool $ok,string $why): void {
    if(!$ok)throw new RuntimeException('M09 discount policy: '.$why);
}
$GLOBALS['policyAllowed']=true;
$GLOBALS['policyAudit']=[];
function requireManage(int $org): array {
    if(!$GLOBALS['policyAllowed'])throw new RuntimeException('Forbidden',403);
    return ['id'=>8];
}
function abort(int $status,string $message): never {
    throw new RuntimeException($message,$status);
}
function audit(string $action,int $org,array $details=[]): void {
    $GLOBALS['policyAudit'][]=[$action,$org,$details];
}

final class DiscountPolicyStatement extends PDOStatement {
    public array $params=[];
    public function __construct(private readonly DiscountPolicyPDO $pdo,public readonly string $sql) {}
    public function execute(?array $params=null): bool {
        $this->params=$params??[];
        $this->pdo->calls[]=$this;
        if($this->pdo->failWrite && str_starts_with($this->sql,'INSERT'))throw new RuntimeException('Write failed',500);
        return true;
    }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {
        return $this->pdo->orgExists?['parent_id'=>null]:false;
    }
    public function fetchColumn(int $column=0): mixed {
        if(str_starts_with($this->sql,'SELECT id FROM organizations'))return $this->pdo->orgExists?7:false;
        return 'independent';
    }
}
final class DiscountPolicyPDO extends PDO {
    public array $calls=[];
    public bool $orgExists=true,$failWrite=false;
    public array $events=[];
    private bool $active=false;
    public function __construct() {}
    public function prepare(string $sql,array $options=[]): PDOStatement|false {
        return new DiscountPolicyStatement($this,$sql);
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

$pdo=new DiscountPolicyPDO();
$service=new \Queue\Service\ReceptionDiscountPolicyService(new \Queue\Infrastructure\Database($pdo));
$valid=['max_percent'=>'40','direct_percent'=>'10'];
$GLOBALS['policyAllowed']=false;
try{$service->save(7,$valid);throw new RuntimeException('Forbidden write accepted');}
catch(RuntimeException $e){checkDiscountPolicy($e->getCode()===403,'manager authorization');}
checkDiscountPolicy($pdo->calls===[] && $pdo->events===[],'role guard precedes SQL/transaction');
$GLOBALS['policyAllowed']=true;
foreach([
 ['max_percent'=>'-1','direct_percent'=>'0'],
 ['max_percent'=>'101','direct_percent'=>'0'],
 ['max_percent'=>'10','direct_percent'=>'11'],
 ['max_percent'=>'40','direct_percent'=>'-1'],
 ['max_percent'=>'40','direct_percent'=>'101'],
 ['max_percent'=>'4.5','direct_percent'=>'1'],
 ['max_percent'=>[],'direct_percent'=>'1'],
 ['max_percent'=>'','direct_percent'=>'1'],
] as $input){
    try{$service->save(7,$input);throw new RuntimeException('Invalid cap accepted');}
    catch(RuntimeException $e){checkDiscountPolicy($e->getCode()===422,'percentage bounds rejected');}
    checkDiscountPolicy($pdo->calls===[] && $pdo->events===[],'invalid input must not touch database');
}
$service->save(7,$valid);
checkDiscountPolicy(count($pdo->calls)===4,'organization context, tenant lock, account policy lock and upsert');
checkDiscountPolicy($pdo->calls[0]->params===[7] && str_contains($pdo->calls[0]->sql,'organizations WHERE id=?'),'tenant read bound');
checkDiscountPolicy($pdo->calls[1]->params===[7] && str_contains($pdo->calls[1]->sql,'FOR UPDATE'),'organization lock');
checkDiscountPolicy($pdo->calls[2]->params===[7] && str_contains($pdo->calls[2]->sql,'FOR UPDATE'),'account policy lock');
checkDiscountPolicy($pdo->calls[3]->params===[7,40,10] && str_contains($pdo->calls[3]->sql,'ON DUPLICATE KEY UPDATE'),'scoped upsert');
checkDiscountPolicy($pdo->events===['begin','commit'] && $GLOBALS['policyAudit']===[['reception.discount_policy',7,['max_percent'=>40,'direct_percent'=>10]]],'audit and commit');
$pdo->orgExists=false;$pdo->calls=[];$pdo->events=[];
try{$service->save(7,$valid);throw new RuntimeException('Missing org accepted');}
catch(RuntimeException $e){checkDiscountPolicy($e->getCode()===404,'missing organization denied');}
checkDiscountPolicy(count($pdo->calls)===1 && $pdo->events===['begin','rollback'],'missing org rolled back without writing');
$pdo->orgExists=true;$pdo->failWrite=true;$pdo->calls=[];$pdo->events=[];
try{$service->save(7,$valid);throw new RuntimeException('Write failure swallowed');}
catch(RuntimeException $e){checkDiscountPolicy($e->getCode()===500,'write failure propagated');}
checkDiscountPolicy($pdo->events===['begin','rollback'] && !$pdo->inTransaction(),'write failure rolled back');
checkDiscountPolicy(count($GLOBALS['policyAudit'])===1,'failed write never audited');
echo "M09 discount policy role, bounds, tenant locks, scoped upsert, audit and rollback passed\n";
