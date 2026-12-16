<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/autoload.php';

function checkM20(bool $ok,string $why): void {
    if(!$ok)throw new RuntimeException('M20 owned subscription: '.$why);
}
$GLOBALS['allowM20Admin']=true;
$GLOBALS['m20Audit']=[];
function superadmin(): void {
    if(!$GLOBALS['allowM20Admin'])throw new RuntimeException('superadmin required',403);
}
function abort(int $status,string $message): never {
    throw new RuntimeException($message,$status);
}
function currentUser(): array {return ['id'=>8];}
function audit(string $action,?int $org,array $details=[]): void {
    $GLOBALS['m20Audit'][]=[$action,$org,$details];
}
final class M20Statement extends PDOStatement {
    public array $params=[];
    public function __construct(private M20FakePDO $pdo,public string $sql) {}
    public function execute(?array $params=null): bool {
        $this->params=$params??[];
        $this->pdo->calls[]=$this;
        if($this->pdo->failWrite && preg_match('/^(UPDATE|INSERT|DELETE)/',$this->sql))
            throw new RuntimeException('simulated failed subscription mutation',500);
        return true;
    }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {
        if(str_starts_with($this->sql,'SELECT * FROM subscription_payments'))return $this->pdo->paymentExists?[
            'id'=>17,'paid_at'=>'2026-12-01 09:00:00',
            'provider_reference'=>'VERIFY-1','amount_irr'=>1000,'status'=>'review'
        ]:false;
        if(str_contains($this->sql,'FROM subscription_payments p JOIN subscription_receipts'))return ['id'=>31,'organization_id'=>7];
        if(str_contains($this->sql,'FROM subscription_refunds r JOIN subscription_payments'))return ['id'=>41,'payment_id'=>31];
        return false;
    }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array{return [];}
    public function fetchColumn(int $column=0): mixed {
        if(str_starts_with($this->sql,'SELECT months FROM subscription_plans'))return $this->pdo->planExists?3:false;
        if(str_starts_with($this->sql,'SELECT organization_id FROM subscription_payments'))return $this->pdo->paymentExists?7:false;
        if(str_starts_with($this->sql,'SELECT COALESCE(SUM(amount_irr),0)'))return $this->pdo->priorRefund;
        if(str_starts_with($this->sql,'SELECT id FROM subscription_refunds'))return $this->pdo->duplicate?50:false;
        if(str_starts_with($this->sql,'SELECT id FROM organizations'))return $this->pdo->orgExists?7:false;
        return false;
    }
    public function rowCount(): int{return 1;}
}
final class M20FakePDO extends PDO {
    public array $calls=[],$events=[];
    public bool $failWrite=false,$planExists=true,$paymentExists=true,$orgExists=true,$duplicate=false;
    public int $priorRefund=200;
    private bool $active=false;
    public function __construct(){}
    public function prepare(string $sql,array $options=[]): PDOStatement|false {
        return new M20Statement($this,$sql);
    }
    public function lastInsertId(?string $name=null): string|false{return '37';}
    public function beginTransaction(): bool{$this->active=true;$this->events[]='begin';return true;}
    public function commit(): bool{$this->active=false;$this->events[]='commit';return true;}
    public function rollBack(): bool{$this->active=false;$this->events[]='rollback';return true;}
    public function inTransaction(): bool{return $this->active;}
}
$pdo=new M20FakePDO();
$db=new \Queue\Infrastructure\Database($pdo);
$repo=new \Queue\Repository\SubscriptionRecordsRepository($db);
$admin=new \Queue\Service\SubscriptionAdministrationService($db);
$planInput=['months'=>'3','price_irr'=>'250000','active'=>'1'];
$refundInput=['payment_id'=>'17','amount_irr'=>'250','external_reference'=>'BANK-REF-17',
              'reason'=>'Bank confirmation','confirmed_external'=>'1'];
$authorityInput=['payment_id'=>'17','authority'=>str_repeat('A',36),
                 'evidence'=>'Bank verified on portal','matched_provider_record'=>'1'];
$GLOBALS['allowM20Admin']=false;
foreach([
    fn()=>$repo->savePlan($planInput),
    fn()=>$repo->receipt(31,8,null),
    fn()=>$admin->recordRefund($refundInput),
    fn()=>$admin->attachAuthority($authorityInput)
] as $op) {
    try{$op();throw new RuntimeException('Unauthorized privileged action allowed');}
    catch(RuntimeException $e){checkM20($e->getCode()===403,'superadmin authorization');}
}
checkM20($pdo->calls===[] && $pdo->events===[],'authorization guard before SQL');
$repo->history(7,8);
checkM20($pdo->calls[0]->params===[7,8],'subscription history scoped to manager and organization');
$pdo->calls=[];
$record=$repo->receipt(31,8,7);
checkM20($record['id']===31 && $pdo->calls[0]->params===[31,7,8]
    && str_contains($pdo->calls[0]->sql,"u.role='manager'"),
    'subscription receipt forbids cross-tenant access');
$pdo->calls=[];
$refundReceipt=$repo->refundReceipt(41,8,7);
checkM20($refundReceipt['payment_id']===31 && $pdo->calls[0]->params===[41,7,8],
    'refund receipt tenant and manager restricted');
$GLOBALS['allowM20Admin']=true;
$pdo->calls=[];$pdo->events=[];
$repo->savePlan($planInput);
checkM20($pdo->events===['begin','commit'],'plan edit transaction');
checkM20($pdo->calls[0]->params===[3] && str_contains($pdo->calls[0]->sql,'FOR UPDATE'),'plan row lock');
checkM20($pdo->calls[1]->params===[250000,1,3],'plan mutation bound');
checkM20($GLOBALS['m20Audit'][0][0]==='subscription.plan_updated','atomic plan audit');
$pdo->calls=[];$pdo->events=[];
$admin->recordRefund($refundInput);
checkM20($pdo->events===['begin','commit'],'refund transaction');
checkM20($pdo->calls[0]->params===[17]
    && str_contains($pdo->calls[2]->sql,'FOR UPDATE'),'payment and tenant locks');
checkM20($pdo->calls[5]->params===[17,250,'BANK-REF-17','Bank confirmation',8],
    'refund amount, reference and actor stored with bound SQL');
checkM20($GLOBALS['m20Audit'][1][0]==='subscription.refund_recorded','refund audit');
$pdo->calls=[];$pdo->events=[];
$admin->attachAuthority($authorityInput);
checkM20($pdo->events===['begin','commit'],'authority transaction');
checkM20($pdo->calls[2]->params===[str_repeat('A',36),17]
    && str_contains($pdo->calls[2]->sql,"authority IS NULL"),
    'payment authority transition is conditional');
checkM20($GLOBALS['m20Audit'][2][0]==='subscription.authority_attached','authority audit');
foreach([
    [$admin,'recordRefund',['payment_id'=>'17','amount_irr'=>'900','external_reference'=>'BANK-REF-17','reason'=>'Bank confirmation','confirmed_external'=>'1'],409],
    [$admin,'recordRefund',array_merge($refundInput,['confirmed_external'=>'0']),422],
    [$admin,'attachAuthority',array_merge($authorityInput,['matched_provider_record'=>'0']),422],
    [$repo,'savePlan',['months'=>'2','price_irr'=>'1000'],422]
] as [$service,$method,$input,$code]) {
    $pdo->events=[];
    try{$service->$method($input);throw new RuntimeException('invalid change accepted');}
    catch(RuntimeException $e){checkM20($e->getCode()===$code,'refund/authority/plan validation');}
    checkM20(!$pdo->inTransaction(),'no transaction left after rejection');
}
$pdo->failWrite=true;
$audited=count($GLOBALS['m20Audit']);
foreach([
    fn()=>$repo->savePlan($planInput),
    fn()=>$admin->recordRefund($refundInput),
    fn()=>$admin->attachAuthority($authorityInput)
] as $op){
    $pdo->events=[];
    try{$op();throw new RuntimeException('failed database update accepted');}
    catch(RuntimeException $e){checkM20($e->getCode()===500,'write failure propagated');}
    checkM20($pdo->events===['begin','rollback'],'write failure rollback');
}
checkM20(count($GLOBALS['m20Audit'])===$audited,'no audit after failed write');
$src=file_get_contents(dirname(__DIR__).'/src/Application/Service/SubscriptionAdministrationService.php');
checkM20(str_contains($src,'while($row=$rows->fetch(\PDO::FETCH_NUM))')
   && str_contains($src,'Cache-Control: no-store'),'CSV streams full rows as explicit download exception');
echo "M20 owned subscription plan, admin refund, authority and receipt contracts passed\n";
