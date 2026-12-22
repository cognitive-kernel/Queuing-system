<?php
declare(strict_types=1);

namespace Queue\\Controller;

use Queue\\Http\\Request;

final class AccountController implements Controller
{
    public function __construct(private readonly \\Closure $databaseFactory) {}

    public function render(Request $request, string &$title): void
    {
        $u = \\requireUser();
        $title = 'امنیت حساب';
        $database = ($this->databaseFactory)();

        if ($request->method === 'POST') {
            \\checkCsrf();
            if (($_POST['action'] ?? '') === 'save_refund_bank_details') {
                \\rateLimit('refund-bank-details', 5, 900, (string)$u['id']);
                (new \\Queue\\Service\\CustomerRefundDetailsService($database))
                    ->saveForPendingRefunds((int)$u['id'], (string)($_POST['iban'] ?? ''));
                \\flash('ok', 'اطلاعات بانکی ثبت شد؛ واحدهای مربوطه برای انجام استرداد مطلع شدند.');
                \\redirect(\\route('account'));
            }

            \\rateLimit('password-change', 5, 900, (string)$u['id']);
            $accountRepository = new \\Queue\\Repository\\CustomerAccountRepository($database);
            $old = (string)($_POST['old'] ?? '');
            $new = (string)($_POST['new'] ?? '');
            $hash = $accountRepository->passwordHash((int)$u['id']);
            if (!password_verify($old, $hash)) {
                \\abort(403, 'رمز فعلی صحیح نیست.');
            }
            if ($new === $old || strlen($new) < 12 || strlen($new) > 72
                || $new !== ($_POST['confirm'] ?? '')) {
                \\abort(422, 'رمز جدید باید ۱۲ تا ۷۲ بایت باشد و با تکرار آن یکسان باشد.');
            }
            $next = password_hash($new, PASSWORD_DEFAULT);
            if (!$accountRepository->replacePassword((int)$u['id'], $hash, $next)) {
                \\abort(409, 'حساب تغییر کرده است؛ دوباره وارد شوید.');
            }
            session_regenerate_id(true);
            $_SESSION['password_fingerprint'] = \\passwordFingerprint($next);
            unset($_SESSION['csrf']);
            \\audit('password.changed');
            \\flash('ok', 'رمز تغییر کرد.');
            \\redirect(\\route('account'));
        }

        $refundBankOrganizations = (new \\Queue\\Service\\CustomerRefundDetailsService($database))
            ->pendingOrganizations((int)$u['id']);
        require dirname(__DIR__, 2) . '/views/account.php';
    }
}
