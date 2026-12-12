<?php
declare(strict_types=1);

namespace Queue\Http;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $route
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $route = $_GET['route'] ?? 'home';
        if (!is_string($route) || !in_array($method, ['GET', 'POST'], true)) {
            \abort(400, 'درخواست نامعتبر است.');
        }
        return new self($method, $route);
    }
}
