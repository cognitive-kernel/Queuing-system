<?php
declare(strict_types=1);
function esc(string|int|null $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function route(string $name, array $params = []): string {
    return '/?'.http_build_query(array_merge(['route'=>$name], $params));
}
function redirect(string $to): never { header('Location: '.$to, true, 303); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'] = ['type'=>$type,'message'=>$message]; }
function csrf(): string {
    if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrfField(): string { return '<input type="hidden" name="csrf" value="'.esc(csrf()).'">'; }
function checkCsrf(): void {
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) abort(419, 'درخواست نامعتبر است؛ صفحه را تازه‌سازی کنید.');
}
function abort(int $status, string $message): never {
    http_response_code($status);
    throw new RuntimeException($message, $status);
}
