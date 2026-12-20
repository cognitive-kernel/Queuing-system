<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;
use Queue\Repository\BookingPricePolicyRepository;
use Queue\Repository\BookingRepository;
use Queue\Repository\IntegrationPolicyRepository;
use Queue\Repository\OrganizationDirectoryRepository;
use Queue\Repository\PaymentIntentRepository;
use Queue\Service\BookingService;
use Queue\Service\PaymentCheckoutService;
use Queue\Service\PaymentHoldService;

final class ReserveController implements Controller
{
    public function __construct(private readonly \Closure $databaseFactory) {}

    public function render(Request $request, string &$title): void
    {
        if ($request->method !== 'POST') abort(405, 'روش غیرمجاز');
        $u = requireUser();
        rateLimit('reserve-ip', 30, 600);
        rateLimit('reserve-account', 10, 600, (string) $u['id']);
        checkChallenge();
        if (!$u['phone']) abort(403, 'برای رزرو حساب مشتری با شماره موبایل لازم است.');

        $org = (int) ($_POST['org'] ?? 0);
        $date = (string) ($_POST['date'] ?? '');
        $time = (string) ($_POST['time'] ?? '');

        // A single radio value keeps time, service and provider in one atomic selection.
        $serviceId = null;
        $providerId = null;
        $resourceId = null;
        $selection = $_POST['selection'] ?? null;
        if ($selection !== null) {
            if (!is_string($selection) || !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]\|([1-9][0-9]*)\|([1-9][0-9]*)\|(0|[1-9][0-9]*)$/D', $selection, $matches)) {
                abort(422, 'انتخاب خدمت نامعتبر است.');
            }
            $time = substr($selection, 0, 5);
            $serviceId = filter_var($matches[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $providerId = filter_var($matches[3], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $resourceId = $matches[4] === '0' ? null : filter_var($matches[4], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$serviceId || !$providerId || ($matches[4] !== '0' && !$resourceId)) abort(422, 'انتخاب خدمت یا منبع نامعتبر است.');
        }
        if (!validDate($date) || !validTime($time)) abort(422, 'تاریخ یا زمان نامعتبر');

        $database = ($this->databaseFactory)();
        if (!$database instanceof Database) {
            throw new \LogicException('Reservation database factory must return Database');
        }
        $directory = new OrganizationDirectoryRepository($database);
        if (!$directory->acceptsBookings($org)) abort(403, 'رزرو جدید این مجموعه در دسترس نیست.');

        $policyRepository = new BookingPricePolicyRepository($database);
        $policy = $policyRepository->forOrganization($org);
        $repository = new BookingRepository($database);
        $choice = $repository->selectedService($serviceId, $providerId, $org);
        $freeService = $choice !== null && (int) $choice['fee_irr'] === 0;

        // In AJAX mode never create a payment hold or redirect to a gateway.
        // The client-side free marker is only a hint; authoritative price and policy
        // are always checked on the server immediately before the booking service.
        if (partialRoute() === 'reserve' && $policy['mode'] !== 'free' && !$freeService) {
            abort(409, 'تعرفه تغییر کرده است؛ برای پرداخت، وضعیت رزرو را دوباره بررسی کنید.');
        }
        if ($policy['mode'] !== 'free' && !$freeService) {
            if (config('PAYMENT_ENABLED', '0') !== '1') abort(503, 'پرداخت آنلاین هنوز فعال نیست.');
            $callback = config('PAYMENT_CALLBACK_URL');
            if (!filter_var($callback, FILTER_VALIDATE_URL) || parse_url($callback, PHP_URL_SCHEME) !== 'https' || parse_url($callback, PHP_URL_FRAGMENT) !== null) {
                abort(503, 'تنظیمات بازگشت پرداخت ناقص است.');
            }
            $integrationPolicy = new IntegrationPolicyRepository($database);
            $hold = new PaymentHoldService(
                $database,
                $repository,
                new PaymentIntentRepository($database),
                availableSlots(...),
                $policyRepository->forOrganization(...),
                $integrationPolicy->effective(...)
            );
            $token = $hold->hold(new \Queue\Domain\BookingRequest($org, (int) $u['id'], $date, $time, $serviceId, $providerId, $resourceId));
            $checkout = new PaymentCheckoutService($database, new \Queue\Payment\ZarinpalGateway());
            redirect($checkout->start($token, (int) $u['id'], $callback));
        }

        $bookingRequest = new \Queue\Domain\BookingRequest(
            $org, (int) $u['id'], $date, $time, $serviceId, $providerId, $resourceId
        );
        $bookingService = new BookingService($database, $repository, availableSlots(...), audit(...));
        $ref = $bookingService->create($bookingRequest);
        if (partialRoute() === 'reserve') {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode([
                'reference' => $ref,
                'message' => 'نوبت ثبت شد. کد رهگیری: ' . $ref . ' (این ثبت به معنی پرداخت هزینه نیست.)',
                'dashboard' => route('dashboard')
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            exit;
        }
        flash('ok', 'نوبت ثبت شد. کد رهگیری: ' . $ref . ' (این ثبت به معنی پرداخت هزینه نیست.)');
        redirect(route('dashboard'));
    }
}
