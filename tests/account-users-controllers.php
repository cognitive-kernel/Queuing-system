<?php
declare(strict_types=1);

// Isolated M15 account/users controller regression checks; no database required.
require dirname(__DIR__) . '/src/autoload.php';
if (session_status() === PHP_SESSION_NONE) {
    session_id('m15accountusers');
    session_start();
}

$GLOBALS['events'] = [];
$GLOBALS['sql_calls'] = [];
$GLOBALS['users_authorized'] = true;
$GLOBALS['old_hash'] = password_hash('correct-old-password', PASSWORD_DEFAULT);

function requireUser(): array {
    $GLOBALS['events'][] = 'user';
    return ['id' => 22, 'must_change_password' => 0];
}
function superadmin(): array {
    $GLOBALS['events'][] = 'superadmin';
    if (!$GLOBALS['users_authorized']) abort(403, 'Forbidden');
    return ['id' => 1, 'is_superadmin' => 1];
}
function checkCsrf(): void { $GLOBALS['events'][] = 'csrf'; }
function rateLimit(string $key, int $limit, int $seconds, string $identity = ''): void {
    $GLOBALS['events'][] = 'limit:' . $key;
}
function passwordFingerprint(string $hash): string { return 'fingerprint:' . substr($hash, 0, 4); }
function csrfField(): string { return '<input type="hidden" name="csrf" value="stub-token">'; }
function route(string $name, array $args = []): string {
    return '/?route=' . $name . (isset($args['offset']) ? '&offset=' . $args['offset'] : '');
}
function esc(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function audit(string $action, mixed $ref = null, array $payload = []): void {
    $GLOBALS['events'][] = 'audit:' . $action;
}
function flash(string $type, string $message): void { $GLOBALS['events'][] = 'flash:' . $type; }
function abort(int $status, string $message): never {
    throw new RuntimeException('abort:' . $message, $status);
}
function redirect(string $url): never {
    throw new RuntimeException('redirect:' . $url, 302);
}
require __DIR__.'/support-account-pdo.php';
function query(string $sql, array $params = []): object {
    $GLOBALS['sql_calls'][] = [$sql, $params];
    return new class($sql, $params) {
        public function __construct(private string $sql, private array $params) {}
        public function fetchColumn(): string { return $GLOBALS['old_hash']; }
        public function rowCount(): int { return 1; }
        public function fetch(): array|false {
            if (str_contains($this->sql, 'SELECT id,is_superadmin,is_active')) {
                $id = (int) ($this->params[0] ?? 0);
                if ($id === 0) return false;
                return ['id' => $id, 'is_superadmin' => $id === 1 ? 1 : 0, 'is_active' => 1];
            }
            return false;
        }
        public function fetchAll(): array {
            return [[
                'id' => 44, 'username' => 'user44', 'first_name' => 'Test',
                'last_name' => 'User', 'phone' => '09123456789',
                'is_superadmin' => 0, 'is_active' => 1
            ]];
        }
    };
}
function must(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException('M15 account/users contract: ' . $message);
}
function visit(string $route, string $method = 'GET', array $input = [], array $query = []): array {
    $GLOBALS['events'] = [];
    $GLOBALS['sql_calls'] = [];
    $_GET = $query;
    $_POST = $input;
    $title = 'شروع';
    $controller = (new \Queue\Controller\ControllerFactory())->create($route);
    ob_start();
    $error = null;
    try {
        $controller->render(new \Queue\Http\Request($method, $route), $title);
    } catch (RuntimeException $exception) {
        $error = $exception;
    } finally {
        $html = ob_get_clean();
    }
    return [$error, $html, $title, $GLOBALS['events'], $GLOBALS['sql_calls']];
}

[$error, $html, $title, $events, $sql] = visit('account');
must($error === null && $title === 'امنیت حساب', 'Account GET retains title');
must(str_contains($html, 'id="account-workspace"')
    && str_contains($html, 'data-ajax-region="account-security"')
    && !str_contains($html, '<html'), 'Account GET returns a scoped body fragment');
must($events === ['user'] && count($sql) === 1\n    && str_starts_with($sql[0][0], 'SELECT DISTINCT o.organization_id')\n    && str_contains($sql[0][0], 'booking_refund_obligations'),\n    'Account GET only reads pending refund destinations and does not change password');

[$error, , , $events, $sql] = visit('account', 'POST', [
    'old' => 'wrong-password', 'new' => 'very-strong-new-password',
    'confirm' => 'very-strong-new-password'
]);
must($error?->getCode() === 403 && $events === ['user', 'csrf', 'limit:password-change'],
    'Account POST authenticates user and checks CSRF before refusing bad old password');
must(count($sql) === 1 && str_starts_with($sql[0][0], 'SELECT password_hash'),
    'Invalid password never mutates the database');

[$error, , , $events, $sql] = visit('account', 'POST', [
    'old' => 'correct-old-password', 'new' => 'short', 'confirm' => 'short'
]);
must($error?->getCode() === 422 && count($sql) === 1, 'Weak new password fails before mutation');

$_SESSION = ['csrf' => 'old-csrf-token', 'password_fingerprint' => 'old'];
$previousId = session_id();
[$error, , , $events, $sql] = visit('account', 'POST', [
    'old' => 'correct-old-password',
    'new' => 'another-strong-new-password', 'confirm' => 'another-strong-new-password'
]);
must($error?->getCode() === 302 && $error->getMessage() === 'redirect:/?route=account',
    'Successful password change redirects to secure account form');
must(!isset($_SESSION['csrf']) && $_SESSION['password_fingerprint'] !== 'old'
    && session_id() !== $previousId, 'Password change regenerates session and rotates CSRF token');
must(count($sql) === 2 && str_starts_with($sql[1][0], 'UPDATE users SET password_hash'),
    'Password update uses repository guarded compare-and-swap');
must(in_array('audit:password.changed', $events, true), 'Password change is audited');

[$error, $html, $title, $events, $sql] = visit('users', 'GET', [], ['offset' => '55']);
must($error === null && $title === 'مدیریت کاربران', 'Users GET retains title');
must(str_contains($html, 'id="users-workspace"')
    && str_contains($html, 'data-ajax-region="user-directory"')
    && !str_contains($html, '<html'), 'User directory stays a scoped fragment');
must(count($sql) === 1 && str_contains($sql[0][0], 'OFFSET 55'),
    'User directory forwards selected pagination offset');
must($events === ['superadmin'], 'User directory checks privileged role');

[$error, , , , $sql] = visit('users', 'GET', [], ['offset' => '200000']);
must($error === null && str_contains($sql[0][0], 'OFFSET 100000'),
    'User directory pagination is bounded');

[$error, , , $events, $sql] = visit('users', 'POST', ['id' => 1]);
must($error?->getCode() === 403 && count($sql) === 1
    && !str_starts_with($sql[0][0], 'UPDATE users'),
    'A superadmin account cannot be toggled');
[$error, , , , $sql] = visit('users', 'POST', ['id' => 0]);
must($error?->getCode() === 403 && count($sql) === 1,
    'Unknown user cannot be toggled');
[$error, , , $events, $sql] = visit('users', 'POST', ['id' => 44]);
must($error?->getCode() === 302 && $error->getMessage() === 'redirect:/?route=users',
    'Permitted user state change preserves redirect');
must(count($sql) === 2
    && str_contains($sql[1][0], 'session_version=session_version+1'),
    'User activation/deactivation invalidates sessions in guarded repository mutation');
must(in_array('audit:user.toggled', $events, true), 'User mutation is audited');

$GLOBALS['users_authorized']=false;
$beforeConnections=AccountTestPdo::$instances;
[$error,,$title,$events,$sql]=visit('users');
must($error?->getCode()===403 && $events===['superadmin'] && $sql===[],
    'Unauthorized users request is denied before repository/database creation');
must(AccountTestPdo::$instances===$beforeConnections,
    'Unauthorized users request must not open a database connection');
$GLOBALS['users_authorized']=true;

echo "M15 direct account/users controllers and partial response contracts passed\n";
