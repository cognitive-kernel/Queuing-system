<?php
declare(strict_types=1);

namespace Queue\\Controller;

/**
 * Own organization-management POST actions separately from the GET renderer.
 * Existing domain services continue to enforce tenant, CSRF and transaction rules.
 */
final class ManagePostController
{
    public function handle(int $org, array $manager): void
    {
                   rateLimit('manage',80,3600,(string)$manager['id']);$action=(string)($_POST['action']??'');
                   if($action==='referral_policy_save'){checkCsrf();(new \Queue\Service\ReferralPolicyService(\Queue\Repository\ReferralPoliciesRepository::fromCurrentConnection()))->save($org,$_POST);flash('ok','سیاست ارجاع ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if($action==='absence_case_contact'){checkCsrf();\Queue\Service\ProviderAbsenceContactService::fromCurrentConnection()->record($org,$_POST);flash('ok','نتیجه تماس ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if(in_array($action,['specialty_create','specialty_edit','specialty_enable','specialty_disable','specialty_assign','specialty_unassign'],true)){checkCsrf();\Queue\Service\ProviderSpecialtyManagementService::fromCurrentConnection()->execute($org,$action,$_POST);flash('ok','تخصص واحد ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if(in_array($action,['resource_create','resource_edit','resource_enable','resource_disable','resource_service_attach','resource_service_detach','resource_hours_add','resource_hours_delete','resource_absence_add','resource_absence_delete','resource_opening_add','resource_opening_delete'],true)){checkCsrf();\Queue\Service\BookableResourceManagementService::fromCurrentConnection()->execute($org,$action,$_POST);flash('ok','منبع قابل رزرو ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if($action==='provider_service_save'){checkCsrf();\Queue\Service\ProviderServiceAssignmentService::fromCurrentConnection()->save($org,$_POST);flash('ok','تعرفه ارائه‌دهنده ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if(in_array($action,['service_create','service_edit','service_enable','service_disable'],true)){checkCsrf();\Queue\Service\ServiceTypeManagementService::fromCurrentConnection()->execute($org,$action,$_POST);flash('ok','خدمت ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if(in_array($action,['break_create','break_edit','break_delete'],true)){checkCsrf();\Queue\Service\OrganizationBreakManagementService::fromCurrentConnection()->execute($org,$action,$_POST);flash('ok','زمان استراحت ثبت شد.');redirect(route('manage',['org'=>$org]));}
                   if(in_array($action,['provider_create','provider_hours','provider_absence','provider_edit','provider_enable','provider_disable','provider_delete_hours','provider_delete_absence','provider_opening','provider_delete_opening'],true)){
                    checkCsrf();\Queue\Service\ProviderManagementService::fromCurrentConnection()->execute($org,$action,$_POST);flash('ok','تنظیمات ارائه‌دهنده ثبت شد.');redirect(route('manage',['org'=>$org]));
                   }
                   if($action==='display_create'){
                    checkCsrf();$_SESSION['new_display_token']=\Queue\Service\QueueDisplayManagementService::fromCurrentConnection()->create($org,$_POST);redirect(route('manage',['org'=>$org]));
                   }
                   if($action==='display_edit'){
                    checkCsrf();\Queue\Service\QueueDisplayManagementService::fromCurrentConnection()->update($org,$_POST);flash('ok','تنظیمات نمایشگر ذخیره شد.');redirect(route('manage',['org'=>$org]));
                   }
                   if($action==='display_revoke'){
                    checkCsrf();\Queue\Service\QueueDisplayManagementService::fromCurrentConnection()->revoke($org,(int)($_POST['display_id']??0));redirect(route('manage',['org'=>$org]));
                   }
                   $message=\Queue\Service\OrganizationManagementService::fromCurrentConnection()->execute($org,$action,$_POST,$_FILES);
                   flash('ok',$message);
                   redirect(route('manage',['org'=>$org]));
    }
}
