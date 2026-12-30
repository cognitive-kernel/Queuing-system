'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const read = relative => fs.readFileSync(path.join(root, relative), 'utf8');

const windows = read('deploy/windows/install-bank-reconciliation-task.ps1');
assert.match(windows, /bin\\reconcile-bank-statements\.php/);
assert.match(windows, /New-ScheduledTaskTrigger/);
assert.match(windows, /-At \(Get-Date\)\.AddMinutes\(1\)/);
assert.doesNotMatch(windows, /\(Get-Date\)\.Date\.AddMinutes\(1\)/);
assert.match(windows, /RepetitionInterval \(New-TimeSpan -Minutes 1\)/);
assert.match(windows, /-MultipleInstances IgnoreNew/);
assert.match(windows, /-ExecutionTimeLimit \(New-TimeSpan -Minutes 5\)/);
assert.match(windows, /-WorkingDirectory \$ProjectPath/);
assert.match(windows, /Get-Command php\.exe/);
assert.match(windows, /-LogonType S4U/);
assert.doesNotMatch(windows, /-LogonType Interactive/);

const service = read('deploy/systemd/queuing-system-bank-reconciliation.service');
assert.match(service, /^Type=oneshot$/m);
assert.match(service, /^WorkingDirectory=\/opt\/queue$/m);
assert.match(service, /^ExecStart=\/usr\/bin\/php \/opt\/queue\/bin\/reconcile-bank-statements\.php 5000$/m);
assert.match(service, /^NoNewPrivileges=true$/m);

const timer = read('deploy/systemd/queuing-system-bank-reconciliation.timer');
assert.match(timer, /^OnBootSec=1min$/m);
assert.match(timer, /^OnUnitActiveSec=1min$/m);
assert.match(timer, /^Persistent=true$/m);
assert.match(timer, /^Unit=queuing-system-bank-reconciliation\.service$/m);

const worker = read('bin/reconcile-bank-statements.php');
assert.match(worker, /BankStatementAutoReconciliationService/);
assert.match(worker, /run\(\$limit\)/);

console.log('Bank reconciliation scheduler contracts passed.');
