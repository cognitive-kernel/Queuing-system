<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/autoload.php';

function checkOperatorOwned(bool $ok,string $why): void {
    if(!$ok)throw new RuntimeException('M01/M09 owned services: '.$why);
}
$GLOBALS['operatorAllowed']=true;
$GLOBALS['operatorAudit']=[];
function requireManage(int $org): array {
    if(!$GLOBALS['operatorAllowed'])throw new RuntimeException('Forbidden',403);
    return ['id'=>8];
}
function abort(int $status,string $message): never {
    throw new RuntimeException($message,$status);
}
function audit(string $action,int $org,array $details=[]): void {
    $GLOBALS['operatorAudit'][]=[$action,$org,$details];
}
final class OperatorStatement extends PDOStatement {
    public array $params=[];
    public function __construct(private readonly OperatorPDO $pdo,public readonly string $sql) {}
    public function execute(?array $params=null): bool {
        $this->params=$params??[];
        $this->pdo->calls[]=$this;
        if($this->pdo->failWrite&&(str_starts_with($this->sql,'INSERT')||str_starts_with($this->sql,'DELETE')))
            throw new RuntimeException('Write failed',500);
        return true;
    }
    public function fetchColumn(int $column=0): mixed {
        return $this->pdo->orgExists?7:false;
    }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {
        if(!$this->pdo->userExists)return false;
        return ['id'=>11,'is_active'=>$this->pdo->active?1:0,
            'is_superadmin'=>$this->pdo->superadmin?1:0,'must_change_password'=>$this->pdo->mustChange?1:0];
    }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array {
        return [['user_id'=>11,'role'=>'reception','username'=>'operator','first_name'=>'A','last_name'=>'B']];
    }
}
final class OperatorPDO extends PDO {
    public bool $orgExists=true,$userExists=true,$active=true,$superadmin=false,$mustChange=false,$failWrite=false;
    public array $calls=[],$events=[];
    private bool $activeTx=false;
    public function __construct() {}
    public function prepare(string $sql,array $options=[]): PDOStatement|false {
        return new OperatorStatement($this,$sql);
    }
    public function beginTransaction(): bool {
        $this->activeTx=true;$this->events[]='begin';return true;
    }
    public function commit(): bool {
        $this->activeTx=false;$this->events[]='commit';return true;
    }
    public function rollBack(): bool {
        $this->activeTx=false;$this->events[]='rollback';return true;
    }
    public function inTransaction(): bool {return $this->activeTx;}
}
$pdo=new OperatorPDO();
$db=new \Queue\Infrastructure\Database($pdo);
$roles=new \Queue\Service\ReceptionOperatorRoleService($db);
$logo=new \Queue\Service\OrganizationLogoService($db);
$valid=['user_id'=>'11','role'=>'finance','operator_action'=>'grant'];
$GLOBALS['operatorAllowed']=false;
foreach([
 static fn()=>$roles->change(7,$valid),
 static fn()=>$roles->assigned(7),
 static fn()=>$logo->save(7,null),
] as $op) {
    try{$op();throw new RuntimeException('Unauthorized call accepted');}
    catch(RuntimeException $e){checkOperatorOwned($e->getCode()===403,'manager authorization');}
}
checkOperatorOwned($pdo->calls===[] && $pdo->events===[],'role guard precedes SQL');
$GLOBALS['operatorAllowed']=true;
foreach([
 ['user_id'=>'0','role'=>'finance','operator_action'=>'grant'],
 ['user_id'=>'8','role'=>'finance','operator_action'=>'grant'],
 ['user_id'=>'11','role'=>'manager','operator_action'=>'grant'],
 ['user_id'=>'11','role'=>'finance','operator_action'=>'delete'],
 ['user_id'=>[],'role'=>'finance','operator_action'=>'grant'],
] as $input) {
    try{$roles->change(7,$input);throw new RuntimeException('Bad role accepted');}
    catch(RuntimeException $e){checkOperatorOwned($e->getCode()===422,'bad operator input rejected');}
    checkOperatorOwned($pdo->calls===[],'invalid role must not query database');
}
$roles->change(7,$valid);
checkOperatorOwned(count($pdo->calls)===3 && $pdo->events===['begin','commit'],
    'authorized grant locks unit/account and writes once');
checkOperatorOwned($pdo->calls[0]->params===[7] &&
    str_contains($pdo->calls[0]->sql,'FOR UPDATE'),'unit row lock');
checkOperatorOwned($pdo->calls[1]->params===[11] &&
    str_contains($pdo->calls[1]->sql,'FOR UPDATE'),'operator row lock');
checkOperatorOwned($pdo->calls[2]->params===[7,11,'finance',8] &&
    str_contains($pdo->calls[2]->sql,'ON DUPLICATE KEY UPDATE'),'scoped role grant');
checkOperatorOwned($GLOBALS['operatorAudit'][0]===['reception.role.grant',7,['user_id'=>11,'role'=>'finance']],
    'grant audit');
$pdo->calls=[];$pdo->events=[];
$rows=$roles->assigned(7);
checkOperatorOwned(count($rows)===1 && $rows[0]['user_id']===11 &&
    count($pdo->calls)===1 && $pdo->calls[0]->params===[7] &&
    str_contains($pdo->calls[0]->sql,'WHERE a.organization_id=?'),'read scoped operator roles');
$pdo->calls=[];$pdo->events=[];
$roles->change(7,['user_id'=>'11','role'=>'reception','operator_action'=>'revoke']);
checkOperatorOwned(count($pdo->calls)===3 && $pdo->calls[2]->params===[7,11,'reception'] &&
    $pdo->events===['begin','commit'],'revoke scoped role and commit');
foreach(['userExists','active','superadmin','mustChange'] as $field){
    $pdo->$field=in_array($field,['superadmin','mustChange'],true);
    $pdo->calls=[];$pdo->events=[];
    try{$roles->change(7,$valid);throw new RuntimeException('Ineligible account accepted');}
    catch(RuntimeException $e){checkOperatorOwned($e->getCode()===422,'account eligibility check');}
    checkOperatorOwned($pdo->events===['begin','rollback'] && count($pdo->calls)===2,
        'ineligible role request rolled back');
    $pdo->$field=in_array($field,['userExists','active'],true);
}
$pdo->orgExists=false;$pdo->calls=[];$pdo->events=[];
try{$roles->change(7,$valid);throw new RuntimeException('Missing org accepted');}
catch(RuntimeException $e){checkOperatorOwned($e->getCode()===404,'missing unit denied');}
checkOperatorOwned($pdo->events===['begin','rollback'] && count($pdo->calls)===1,'missing unit rollback');
$pdo->orgExists=true;$pdo->failWrite=true;$pdo->calls=[];$pdo->events=[];
$audits=count($GLOBALS['operatorAudit']);
try{$roles->change(7,$valid);throw new RuntimeException('SQL write error ignored');}
catch(RuntimeException $e){checkOperatorOwned($e->getCode()===500,'write failure surfaced');}
checkOperatorOwned($pdo->events===['begin','rollback']&&!$pdo->inTransaction()
    &&count($GLOBALS['operatorAudit'])===$audits,'write failure rolls back without audit');
$pdo->calls=[];$pdo->events=[];
foreach([
 null,
 ['error'=>UPLOAD_ERR_NO_FILE],
 ['error'=>UPLOAD_ERR_OK,'size'=>1048577,'tmp_name'=>'/tmp/missing'],
 ['error'=>UPLOAD_ERR_OK,'size'=>0,'tmp_name'=>'/tmp/missing'],
 ['error'=>UPLOAD_ERR_OK,'size'=>1024,'tmp_name'=>'/tmp/not-an-http-upload'],
] as $upload) {
    try{$logo->save(7,$upload);throw new RuntimeException('Invalid upload accepted');}
    catch(RuntimeException $e){checkOperatorOwned($e->getCode()===422,'logo upload rejected before disk/SQL');}
}
checkOperatorOwned($pdo->calls===[] && $pdo->events===[],'bad logo must not access database');
echo "M09 operator role/tenant authorization, transactions and M01 upload validation passed\n";
