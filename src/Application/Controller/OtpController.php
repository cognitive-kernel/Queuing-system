<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class OtpController implements Controller
{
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
            \sendOtp($mobile);
            \flash('ok', 'کد تأیید ارسال شد.');
            \redirect(\route('register'));
        }

        require dirname(__DIR__, 2) . '/views/otp.php';
    }
}
