<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
function expect(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
expect(validDate('2024-02-29'),'leap date');
expect(!validDate('2025-02-29'),'invalid date');
expect(validTime('23:59')&&!validTime('24:00'),'time bounds');
expect(weekday('2026-12-12')===0,'Saturday');
expect(toSeconds('09:30')===34200 && timeOf(34200)==='09:30','time conversion');
expect(esc('<script>')==='&lt;script&gt;' && esc(42)==='42','escaping');
