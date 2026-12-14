<?php
declare(strict_types=1);
function esc(string|int|null $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function basePath(): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($script), '/');
    return $dir === '.' ? '' : $dir;
}
function assetUrl(string $path): string {
    return basePath().'/'.ltrim($path, '/');
}
function route(string $name, array $params = []): string {
    return basePath().'/?'.http_build_query(array_merge(['route'=>$name], $params));
}
function partialRoute(): ?string {
    $route=$_GET['route']??null;
    $header=$_SERVER['HTTP_X_QUEUE_PARTIAL']??null;
    if(!is_string($route) || !is_string($header))return null;
    return match($route) {
        'manage-bookings' => $header==='manager-workspace' ? $route : null,
        'manage' => $header==='manage-workspace' ? $route : null,
        'account' => $header==='account-workspace' ? $route : null,
        // Identity POSTs keep errors inside the form; success navigates to
        // dashboard/account after server-side session regeneration.
        'login', 'register' => $header==='auth-workspace'
            && ($_SERVER['REQUEST_METHOD']??'GET')==='POST' ? $route : null,
        // OTP sends only POST; password recovery also allows an authorized GET
        // to switch from SMS request to code-entry without full navigation.
        'otp' => $header==='identity-workspace'
            && ($_SERVER['REQUEST_METHOD']??'GET')==='POST' ? $route : null,
        'reset' => $header==='identity-workspace'
            && in_array(($_SERVER['REQUEST_METHOD']??'GET'),['GET','POST'],true) ? $route : null,
        'dashboard' => $header==='dashboard-workspace' && ($_SERVER['REQUEST_METHOD']??'GET')==='GET' ? $route : null,
        'book' => $header==='book-workspace' && ($_SERVER['REQUEST_METHOD']??'GET')==='GET' ? $route : null,
        // Free bookings may return a JSON confirmation, but never start a PSP hold
        // while in partial mode. The reservation handler rechecks live policy.
        'reserve' => $header==='book-workspace' && ($_SERVER['REQUEST_METHOD']??'GET')==='POST' ? $route : null,
        // Cancellation is a POST-only mutation; the partial response redirects
        // to an authenticated dashboard GET, never directly returns financial HTML.
        'cancel' => $header==='dashboard-workspace' && ($_SERVER['REQUEST_METHOD']??'GET')==='POST' ? $route : null,
        'reception' => $header==='reception-workspace' ? $route : null,
        'users' => $header==='users-workspace' ? $route : null,
        'reports' => $header==='reports-workspace'
            && ($_SERVER['REQUEST_METHOD']??'GET')==='GET'
            && !isset($_GET['format']) ? $route : null,
        // Report filters only: never intercept financial POST, receipt display
        // or CSV exports from the superadmin screen.
        'admin' => $header==='admin-workspace'
            && !isset($_GET['export']) && !isset($_GET['receipt'])
            && !isset($_GET['refund_receipt'])
            && (
                ($_SERVER['REQUEST_METHOD']??'GET')==='GET'
                || (
                    ($_SERVER['REQUEST_METHOD']??'GET')==='POST'
                    && in_array($_POST['action']??null, [
                        'org','manager','toggle','validity','subscription_plan',
                        'subscription_retry','subscription_attach_authority',
                        'subscription_refund'
                    ], true)
                )
            ) ? $route : null,
        default => null,
    };
}
function redirect(string $to): never {
    // PRG remains the non-JavaScript fallback. AJAX only opts in on a
    // validated per-route header and the destination is revalidated by JS.
    if(partialRoute()!==null){
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['redirect'=>$to], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
    header('Location: '.$to, true, 303);
    exit;
}
function flash(string $type, string $message): void { $_SESSION['flash'] = ['type'=>$type,'message'=>$message]; }
function csrf(): string {
    return \Queue\Security\Csrf::token();
}
function csrfField(): string { return '<input type="hidden" name="csrf" value="'.esc(csrf()).'">'; }
function checkCsrf(): void {
    if (!\Queue\Security\Csrf::verify($_POST['csrf'] ?? null)) abort(419, 'درخواست نامعتبر است؛ صفحه را تازه‌سازی کنید.');
}
function abort(int $status, string $message): never {
    if (PHP_SAPI !== 'cli' && !headers_sent()) http_response_code($status);
    throw new RuntimeException($message, $status);
}
