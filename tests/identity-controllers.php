<?php
declare(strict_types=1);

// Isolated controller-contract test: no database, SMS provider or remote CAPTCHA.
require dirname(__DIR__).'/src/autoload.php';

$GLOBALS['identity_events'] = [];
$GLOBALS['identity_enabled'] = true;
$_SESSION = [];

function otpEnabled(): bool { return (bool) $GLOBALS['identity_enabled']; }
function checkChallenge(): void { $GLOBALS['identity_events'][] = 'captcha'; }
function phone(string $mobile): ?string { return preg_match('/^09[0-9]{9}$/D', $mobile) ? $mobile : null; }
function sendOtp(string $mobile, string $purpose = 'register'): void {
    $GLOBALS['identity_events'][] = 'sms:'.$purpose.':'.$mobile;
}
function flash(string $type, string $message): void { $GLOBALS['identity_events'][] = 'flash:'.$type; }
function route(string $name): string { return '/?route='.$name; }
function redirect(string $url): never { throw new RuntimeException('redirect:'.$url, 302); }
function abort(int $status, string $message): never { throw new RuntimeException($message, $status); }
function rateLimit(string $key, int $limit, int $seconds, string $identity = ''): void {
    $GLOBALS['identity_events'][] = 'limit:'.$key;
}
function csrfField(): string { return '<input name="csrf" value="test">'; }
function challengeField(): string { return '<div data-captcha="test"></div>'; }

function check(bool $valid, string $message): void {
    if (!$valid) throw new RuntimeException('Contract failed: '.$message);
}
function dispatchIdentity(string $route, string $method = 'GET', array $input = []): array {
    $GLOBALS['identity_events'] = [];
    $_POST = $input;
    $title = 'نوبتینو';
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
    return [$error, $html, $GLOBALS['identity_events']];
}

[$error, $html] = dispatchIdentity('otp');
check($error === null && str_contains($html, 'id="identity-workspace"')
    && str_contains($html, 'data-ajax-region="identity-form"'), 'OTP GET scoped fragment');
check(!str_contains($html, '<html'), 'OTP GET must not render a full document');
[$error, $html] = dispatchIdentity('reset');
check($error === null && str_contains($html, 'name="action" value="send"')
    && str_contains($html, 'data-ajax-region="identity-form"'), 'Reset GET scoped fragment');
$_SESSION['otp'] = ['purpose'=>'reset', 'expires'=>time()+120];
[$error, $html] = dispatchIdentity('reset');
check($error === null && str_contains($html, 'name="action" value="reset"'), 'Reset pending-code stage');
$_SESSION = [];

[$error, , $events] = dispatchIdentity('otp', 'POST', ['mobile'=>'invalid']);
check($error?->getCode() === 422 && $events === ['captcha'], 'Invalid OTP mobile aborts before SMS');
[$error, , $events] = dispatchIdentity('otp', 'POST', ['mobile'=>'09121234567']);
check($error?->getCode() === 302 && $error->getMessage() === 'redirect:/?route=register'
    && $events === ['captcha', 'sms:register:09121234567', 'flash:ok'],
    'OTP success redirects only after challenge and SMS');
[$error, , $events] = dispatchIdentity('reset', 'POST', ['mobile'=>'09121234567','action'=>'tamper']);
check($error?->getCode() === 422 && $events === ['captcha'], 'Reset rejects unknown mutations without SMS');
[$error, , $events] = dispatchIdentity('reset', 'POST', ['mobile'=>'09121234567','action'=>'send']);
check($error?->getCode() === 302 && $error->getMessage() === 'redirect:/?route=reset'
    && $events === ['captcha', 'sms:reset:09121234567', 'flash:ok'],
    'Recovery code send preserves scoped redirect contract');
[$error, , $events] = dispatchIdentity('reset', 'POST', [
    'mobile'=>'09121234567','action'=>'reset','password'=>'short','confirm'=>'short'
]);
check($error?->getCode() === 422 && $events === ['captcha','limit:reset-ip'],
    'Weak recovery password rejected before OTP verification or database write');
$GLOBALS['identity_enabled'] = false;
[$error, , $events] = dispatchIdentity('otp', 'POST', ['mobile'=>'09121234567']);
check($error?->getCode() === 503 && $events === [], 'Unavailable SMS rejects before CAPTCHA or SMS');
[$error, , $events] = dispatchIdentity('reset', 'POST', ['mobile'=>'09121234567','action'=>'send']);
check($error?->getCode() === 503 && $events === [], 'Unavailable recovery SMS rejects before CAPTCHA or SMS');

echo "Namespaced OTP/recovery controller contracts passed\n";
