<?php
declare(strict_types=1);
  echo '<div id="manage-workspace" data-partial-root data-org="'.esc($org).'">';
  echo '<p><a class="btn secondary" href="'.esc(route('manage-bookings',['org'=>$org])).'">مدیریت نوبت‌ها</a></p>';
  echo '<p><a class="btn secondary" href="'.esc(route('reports',['org'=>$org])).'">گزارش عملکرد مجموعه</a></p>';
  echo '<div class="page-head"><h1>مدیریت '.esc($o['name']).'</h1><a class="btn secondary" href="'.esc(route('book',['org'=>$org])).'">صفحه رزرو</a></div>';
    echo '<div tabindex="-1" data-ajax-region="organization-identity">';
  require __DIR__.'/partials/organization-identity.php';
  echo '</div>';
    echo '<div tabindex="-1" data-ajax-region="profile-form">';
  require __DIR__.'/partials/profile-form.php';
  echo '</div>';
    echo '<div tabindex="-1" data-ajax-region="social-form">';
  require __DIR__.'/partials/social-form.php';
  echo '</div>';
    echo '<div tabindex="-1" data-ajax-region="scheduling-policy">';
  require __DIR__.'/partials/scheduling-policy.php';
  echo '</div>';
    echo '<div tabindex="-1" data-ajax-region="schedule-form">';
  require __DIR__.'/partials/schedule-form.php';
  echo '</div>';
    echo '<div tabindex="-1" data-ajax-region="schedule-tables">';
  require __DIR__.'/partials/schedule-tables.php';
  echo '</div>';
    echo '<div tabindex="-1" data-ajax-region="organization-breaks">';
  require __DIR__.'/partials/organization-breaks.php';
  echo '</div>';

    echo '<div tabindex="-1" data-ajax-region="sms-templates">';
  require __DIR__.'/partials/sms-templates.php';
  echo '</div>';

   echo '<div tabindex="-1" data-ajax-region="integrations">';
  require __DIR__.'/partials/integrations.php';
  echo '</div>';

   echo '<div tabindex="-1" data-ajax-region="integration-policy">';
  require __DIR__.'/partials/integration-policy.php';
  echo '</div>';

   echo '<div tabindex="-1" data-ajax-region="tariffs">';
  require __DIR__.'/partials/tariffs.php';
  echo '</div>';

   echo '<div tabindex="-1" data-ajax-region="service-types">';
  require __DIR__.'/partials/service-types.php';
  echo '</div>';
   echo '<div tabindex="-1" data-ajax-region="provider-specialties">';
  require __DIR__.'/partials/provider-specialties.php';
  echo '</div>';
   echo '<div tabindex="-1" data-ajax-region="providers">';
  require __DIR__.'/partials/providers.php';
  echo '</div>';
   echo '<div tabindex="-1" data-ajax-region="referral-policy">';
  require __DIR__.'/partials/referral-policy.php';
  echo '</div>';
   echo '<div tabindex="-1" data-ajax-region="provider-services">';
  require __DIR__.'/partials/provider-services.php';
  echo '</div>';
   echo '<div tabindex="-1" data-ajax-region="bookable-resources">';
  require __DIR__.'/partials/bookable-resources.php';
  echo '</div>';
   echo '<div tabindex="-1" data-ajax-region="queue-displays">';
  require __DIR__.'/partials/queue-displays.php';
  echo '</div>';

  echo '</div>';
