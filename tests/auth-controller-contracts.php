<?php
declare(strict_types=1);

// M02 direct AuthController isolated test: no real DB, SMS provider or external CAPTCHA.
require dirname(__DIR__) . '/src/autoload.php';
if (session_status() === PHP_SESSION_NONE) {
    session_id('m15directauth');
    session_start();
}

$GLOBALS['auth_events'] = [];
$GLOBALS['auth_user'] = null;
$GLOBALS['auth_account'] = null;
$GLOBALS['auth_otp'] = false;
$GLOBALS['auth_env'] = 'development';
$GLOBALS['auth_recovery'] = false;

function checkAuth(bool $condition, string $reason): void {
    if (!$condition) {
        throw new RuntimeException('Direct auth contract: ' . $reason);
    }
}
function currentUser(): ?array { return $GLOBALS['auth_user']; }
function route(string $name, array $params = []): string { return '/?route=' . $name; }
function redirect(string $url): never { throw new RuntimeException('redirect:' . $url, 302); }
function abort(int $status, string $message): never {
    throw new RuntimeException('abort:' . $message, $status);
}
function rateLimit(string $key, int $max, int $seconds, string $identity = ''): void {
    $GLOBALS['auth_events'][] = 'rate:' . $key;
}
function checkChallenge(): void { $GLOBALS['auth_events'][] = 'captcha'; }
function phone(string $input): ?string {
    return preg_match('/^09[0-9]{9}$/D', $input) ? $input : null;
}
function otpEnabled(): bool { return (bool) $GLOBALS['auth_otp']; }
function verifyOtp(string $phone, string $code): void {
    $GLOBALS['auth_events'][] = 'otp:' . $phone;
    if ($code !== '123456') {
        abort(422, 'Invalid verification code');
    }
}
function config(string $key, string $default = ''): string {
    return $key === 'APP_ENV' ? $GLOBALS['auth_env'] : $default;
}
function passwordFingerprint(string $hash): string { return 'fp:' . substr($hash, 0, 8); }
function csrfField(): string { return '<input name="csrf" value="stub-token">'; }
function challengeField(): string { return '<span class="captcha"></span>'; }
function esc(string|int|null $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
require __DIR__.'/support-account-pdo.php';
function query(string $sql, array $params = []): object {
    $GLOBALS['auth_events'][] = str_starts_with($sql, 'INSERT') ? 'sql:insert' : 'sql:read';
    return new class($sql) {
        public function __construct(private string $sql) {}
        public function fetch(): array|false {
            return $GLOBALS['auth_account'] ?? false;
        }
        public function fetchColumn(): string|int {
            if (str_contains($this->sql, 'recovery_expires_at>UTC_TIMESTAMP()')) {
                return $GLOBALS['auth_recovery'] ? 1 : 0;
            }
            return password_hash('registered-password', PASSWORD_DEFAULT);
        }
    };
}
function runAuth(string $route, string $method = 'GET', array $input = []): array {
    $GLOBALS['auth_events'] = [];
    $_POST = $input;
    $_SESSION['csrf'] = 'session-before-auth';
    $title = 'شروع';
    $error = null;
    ob_start();
    try {
        (new \Queue\Controller\ControllerFactory())
            ->create('auth')->render(new \Queue\Http\Request($method, $route), $title);
    } catch (RuntimeException $exception) {
        $error = $exception;
    } finally {
        $html = ob_get_clean();
    }
    return [$error, $html, $title, $GLOBALS['auth_events']];
}

AccountTestPdo::$instances = 0;
[$error, $html, $title] = runAuth('login');
checkAuth($error === null && $title === 'ورود'
    && str_contains($html, 'id="auth-workspace"')
    && str_contains($html, 'data-auth-route="login"')
    && str_contains($html, 'data-ajax-region="identity-form"'),
    'Login GET must render a scoped form, not a document');
checkAuth(AccountTestPdo::$instances === 0, 'Login GET must not construct a Database');
checkAuth(!str_contains($html, '<html'), 'Login GET cannot replace full HTML page');
[$error, $html, $title] = runAuth('register');
checkAuth($error === null && $title === 'ثبت‌نام'
    && str_contains($html, 'data-auth-route="register"')
    && str_contains($html, 'name="mobile"'),
    'Registration GET must render its own form');
checkAuth(AccountTestPdo::$instances === 0, 'Registration GET must not construct a Database');

[$error, , , $events] = runAuth('login', 'POST', ['login' => 'unknown', 'password' => 'bad']);
checkAuth($error?->getCode() === 401
    && $events === ['rate:login', 'captcha', 'rate:login-account', 'sql:read'],
    'Login validation must happen after throttling and CAPTCHA, before session');
checkAuth(!isset($_SESSION['user_id']), 'Invalid login cannot authenticate');

$GLOBALS['auth_account'] = [
    'id' => 19, 'is_active' => 0, 'must_change_password' => 0,
    'password_hash' => password_hash('correct-password', PASSWORD_DEFAULT),
    'session_version' => 8,
];
[$error] = runAuth('login', 'POST', ['login'=>'09121234567','password'=>'correct-password']);
checkAuth($error?->getCode() === 401 && !isset($_SESSION['user_id']),
    'Inactive account may not log in');
$GLOBALS['auth_account']['is_active'] = 1;
$GLOBALS['auth_account']['must_change_password'] = 1;
[$error] = runAuth('login', 'POST', ['login'=>'09121234567','password'=>'correct-password']);
checkAuth($error?->getCode() === 401, 'Forced password reset requires recovery authorization');
$GLOBALS['auth_recovery'] = true;
[$error, , , $events] = runAuth('login', 'POST', [
    'login'=>'09121234567','password'=>'correct-password'
]);
checkAuth($error?->getCode() === 302
    && $error->getMessage() === 'redirect:/?route=account'
    && (int)($_SESSION['user_id'] ?? 0) === 19
    && (int)($_SESSION['session_version'] ?? 0) === 8
    && !isset($_SESSION['csrf'])
    && str_starts_with((string)($_SESSION['password_fingerprint'] ?? ''), 'fp:'),
    'Successful recovered login must rotate session and redirect to account');

$_SESSION = [];
$GLOBALS['auth_user'] = null;
$GLOBALS['auth_account'] = null;
$GLOBALS['auth_env'] = 'production';
[$error, , , $events] = runAuth('register', 'POST', [
    'first'=>'Ali','last'=>'Test','mobile'=>'09121234567','password'=>'strong-password'
]);
checkAuth($error?->getCode() === 503 && !in_array('sql:insert',$events,true),
    'Production registration must reject absent OTP service before DB mutation');
$GLOBALS['auth_env'] = 'development';
[$error, , , $events] = runAuth('register', 'POST', [
    'first'=>'Ali','last'=>'Test','mobile'=>'09121234567','password'=>'short'
]);
checkAuth($error?->getCode() === 422 && !in_array('sql:insert',$events,true),
    'Short registration password must fail before DB mutation');
$GLOBALS['auth_otp'] = true;
AccountTestPdo::$instances = 0;
[$error, , , $events] = runAuth('register', 'POST', [
    'first'=>'Ali','last'=>'Test','mobile'=>'09121234567',
    'password'=>'strong-password','otp'=>'bad-code'
]);
checkAuth($error?->getCode() === 422 && !in_array('sql:insert',$events,true) && AccountTestPdo::$instances === 0,
    'OTP check must precede registration insert');
AccountTestPdo::$instances = 0;
[$error, , , $events] = runAuth('register', 'POST', [
    'first'=>'Ali','last'=>'Test','mobile'=>'09121234567',
    'password'=>'strong-password','otp'=>'123456'
]);
checkAuth($error?->getCode() === 302 && AccountTestPdo::$instances === 1
    && $error->getMessage() === 'redirect:/?route=dashboard'
    && (int)($_SESSION['user_id'] ?? 0) === 42
    && !isset($_SESSION['csrf'])
    && array_search('otp:09121234567',$events,true) < array_search('sql:insert',$events,true),
    'Successful registration must verify OTP then insert and rotate the session');

$GLOBALS['auth_user'] = ['id'=>19];
[$error, , , $events] = runAuth('login', 'GET');
checkAuth($error?->getCode() === 302
    && $error->getMessage() === 'redirect:/?route=dashboard'
    && $events === [], 'Existing session must not render login form');
echo "Direct namespaced AuthController login/registration contracts passed\n";
