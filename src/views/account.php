<?php
declare(strict_types=1);
  echo '<div id="account-workspace" data-partial-root><div data-ajax-region="account-security" tabindex="-1">';
  if((int)$u['must_change_password']) echo '<div class="notice" role="status">برای ادامه، رمز موقت خود را تغییر دهید.</div>';
  echo '<div class="panel narrow"><h1>تغییر رمز عبور</h1><form method="post">'.csrfField().'<label>رمز فعلی<input type="password" name="old" autocomplete="current-password" required></label><label>رمز جدید<input type="password" name="new" autocomplete="new-password" minlength="12" required></label><label>تکرار رمز جدید<input type="password" name="confirm" autocomplete="new-password" required></label><button class="btn">تغییر رمز</button></form></div>';

  echo '</div></div>';
