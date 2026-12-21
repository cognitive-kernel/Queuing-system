'use strict';
const assert = require('node:assert/strict');
const { parseProgressMarker, hasProgressDeclaration, applyProgress } = require('./progress-pr-sync.cjs');
const updates = parseProgressMarker('Summary\n\n<!-- queue-progress\nM14-T01=2\nM14-T02 = 3\n-->');
assert.deepEqual(updates, [{ id: 'M14-T01', progress: 2 }, { id: 'M14-T02', progress: 3 }]);
assert.deepEqual(parseProgressMarker('no metadata'), []);\nassert.equal(hasProgressDeclaration('<!-- queue-progress: none -->'), true);\nassert.equal(hasProgressDeclaration('no declaration'), false);
assert.throws(() => parseProgressMarker('<!-- queue-progress\nM14-T01=100\n-->'), /1..99/);
assert.throws(() => parseProgressMarker('<!-- queue-progress\nM14-T01=2\nM14-T01=3\n-->'), /Duplicate/);
assert.throws(() => parseProgressMarker('<!-- queue-progress\nM99-T01=2\n-->'), /Invalid queue-progress line/);
const data = { modules: [{ id: 'M14', tasks: [
{ id: 'M14-T01', progress: 1, status: 'in_progress', evidence: { reference: 'PR #1', note: 'prior evidence' } },
{ id: 'M14-T02', progress: 3, status: 'in_progress', evidence: { reference: 'PR #2' } },
{ id: 'M14-T03', progress: 0, status: 'pending', evidence: null },
{ id: 'M14-T04', progress: 100, status: 'verified', evidence: { reference: 'PR #3' } }
] }] };
const changed = applyProgress(data, [{ id: 'M14-T01', progress: 2 }, { id: 'M14-T02', progress: 2 }, { id: 'M14-T03', progress: 5 }, { id: 'M14-T04', progress: 99 }], { number: 244, sha: 'a'.repeat(40), url: 'https://github.com/example/repo/pull/244' });
assert.equal(changed, 2); assert.equal(data.modules[0].tasks[0].progress, 2); assert.equal(data.modules[0].tasks[0].status, 'in_progress');
assert.match(data.modules[0].tasks[0].evidence.note, /prior evidence/); assert.equal(data.modules[0].tasks[1].progress, 3, 'Progress must never regress');
assert.equal(data.modules[0].tasks[2].progress, 5); assert.equal(data.modules[0].tasks[3].progress, 100, 'Marker cannot replace final verification');
assert.throws(() => applyProgress(data, [{ id: 'M99-T01', progress: 2 }], { number: 1, sha: 'a'.repeat(40) }), /Unknown progress task/);
console.log('Merged-PR progress marker parsing, monotonic updates, task validation and verification gate passed');
