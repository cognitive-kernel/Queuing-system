<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';
require dirname(__DIR__).'/src/repositories/reports.php';
require dirname(__DIR__).'/src/repositories/manual-receipt-reports.php';

function reportCheck(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$orgs=[];
$users=[];
$slots=[];
$intents=[];
$booking=0;
$previousSession=$_SESSION ?? [];
try {
    foreach (['parent','child','other'] as $label) {
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',
            ['Reporting '.$label, 'report-'.$label.'-'.$suffix]);
        $orgs[$label]=(int)$pdo->lastInsertId();
    }
    query('UPDATE organizations SET parent_id=? WHERE id=?',[$orgs['parent'],$orgs['child']]);
    foreach (['manager','customer'] as $label) {
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['report-'.$label.'-'.$suffix,'Report',$label,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$label]=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$users['manager'],$orgs['parent']]);
    $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$users['manager']])->fetchColumn();
    $_SESSION=['user_id'=>$users['manager'],'last_activity'=>time(),'session_version'=>0,
        'password_fingerprint'=>passwordFingerprint($hash)];
    $date=(new DateTimeImmutable('+6 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach (['child','other'] as $name) {
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,?,?,?)',
            [$orgs[$name],$date,'09:00','09:30',1,0,50000]);
        $slots[$name]=(int)$pdo->lastInsertId();
        query("INSERT INTO booking_payment_intents(public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,status,capacity_reserved,expires_at) VALUES(?,?,?,?,?,'zarinpal','fixture',50000,100,50000,'review',0,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
            [bin2hex(random_bytes(32)),$orgs[$name],$users['customer'],$slots[$name],$orgs[$name]]);
        $intents[$name]=(int)$pdo->lastInsertId();
    }

    $summary=\Queue\Repository\PaymentReportsRepository::fromCurrentConnection()->summary($orgs['parent'],$date,$date);
    reportCheck(count($summary)===1 && (int)$summary[0]['id']===$orgs['child']
        && (int)$summary[0]['review_count']===1,'tenant-scoped finance summary');
    $history=\Queue\Repository\PaymentHistoryRepository::fromCurrentConnection()->forManager($orgs['parent'],$date,$date);
    reportCheck(count($history)===1 && (int)$history[0]['id']===$intents['child'],
        'tenant-scoped manager payment history');
    $export=\Queue\Repository\PaymentReportsRepository::fromCurrentConnection()->exportRows($orgs['parent'],$date,$date)->fetchAll();
    reportCheck(count($export)===1 && (int)$export[0]['id']===$intents['child'],
        'tenant-scoped complete finance export');

    foreach ([
        ['2025-02-29','2025-03-01'],
        ['2025-03-01','2025-02-28'],
        ['2024-01-01','2025-01-03'],
    ] as [$from,$to]) {
        foreach ([
            static fn()=>\Queue\Repository\PaymentReportsRepository::fromCurrentConnection()->summary($orgs['parent'],$from,$to),
            static fn()=>\Queue\Repository\PaymentHistoryRepository::fromCurrentConnection()->forManager($orgs['parent'],$from,$to),
            static fn()=>\Queue\Repository\PaymentReportsRepository::fromCurrentConnection()->exportRows($orgs['parent'],$from,$to),
        ] as $test) {
            $rejected=false;
            try {$test();} catch (RuntimeException $error) {
                $rejected=$error->getCode()===422;
            }
            reportCheck($rejected,'finance report date range rejects invalid input');
        }
    }

    $blocked=false;
    try {\Queue\Repository\PaymentReportsRepository::fromCurrentConnection()->summary($orgs['other'],$date,$date);}
    catch(RuntimeException $error) {$blocked=$error->getCode()===403;}
    reportCheck($blocked,'unassigned organization cannot be reported');
    echo "Scoped finance report and date validation checks passed\n";
} finally {
    $_SESSION=$previousSession;
    foreach ($intents as $id) query('DELETE FROM booking_payment_intents WHERE id=?',[$id]);
    foreach ($slots as $id) query('DELETE FROM slots WHERE id=?',[$id]);
    if (isset($orgs['child'])) query('DELETE FROM organizations WHERE id=?',[$orgs['child']]);
    if (isset($orgs['other'])) query('DELETE FROM organizations WHERE id=?',[$orgs['other']]);
    if (isset($users['manager'])) query('DELETE FROM organization_users WHERE user_id=?',[$users['manager']]);
    if (isset($orgs['parent'])) query('DELETE FROM organizations WHERE id=?',[$orgs['parent']]);
    foreach ($users as $id) query('DELETE FROM users WHERE id=?',[$id]);
}

function renderBookingTrend(array $r): string
{
    ob_start();
    require dirname(__DIR__).'/src/views/partials/booking-trend.php';
    return ob_get_clean();
}
$emptyTrend=renderBookingTrend(['summary'=>['total'=>0],'daily'=>[]]);
reportCheck(str_contains($emptyTrend,'رزروی ثبت نشده') && !str_contains($emptyTrend,'<meter'),'empty trend');
$trend=renderBookingTrend([
    'summary'=>['total'=>'4','confirmed'=>'3','cancelled'=>'1'],
    'daily'=>[
        ['slot_date'=>'2026-12-01','total'=>'1','confirmed'=>'1'],
        ['slot_date'=>'2026-12-02','total'=>'3','confirmed'=>'2'],
    ],
]);
reportCheck(str_contains($trend,'75.0٪') && str_contains($trend,'25.0٪'),'weighted booking rates');
reportCheck(substr_count($trend,'<meter')===2 && str_contains($trend,'max="3" value="1"'),'common daily scale');
