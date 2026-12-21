<?php
declare(strict_types=1);

// M15/M05 direct dashboard contract. The read-only repositories are real;
// SQL rows and authentication are controlled locally, without a test database.
require dirname(__DIR__) . '/src/autoload.php';
require __DIR__.'/support-account-pdo.php';

$GLOBALS['dashboard_calls'] = [];
$GLOBALS['dashboard_identity_databases'] = [];
$GLOBALS['dashboard_user'] = ['id'=>17,'first_name'=>'مشتری','is_superadmin'=>0];
function mustDashboard(bool $condition, string $reason): void {
    if (!$condition) throw new RuntimeException('Dashboard contract: ' . $reason);
}
function requireUser(?\\Queue\\Infrastructure\\Database $database = null): array {
    $GLOBALS['dashboard_calls'][] = ['requireUser'];
    $GLOBALS['dashboard_identity_databases'][] = $database;
    if ($GLOBALS['dashboard_user'] === null) {
        throw new RuntimeException('authentication-required',401);
    }
    return $GLOBALS['dashboard_user'];
}
function managingOrgs(int $id, ?\\Queue\\Infrastructure\\Database $database = null): array {
    $GLOBALS['dashboard_calls'][] = ['managingOrgs',$id];
    $GLOBALS['dashboard_identity_databases'][] = $database;
    return [['id'=>9,'name'=>'مجموعه مدیریت‌شده']];
}
function operatorOrganizations(int $id, ?\\Queue\\Infrastructure\\Database $database = null): array {
    $GLOBALS['dashboard_calls'][] = ['operatorOrganizations',$id];
    $GLOBALS['dashboard_identity_databases'][] = $database;
    return [['id'=>5,'name'=>'پذیرش مجاز']];
}
function superadmin(): array {
    $GLOBALS['dashboard_calls'][] = ['superadmin'];
    if (!(int)($GLOBALS['dashboard_user']['is_superadmin'] ?? 0)) {
        throw new RuntimeException('forbidden',403);
    }
    return $GLOBALS['dashboard_user'];
}
function query(string $sql, array $params = []): object {
    $GLOBALS['dashboard_calls'][] = ['query',$sql,$params];
    return new class {
        public function fetchAll(): array { return []; }
        public function fetchColumn(): int { return 7; }
    };
}
function config(string $name, string $fallback = ''): string {
    return $name === 'PAYMENT_ENABLED' ? '0' : $fallback;
}
function route(string $name, array $args = []): string {
    return '/?route='.$name.(isset($args['org'])?'&org='.$args['org']:'');
}
function esc(mixed $value): string {
    return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}
function csrfField(): string { return '<input name="csrf" value="stub">'; }
function runDashboard(): array {
    $GLOBALS['dashboard_calls'] = [];
    $GLOBALS['dashboard_identity_databases'] = [];
    $title='شروع';
    $error=null;
    ob_start();
    try {
        (new \Queue\Controller\ControllerFactory())
            ->create('dashboard')
            ->render(new \Queue\Http\Request('GET','dashboard'),$title);
    } catch (RuntimeException $exception) {
        $error=$exception;
    } finally {
        $html=ob_get_clean();
    }
    return [$error,$html,$title,$GLOBALS['dashboard_calls']];
}

[$error,$html,$title,$calls]=runDashboard();
mustDashboard($error===null && $title==='داشبورد','Customer title preserved');
mustDashboard(AccountTestPdo::$instances===1,'Customer dashboard creates exactly one PDO connection for all reads');
mustDashboard(count($GLOBALS['dashboard_identity_databases'])===3
    && $GLOBALS['dashboard_identity_databases'][0] instanceof \\Queue\\Infrastructure\\Database
    && $GLOBALS['dashboard_identity_databases'][0] === $GLOBALS['dashboard_identity_databases'][1]
    && $GLOBALS['dashboard_identity_databases'][1] === $GLOBALS['dashboard_identity_databases'][2],
    'Authentication, managed organizations and operator organizations reuse the exact same request Database');
mustDashboard(str_contains($html,'id="dashboard-workspace"')
    && str_contains($html,'data-ajax-region="customer-bookings"')
    && str_contains($html,'data-ajax-region="customer-payments"'),
    'Customer dashboard retains both atomic partial AJAX regions');
mustDashboard(str_contains($html,'مشتری') && str_contains($html,'مجموعه مدیریت‌شده')
    && str_contains($html,'پذیرش مجاز'),
    'Customer view gets scoped manager/reception organizations');
mustDashboard(!str_contains($html,'<html') && !str_contains($html,'system-dashboard'),
    'Customer output remains a fragment without superadmin dashboard');
$customerQueries=array_values(array_filter($calls,fn($c)=>$c[0]==='query'));
mustDashboard(count($customerQueries)===4,
    'Customer reads subscription, bookings, queue positions and payment history exactly once');
foreach($customerQueries as $call) {
    $queueEstimate=str_contains($call[1],'WITH customer_providers AS');
    $expected=$queueEstimate?[17,17]:[17];
    mustDashboard($call[2] === $expected,
        'Every customer database query is strictly owner-scoped');
    if($queueEstimate) {
        mustDashboard(str_contains($call[1],'customer_booking.customer_id=?')
            &&str_contains($call[1],'b.customer_id=?'),
            'Queue history and displayed positions are both scoped to the authenticated customer');
    }
}
mustDashboard(!in_array(['superadmin'],$calls,true),
    'System-only metrics must not execute for a customer');

$GLOBALS['dashboard_user']=['id'=>1,'first_name'=>'مدیرکل','is_superadmin'=>1];
[$error,$html,$title,$calls]=runDashboard();
mustDashboard($error===null && $title==='داشبورد','Superadmin title preserved');
mustDashboard(AccountTestPdo::$instances===2,'Superadmin dashboard creates exactly one PDO connection for all reads');
mustDashboard(count($GLOBALS['dashboard_identity_databases'])===3
    && $GLOBALS['dashboard_identity_databases'][0] === $GLOBALS['dashboard_identity_databases'][1]
    && $GLOBALS['dashboard_identity_databases'][1] === $GLOBALS['dashboard_identity_databases'][2],
    'Superadmin identity and organization reads reuse the exact same request Database');
mustDashboard(str_contains($html,'class="system-dashboard"')
    && str_contains($html,'مدیرکل')
    && str_contains($html,'مدیریت کاربران'),
    'Superadmin sees only the system dashboard');
mustDashboard(!str_contains($html,'id="dashboard-workspace"'),
    'System dashboard must not render customer partial workspace');
mustDashboard(in_array(['superadmin'],$calls,true),
    'System metrics require explicit superadmin authorization');
mustDashboard(count(array_filter($calls,fn($c)=>$c[0]==='query'))===5,
    'System dashboard uses subscription query plus four bounded metrics');
mustDashboard(!array_filter($calls,fn($c)=>$c[0]==='query'
    && str_contains($c[1],'FROM queue_tickets')),
    'Superadmin dashboard does not read a customer queue');

$GLOBALS['dashboard_user']=null;
[$error,$html,$title,$calls]=runDashboard();
mustDashboard(AccountTestPdo::$instances===3,'Unauthenticated dashboard route also composes one connection only');
mustDashboard($error?->getCode()===401 && $html===''
    && $calls===[['requireUser']],
    'Unauthenticated dashboard is denied before any query or fragment output');

echo "M15 direct customer/system dashboard role, tenant query, fragment and auth contracts passed\n";
