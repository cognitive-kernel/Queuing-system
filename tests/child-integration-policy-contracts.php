<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/autoload.php';

function checkChildPolicy(bool $ok,string $why): void {
    if(!$ok)throw new RuntimeException('M01 child integration policy: '.$why);
}
$GLOBALS['childPolicyAllowed']=true;
$GLOBALS['childPolicyAudit']=[];
function requireManage(int $org): array {
    if(!$GLOBALS['childPolicyAllowed'])throw new RuntimeException('Forbidden',403);
    return ['id'=>8];
}
function abort(int $status,string $message): never {
    throw new RuntimeException($message,$status);
}
function audit(string $action,int $org,array $details=[]): void {
    $GLOBALS['childPolicyAudit'][]=[$action,$org,$details];
}

final class ChildPolicyStatement extends PDOStatement {
    public array $params=[];
    public function __construct(private readonly ChildPolicyPDO $pdo,public readonly string $sql) {}
    public function execute(?array $params=null): bool {
        $this->params=$params??[];
        $this->pdo->calls[]=$this;
        if($this->pdo->failWrite && str_starts_with($this->sql,'INSERT'))throw new RuntimeException('Write failed',500);
        return true;
    }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {
        if(!$this->pdo->exists)return false;
        return ['parent_id'=>$this->pdo->contextParent,'sms_child_policy'=>'mixed','payment_child_policy'=>'mixed',
            'parent_sms_policy'=>'mixed','parent_payment_policy'=>'mixed'];
    }
    public function fetchColumn(int $column=0): mixed {
        return $this->pdo->exists?$this->pdo->lockParent:false;
    }
}
final class ChildPolicyPDO extends PDO {
    public bool $exists=true,$failWrite=false;
    public mixed $contextParent=null,$lockParent=null;
    public array $calls=[],$events=[];
    private bool $active=false;
    public function __construct() {}
    public function prepare(string $sql,array $options=[]): PDOStatement|false {
        return new ChildPolicyStatement($this,$sql);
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

$pdo=new ChildPolicyPDO();
$db=new \Queue\Infrastructure\Database($pdo);
$service=new \Queue\Service\ChildIntegrationPolicyService(
    $db,new \Queue\Repository\IntegrationPolicyRepository($db)
);
$valid=['sms_child_policy'=>'central','payment_child_policy'=>'independent'];
$GLOBALS['childPolicyAllowed']=false;
try{$service->save(7,$valid);throw new RuntimeException('Forbidden write accepted');}
catch(RuntimeException $e){checkChildPolicy($e->getCode()===403,'role denied');}
checkChildPolicy($pdo->calls===[] && $pdo->events===[],'role guard precedes SQL');
$GLOBALS['childPolicyAllowed']=true;
$pdo->contextParent=12;
try{$service->save(7,$valid);throw new RuntimeException('Child managed policy');}
catch(RuntimeException $e){checkChildPolicy($e->getCode()===403,'child cannot change integration policy');}
checkChildPolicy(count($pdo->calls)===1 && $pdo->events===[],'child denied before transaction');
$pdo->contextParent=null;
foreach([
 ['sms_child_policy'=>'wrong','payment_child_policy'=>'mixed'],
 ['sms_child_policy'=>'central','payment_child_policy'=>'inherit'],
 ['sms_child_policy'=>[],'payment_child_policy'=>'mixed'],
 ['sms_child_policy'=>'central'],
 []] as $input){
    $pdo->calls=[];$pdo->events=[];
    try{$service->save(7,$input);throw new RuntimeException('Invalid policy accepted');}
    catch(RuntimeException $e){checkChildPolicy($e->getCode()===422,'invalid child policy rejected');}
    checkChildPolicy(count($pdo->calls)===1 && $pdo->events===[],'invalid policy never writes');
}
$pdo->calls=[];$pdo->events=[];
$service->save(7,$valid);
checkChildPolicy(count($pdo->calls)===3,'context read, tenant row lock, upsert');
checkChildPolicy($pdo->calls[0]->params===[7] && str_contains($pdo->calls[0]->sql,'WHERE o.id=?'),'root scoped policy context');
checkChildPolicy($pdo->calls[1]->params===[7] && str_contains($pdo->calls[1]->sql,'FOR UPDATE'),'root row serialized');
checkChildPolicy($pdo->calls[2]->params===[7,'central','independent'] && str_contains($pdo->calls[2]->sql,'ON DUPLICATE KEY UPDATE'),'scoped policy upsert');
checkChildPolicy($pdo->events===['begin','commit'] &&
    $GLOBALS['childPolicyAudit']===[['organization.integration_policy',7,['sms'=>'central','payment'=>'independent']]],
    'audit and commit atomic');
$pdo->lockParent=42;$pdo->calls=[];$pdo->events=[];
try{$service->save(7,$valid);throw new RuntimeException('Concurrent reparent accepted');}
catch(RuntimeException $e){checkChildPolicy($e->getCode()===403,'concurrent reparent denied after lock');}
checkChildPolicy(count($pdo->calls)===2 && $pdo->events===['begin','rollback'],'race cannot upsert');
$pdo->lockParent=null;$pdo->exists=false;$pdo->calls=[];$pdo->events=[];
try{$service->save(7,$valid);throw new RuntimeException('Missing org accepted');}
catch(RuntimeException $e){checkChildPolicy($e->getCode()===404,'missing org rejected');}
checkChildPolicy($pdo->events===[] && count($pdo->calls)===1,'missing org never mutates');
$pdo->exists=true;$pdo->failWrite=true;$pdo->calls=[];$pdo->events=[];
try{$service->save(7,$valid);throw new RuntimeException('Write failure ignored');}
catch(RuntimeException $e){checkChildPolicy($e->getCode()===500,'write failure propagated');}
checkChildPolicy($pdo->events===['begin','rollback'] && !$pdo->inTransaction() &&
    count($GLOBALS['childPolicyAudit'])===1,'rollback without false audit');
echo "M01 root-only integration policy validation, race lock, audit and rollback passed\n";
