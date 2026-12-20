<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;
use Queue\Repository\CustomerAccountRepository;

final class AuthController implements Controller
{
    public function __construct(private readonly \Closure $databaseFactory) {}

    public function render(Request $request, string &$title): void
    {

        if (\currentUser()) {
            \redirect(\route('dashboard'));
        }

        $page = $request->route;
        $register = $page === 'register';
        $title = $register ? 'ثبت‌نام' : 'ورود';

        if ($request->method === 'POST') {
            \rateLimit($request->route, $register ? 5 : 10, $register ? 3600 : 900);
            \checkChallenge();
            if ($register) {
                $first = trim((string) ($_POST['first'] ?? ''));
                $last = trim((string) ($_POST['last'] ?? ''));
                $mobile = \phone((string) ($_POST['mobile'] ?? ''));
                $pass = (string) ($_POST['password'] ?? '');
                if (mb_strlen($first) < 2 || mb_strlen($first) > 90
                    || mb_strlen($last) < 2 || mb_strlen($last) > 90
                    || !$mobile || strlen($pass) < 12 || strlen($pass) > 72) {
                    \abort(422, 'نام، نام خانوادگی، موبایل و رمز حداقل ۱۲ کاراکتری الزامی است.');
                }
                if (\otpEnabled()) {
                    \verifyOtp($mobile, (string) ($_POST['otp'] ?? ''));
                } elseif (\config('APP_ENV', 'production') !== 'development') {
                    \abort(503, 'ثبت نام تا تنظیم سرویس پیامک غیرفعال است.');
                }
                $database = ($this->databaseFactory)();
                if (!$database instanceof Database) {
                    throw new \LogicException('Authentication database factory must return Database');
                }
                $accountRepository = new CustomerAccountRepository($database);
                try {
                    $id = $accountRepository->createCustomer($mobile, $first, $last, $pass);
                } catch (\PDOException $e) {
                    if ($e->getCode() === '23000') {
                        \abort(409, 'این موبایل قبلاً ثبت شده است.');
                    }
                    throw $e;
                }
            } else {
                $login = trim((string) ($_POST['login'] ?? ''));
                $login = \phone($login) ?? $login;
                \rateLimit('login-account', 15, 900, mb_strtolower($login));
                $database = ($this->databaseFactory)();
                if (!$database instanceof Database) {
                    throw new \LogicException('Authentication database factory must return Database');
                }
                $accountRepository = new CustomerAccountRepository($database);
                $u = $accountRepository->byLogin($login);
                if (!$u || !(int) $u['is_active']
                    || ((int) $u['must_change_password']
                        && !$accountRepository->recoveryValid((int) $u['id']))
                    || !password_verify((string) ($_POST['password'] ?? ''), $u['password_hash'])) {
                    \abort(401, 'اطلاعات ورود صحیح نیست.');
                }
                $id = (int) $u['id'];
                $verifiedHash = $u['password_hash'];
            }
            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            $_SESSION['session_version'] = (int) ($u['session_version'] ?? 0);
            $_SESSION['last_activity'] = time();
            $_SESSION['password_fingerprint'] =
                \passwordFingerprint($verifiedHash ?? $accountRepository->passwordHash($id));
            unset($_SESSION['csrf']);
            \redirect(\route(!empty($u['must_change_password']) ? 'account' : 'dashboard'));
        }

        require dirname(__DIR__, 2) . '/views/auth.php';
    }
}
