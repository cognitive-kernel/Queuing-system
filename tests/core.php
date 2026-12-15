<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';
// The scoped initializer preserves the existing CLI API and must be idempotent.
// Loading it again with require_once must not redeclare any functions/classes.
require_once dirname(__DIR__).'/src/core/init.php';
if(!function_exists('validDate') || !class_exists(\Queue\Domain\ReportPeriod::class)){
 throw new RuntimeException('Scoped core initializer must preserve public API');
}

function expect(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
expect(validDate('2024-02-29'),'leap date');
expect(!validDate('2025-02-29'),'invalid date');
expect(validTime('23:59')&&!validTime('24:00'),'time bounds');
expect(weekday('2026-12-12')===0,'Saturday');
expect(toSeconds('09:30')===34200 && timeOf(34200)==='09:30','time conversion');
expect(esc('<script>')==='&lt;script&gt;' && esc(42)==='42','escaping');

$period = new \Queue\Domain\ReportPeriod('2024-02-29', '2025-03-01');
expect($period->from === '2024-02-29' && $period->to === '2025-03-01', 'report period accepts exactly 366 days');
foreach ([
    ['2025-02-29', '2025-03-01'],
    ['2025-01-01', '2024-12-31'],
    ['2024-02-29', '2025-03-02'],
    ['not-a-date', 'not-a-date'],
] as [$from, $to]) {
    $rejected = false;
    try {
        new \Queue\Domain\ReportPeriod($from, $to);
    } catch (RuntimeException $exception) {
        $rejected = $exception->getCode() === 422;
    }
    expect($rejected, 'report period rejects invalid or overlong date range: '.$from.' / '.$to);
}
