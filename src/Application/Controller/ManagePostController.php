<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Infrastructure\Database;

/**
 * Own organization-management POST actions separately from the GET renderer.
 * Existing domain services continue to enforce tenant, CSRF and transaction rules.
 */
final class ManagePostController
{
    public function __construct(private readonly Database $database)
    {
    }

    public function handle(int $org, array $manager): void
    {
                   rateLimit('manage',80,3600,(string)$manager['id']);$action=(string)($_POST['action']??'');
                   if($action==='referral_policy_save'){checkCsrf();(new \Queue\Service\ReferralPolicyService(new \Queue\Repository\ReferralPoliciesRepository($this->database)))->save($org,$_POST);flash('ok','سیاست ارجاع ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if($action==='absence_case_contact'){checkCsrf();(new \Queue\Service\ProviderAbsenceContactService($this->database))->record($org,$_POST);flash('ok','نتیجه تماس ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if(in_array($action,['specialty_create','specialty_edit','specialty_enable','specialty_disable','specialty_assign','specialty_unassign'],true)){checkCsrf();(new \Queue\Service\ProviderSpecialtyManagementService($this->database))->execute($org,$action,$_POST);flash('ok','تخصص واحد ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if(in_array($action,['resource_create','resource_edit','resource_enable','resource_disable','resource_service_attach','resource_service_detach','resource_hours_add','resource_hours_delete','resource_absence_add','resource_absence_delete','resource_opening_add','resource_opening_delete'],true)){checkCsrf();(new \Queue\Service\BookableResourceManagementService($this->database))->execute($org,$action,$_POST);flash('ok','منبع قابل رزرو ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if($action==='provider_service_save'){checkCsrf();(new \Queue\Service\ProviderServiceAssignmentService($this->database))->save($org,$_POST);flash('ok','تعرفه ارائه‌دهنده ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if($action==='cross_unit_service_mapping_save'){
                    checkCsrf();
                    $sourceService=filter_var($_POST['service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    $destinationOrganization=filter_var($_POST['destination_organization_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    $destinationService=filter_var($_POST['destination_service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    if(!$sourceService||!$destinationOrganization||!$destinationService) abort(422,'خدمت مقصد را انتخاب کنید.');
                    (new \Queue\Service\CrossUnitServiceMappingService($this->database))->save(
                     $org,(int)$sourceService,(int)$destinationOrganization,(int)$destinationService,
                     (string)($_POST['reason']??'')
                    );
                    flash('ok','تطبیق دستی خدمت ذخیره شد.');
                    redirect(route('manage',['org'=>$org]));
                   }
                   if($action==='cross_unit_service_mapping_remove'){
                    checkCsrf();
                    $sourceService=filter_var($_POST['service_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    $destinationOrganization=filter_var($_POST['destination_organization_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    if(!$sourceService||!$destinationOrganization) abort(422,'اطلاعات تطبیق نامعتبر است.');
                    (new \Queue\Service\CrossUnitServiceMappingService($this->database))->remove(
                     $org,(int)$sourceService,(int)$destinationOrganization,(string)($_POST['reason']??'')
                    );
                    flash('ok','تطبیق دستی حذف شد؛ تطبیق خودکار دوباره فعال است.');
                    redirect(route('manage',['org'=>$org]));
                   }
                   if(in_array($action,['service_create','service_edit','service_enable','service_disable'],true)){checkCsrf();(new \Queue\Service\ServiceTypeManagementService($this->database))->execute($org,$action,$_POST);flash('ok','خدمت ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if(in_array($action,['break_create','break_edit','break_delete'],true)){checkCsrf();(new \Queue\Service\OrganizationBreakManagementService($this->database))->execute($org,$action,$_POST);flash('ok','زمان استراحت ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if(in_array($action,['provider_create','provider_hours','provider_absence','provider_edit','provider_enable','provider_disable','provider_delete_hours','provider_delete_absence','provider_opening','provider_delete_opening'],true)){
                    checkCsrf();(new \Queue\Service\ProviderManagementService($this->database))->execute($org,$action,$_POST);flash('ok','تنظیمات ارائه‌دهنده ثبت شد.');redirect(route('manage',['org'=>$org]));
                   }
                   if($action==='display_create'){
                    checkCsrf();$_SESSION['new_display_token']=(new \Queue\Service\QueueDisplayManagementService($this->database))->create($org,$_POST);redirect(route('manage',['org'=>$org]));
                   }
                   if($action==='display_edit'){
                    checkCsrf();(new \Queue\Service\QueueDisplayManagementService($this->database))->update($org,$_POST);flash('ok','تنظیمات نمایشگر ذخیره شد.');redirect(route('manage',['org'=>$org]));
                   }
                   if($action==='display_revoke'){
                    checkCsrf();(new \Queue\Service\QueueDisplayManagementService($this->database))->revoke($org,(int)($_POST['display_id']??0));redirect(route('manage',['org'=>$org]));
                   }
                   $message=(new \Queue\Service\OrganizationManagementService($this->database))->execute($org,$action,$_POST,$_FILES);
                   flash('ok',$message);
                   redirect(route('manage',['org'=>$org]));
    }
}
