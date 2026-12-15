<?php
declare(strict_types=1);

// M15/M05 direct booking display contract: deny invalid/inactive organizations
// before fetching slots, pricing or identity; no real database required.
require dirname(__DIR__).'/src/autoload.php';

$GLOBALS['book_events'] = [];
function checkBook(bool $ok, string $reason): void {
    if (!$ok) throw new RuntimeException('Direct booking contract: '.$reason);
}
function findOrg(int $org): array {
    $GLOBALS['book_events'][]=['findOrg',$org];
    if ($org===0) throw new RuntimeException('organization not found',404);
    return ['id'=>$org,'name'=>'مجموعه آزمایشی'];
}
function organizationAcceptsBookings(int $org): bool {
    $GLOBALS['book_events'][]=['accepts',$org];
    return false;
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
checkBook($error?->getCode()===404 && $events===[['findOrg',0]]
    && $html==='' && $title==='شروع',
    'Missing organization denied before slot/pricing/identity access');

[$error,$html,$title,$events]=runBook('GET',7);
checkBook($error?->getCode()===404 && $events===[['findOrg',7],['accepts',7]]
    && $html==='' && $title==='شروع',
    'Inactive organization denied before slot/pricing/identity access');

$source=file_get_contents(dirname(__DIR__).'/src/Application/Controller/BookController.php');
checkBook(str_contains($source,'BookingPrice::calculate(')
    && str_contains($source,'requiresServiceSelection($orgId)')
    && str_contains($source,'publicBookingOfferings($orgId, $date, $slots, $policy)')
    && str_contains($source,'customer = \\currentUser()'),
    'Direct controller retains per-slot pricing, service selections and optional login');
checkBook(str_contains($source,"'/views/book.php'")
    && !str_contains($source,"'/pages/book.php'"),
    'Direct controller renders the existing partial-capable view, not a legacy page');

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
echo "M15 direct book controller GET, inactive-tenant guard, pricing and partial view contracts passed\n";
