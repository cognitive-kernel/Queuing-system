<?php
declare(strict_types=1);
 echo '<div id="identity-workspace" data-partial-root data-identity-route="reset"><div data-ajax-region="identity-form" tabindex="-1">';
 if(!$resetPending) echo '<div class="panel narrow"><h1>بازیابی رمز مشتری</h1><form method="post">'.csrfField().'<input type="hidden" name="action" value="send"><label>موبایل<input name="mobile" type="tel" required></label>'.challengeField().'<button class="btn">ارسال کد</button></form></div>';
 else echo '<div class="panel narrow"><h1>تغییر رمز مشتری</h1><form method="post">'.csrfField().'<input type="hidden" name="action" value="reset"><label>موبایل<input name="mobile" type="tel" required></label><label>کد پیامک<input name="otp" inputmode="numeric" required></label><label>رمز جدید<input type="password" name="password" minlength="12" required></label><label>تکرار رمز<input type="password" name="confirm" required></label>'.challengeField().'<button class="btn">تغییر رمز</button></form></div>';

 echo '</div></div>';
