<?php
declare(strict_types=1);
  echo '<p><a class="btn secondary" href="'.esc(route('manage-bookings',['org'=>$org])).'">مدیریت نوبت‌ها</a></p>';
  echo '<p><a class="btn secondary" href="'.esc(route('reports',['org'=>$org])).'">گزارش عملکرد مجموعه</a></p>';
  echo '<div class="page-head"><h1>مدیریت '.esc($o['name']).'</h1><a class="btn secondary" href="'.esc(route('book',['org'=>$org])).'">صفحه رزرو</a></div>';
  require __DIR__.'/partials/organization-identity.php';
  require __DIR__.'/partials/profile-form.php';
  require __DIR__.'/partials/social-form.php';
  require __DIR__.'/partials/scheduling-policy.php';
  require __DIR__.'/partials/schedule-form.php';
  require __DIR__.'/partials/schedule-tables.php';
  require __DIR__.'/partials/organization-breaks.php';

  require __DIR__.'/partials/sms-templates.php';

 require __DIR__.'/partials/integrations.php';

 require __DIR__.'/partials/integration-policy.php';

 require __DIR__.'/partials/tariffs.php';

 require __DIR__.'/partials/service-types.php';
 require __DIR__.'/partials/provider-specialties.php';
 require __DIR__.'/partials/providers.php';
 require __DIR__.'/partials/referral-policy.php';
 require __DIR__.'/partials/provider-services.php';
 require __DIR__.'/partials/bookable-resources.php';
 require __DIR__.'/partials/queue-displays.php';
