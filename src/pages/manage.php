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
  require_once dirname(__DIR__).'/services/queue-displays.php';
  $org=(int)($_GET['org']??0);$u=requireManage($org);$o=findOrg($org);$title=$o['name'];
  if($method==='POST'){
   rateLimit('manage',80,3600,(string)$u['id']);$action=(string)($_POST['action']??'');
   if($action==='display_create'){
    checkCsrf();$_SESSION['new_display_token']=createQueueDisplay($org,$_POST);redirect(route('manage',['org'=>$org]));
   }
   if($action==='display_revoke'){
    checkCsrf();revokeQueueDisplay($org,(int)($_POST['display_id']??0));redirect(route('manage',['org'=>$org]));
   }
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
$displayProviders=query('SELECT id,full_name FROM service_providers WHERE organization_id=? AND active=1 ORDER BY full_name,id',[$org])->fetchAll();
$displays=query('SELECT id,title,mode,active FROM queue_displays WHERE organization_id=? ORDER BY id DESC',[$org])->fetchAll();
$newDisplayToken=$_SESSION['new_display_token']??null;unset($_SESSION['new_display_token']);
$weeklyRules=weeklyRules($org);
$dateOverrides=dateOverrides($org);
$recentBookings=recentBookings($org);
require dirname(__DIR__).'/views/manage.php';
