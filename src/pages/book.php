<?php
declare(strict_types=1);
  $orgId=(int)($_GET['org']??0);$o=findOrg($orgId);if(!(int)$o['is_active']||($o['parent_id']&&!((int)findOrg((int)$o['parent_id'])['is_active'])))abort(404,'مجموعه غیرفعال است.');
  $date=(string)($_GET['date']??date('Y-m-d'));if(!validDate($date))$date=date('Y-m-d');
  $title=$o['name'];$slots=availableSlots($orgId,$date);
require_once dirname(__DIR__).'/services/social-links.php';
require_once dirname(__DIR__).'/services/organization-profile.php';
$publicProfile=organizationProfile($orgId);
$profileFields=profileFields();
$mapLinks=organizationMapLinks($publicProfile);
$socialLinks=organizationSocialLinks($orgId);
$socialPlatforms=socialPlatforms();
$customer=currentUser();
require dirname(__DIR__).'/views/book.php';
