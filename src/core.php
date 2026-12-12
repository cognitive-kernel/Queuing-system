<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Tehran');

function config(string $name, ?string $default = null): string {
    $value = getenv($name);
    return $value === false ? ($default ?? '') : (string)$value;
}
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host='.config('DB_HOST','127.0.0.1').';port='.config('DB_PORT','3306').';dbname='.config('DB_NAME','queuing_system').';charset=utf8mb4';
    $pdo = new PDO($dsn, config('DB_USER'), config('DB_PASS'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}
function query(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function esc(string|int|null $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function route(string $name, array $params = []): string {
    return '/?'.http_build_query(array_merge(['route'=>$name], $params));
}
function redirect(string $to): never { header('Location: '.$to, true, 303); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'] = ['type'=>$type,'message'=>$message]; }
function csrf(): string {
    if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrfField(): string { return '<input type="hidden" name="csrf" value="'.esc(csrf()).'">'; }
function checkCsrf(): void {
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) abort(419, 'درخواست نامعتبر است؛ صفحه را تازه‌سازی کنید.');
}
function abort(int $status, string $message): never {
    http_response_code($status);
    throw new RuntimeException($message, $status);
}
function passwordFingerprint(string $hash): string {return hash('sha256',$hash);}
function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    if (time() - (int)($_SESSION['last_activity'] ?? 0) > 7200) {
        unset($_SESSION['user_id']); return null;
    }
    $_SESSION['last_activity'] = time();
    $u = query('SELECT id, username, phone, first_name, last_name, is_superadmin, is_active, password_hash FROM users WHERE id=?', [(int)$_SESSION['user_id']])->fetch();
    if(!$u || !(int)$u['is_active']){unset($_SESSION['user_id'],$_SESSION['password_fingerprint']);return null;}
    if(isset($_SESSION['password_fingerprint']) && !hash_equals($_SESSION['password_fingerprint'],passwordFingerprint($u['password_hash']))) {unset($_SESSION['user_id']);return null;}
    $_SESSION['password_fingerprint']=passwordFingerprint($u['password_hash']);
    unset($u['password_hash']);return $u;
}
function requireUser(): array {
    $user = currentUser();
    if (!$user) redirect(route('login'));
    return $user;
}
function superadmin(): array {
    $user = requireUser();
    if (!(int)$user['is_superadmin']) abort(403, 'دسترسی ندارید.');
    return $user;
}
function managingOrgs(int $userId): array {
    $user = currentUser();
    if ($user && (int)$user['is_superadmin']) return query('SELECT id, parent_id, name, slug FROM organizations ORDER BY parent_id, name')->fetchAll();
    return query("SELECT DISTINCT o.id, o.parent_id, o.name, o.slug FROM organizations o
       JOIN organization_users ou ON (ou.organization_id=o.id OR ou.organization_id=o.parent_id)
       WHERE ou.user_id=? AND ou.role='manager' ORDER BY o.name", [$userId])->fetchAll();
}
function canManage(int $orgId): bool {
    $user = currentUser();
    if (!$user) return false;
    if ((int)$user['is_superadmin']) return true;
    $st = query("SELECT 1 FROM organization_users ou JOIN organizations o ON o.id=?
       WHERE ou.user_id=? AND ou.role='manager'
       AND (ou.organization_id=o.id OR (o.parent_id IS NOT NULL AND ou.organization_id=o.parent_id))
       LIMIT 1",[$orgId,(int)$user['id']]);
    return (bool)$st->fetchColumn();
}
function requireManage(int $orgId): array {
    $user=requireUser();
    if (!canManage($orgId)) abort(403,'اجازه مدیریت این مجموعه را ندارید.');
    return $user;
}
function findOrg(int $id): array {
    $o=query('SELECT * FROM organizations WHERE id=?',[$id])->fetch();
    if (!$o) abort(404,'مجموعه پیدا نشد.');
    return $o;
}
function validDate(string $date): bool {
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    return $d !== false && $d->format('Y-m-d')===$date;
}
function validTime(string $time): bool {
    return (bool)preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time);
}
function toSeconds(string $time): int {
    [$h,$m]=array_map('intval',explode(':',substr($time,0,5)));
    return $h*3600+$m*60;
}
function timeOf(int $seconds): string {
    return sprintf('%02d:%02d',intdiv($seconds,3600),intdiv($seconds%3600,60));
}
function weekday(string $isoDate): int {
    return (((int)(new DateTimeImmutable($isoDate))->format('w'))+1)%7;
}
function availableSlots(int $orgId, string $date): array {
    if (!validDate($date) || $date < date('Y-m-d') || $date > date('Y-m-d',strtotime('+90 days'))) return [];
    $org=findOrg($orgId);
    if (!(int)$org['is_active'] || ($org['parent_id'] && !query('SELECT 1 FROM organizations WHERE id=? AND is_active=1',[$org['parent_id']])->fetchColumn())) return [];
    $ov=query('SELECT * FROM date_overrides WHERE organization_id=? AND work_date=?',[$orgId,$date])->fetch();
    if ($ov && (int)$ov['is_closed']) return [];
    if ($ov) {
        if (!$ov['start_time'] || !$ov['end_time'] || !$ov['slot_minutes'] || !$ov['capacity']) return [];
        $rules=[['start_time'=>$ov['start_time'],'end_time'=>$ov['end_time'],'slot_minutes'=>$ov['slot_minutes'],'capacity'=>$ov['capacity'],'price_irr'=>$ov['price_irr'] ?? 0]];
    } else {
        $rules=query('SELECT * FROM weekly_hours WHERE organization_id=? AND weekday=? ORDER BY start_time',[$orgId,weekday($date)])->fetchAll();
    }
    $existing=query('SELECT start_time,end_time,capacity,price_irr,booked_count FROM slots WHERE organization_id=? AND slot_date=?',[$orgId,$date])->fetchAll();
    $used=[];
    foreach($existing as $s) $used[substr($s['start_time'],0,5)]=$s;
    $output=[];
    $now = new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran'));
    foreach($rules as $r) {
        $start=toSeconds($r['start_time']); $end=toSeconds($r['end_time']); $minutes=(int)$r['slot_minutes'];
        if ($minutes<5 || $minutes>240 || $start >= $end) continue;
        for($t=$start;$t+$minutes*60<=$end;$t+=$minutes*60) {
            $stamp=new DateTimeImmutable($date.' '.timeOf($t),new DateTimeZone('Asia/Tehran'));
            if ($stamp <= $now) continue;
            $time=timeOf($t); $old=$used[$time]??null; $taken=(int)($old['booked_count']??0); $capacity=(int)($old['capacity']??$r['capacity']);
            $finish=timeOf($t+$minutes*60);
            foreach($used as $otherTime=>$other) { if($otherTime!==$time && (int)$other['booked_count']>0 && $otherTime<$finish && substr($other['end_time'],0,5)>$time) continue 2; }
            if($old && substr($old['end_time'],0,5)!==$finish) continue;
            $output[]=['start'=>$time,'end'=>timeOf($t+$minutes*60),'capacity'=>$capacity,'remaining'=>max(0,$capacity-$taken),'price_irr'=>(int)($old['price_irr']??$r['price_irr'])];
            if(count($output)>=150) return $output;
        }
    }
    return $output;
}
function rateLimit(string $action, int $max, int $seconds): void {
    $source=(string)($_SERVER['REMOTE_ADDR']??'unknown');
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
function audit(string $action, ?int $orgId=null, array $payload=[]): void {
    $u=currentUser();
    query('INSERT INTO audit_logs(actor_id,action,organization_id,payload_json) VALUES(?,?,?,?)',[$u['id']??null,$action,$orgId,json_encode($payload,JSON_UNESCAPED_UNICODE)]);
}
