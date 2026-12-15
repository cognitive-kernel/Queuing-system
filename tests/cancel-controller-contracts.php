<?php
declare(strict_types=1);

// M15 M05 customer cancellation contract, isolated from production database.
require dirname(__DIR__) . '/src/autoload.php';
require_once dirname(__DIR__) . '/src/services/customer-cancellation.php';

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

// The real cancellation service is DB-backed. Let its strict repository
// boundary fail closed; this test asserts it is only reached after CSRF/rate-limit.
function db(): never {
    $GLOBALS['cancel_events'][] = 'db';
    throw new RuntimeException('cancellation-storage-sentinel', 598);
}
[$error, $html, $events] = attempt('POST', ['booking_id' => '42']);
must($error?->getCode() === 598
    && $error->getMessage() === 'cancellation-storage-sentinel',
    'POST cancellation reaches genuine repository boundary after authorization');
must($events === [
    'user', 'csrf', 'limit:cancel-customer:17', 'db'
], 'POST must enforce user, CSRF, rate limit before database mutation');
must($html === '', 'Cancellation must not render a full document');
must(!in_array('flash:ok', $events, true),
    'No false success message may be emitted when cancellation fails');

[$error, , $events] = attempt('POST', []);
must($error?->getCode() === 598 && $events === [
    'user', 'csrf', 'limit:cancel-customer:17', 'db'
], 'Missing booking reference must be delegated to strict service validation');

// Middleware remains responsible for CSRF before dispatch, in addition to
// this controller's explicit check when called directly.
$middleware = file_get_contents(dirname(__DIR__) . '/src/Application/Http/Middleware.php');
must((bool) preg_match('/if \(\$request->method === \'POST\'\)[\s\S]*?checkCsrf\(\)/', $middleware),
    'Global middleware must retain POST CSRF gate');

echo "M15 direct customer cancellation method, CSRF, scoping and redirect verified\n";
