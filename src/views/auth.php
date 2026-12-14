<?php
  echo '<div id="auth-workspace" data-partial-root data-auth-route="'.esc($page).'"><div class="panel narrow" data-ajax-region="identity-form"><h1>'.$title.'</h1><form method="post">'.csrfField();
  if($register)echo '<div class="form-grid"><label>نام<input name="first" maxlength="90" required></label><label>نام خانوادگی<input name="last" maxlength="90" required></label></div><label>موبایل<input name="mobile" type="tel" placeholder="09123456789" required></label>';
  else echo '<label>نام کاربری / موبایل<input name="login" required autocomplete="username"></label>';
  echo '<label>رمز عبور<input type="password" name="password" required '.($register?'minlength="12" autocomplete="new-password"':'autocomplete="current-password"').'></label>';
  if($register&&otpEnabled())echo '<p><a href="'.esc(route('otp')).'">دریافت کد پیامک</a></p><label>کد تأیید<input name="otp" inputmode="numeric" pattern="[0-9]{6}" required></label>';
  if(!$register&&otpEnabled())echo '<p><a href="'.esc(route('reset')).'">فراموشی رمز مشتری</a></p>';
  echo challengeField().'<button class="btn">'.$title.'</button></form>';
  echo '<p><a href="'.esc(route($register?'login':'register')).'">'.($register?'ورود به حساب':'ایجاد حساب مشتری').'</a></p></div></div>';
