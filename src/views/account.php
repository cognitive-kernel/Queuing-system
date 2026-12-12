<?php
declare(strict_types=1);
  echo '<div class="panel narrow"><h1>تغییر رمز عبور</h1><form method="post">'.csrfField().'<label>رمز فعلی<input type="password" name="old" autocomplete="current-password" required></label><label>رمز جدید<input type="password" name="new" autocomplete="new-password" minlength="12" required></label><label>تکرار رمز جدید<input type="password" name="confirm" autocomplete="new-password" required></label><button class="btn">تغییر رمز</button></form></div>';
