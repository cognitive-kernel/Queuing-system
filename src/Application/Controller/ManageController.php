<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class ManageController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $module = 'manage';
        require_once dirname(__DIR__, 2).'/services/organization-management.php';
          
          require_once dirname(__DIR__, 2).'/services/integrations.php';
          require_once dirname(__DIR__, 2).'/services/integration-policy.php';
          
          require_once dirname(__DIR__, 2).'/services/organization-logo.php';
          
          require_once dirname(__DIR__, 2).'/services/queue-displays.php';
          require_once dirname(__DIR__, 2).'/services/providers.php';
          require_once dirname(__DIR__, 2).'/services/provider-specialties.php';
          require_once dirname(__DIR__, 2).'/services/bookable-resources.php';
          require_once dirname(__DIR__, 2).'/services/organization-breaks.php';
          require_once dirname(__DIR__, 2).'/services/service-types.php';
          require_once dirname(__DIR__, 2).'/services/provider-services.php';
          require_once dirname(__DIR__, 2).'/services/provider-absence-cases.php';
          
          
          $org=(int)($_GET['org']??0);$u=requireManage($org);$o=findOrg($org);$title=$o['name'];
          if($request->method==='POST'){
           rateLimit('manage',80,3600,(string)$u['id']);$action=(string)($_POST['action']??'');
           if($action==='referral_policy_save'){checkCsrf();(new \Queue\Service\ReferralPolicyService(\Queue\Repository\ReferralPoliciesRepository::fromCurrentConnection()))->save($org,$_POST);flash('ok','سیاست ارجاع ثبت شد.');redirect(route('manage',['org'=>$org]));}
           if($action==='absence_case_contact'){checkCsrf();recordAbsenceCaseContact($org,$_POST);flash('ok','نتیجه تماس ثبت شد.');redirect(route('manage',['org'=>$org]));}
           if(in_array($action,['specialty_create','specialty_edit','specialty_enable','specialty_disable','specialty_assign','specialty_unassign'],true)){checkCsrf();manageSpecialty($org,$action,$_POST);flash('ok','تخصص واحد ثبت شد.');redirect(route('manage',['org'=>$org]));}
           if(in_array($action,['resource_create','resource_edit','resource_enable','resource_disable','resource_service_attach','resource_service_detach','resource_hours_add','resource_hours_delete','resource_absence_add','resource_absence_delete','resource_opening_add','resource_opening_delete'],true)){checkCsrf();manageBookableResource($org,$action,$_POST);flash('ok','منبع قابل رزرو ثبت شد.');redirect(route('manage',['org'=>$org]));}
           if($action==='provider_service_save'){checkCsrf();saveProviderService($org,$_POST);flash('ok','تعرفه ارائه‌دهنده ثبت شد.');redirect(route('manage',['org'=>$org]));}
           if(in_array($action,['service_create','service_edit','service_enable','service_disable'],true)){checkCsrf();manageServiceType($org,$action,$_POST);flash('ok','خدمت ثبت شد.');redirect(route('manage',['org'=>$org]));}
           if(in_array($action,['break_create','break_edit','break_delete'],true)){checkCsrf();changeOrganizationBreak($org,$action,$_POST);flash('ok','زمان استراحت ثبت شد.');redirect(route('manage',['org'=>$org]));}
           if(in_array($action,['provider_create','provider_hours','provider_absence','provider_edit','provider_enable','provider_disable','provider_delete_hours','provider_delete_absence','provider_opening','provider_delete_opening'],true)){
            checkCsrf();manageProvider($org,$action,$_POST);flash('ok','تنظیمات ارائه‌دهنده ثبت شد.');redirect(route('manage',['org'=>$org]));
           }
           if($action==='display_create'){
            checkCsrf();$_SESSION['new_display_token']=createQueueDisplay($org,$_POST);redirect(route('manage',['org'=>$org]));
           }
           if($action==='display_edit'){
            checkCsrf();updateQueueDisplay($org,$_POST);flash('ok','تنظیمات نمایشگر ذخیره شد.');redirect(route('manage',['org'=>$org]));
           }
           if($action==='display_revoke'){
            checkCsrf();revokeQueueDisplay($org,(int)($_POST['display_id']??0));redirect(route('manage',['org'=>$org]));
           }
           $message=manageOrganizationAction($org,$action,$_POST,$_FILES);
           flash('ok',$message);
           redirect(route('manage',['org'=>$org]));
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
