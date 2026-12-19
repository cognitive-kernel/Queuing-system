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
        $integrations=(new \Queue\Repository\IntegrationsRepository($this->database))->settings($org);
        $integrationPolicy=(new \Queue\Repository\IntegrationPolicyRepository($this->database))->context($org);
        foreach(['sms','payment'] as $kind)if($integrationPolicy['parent_id']!==null && $integrationPolicy['parent_'.$kind.'_policy']==='central')$integrations[$kind.'_provider']='inherit';
        $reminderMinutes=(new \Queue\Service\ReminderSettingsService(new \Queue\Repository\ReminderSettingsRepository($this->database)))->minutes($org);
        $smsTemplates=(new \Queue\Service\SmsTemplatesService(new \Queue\Repository\SmsTemplatesRepository($this->database)))->forOrganization($org)+\Queue\Domain\NotificationTemplate::DEFAULTS;
        $profileService=new \Queue\Service\OrganizationProfileService(new \Queue\Repository\OrganizationProfileRepository($this->database));
        $publicProfile=$profileService->forOrganization($org);
        $profileFields=$profileService->fields();
        $mapLinks=$profileService->mapLinks($publicProfile);
        $socialService=new \Queue\Service\SocialLinksService(
            new \Queue\Repository\SocialLinksRepository($this->database)
        );
        $socialLinks=$socialService->forOrganization($org);
        $socialPlatforms=$socialService->platforms();
        $scheduling=(new \Queue\Repository\SchedulingPolicyRepository($this->database))->forOrganization($org);
        $tariffs=new \Queue\Repository\TariffsRepository($this->database)->forManagement($org);
        $serviceTypes=new \Queue\Repository\ServiceTypesRepository($this->database)->managed($org);
        $providersRepository=new \Queue\Repository\ProvidersRepository($this->database);
        $providers=$providersRepository->managedProviders($org);
        $specialties=new \Queue\Repository\ProviderSpecialtiesRepository($this->database)->managed($org);
        $providerSpecialties=new \Queue\Repository\ProviderSpecialtiesRepository($this->database)->assignments($org);
        $bookableRepository=new \Queue\Repository\BookableResourcesRepository($this->database);
        $bookableResources=$bookableRepository->managedBookableResources($org);
        $resourceServices=$bookableRepository->managedResourceServices($org);
        $resourceHours=$bookableRepository->managedResourceHours($org);
        $resourceAbsences=$bookableRepository->managedResourceAbsences($org);
        $resourceDateOpenings=$bookableRepository->managedResourceDateOpenings($org);
        $referralPolicy=new \Queue\Repository\ReferralPoliciesRepository($this->database)->policy($org);
        $providerServices=new \Queue\Repository\ProviderServicesRepository($this->database)->managedProviderServices($org);
        $providerSchedules=$providersRepository->managedProviderSchedules($org);
        $providerDateOpenings=$providersRepository->managedProviderDateOpenings($org);
        $providerAbsences=$providersRepository->managedProviderAbsences($org);
        $providerAbsenceConflicts=$providersRepository->providerAbsenceConflicts($org);
        $providerAbsenceCases=$providersRepository->providerAbsenceCases($org);
        $displayProviders=new \Queue\Repository\QueueDisplaysRepository($this->database)->providers($org);
        $displays=new \Queue\Repository\QueueDisplaysRepository($this->database)->displays($org);
        $displayAssignments=new \Queue\Repository\QueueDisplaysRepository($this->database)->providerAssignments($org);
        $newDisplayToken=$_SESSION['new_display_token']??null;unset($_SESSION['new_display_token']);
        $breaks=new \Queue\Repository\OrganizationBreaksRepository($this->database)->managed($org);
        $breakConflicts=new \Queue\Repository\OrganizationBreaksRepository($this->database)->conflicts($org);
        $weeklyRules=new \Queue\Repository\OrganizationDirectoryRepository($this->database)->weeklyRules($org);
        $dateOverrides=new \Queue\Repository\OrganizationDirectoryRepository($this->database)->dateOverrides($org);
        $recentBookings=new \Queue\Repository\OrganizationDirectoryRepository($this->database)->recentBookings($org);
        require dirname(__DIR__, 2).'/views/manage.php';
    }
}
