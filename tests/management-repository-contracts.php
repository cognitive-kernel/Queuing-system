<?php
declare(strict_types=1);
// Owned PSR-4 repository tests run without a real MySQL server or external integrations.
require dirname(__DIR__).'/src/autoload.php';
function mustManagement(bool $ok,string $why): void{if(!$ok)throw new RuntimeException('Management repository: '.$why);}
$GLOBALS['allow_manage']=true;$GLOBALS['allow_admin']=true;
function requireManage(int $org): array{if(!$GLOBALS['allow_manage'])throw new RuntimeException('Forbidden',403);return ['id'=>1];}
function superadmin(): array{if(!$GLOBALS['allow_admin'])throw new RuntimeException('Forbidden',403);return ['id'=>1];}
function abort(int $status,string $msg):never{throw new RuntimeException($msg,$status);}
function validDate(string $date): bool{return \Queue\Validation\Appointment::date($date);}
function validTime(string $time): bool{return \Queue\Validation\Appointment::time($time);}
function audit(string $action,int $org,array $data=[]):void {$GLOBALS['audit_log'][]=[$action,$org,$data];}
final class ManagementStatement extends PDOStatement{
 public function __construct(private ManagementPDO $pdo,private string $sql){}
 public function execute(?array $params=null):bool {$this->pdo->calls[]=['sql'=>$this->sql,'params'=>$params??[]];return true;}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return array_shift($this->pdo->many)??[];}
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return array_shift($this->pdo->one)??false;}
 public function fetchColumn(int $column=0):mixed{return array_shift($this->pdo->columns)??1;}
}
final class ManagementPDO extends PDO{
 public array $calls=[],$many=[],$one=[],$columns=[];
 public bool $transaction=false;
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):PDOStatement|false{return new ManagementStatement($this,$sql);}
 public function beginTransaction():bool{$this->transaction=true;return true;}
 public function commit():bool{$this->transaction=false;return true;}
 public function rollBack():bool{$this->transaction=false;return true;}
 public function inTransaction():bool{return $this->transaction;}
 public function lastInsertId(?string $name=null):string|false{return '42';}
}
$pdo=new ManagementPDO();$db=new \Queue\Infrastructure\Database($pdo);
$managed=new \Queue\Repository\ManagedBookingsRepository($db);
$GLOBALS['allow_manage']=false;
try{$managed->forOrganization(12);throw new RuntimeException('manager bypass');}catch(RuntimeException $e){mustManagement($e->getCode()===403,'manager guard');}
mustManagement(count($pdo->calls)===0,'unauthorized manager reads no SQL');
$GLOBALS['allow_manage']=true;
$managed->forOrganization(12);$statement=end($pdo->calls);
mustManagement($statement['params'][0]===12&&str_contains($statement['sql'],"b.status='confirmed'")&&str_contains($statement['sql'],'LIMIT 100'),'confirmed bookings bounded and tenant scoped');
mustManagement($statement['params'][1]===(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d'),'bookings use Tehran business date');
$specialties=new \Queue\Repository\ProviderSpecialtiesRepository($db);
$specialties->managed(12);$specialties->assignments(12);
mustManagement(end($pdo->calls)['params']===[12]&&str_contains(end($pdo->calls)['sql'],'p.organization_id=a.organization_id'),'specialties restricted to one unit');
$integration=new \Queue\Repository\IntegrationsRepository($db);
$defaults=$integration->settings(12);
mustManagement($defaults['sms_provider']==='inherit'&&$defaults['payment_saved']===0,'safe integration defaults');
$integration->persist(12,['inherit','','inherit','inherit',30,null,null]);
mustManagement(!$pdo->inTransaction(),'integrations commit');
mustManagement(str_contains(end($pdo->calls)['sql'],'payment_secret=COALESCE'),'empty secret retains previous credential');
$tariffs=new \Queue\Repository\TariffsRepository($db);
$tariffs->applicable(12,'2026-12-16');mustManagement(end($pdo->calls)['params']===[12,'2026-12-16','2026-12-16'],'historical tariff date is bound');
$tariffs->forManagement(12);mustManagement(str_contains(end($pdo->calls)['sql'],'LIMIT 100'),'management tariffs bounded');
try{$tariffs->create(12,['valid_from'=>'2027-01-01','valid_to'=>'2027-01-31','start'=>'12:00','end'=>'11:00','fee'=>100]);throw new RuntimeException('invalid fee date permitted');}
catch(RuntimeException $e){mustManagement($e->getCode()===422,'invalid tariff rejected');}
mustManagement(!$pdo->inTransaction(),'invalid tariff never starts transaction');
$tariffs->create(12,['valid_from'=>'2027-01-01','valid_to'=>'2027-01-31','start'=>'10:00','end'=>'11:00','fee'=>100]);
mustManagement(!$pdo->inTransaction()&&end($pdo->calls)['params']===[12,'2027-01-01','2027-01-31',null,'10:00','11:00',100],'valid tariff persisted transactionally');
$administration=new \Queue\Repository\AdministrationRepository($db);
$GLOBALS['allow_admin']=false;$pdo->calls=[];
try{$administration->flipOrganizationStatus(12);throw new RuntimeException('admin bypass');}
catch(RuntimeException $e){mustManagement($e->getCode()===403,'superadmin guard');}
mustManagement(count($pdo->calls)===0,'no unauthorized administration update');
$GLOBALS['allow_admin']=true;
$administration->insertOrganization('Org','org',0);
mustManagement(end($pdo->calls)['params']===[null,'Org','org'],'root organization insert');
$administration->insertManagerAccount('username','First','Last','hash');
$administration->assignManager(42,12);
$administration->flipOrganizationStatus(12);
mustManagement(end($pdo->calls)['params']===[12]&&str_contains(end($pdo->calls)['sql'],'manual_enabled'),'admin status flips preserve manual flag');
echo "M01/M04/M06/M19 management, tenant, credential, tariff and admin repository contracts passed\n";

$pdo=new ManagementPDO();
$database=new \Queue\Infrastructure\Database($pdo);
foreach ([
    new \Queue\Repository\ProvidersRepository($database),
    new \Queue\Repository\ProviderServicesRepository($database),
    new \Queue\Repository\BookableResourcesRepository($database),
] as $repo) {
    foreach (get_class_methods($repo) as $method) {
        if (in_array($method,['__construct','fromCurrentConnection'],true)) continue;
        $before=count($pdo->calls);
        $GLOBALS['allow_manage']=false;
        try {
            $repo->$method(12);
            throw new RuntimeException("Missing role check for $method");
        } catch (RuntimeException $error) {
            mustManagement($error->getCode()===403 && count($pdo->calls)===$before,$method);
        }
        $GLOBALS['allow_manage']=true;
        $repo->$method(12);
        $call=end($pdo->calls);
        mustManagement($call['params'][0]===12 && str_contains($call['sql'],'organization_id=?')
            && substr_count($call['sql'],'?')===count($call['params']),$method);
        if ($method==='providerAbsenceCases') {
            mustManagement(str_contains($call['sql'],'p.organization_id=c.organization_id'),'case provider scope');
        }
    }
}
mustManagement(count($pdo->calls)===13,'all M04 management queries including resource-service history');

$receptionRows=(new \Queue\Repository\ReceptionBookingListRepository($database))->forDate(12,'2026-12-19');
$call=end($pdo->calls);
mustManagement($call['params']===[12,'2026-12-19'],'reception booking parameters: '.var_export($call,true));
mustManagement(str_contains($call['sql'],'s.organization_id=?'),'reception booking organization scope: '.var_export($call,true));
mustManagement(str_contains($call['sql'],'s.slot_date=?'),'reception booking date scope: '.var_export($call,true));
mustManagement(str_contains($call['sql'],"b.status='confirmed'"),'reception booking status scope: '.var_export($call,true));
$accountRepo=new \Queue\Repository\ReceptionAccountRepository($database);
$allAccounts=$accountRepo->allForOrganization(12);
$call=end($pdo->calls);
mustManagement($call['params']===[12]&&str_contains($call['sql'],'WHERE organization_id=?')
    &&str_contains($call['sql'],'destination_identifier')&&str_contains($call['sql'],'ORDER BY label'),
    'manager reception accounts preserve existing organization-only list');
echo "M06 reception list and account queries use owned repositories\n";
