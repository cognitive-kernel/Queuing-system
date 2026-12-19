<?php
declare(strict_types=1);

// M15/M05 direct booking display contract: deny invalid/inactive organizations
// before fetching slots, pricing or identity; no database connection is used.
require dirname(__DIR__).'/src/autoload.php';

$GLOBALS['book_events'] = [];
function checkBook(bool $ok, string $reason): void {
    if (!$ok) throw new RuntimeException('Direct booking contract: '.$reason);
}
final class BookControllerTestStatement extends PDOStatement
{
    private object $result;
    public function __construct(private readonly string $sql) {}
    public function execute(?array $params=null): bool {
        $this->result=\query($this->sql,$params??[]);
        return true;
    }
    public function fetchColumn(int $column=0): mixed { return $this->result->fetchColumn(); }
}
final class BookControllerTestPdo extends PDO
{
    public function __construct() {}
    public function prepare(string $sql,array $options=[]): PDOStatement|false {
        return new BookControllerTestStatement($sql);
    }
}
function db(): PDO { return new BookControllerTestPdo(); }
function query(string $sql,array $params=[]): object {
    $GLOBALS['book_events'][]=['query',$sql,$params];
    return new class {
        public function fetchColumn(): bool { return false; }
    };
}
function findOrg(int $org, ?\\Queue\\Infrastructure\\Database $database=null): array {
    $GLOBALS['book_events'][]=['findOrg',$org,$database instanceof \\Queue\\Infrastructure\\Database];
    if ($org===0) throw new RuntimeException('organization not found',404);
    return ['id'=>$org,'name'=>'مجموعه آزمایشی'];
}
function abort(int $status, string $message): never {
    throw new RuntimeException($message,$status);
}
function availableSlots(int $org, string $date): array {
    $GLOBALS['book_events'][]=['slots',$org,$date];
    throw new RuntimeException('must not fetch slots for inactive tenant',500);
}
function runBook(string $method, int $org): array {
    $_GET=['org'=>(string)$org,'date'=>'2026-12-15'];
    $GLOBALS['book_events']=[];
    $title='شروع';
    $error=null;
    ob_start();
    try{
        (new \Queue\Controller\ControllerFactory())
            ->create('book')
            ->render(new \Queue\Http\Request($method,'book'),$title);
    }catch(RuntimeException $exception){$error=$exception;}
    finally{$html=ob_get_clean();}
    return [$error,$html,$title,$GLOBALS['book_events']];
}
[$error,$html,$title,$events]=runBook('GET',0);
checkBook($error?->getCode()===404 && $events===[['findOrg',0,true]]
    && $html==='' && $title==='شروع',
    'Missing organization denied before repository access');

[$error,$html,$title,$events]=runBook('GET',7);
checkBook($error?->getCode()===404 && $html==='' && $title==='شروع'
    && count($events)===2 && $events[0]===['findOrg',7,true]
    && $events[1][0]==='query'
    && str_contains($events[1][1],'FROM organizations o')
    && count($events[1][2])===5 && $events[1][2][0]===7,
    'Inactive organization denied through the injected, tenant-scoped repository');

$source=file_get_contents(dirname(__DIR__).'/src/Application/Controller/BookController.php');
checkBook(str_contains($source,'BookingPrice::calculate(')
    && str_contains($source,'requiresServiceSelection($orgId)')
    && str_contains($source,'publicBookingOfferings($orgId, $date, $slots, $policy)')
    && str_contains($source,'customer = \currentUser()'),
    'Direct controller retains per-slot pricing, service selections and optional login');
checkBook(str_contains($source,"'/views/book.php'")
    && !str_contains($source,"'/pages/book.php'"),
    'Direct controller renders the existing partial-capable view, not a legacy page');
checkBook(str_contains($source,'__construct(private readonly Database $database)')
    && !str_contains($source,'fromCurrentConnection()')
    && !str_contains($source,'new \Queue\Infrastructure\Database(\db())')
    && !str_contains($source,'SocialLinksService::connection()'),
    'Book controller uses only injected database/repository dependencies');

$router=new \Queue\Http\Router(require dirname(__DIR__).'/src/core/routes.php');
checkBook($router->resolve(new \Queue\Http\Request('GET','book'))==='book',
    'Public booking GET remains routable');
try{
    $router->resolve(new \Queue\Http\Request('POST','book'));
    throw new RuntimeException('POST booking accepted unexpectedly');
}catch(RuntimeException $exception){
    checkBook($exception->getCode()===405,
        'Only reservation endpoint may accept a booking POST');
}
echo "M15 direct book controller injection, inactive-tenant guard, pricing and partial view contracts passed\n";
