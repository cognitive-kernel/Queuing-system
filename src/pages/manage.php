<?php
declare(strict_types=1);
  require_once dirname(__DIR__).'/services/organization-management.php';
  require_once dirname(__DIR__).'/services/social-links.php';
  require_once dirname(__DIR__).'/services/sms-templates.php';
  require_once dirname(__DIR__).'/services/integrations.php';
  require_once dirname(__DIR__).'/services/integration-policy.php';
  require_once dirname(__DIR__).'/services/reminder-settings.php';
  require_once dirname(__DIR__).'/services/organization-profile.php';
  require_once dirname(__DIR__).'/services/organization-logo.php';
  require_once dirname(__DIR__).'/repositories/schedule-rules.php';
  require_once dirname(__DIR__).'/repositories/organization.php';
  $org=(int)($_GET['org']??0);$u=requireManage($org);$o=findOrg($org);$title=$o['name'];
  if($method==='POST'){
   rateLimit('manage',80,3600,(string)$u['id']);$action=(string)($_POST['action']??'');
   $message=manageOrganizationAction($org,$action,$_POST,$_FILES);
   flash('ok',$message);
   redirect(route('manage',['org'=>$org]));
  }
$integrations=integrationSettings($org);
$integrationPolicy=integrationPolicyContext($org);
foreach(['sms','payment'] as $kind)if($integrationPolicy['parent_id']!==null && $integrationPolicy['parent_'.$kind.'_policy']==='central')$integrations[$kind.'_provider']='inherit';
$reminderMinutes=reminderMinutes($org);
$smsTemplates=organizationSmsTemplates($org)+\Queue\Domain\NotificationTemplate::DEFAULTS;
$publicProfile=organizationProfile($org);
$profileFields=profileFields();
$mapLinks=organizationMapLinks($publicProfile);
$socialLinks=organizationSocialLinks($org);
$socialPlatforms=socialPlatforms();
$scheduling=schedulingPolicy($org);
$tariffs=organizationTariffs($org);
$weeklyRules=weeklyRules($org);
$dateOverrides=dateOverrides($org);
$recentBookings=recentBookings($org);
require dirname(__DIR__).'/views/manage.php';
