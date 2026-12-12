<?php
declare(strict_types=1);

namespace Queue\Http;

final class Middleware
{
    public function handle(Request $request): void
    {
        \refreshOrganizationValidity();
        if ($request->method === 'POST') {
            \checkCsrf();
        }
        $user = \currentUser();
        if ($user && (int)$user['must_change_password']
            && !in_array($request->route, ['account', 'logout'], true)) {
            \redirect(\route('account'));
        }
    }
}
