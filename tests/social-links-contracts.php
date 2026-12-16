<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/autoload.php';

function checkSocial(bool $value,string $message): void
{
    if (!$value) throw new RuntimeException('Social links: '.$message);
}
$GLOBALS['social_authorized']=true;
$GLOBALS['social_events']=[];
function abort(int $status,string $message): never
{
    throw new RuntimeException($message,$status);
}
function requireManage(int $org): array
{
    $GLOBALS['social_events'][]='role:'.$org;
    if (!$GLOBALS['social_authorized']) abort(403,'Tenant denied');
    return ['id'=>8];
}
function audit(string $action,int $org): void
{
    $GLOBALS['social_events'][]='audit:'.$action.':'.$org;
}
final class FakeSocialStatement extends PDOStatement
{
    private array $rows=[];
    public array $parameters=[];
    public function __construct(public readonly string $sql) {}
    public function execute(?array $params=null): bool
    {
        $this->parameters=$params??[];
        $GLOBALS['social_events'][]='sql:'.$this->sql;
        if (str_starts_with($this->sql,'SELECT id FROM organizations')) {
            $this->rows=[$GLOBALS['social_tenant_exists'] ? ['id'=>7] : []];
        } elseif(str_starts_with($this->sql,'SELECT platform,url')) {
            $this->rows=[['instagram','https://instagram.com/demo'],['website','https://example.com/']];
        }
        return true;
    }
    public function fetchColumn(int $column=0): mixed
    {
        return isset($this->rows[0][0]) ? $this->rows[0][0] :
            ($this->rows[0]['id']??false);
    }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array
    {
        if ($mode===PDO::FETCH_KEY_PAIR) {
            $result=[];
            foreach($this->rows as $row) $result[$row[0]]=$row[1];
            return $result;
        }
        return $this->rows;
    }
}
final class FakeSocialConnection extends PDO
{
    public array $statements=[];
    private bool $active=false;
    public function __construct() {}
    public function prepare(string $query,array $options=[]): PDOStatement|false
    {
        $s=new FakeSocialStatement($query);
        $this->statements[]=$s;
        return $s;
    }
    public function beginTransaction(): bool
    {
        $GLOBALS['social_events'][]='begin';
        $this->active=true;
        return true;
    }
    public function inTransaction(): bool {return $this->active;}
    public function commit(): bool
    {
        $GLOBALS['social_events'][]='commit';
        $this->active=false;
        return true;
    }
    public function rollBack(): bool
    {
        $GLOBALS['social_events'][]='rollback';
        $this->active=false;
        return true;
    }
}
$pdo=new FakeSocialConnection();
$service=new \Queue\Service\SocialLinksService(
    new \Queue\Repository\SocialLinksRepository(
        new \Queue\Infrastructure\Database($pdo)
    )
);
checkSocial(count($service->platforms())===12 && isset($service->platforms()['website']),
    'Platform list remains available to both book and manage views');
checkSocial($service->validate(['instagram'=>' https://instagram.com/demo ',
    'telegram'=>'https://t.me/demo','website'=>'https://example.com/'])===
    ['instagram'=>'https://instagram.com/demo','telegram'=>'https://t.me/demo','website'=>'https://example.com/'],
    'Known platforms are retained and whitespace trimmed');

foreach([
 ['instagram'=>'http://instagram.com/demo'],
 ['instagram'=>'https://evil.example/'],
 ['instagram'=>'https://user:pass@instagram.com/demo'],
 ['instagram'=>'https://instagram.com:444/demo'],
 ['instagram'=>'https://instagram.com/hello world'],
 ['instagram'=>['array']],
 ['website'=>'javascript:alert(1)'],
 ['telegram'=>'https://t.me@evil.example/demo'],
] as $input) {
    $caught=false;
    try {$service->validate($input);}catch(RuntimeException $exception){
        $caught=$exception->getCode()===422;
    }
    checkSocial($caught,'Reject unsafe platform URL and credentials before SQL');
}
$GLOBALS['social_authorized']=false;
try{
    $service->save(7,['instagram'=>'https://instagram.com/demo']);
    throw new RuntimeException('Missing role check');
}catch(RuntimeException $exception) {
    checkSocial($exception->getCode()===403,'Only a tenant manager may mutate links');
}
checkSocial($pdo->statements===[],'Denied request cannot access database');
$GLOBALS['social_authorized']=true;
$GLOBALS['social_tenant_exists']=true;
$service->save(7,['instagram'=>'https://instagram.com/demo','website'=>'https://example.com/']);
checkSocial($pdo->statements[0]->parameters===[7] &&
    str_contains($pdo->statements[0]->sql,'FOR UPDATE'),'Tenant row lock before any deletion');
checkSocial($pdo->statements[1]->parameters===[7] &&
    str_starts_with($pdo->statements[1]->sql,'DELETE FROM organization_social_links'),'Tenant-scoped deletion');
checkSocial($pdo->statements[2]->parameters===[7,'instagram','https://instagram.com/demo'] &&
    $pdo->statements[3]->parameters===[7,'website','https://example.com/'],
    'Insert only validated links for the requested organization');
checkSocial(in_array('audit:organization.social_links:7',$GLOBALS['social_events'],true)
    && end($GLOBALS['social_events'])==='commit','Audit and commit must follow writes');

$pdo->statements=[];
$GLOBALS['social_events']=[];
$GLOBALS['social_tenant_exists']=false;
try{
    $service->save(9,['instagram'=>'https://instagram.com/demo']);
    throw new RuntimeException('Missing organization accepted');
}catch(RuntimeException $exception){
    checkSocial($exception->getCode()===404,'Missing organization denied before deleting rows');
}
checkSocial(count($pdo->statements)===1 &&
    in_array('rollback',$GLOBALS['social_events'],true),'Missing tenant rolls back without deleting data');

$before=count($pdo->statements);
$links=$service->forOrganization(9);
checkSocial($links['instagram']==='https://instagram.com/demo' &&
    $links['website']==='https://example.com/' &&
    count($pdo->statements)===$before+1 &&
    $pdo->statements[$before]->parameters===[9],
    'Public read always scoped to organization and returns key-pair map');

echo "M15 direct social links URL validation, scoped reads, transactional writes and audit passed\n";
