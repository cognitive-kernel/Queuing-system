<?php
declare(strict_types=1);

namespace Queue\Http;

final class Router
{
    private const POST_ONLY = ['reserve', 'topup', 'cancel', 'logout'];
    private const GET_ONLY = ['home', 'book', 'dashboard', 'reports', 'receipt', 'receipt-verify', 'payment-return', 'queue-display', 'queue-snapshot', 'subscription-return'];

    public function __construct(private readonly array $routes)
    {
    }

    public function resolve(Request $request): string
    {
        $module = $this->routes[$request->route] ?? null;
        if ($module === null) {
            \abort(404, 'صفحه پیدا نشد.');
        }
        if (($request->method !== 'POST' && in_array($request->route, self::POST_ONLY, true))
            || ($request->method !== 'GET' && in_array($request->route, self::GET_ONLY, true))) {
            \abort(405, 'روش غیرمجاز');
        }
        return $module;
    }
}
