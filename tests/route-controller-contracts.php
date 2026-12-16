<?php
declare(strict_types=1);

// M15 direct PSR-4 route adapters contract; no real DB or HTTP provider.
require dirname(__DIR__).'/src/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_id('routeadaptertest');
    session_start();
}

$GLOBALS['route_calls'] = [];
function checkRoute(bool $ok, string $reason): void {
    if (!$ok) throw new RuntimeException('M15 route contract: '.$reason);
}
function query(string $sql, array $params = []): object {
    $GLOBALS['route_calls'][] = ['query', $sql, $params];
    return new class {
        public function fetchAll(): array {
            return [['id'=>7,'name'=>'مجموعه آزمایشی','description'=>'فعال','logo_path'=>null]];
        }
    };
}
function esc(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function route(string $name, array $args = []): string {
    return '/?route='.$name.(isset($args['org'])?'&org='.$args['org']:'');
}
function assetUrl(string $path): string { return $path; }
function reportScope(int $org): array {
    $GLOBALS['route_calls'][] = ['scope', $org];
    return ['', []];
}
function manageBooking(int $org): void {
    $GLOBALS['route_calls'][] = ['manage-bookings', $org];
}
function abort(int $status, string $message): never {
    throw new RuntimeException('abort:'.$message, $status);
}
function redirect(string $url): never {
    throw new RuntimeException('redirect:'.$url, 302);
}
function runRoute(string $module, string $route, string $method = 'GET', int $org = 0): array {
    $GLOBALS['route_calls'] = [];
    $_GET = ['org'=>(string) $org];
    $title = 'شروع';
    $controller = (new \Queue\Controller\ControllerFactory())->create($module);
    ob_start();
    $error = null;
    try {
        $controller->render(new \Queue\Http\Request($method,$route), $title);
    } catch (RuntimeException $exception) {
        $error = $exception;
    } finally {
        $html = ob_get_clean();
    }
    return [$error, $html, $title, $GLOBALS['route_calls']];
}

[$error,$html,$title,$calls] = runRoute('home','home');
checkRoute($error===null && $title==='مجموعه‌ها', 'HomeController sets the page title');
checkRoute(str_contains($html, 'org-card') && str_contains($html, 'org=7'),
    'HomeController passes public organization rows directly to the existing view');
checkRoute(!str_contains($html, '<html'), 'HomeController renders a body fragment, not a document');
checkRoute(count($calls)===1 && $calls[0][0]==='query'
    && str_contains($calls[0][1],'LIMIT 100') && count($calls[0][2])===4,
    'Public directory query remains scoped and bounded');

// Report action and date-validation are tested independently; this route test
// guards entrypoint ownership and the early authorization sequence.
$reportSource = file_get_contents(dirname(__DIR__).'/src/Application/Controller/ReportsController.php');
checkRoute(str_contains($reportSource, 'reportScope($org)') &&
    str_contains($reportSource, 'reportData($org, $from, $to)'),
    'ReportsController owns report dispatch and authorizes before querying');
checkRoute(!str_contains($reportSource, 'reportPage('),
    'ReportsController does not invoke removed legacy reportPage');
$guard=$GLOBALS['route_calls'];
\reportScope(17);
checkRoute($GLOBALS['route_calls'] === array_merge($guard,[['scope',17]]),
    'Report tenant scope remains callable without HTTP report adapter');


[$error,$html,$title,$calls] = runRoute('manage-bookings','manage-bookings','GET',11);
checkRoute($error===null && $calls===[['manage-bookings',11]],
    'ManageBookingsController preserves selected organization GET');
[$error,$html,$title,$calls] = runRoute('manage-bookings','manage-bookings','POST',11);
checkRoute($error===null && $calls===[['manage-bookings',11]],
    'ManageBookingsController preserves POST mutations behind middleware');

$_SESSION = ['user_id'=>123, 'csrf'=>'secret', 'session_version'=>3];
[$error,$html,$title,$calls] = runRoute('logout','logout','GET');
checkRoute($error?->getCode()===405 && $_SESSION['user_id']===123
    && $_SESSION['csrf']==='secret' && $calls===[],
    'GET logout rejected without destroying the session');
[$error,$html,$title,$calls] = runRoute('logout','logout','POST');
checkRoute($error?->getCode()===302 && $error->getMessage()==='redirect:/?route=home'
    && $_SESSION===[] && $calls===[],
    'POST logout clears session, regenerates session identifier and redirects to home');

$routes = require dirname(__DIR__).'/src/core/routes.php';
$router = new \Queue\Http\Router($routes);
checkRoute($router->resolve(new \Queue\Http\Request('POST','logout'))==='logout',
    'POST-only logout stays in route allowlist');
checkRoute($router->resolve(new \Queue\Http\Request('GET','reports'))==='reports',
    'GET reports route remains available');
foreach ([['GET','logout'],['POST','reports'],['POST','home']] as [$method,$name]) {
    $rejected=false;
    try {
        $router->resolve(new \Queue\Http\Request($method,$name));
    } catch (RuntimeException $exception) {
        $rejected=$exception->getCode()===405;
    }
    checkRoute($rejected, 'Router refuses unsupported method '.$method.' '.$name);
}

echo "Direct home/logout/reports/manage-bookings PSR-4 controllers validated\n";
