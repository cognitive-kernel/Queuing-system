<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;

final class ManageController implements Controller
{
    public function __construct(private readonly Database $database)
    {
    }

    public function render(Request $request, string &$title): void
    {
        $module = 'manage';
          
          
          
          
          
          $org=(int)($_GET['org']??0);$u=requireManage($org);$o=findOrg($org);$title=$o['name'];
          if($request->method==='POST'){
           (new ManagePostController($this->database))->handle($org,$u);
          }
        $integrations=\Queue\Repository\IntegrationsRepository::fromCurrentConnection()->settings($org);
        $integrationPolicy=\Queue\Repository\IntegrationPolicyRepository::fromCurrentConnection()->context($org);
        foreach(['sms','payment'] as $kind)if($integrationPolicy['parent_id']!==null && $integrationPolicy['parent_'.$kind.'_policy']==='central')$integrations[$kind.'_provider']='inherit';
        $reminderMinutes=\Queue\Service\ReminderSettingsService::fromCurrentConnection()->minutes($org);
        $smsTemplates=\Queue\Service\SmsTemplatesService::fromCurrentConnection()->forOrganization($org)+\Queue\Domain\NotificationTemplate::DEFAULTS;
        $profileService=\Queue\Service\OrganizationProfileService::fromCurrentConnection();
        $publicProfile=$profileService->forOrganization($org);
        $profileFields=$profileService->fields();
        $mapLinks=$profileService->mapLinks($publicProfile);
        $socialService=new \Queue\Service\SocialLinksService(
            new \Queue\Repository\SocialLinksRepository(
                new \Queue\Infrastructure\Database(\Queue\Service\SocialLinksService::connection())
            )
        );
        $socialLinks=$socialService->forOrganization($org);
        $socialPlatforms=$socialService->platforms();
        $scheduling=(new \Queue\Repository\SchedulingPolicyRepository(new \Queue\Infrastructure\Database(\Queue\Service\SocialLinksService::connection())))->forOrganization($org);
        $tariffs=\Queue\Repository\TariffsRepository::fromCurrentConnection()->forManagement($org);
        $serviceTypes=\Queue\Repository\ServiceTypesRepository::fromCurrentConnection()->managed($org);
        $providersRepository=\Queue\Repository\ProvidersRepository::fromCurrentConnection();
        $providers=$providersRepository->managedProviders($org);
        $specialties=\Queue\Repository\ProviderSpecialtiesRepository::fromCurrentConnection()->managed($org);
        $providerSpecialties=\Queue\Repository\ProviderSpecialtiesRepository::fromCurrentConnection()->assignments($org);
        $bookableRepository=\Queue\Repository\BookableResourcesRepository::fromCurrentConnection();
        $bookableResources=$bookableRepository->managedBookableResources($org);
        $resourceServices=$bookableRepository->managedResourceServices($org);
        $resourceHours=$bookableRepository->managedResourceHours($org);
        $resourceAbsences=$bookableRepository->managedResourceAbsences($org);
        $resourceDateOpenings=$bookableRepository->managedResourceDateOpenings($org);
        $referralPolicy=\Queue\Repository\ReferralPoliciesRepository::fromCurrentConnection()->policy($org);
        $providerServices=\Queue\Repository\ProviderServicesRepository::fromCurrentConnection()->managedProviderServices($org);
        $providerSchedules=$providersRepository->managedProviderSchedules($org);
        $providerDateOpenings=$providersRepository->managedProviderDateOpenings($org);
        $providerAbsences=$providersRepository->managedProviderAbsences($org);
        $providerAbsenceConflicts=$providersRepository->providerAbsenceConflicts($org);
        $providerAbsenceCases=$providersRepository->providerAbsenceCases($org);
        $displayProviders=\Queue\Repository\QueueDisplaysRepository::fromCurrentConnection()->providers($org);
        $displays=\Queue\Repository\QueueDisplaysRepository::fromCurrentConnection()->displays($org);
        $displayAssignments=\Queue\Repository\QueueDisplaysRepository::fromCurrentConnection()->providerAssignments($org);
        $newDisplayToken=$_SESSION['new_display_token']??null;unset($_SESSION['new_display_token']);
        $breaks=\Queue\Repository\OrganizationBreaksRepository::fromCurrentConnection()->managed($org);
        $breakConflicts=\Queue\Repository\OrganizationBreaksRepository::fromCurrentConnection()->conflicts($org);
        $weeklyRules=\Queue\Repository\OrganizationDirectoryRepository::fromCurrentConnection()->weeklyRules($org);
        $dateOverrides=\Queue\Repository\OrganizationDirectoryRepository::fromCurrentConnection()->dateOverrides($org);
        $recentBookings=\Queue\Repository\OrganizationDirectoryRepository::fromCurrentConnection()->recentBookings($org);
        require dirname(__DIR__, 2).'/views/manage.php';
    }
}
