<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;

final class ManageController implements Controller
{
    private ?Database $database = null;

    public function __construct(private readonly \Closure $databaseFactory)
    {
    }

    private function database(): Database
    {
        return $this->database ??= ($this->databaseFactory)();
    }

    public function render(Request $request, string &$title): void
    {
        $module = 'manage';
        $database = $this->database();
        $org = (int) ($_GET['org'] ?? 0);
        $u = requireManage($org, $database);
        $o = findOrg($org, $database);
        $title = $o['name'];

        if($request->method==='POST'){
            (new ManagePostController($database))->handle($org, $u);
        }

        $integrations = (new \Queue\Repository\IntegrationsRepository($database))->settings($org);
        $integrationPolicy = (new \Queue\Repository\IntegrationPolicyRepository($database))->context($org);
        foreach (['sms', 'payment'] as $kind) {
            if ($integrationPolicy['parent_id'] !== null && $integrationPolicy['parent_' . $kind . '_policy'] === 'central') {
                $integrations[$kind . '_provider'] = 'inherit';
            }
        }
        $reminderMinutes = (new \Queue\Service\ReminderSettingsService(new \Queue\Repository\ReminderSettingsRepository($database)))->minutes($org);
        $smsTemplates = (new \Queue\Service\SmsTemplatesService(new \Queue\Repository\SmsTemplatesRepository($database)))->forOrganization($org) + \Queue\Domain\NotificationTemplate::DEFAULTS;
        $profileService = new \Queue\Service\OrganizationProfileService(new \Queue\Repository\OrganizationProfileRepository($database));
        $publicProfile = $profileService->forOrganization($org);
        $profileFields = $profileService->fields();
        $mapLinks = $profileService->mapLinks($publicProfile);
        $socialService = new \Queue\Service\SocialLinksService(new \Queue\Repository\SocialLinksRepository($database));
        $socialLinks = $socialService->forOrganization($org);
        $socialPlatforms = $socialService->platforms();
        $scheduling = (new \Queue\Repository\SchedulingPolicyRepository($database))->forOrganization($org);
        $tariffs = (new \Queue\Repository\TariffsRepository($database))->forManagement($org);
        $serviceTypes = (new \Queue\Repository\ServiceTypesRepository($database))->managed($org);
        $mappingRepository = new \Queue\Repository\CrossUnitServiceMappingRepository($database);
        $crossUnitServiceTargets = $mappingRepository->destinationOptions(managingOrgs((int)$u['id'], $database), $org);
        $crossUnitServiceMappings = $mappingRepository->mappingsForSource($org);
        $crossUnitServiceMappingHistory = $mappingRepository->historyForSource($org);
        $providersRepository = new \Queue\Repository\ProvidersRepository($database);
        $providers = $providersRepository->managedProviders($org);
        $specialtyRepository = new \Queue\Repository\ProviderSpecialtiesRepository($database);
        $specialties = $specialtyRepository->managed($org);
        $providerSpecialties = $specialtyRepository->assignments($org);
        $bookableRepository = new \Queue\Repository\BookableResourcesRepository($database);
        $bookableResources = $bookableRepository->managedBookableResources($org);
        $resourceServices = $bookableRepository->managedResourceServices($org);
        $resourceServiceHistory = $bookableRepository->managedResourceServiceHistory($org);
        $resourceHours = $bookableRepository->managedResourceHours($org);
        $resourceAbsences = $bookableRepository->managedResourceAbsences($org);
        $resourceDateOpenings = $bookableRepository->managedResourceDateOpenings($org);
        $referralPolicy = (new \Queue\Repository\ReferralPoliciesRepository($database))->policy($org);
        $providerServices = (new \Queue\Repository\ProviderServicesRepository($database))->managedProviderServices($org);
        $providerSchedules = $providersRepository->managedProviderSchedules($org);
        $providerDateOpenings = $providersRepository->managedProviderDateOpenings($org);
        $providerAbsences = $providersRepository->managedProviderAbsences($org);
        $providerAbsenceConflicts = $providersRepository->providerAbsenceConflicts($org);
        $providerAbsenceCases = $providersRepository->providerAbsenceCases($org);
        $displayRepository = new \Queue\Repository\QueueDisplaysRepository($database);
        $displayProviders = $displayRepository->providers($org);
        $displays = $displayRepository->displays($org);
        $displayAssignments = $displayRepository->providerAssignments($org);
        $newDisplayToken = $_SESSION['new_display_token'] ?? null;
        unset($_SESSION['new_display_token']);
        $breakRepository = new \Queue\Repository\OrganizationBreaksRepository($database);
        $breaks = $breakRepository->managed($org);
        $breakConflicts = $breakRepository->conflicts($org);
        $organizationDirectory = new \Queue\Repository\OrganizationDirectoryRepository($database);
        $weeklyRules = $organizationDirectory->weeklyRules($org);
        $dateOverrides = $organizationDirectory->dateOverrides($org);
        $recentBookings = $organizationDirectory->recentBookings($org);
        require dirname(__DIR__, 2) . '/views/manage.php';
    }
}
