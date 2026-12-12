<?php
declare(strict_types=1);
function rateLimit(string $action, int $max, int $seconds, ?string $subject=null): void {
    if ($max < 1 || $max > 65534 || $seconds < 1 || $seconds > 86400) throw new InvalidArgumentException('Invalid rate limit policy');
    $source=$subject??(string)($_SERVER['REMOTE_ADDR']??'unknown');
    $secret=config('APP_KEY');
    if(strlen($secret)<32) abort(503,'APP_KEY برای حفاظت سامانه تنظیم نشده است.');
    $bucket=hash_hmac('sha256',$action.'|'.$source,$secret);
    query('INSERT INTO rate_limits(bucket,hits,expires_at) VALUES(?,1,DATE_ADD(UTC_TIMESTAMP(),INTERVAL '.$seconds.' SECOND))
      ON DUPLICATE KEY UPDATE hits=IF(expires_at<UTC_TIMESTAMP(),1,LEAST(hits+1,65535)), expires_at=IF(expires_at<UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL '.$seconds.' SECOND),expires_at)',[$bucket]);
    $hits=(int)query('SELECT hits FROM rate_limits WHERE bucket=?',[$bucket])->fetchColumn();
    if ($hits>$max) abort(429,'تعداد تلاش‌ها زیاد است. بعداً دوباره تلاش کنید.');
}
function newChallenge(): void {
    $_SESSION['challenge_a']=random_int(2,9);
    $_SESSION['challenge_b']=random_int(1,9);
}
function challengeField(): string {
    if (!isset($_SESSION['challenge_a'])) newChallenge();
    return '<label>پاسخ امنیتی: '.(int)$_SESSION['challenge_a'].' + '.(int)$_SESSION['challenge_b'].' = ؟<input inputmode="numeric" name="challenge" required autocomplete="off"></label><div class="trap" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'.captchaWidget();
}
function checkChallenge(): void {
    rateLimit('challenge-global',60,600);
    verifyCaptcha();
    $a=$_SESSION['challenge_a']??null; $b=$_SESSION['challenge_b']??null;
    unset($_SESSION['challenge_a'],$_SESSION['challenge_b']);
    if ($a===null || $b===null || !empty($_POST['website']) || !ctype_digit((string)($_POST['challenge']??'')) || (int)$_POST['challenge'] !== $a+$b) {
        abort(422,'پاسخ امنیتی صحیح نیست.');
    }
}
