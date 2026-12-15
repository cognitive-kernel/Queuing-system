<?php
declare(strict_types=1);

// Backward-compatible entrypoint for existing CLI jobs, tests and web bootstrap.
// New internal consumers should require src/core/init.php directly.
require_once __DIR__.'/core/init.php';
