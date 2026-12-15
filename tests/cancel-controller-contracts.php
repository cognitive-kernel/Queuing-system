<?php
declare(strict_types=1);

// M15 M05 customer cancellation contract, isolated from production database.
require dirname(__DIR__) . '/src/autoload.php';

$GLOBALS['cancel_events'] = [];
function abort(int $status, string $message): never {
    throw new RuntimeException('abort:' . $message, $status);
}
function requireUser(): array {
    $GLOBALS['cancel_events'][] = 'user';
    return ['id' => 17];
}
function checkCsrf(): void { $GLOBALS['cancel_events'][] = 'csrf'; }
function rateLimit(string $key, int $count, int $seconds, string $identity = ''): void {
    $GLOBALS['cancel_events'][] = 'limit:' . $key . ':' . $identity;
}
function cancelCustomerBooking(int $bookingId, int $userId): void {
    $GLOBALS['cancel_events'][] = 'cancel:' . $bookingId . ':' . $userId;
}
function flash(string $type, string $message): void {
    $GLOBALS['cancel_events'][] = 'flash:' . $type;
}
function route(string $name): string { return '/?route=' . $name; }
function redirect(string $url): never {
    $GLOBALS['cancel_events'][] = 'redirect';
    throw new RuntimeException('redirect:' . $url, 302);
}
function must(bool $ok, string $reason): void {
    if (!$ok) throw new RuntimeException('Cancel controller contract: ' . $reason);
}
function attempt(string $method, array $post): array {
    $_POST = $post;
    $GLOBALS['cancel_events'] = [];
    $title = 'شروع';
    $error = null;
    ob_start();
    try {
        (new \Queue\Controller\ControllerFactory())
            ->create('cancel')
            ->render(new \Queue\Http\Request($method, 'cancel'), $title);
    } catch (RuntimeException $exception) {
        $error = $exception;
    } finally {
        $html = ob_get_clean();
    }
    return [$error, $html, $GLOBALS['cancel_events']];
}
[$error, $html, $events] = attempt('GET', ['booking_id' => 4]);
must($error?->getCode() === 405 && $events === [] && $html === '',
    'GET must fail before authentication, CSRF, and any cancellation');

[$error, $html, $events] = attempt('POST', ['booking_id' => '42']);
must($error?->getCode() === 302
    && $error->getMessage() === 'redirect:/?route=dashboard',
    'POST cancellation must return to the dashboard');
must($events === [
    'user', 'csrf', 'limit:cancel-customer:17', 'cancel:42:17', 'flash:ok', 'redirect'
], 'POST must enforce user, CSRF, rate limit, scoped cancellation, audit-visible flash in order');
must($html === '', 'Cancellation must not render a full document');

[$error, , $events] = attempt('POST', []);
must($error?->getCode() === 302 && in_array('cancel:0:17', $events, true),
    'Missing booking reference must remain delegated to strict service validation');

// Middleware remains responsible for CSRF before dispatch, in addition to
// this controller's explicit check when called directly.
$middleware = file_get_contents(dirname(__DIR__) . '/src/Application/Http/Middleware.php');
must((bool) preg_match('/if \(\$request->method === \'POST\'\)[\s\S]*?checkCsrf\(\)/', $middleware),
    'Global middleware must retain POST CSRF gate');

echo "M15 direct customer cancellation method, CSRF, scoping and redirect verified\n";
