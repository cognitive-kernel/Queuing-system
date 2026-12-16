<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';

function checkM07(bool $ok, string $reason): void {
    if (!$ok) throw new RuntimeException('M07 settings: '.$reason);
}
$GLOBALS['settingsAllowed']=true;
$GLOBALS['settingsEvents']=[];
function requireManage(int $org): array {
    $GLOBALS['settingsEvents'][]=['auth',$org];
    if (!$GLOBALS['settingsAllowed']) throw new RuntimeException('Forbidden',403);
    return ['id'=>8];
}
function abort(int $status,string $message): never {
    throw new RuntimeException($message,$status);
}
function audit(string $action,int $org,array $context=[]): void {
    $GLOBALS['settingsEvents'][]=['audit',$action,$org,$context];
}

final class SettingsStatement extends PDOStatement {
    public array $parameters=[];
    public function __construct(private readonly SettingsPDO $pdo,public readonly string $sql) {}
    public function execute(?array $params=null): bool {
        $this->parameters=$params??[];
        $this->pdo->calls[]=$this;
        if ($this->pdo->failWrite && str_starts_with($this->sql,'INSERT')) throw new RuntimeException('Write failed',500);
        return true;
    }
    public function fetchColumn(int $column=0): mixed {
        if (str_starts_with($this->sql,'SELECT id FROM organizations')) return $this->pdo->exists?7:false;
        if (str_starts_with($this->sql,'SELECT minutes_before')) return 15;
        return false;
    }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array {
        return ['created'=>'template'];
    }
}
final class SettingsPDO extends PDO {
    public bool $exists=true,$failWrite=false;
    public array $calls=[];
    private bool $active=false;
    public function __construct() {}
    public function prepare(string $sql,array $options=[]): PDOStatement|false {
        return new SettingsStatement($this,$sql);
    }
    public function beginTransaction(): bool {
        $this->active=true;$GLOBALS['settingsEvents'][]=['begin'];return true;
    }
    public function commit(): bool {
        $this->active=false;$GLOBALS['settingsEvents'][]=['commit'];return true;
    }
    public function inTransaction(): bool { return $this->active; }
    public function rollBack(): bool {
        $this->active=false;$GLOBALS['settingsEvents'][]=['rollback'];return true;
    }
}
$pdo=new SettingsPDO();
$db=new \Queue\Infrastructure\Database($pdo);
$sms=new \Queue\Service\SmsTemplatesService(new \Queue\Repository\SmsTemplatesRepository($db));
$reminder=new \Queue\Service\ReminderSettingsService(new \Queue\Repository\ReminderSettingsRepository($db));

checkM07($reminder->minutes(7)===15 && $pdo->calls[0]->parameters===[7] &&
 str_contains($pdo->calls[0]->sql,'organization_id=?'),'Reminder read is tenant-scoped');
$pdo->calls=[];
checkM07($sms->forOrganization(7)===['created'=>'template'] &&
 $pdo->calls[0]->parameters===[7] &&
 str_contains($pdo->calls[0]->sql,'organization_id=?'),'Template read is tenant-scoped');
$GLOBALS['settingsAllowed']=false;$pdo->calls=[];
try { $reminder->save(7,15);throw new RuntimeException('Allowed invalid role'); }
catch(RuntimeException $e){checkM07($e->getCode()===403,'Denied reminder write');}
try { $sms->save(7,\Queue\Domain\NotificationTemplate::DEFAULTS);throw new RuntimeException('Allowed invalid role'); }
catch(RuntimeException $e){checkM07($e->getCode()===403,'Denied SMS write');}
checkM07($pdo->calls===[],'Unauthorized writes perform no SQL');
$GLOBALS['settingsAllowed']=true;
foreach ([-1,10081,'3.5',[],null] as $bad) {
 $pdo->calls=[];
 try {$reminder->save(7,$bad);throw new RuntimeException('Bad reminder accepted');}
 catch(RuntimeException $e){checkM07($e->getCode()===422,'Reminder validation');}
 checkM07($pdo->calls===[],'Invalid reminder performs no SQL');
}
$pdo->calls=[];$GLOBALS['settingsEvents']=[];
$reminder->save(7,'60');
checkM07(count($pdo->calls)===2 &&
 $pdo->calls[0]->parameters===[7] &&
 str_contains($pdo->calls[0]->sql,'FOR UPDATE') &&
 $pdo->calls[1]->parameters===[7,60] &&
 end($GLOBALS['settingsEvents'])===['commit'],'Reminder lock, upsert and commit');
checkM07(count(array_filter($GLOBALS['settingsEvents'],static fn($e)=>$e[0]==='audit'))===1,
 'Reminder audit once');
$pdo->exists=false;$pdo->calls=[];$GLOBALS['settingsEvents']=[];
try {$reminder->save(999,'30');throw new RuntimeException('Missing org accepted');}
catch(RuntimeException $e){checkM07($e->getCode()===404,'Missing org rejected');}
checkM07(count($pdo->calls)===1 && end($GLOBALS['settingsEvents'])===['rollback'],
 'Missing org cannot mutate reminders');
$pdo->exists=true;$pdo->failWrite=true;$pdo->calls=[];$GLOBALS['settingsEvents']=[];
try {$reminder->save(7,'60');throw new RuntimeException('SQL error hidden');}
catch(RuntimeException $e){checkM07($e->getCode()===500,'Reminder SQL error propagated');}
checkM07(end($GLOBALS['settingsEvents'])===['rollback']&&!$pdo->inTransaction(),
 'Reminder SQL failure rolled back');
$pdo->failWrite=false;
$templates=\Queue\Domain\NotificationTemplate::DEFAULTS;
foreach ([['created'=>'unsafe'],['created'=>[]],['created'=>'{unknown}'],['cancel'=>null]] as $bad) {
 $pdo->calls=[];
 try {$sms->save(7,array_replace($templates,$bad));throw new RuntimeException('Bad SMS accepted');}
 catch(RuntimeException $e){checkM07($e->getCode()===422,'Invalid template rejected');}
 checkM07($pdo->calls===[],'Invalid SMS does not mutate database');
}
$pdo->calls=[];$GLOBALS['settingsEvents']=[];
$sms->save(7,$templates);
checkM07(count($pdo->calls)===1+count($templates) &&
 $pdo->calls[0]->parameters===[7] && str_contains($pdo->calls[0]->sql,'FOR UPDATE') &&
 $pdo->calls[1]->parameters===[7,'reminder',$templates['reminder']] &&
 end($GLOBALS['settingsEvents'])===['commit'],'SMS writes scoped, ordered and committed');
checkM07(count(array_filter($GLOBALS['settingsEvents'],static fn($e)=>$e[0]==='audit'))===1,
 'SMS audit once');
$pdo->failWrite=true;$pdo->calls=[];$GLOBALS['settingsEvents']=[];
try {$sms->save(7,$templates);throw new RuntimeException('SMS failure hidden');}
catch(RuntimeException $e){checkM07($e->getCode()===500,'SMS error propagated');}
checkM07(end($GLOBALS['settingsEvents'])===['rollback']&&!$pdo->inTransaction(),
 'Partial SMS failure rolls back atomically');
echo "M07 notification settings role, validation, tenant-lock, audit and rollback passed\n";
