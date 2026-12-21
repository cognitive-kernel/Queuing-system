<?php
declare(strict_types=1);

namespace Queue\Controller;

final class ControllerFactory
{
    public function create(string $module): Controller
    {
        return match ($module) {
            'home' => new HomeController(new \Queue\Infrastructure\Database(\db())),
            'subscription' => new SubscriptionController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'subscription-return' => new SubscriptionReturnController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'queue-display' => new QueueDisplayController(),
            'queue-snapshot' => new QueueSnapshotController(),
            'reset' => new ResetController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'otp' => new OtpController(),
            'auth' => new AuthController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'logout' => new LogoutController(),
            'account' => new AccountController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'users' => new UsersController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'manage-bookings' => new ManageBookingsController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'reception' => new ReceptionController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'reports' => new ReportsController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'receipt' => new ReceiptController(new \Queue\Infrastructure\Database(\db())),
            'receipt-verify' => new ReceiptVerificationController(new \Queue\Infrastructure\Database(\db())),
            'dashboard' => new DashboardController(new \Queue\Infrastructure\Database(\db())),
            'book' => new BookController(new \Queue\Infrastructure\Database(\db())),
            'reserve' => new ReserveController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'topup' => new TopUpController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'payment-return' => new PaymentReturnController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'cancel' => new CancelController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'admin' => new AdminController(static fn() => new \Queue\Infrastructure\Database(\db())),
            'manage' => new ManageController(static fn() => new \Queue\Infrastructure\Database(\db())),
            default => throw new \LogicException('Unknown controller'),
        };
    }
}
