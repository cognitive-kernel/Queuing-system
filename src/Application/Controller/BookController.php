<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class BookController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $orgId = (int) ($_GET['org'] ?? 0);
        $o = \findOrg($orgId);
        if (!\Queue\Repository\OrganizationDirectoryRepository::fromCurrentConnection()->acceptsBookings($orgId)) {
            \abort(404, 'رزرو جدید این مجموعه در دسترس نیست.');
        }

        $date = (string) ($_GET['date'] ?? date('Y-m-d'));
        if (!\validDate($date)) {
            $date = date('Y-m-d');
        }

        $title = $o['name'];
        $slots = \availableSlots($orgId, $date);

        
        
        $profileService = \Queue\Service\OrganizationProfileService::fromCurrentConnection();
        $publicProfile = $profileService->forOrganization($orgId);
        $profileFields = $profileService->fields();
        $mapLinks = $profileService->mapLinks($publicProfile);
        $socialService = new \Queue\Service\SocialLinksService(
            new \Queue\Repository\SocialLinksRepository(
                new \Queue\Infrastructure\Database(\Queue\Service\SocialLinksService::connection())
            )
        );
        $socialLinks = $socialService->forOrganization($orgId);
        $socialPlatforms = $socialService->platforms();

        $policy = (new \Queue\Repository\BookingPricePolicyRepository(new \Queue\Infrastructure\Database(\db())))->forOrganization($orgId);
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

        require_once dirname(__DIR__, 2) . '/repositories/public-service-offerings.php';
        $serviceSelectionRequired = (new \Queue\Repository\BookingRepository(
            new \Queue\Infrastructure\Database(\db())
        ))->requiresServiceSelection($orgId);
        $serviceOptions = $serviceSelectionRequired
            ? \publicBookingOfferings($orgId, $date, $slots, $policy)
            : [];
        $customer = \currentUser();
        require dirname(__DIR__, 2) . '/views/book.php';
    }
}
