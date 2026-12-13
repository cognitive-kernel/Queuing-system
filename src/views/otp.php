<?php
declare(strict_types=1);
 echo '<div class="panel narrow"><h1>دریافت کد تأیید موبایل</h1><form method="post">'.csrfField().'<label>موبایل<input type="tel" name="mobile" required></label>'.challengeField().'<button class="btn">ارسال کد</button></form></div>';
