<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;
use Queue\Repository\BookingPricePolicyRepository;
use Queue\Repository\BookingRepository;
use Queue\Repository\OrganizationDirectoryRepository;
use Queue\Repository\OrganizationProfileRepository;
use Queue\Repository\PublicServiceOfferingsRepository;
use Queue\Repository\SocialLinksRepository;
use Queue\Service\OrganizationProfileService;
use Queue\Service\SocialLinksService;

final class BookController implements Controller
{
    public function __construct(private readonly Database $database) {}

    public function render(Request $request, string &$title): void
    {
        $orgId = (int) ($_GET['org'] ?? 0);
        $o = \findOrg($orgId, $this->database);
        if (!(new OrganizationDirectoryRepository($this->database))->acceptsBookings($orgId)) {
            \abort(404, 'رزرو جدید این مجموعه در دسترس نیست.');
        }

        $date = (string) ($_GET['date'] ?? date('Y-m-d'));
        if (!\validDate($date)) {
            $date = date('Y-m-d');
        }

        $title = $o['name'];
        $slots = \availableSlots($orgId, $date, $this->database);

        $profileService = new OrganizationProfileService(
            new OrganizationProfileRepository($this->database)
        );
        $publicProfile = $profileService->forOrganization($orgId);
        $profileFields = $profileService->fields();
        $mapLinks = $profileService->mapLinks($publicProfile);
        $socialService = new SocialLinksService(
            new SocialLinksRepository($this->database)
        );
        $socialLinks = $socialService->forOrganization($orgId);
        $socialPlatforms = $socialService->platforms();

        $policy = (new BookingPricePolicyRepository($this->database))->forOrganization($orgId);
        foreach ($slots as &$slot) {
            try {
                $slot['booking_price'] = \Queue\Domain\BookingPrice::calculate(
                    (int) $slot['price_irr'],
                    $policy['mode'],
                    $policy['percent']
                );
                $slot['checkout_available'] =
                    $slot['booking_price']['payable_irr'] === 0 || \config('PAYMENT_ENABLED') === '1';
            } catch (\DomainException $e) {
                $slot['booking_price'] = null;
                $slot['checkout_available'] = false;
            }
        }
        unset($slot);

        $serviceSelectionRequired = (new BookingRepository($this->database))
            ->requiresServiceSelection($orgId);
        $serviceOptions = $serviceSelectionRequired
            ? (new PublicServiceOfferingsRepository($this->database))
                ->publicBookingOfferings($orgId, $date, $slots, $policy)
            : [];
        $customer = \currentUser();
        require dirname(__DIR__, 2) . '/views/book.php';
    }
}
