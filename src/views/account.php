<?php
declare(strict_types=1);
  echo '<div id="account-workspace" data-partial-root><div data-ajax-region="account-security" tabindex="-1">';
  if((int)$u['must_change_password']) echo '<div class="notice" role="status">برای ادامه، رمز موقت خود را تغییر دهید.</div>';
  echo '<div class="panel narrow"><h1>تغییر رمز عبور</h1><form method="post">'.csrfField().'<label>رمز فعلی<input type="password" name="old" autocomplete="current-password" required></label><label>رمز جدید<input type="password" name="new" autocomplete="new-password" minlength="12" required></label><label>تکرار رمز جدید<input type="password" name="confirm" autocomplete="new-password" required></label><button class="btn">تغییر رمز</button></form></div>';

  if (!empty($refundBankOrganizations)) {
    echo '<div class="panel narrow"><h2>اطلاعات بانکی برای استرداد</h2>';
    echo '<p>برای بازپرداخت وجه، شماره شبای خود را فقط یک‌بار ثبت کنید. این اطلاعات هنگام رزرو لازم نیست و برای استردادهای بعدی نیز استفاده می‌شود.</p>';
    echo '<p>واحدهای دارای استرداد در انتظار: '.esc(implode('، ', array_column($refundBankOrganizations, 'organization_name'))).'</p>';
    echo '<form method="post">'.csrfField().'<input type="hidden" name="action" value="save_refund_bank_details">';
    echo '<label>شماره شبا<input type="text" name="iban" inputmode="text" autocomplete="off" dir="ltr" minlength="26" maxlength="26" pattern="IR[0-9]{24}" placeholder="IR000000000000000000000000" required></label>';
    echo '<button class="btn">ثبت اطلاعات برای استرداد</button></form></div>';
  }

  echo '</div></div>';
