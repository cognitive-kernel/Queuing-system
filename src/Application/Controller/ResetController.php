<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;
use Queue\Repository\CustomerAccountRepository;

final class ResetController implements Controller
{
    public function __construct(private readonly \Closure $databaseFactory) {}

    public function render(Request $request, string &$title): void
    {

        if (!\otpEnabled()) {
            \abort(503, 'سرویس پیامک فعال نیست.');
        }

        if ($request->method === 'POST') {
            \checkChallenge();
            $mobile = \phone((string) ($_POST['mobile'] ?? ''));
            if (!$mobile) {
                \abort(422, 'موبایل نامعتبر است.');
            }
            if (!in_array($_POST['action'] ?? null, ['send', 'reset'], true)) {
                \abort(422, 'عملیات نامعتبر است.');
            }
            if (($_POST['action'] ?? '') === 'send') {
                \sendOtp($mobile, 'reset');
                \flash('ok', 'درخواست ارسال کد ثبت شد.');
                \redirect(\route('reset'));
            }

            \rateLimit('reset-ip', 8, 900);
            $new = (string) ($_POST['password'] ?? '');
            if (strlen($new) < 12 || strlen($new) > 72 || $new !== ($_POST['confirm'] ?? '')) {
                \abort(422, 'رمز جدید یا تکرار آن نامعتبر است.');
            }
            \verifyOtp($mobile, (string) ($_POST['otp'] ?? ''), 'reset');
            $database = ($this->databaseFactory)();
            if (!$database instanceof Database) {
                throw new \LogicException('Reset database factory must return Database');
            }
            (new CustomerAccountRepository($database))->resetCustomerPassword($mobile, $new);
            $_SESSION = [];
            session_regenerate_id(true);
            \flash('ok', 'در صورت وجود حساب مشتری فعال، رمز تغییر کرد.');
            \redirect(\route('login'));
        }

        $resetPending = isset($_SESSION['otp'])
            && ($_SESSION['otp']['purpose'] ?? '') === 'reset'
            && $_SESSION['otp']['expires'] >= time();
        require dirname(__DIR__, 2) . '/views/reset.php';
    }
}
