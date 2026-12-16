<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/autoload.php';

function checkOwnedAccountDisplay(bool $condition,string $message): void
{
    if(!$condition)throw new RuntimeException('M10/M13: '.$message);
}
$GLOBALS['allowOwnedManager']=true;
$GLOBALS['ownedAudit']=[];
function requireManage(int $org): array
{
    if(!$GLOBALS['allowOwnedManager'])throw new RuntimeException('forbidden',403);
    return ['id'=>8];
}
function abort(int $status,string $message): never
{
    throw new RuntimeException($message,$status);
}
function audit(string $action,int $org,array $details=[]): void
{
    $GLOBALS['ownedAudit'][]=[$action,$org,$details];
}
final class AccountDisplayStatement extends PDOStatement
{
    public array $parameters=[];
    public function __construct(private AccountDisplayPDO $pdo,public string $sql){}
    public function execute(?array $params=null): bool
    {
        $this->parameters=$params??[];
        $this->pdo->calls[]=$this;
        if($this->pdo->failWrite && preg_match('/^(UPDATE|INSERT|DELETE)/',$this->sql))
            throw new RuntimeException('write failed',500);
        return true;
    }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed
    {
        if(str_starts_with($this->sql,'SELECT parent_id FROM organizations'))
            return ['parent_id'=>$this->pdo->parent];
        return false;
    }
    public function fetchColumn(int $column=0): mixed
    {
        if(str_starts_with($this->sql,'SELECT child_policy FROM reception_account_policies'))
            return $this->pdo->policy;
        if(str_starts_with($this->sql,'SELECT id FROM organizations'))
            return $this->pdo->orgExists?7:false;
        if(str_starts_with($this->sql,'SELECT id FROM service_providers'))
            return $this->pdo->providerExists?13:false;
        if(str_starts_with($this->sql,'SELECT id FROM queue_displays'))
            return $this->pdo->displayExists?21:false;
        if(str_starts_with($this->sql,'SELECT id FROM reception_payment_accounts WHERE organization_id'))
            return $this->pdo->duplicate?17:false;
        if(str_starts_with($this->sql,'SELECT id FROM reception_payment_accounts'))
            return $this->pdo->accountExists?17:false;
        return false;
    }
    public function rowCount(): int {return $this->pdo->displayExists?1:0;}
}
final class AccountDisplayPDO extends PDO
{
    public array $calls=[],$events=[];
    public bool $failWrite=false,$orgExists=true,$providerExists=true,$displayExists=true,$accountExists=true,$duplicate=false;
    public mixed $parent=null;
    public string $policy='independent';
    private bool $active=false;
    public function __construct(){}
    public function prepare(string $sql,array $options=[]): PDOStatement|false
    {
        return new AccountDisplayStatement($this,$sql);
    }
    public function lastInsertId(?string $name=null): string|false{return '37';}
    public function beginTransaction(): bool{$this->active=true;$this->events[]='begin';return true;}
    public function commit(): bool{$this->active=false;$this->events[]='commit';return true;}
    public function rollBack(): bool{$this->active=false;$this->events[]='rollback';return true;}
    public function inTransaction(): bool{return $this->active;}
}
$pdo=new AccountDisplayPDO();
$db=new \Queue\Infrastructure\Database($pdo);
$accounts=new \Queue\Service\ReceptionAccountManagementService($db);
$displays=new \Queue\Service\QueueDisplayManagementService($db);
$accountInput=['method'=>'transfer','label'=>'Customer account','destination'=>'ab - 123'];
$displayInput=['display_title'=>'Main queue','display_mode'=>'single','refresh_seconds'=>'5',
    'slide_seconds'=>'10','announcement_seconds'=>'8','providers'=>['13']];
$GLOBALS['allowOwnedManager']=false;
foreach([
    static fn()=>$accounts->execute(7,'account_create',$accountInput),
    static fn()=>$displays->create(7,$displayInput)
] as $op){
    try{$op();throw new RuntimeException('unauthorized succeeded');}
    catch(RuntimeException $e){checkOwnedAccountDisplay($e->getCode()===403,'authorization guard');}
}
checkOwnedAccountDisplay($pdo->calls===[] && $pdo->events===[],'authorization before SQL');

$GLOBALS['allowOwnedManager']=true;
$accounts->execute(7,'account_create',$accountInput);
checkOwnedAccountDisplay($pdo->events===['begin','commit'],'account transaction');
checkOwnedAccountDisplay($pdo->calls[3]->parameters===[7,'transfer','AB123'],'normalized, tenant-scoped uniqueness');
checkOwnedAccountDisplay($pdo->calls[4]->parameters===[7,'transfer','Customer account','AB123'],'scoped account insert');
checkOwnedAccountDisplay($GLOBALS['ownedAudit'][0]===['reception.account_create',7,['account_id'=>37]],'account audit');

$pdo->calls=[];$pdo->events=[];
$accounts->execute(7,'account_enable',['id'=>'17']);
checkOwnedAccountDisplay($pdo->calls[3]->parameters===[17,7]&&$pdo->calls[4]->parameters===[1,17,7],'activation scoped to tenant');
$pdo->calls=[];$pdo->events=[];
$accounts->execute(7,'account_policy',['policy'=>'mixed']);
checkOwnedAccountDisplay($pdo->calls[3]->parameters===[7,'mixed'] &&
    $pdo->events===['begin','commit'],'policy update and audit');

$pdo->parent=2;$pdo->policy='central';$pdo->calls=[];$pdo->events=[];
try{$accounts->execute(7,'account_create',$accountInput);throw new RuntimeException('central child update accepted');}
catch(RuntimeException $e){checkOwnedAccountDisplay($e->getCode()===403,'central policy guard');}
checkOwnedAccountDisplay($pdo->events===['begin','rollback'],'central guard rolls back');
$pdo->parent=null;$pdo->policy='independent';$pdo->calls=[];$pdo->events=[];
$token=$displays->create(7,$displayInput);
checkOwnedAccountDisplay(strlen($token)===64 && ctype_xdigit($token),'64-character unpredictable display token');
checkOwnedAccountDisplay($pdo->calls[0]->parameters===[7] &&
    str_contains($pdo->calls[0]->sql,'FOR UPDATE'),'display organization lock');
checkOwnedAccountDisplay($pdo->calls[1]->parameters===[13,7] &&
    str_contains($pdo->calls[1]->sql,'FOR UPDATE'),'active provider locked and tenant scoped');
checkOwnedAccountDisplay($pdo->calls[2]->parameters[0]===7 &&
    $pdo->calls[2]->parameters[2]===hash('sha256',$token),'only display token hash is stored');
checkOwnedAccountDisplay($pdo->calls[3]->parameters===[37,'13',0],'display provider association');
checkOwnedAccountDisplay($pdo->events===['begin','commit'],'display create commit');
$pdo->calls=[];$pdo->events=[];
$displays->update(7,array_merge($displayInput,['display_id'=>'21']));
checkOwnedAccountDisplay($pdo->calls[1]->parameters===[21,7] &&
    str_contains($pdo->calls[1]->sql,'FOR UPDATE'),'display update row lock');
checkOwnedAccountDisplay($pdo->calls[3]->parameters===['Main queue','single',5,10,8,21,7],
    'display update scoped without rotating token');
checkOwnedAccountDisplay($pdo->events===['begin','commit'],'display update commit');
$pdo->calls=[];$pdo->events=[];
$displays->revoke(7,21);
checkOwnedAccountDisplay($pdo->calls[1]->parameters===[21,7] &&
    $pdo->events===['begin','commit'],'display revoke tenant scoped');
$pdo->calls=[];$pdo->events=[];
foreach([
    ['display_title'=>'X','display_mode'=>'grid','refresh_seconds'=>'1','slide_seconds'=>'10','providers'=>['13']],
    array_merge($displayInput,['providers'=>['13','13']]),
    array_merge($displayInput,['providers'=>['-1']]),
    array_merge($displayInput,['display_mode'=>'single','providers'=>['13','14']]),
] as $bad){
    $pdo->calls=[];$pdo->events=[];
    try{$displays->create(7,$bad);throw new RuntimeException('invalid display accepted');}
    catch(RuntimeException $e){checkOwnedAccountDisplay($e->getCode()===422,'display validation');}
    checkOwnedAccountDisplay($pdo->calls===[] && $pdo->events===[],'validate before SQL');
}
$pdo->calls=[];$pdo->events=[];$pdo->providerExists=false;
try{$displays->create(7,$displayInput);throw new RuntimeException('foreign provider accepted');}
catch(RuntimeException $e){checkOwnedAccountDisplay($e->getCode()===422,'provider tenant guard');}
checkOwnedAccountDisplay($pdo->events===['begin','rollback'],'invalid provider rollback');
$pdo->providerExists=true;$pdo->calls=[];$pdo->events=[];$pdo->failWrite=true;
$audited=count($GLOBALS['ownedAudit']);
foreach([
    static fn()=>$accounts->execute(7,'account_create',$accountInput),
    static fn()=>$displays->create(7,$displayInput)
] as $op){
    $pdo->calls=[];$pdo->events=[];
    try{$op();throw new RuntimeException('failed SQL mutation succeeded');}
    catch(RuntimeException $e){checkOwnedAccountDisplay($e->getCode()===500,'write failure surfaced');}
    checkOwnedAccountDisplay($pdo->events===['begin','rollback']&&!$pdo->inTransaction(),'write rollback');
}
checkOwnedAccountDisplay(count($GLOBALS['ownedAudit'])===$audited,'no audit on failure');
echo "M10/M13 owned payment account and queue display mutation contracts passed\n";
