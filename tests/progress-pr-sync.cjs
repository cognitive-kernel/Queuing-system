#!/usr/bin/env node
'use strict';
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const registryPath = path.join(__dirname, '..', 'docs', 'PROGRESS_TASKS.json');
const markerPattern = /<!--\s*queue-progress\s*\r?\n([\s\S]*?)\r?\n\s*-->/i;
const taskPattern = /^(M(?:0[1-9]|1\d|2[01])-T\d{2})\s*=\s*(\d{1,3})$/;
function parseProgressMarker(body) {
  const match = String(body || '').match(markerPattern); if (!match) return [];
  const updates = [], seen = new Set();
  for (const raw of match[1].split(/\r?\n/)) {
    const line = raw.trim(); if (!line || line.startsWith('#')) continue;
    const parsed = line.match(taskPattern); assert.ok(parsed, 'Invalid queue-progress line: ' + line);
    const id = parsed[1], progress = Number(parsed[2]);
    assert.ok(progress >= 1 && progress <= 99, 'Merged PR progress must be 1..99; final verification is separate: ' + id);
    assert.ok(!seen.has(id), 'Duplicate progress task: ' + id); seen.add(id); updates.push({ id, progress });
  }
  return updates;
}
function hasProgressDeclaration(body) {
  const text = String(body || '');
  return parseProgressMarker(text).length > 0 || /(?:<!--\s*)?queue-progress\s*:\s*none(?:\s*-->)?/i.test(text);
}
function applyProgress(taskData, updates, evidence) {
  const byId = new Map(); for (const module of taskData.modules) for (const task of module.tasks) byId.set(task.id, task);
  let changed = 0;
  for (const update of updates) {
    const task = byId.get(update.id); assert.ok(task, 'Unknown progress task: ' + update.id);
    if (task.status === 'verified' || update.progress <= task.progress) continue;
    const previousNote = task.evidence && task.evidence.note ? task.evidence.note + ' ' : '';
    task.progress = update.progress; task.status = 'in_progress';
    task.evidence = { reference: 'PR #' + evidence.number + (evidence.url ? ' (' + evidence.url + ')' : ''), note: previousNote + 'Progress automatically synchronized after merge ' + evidence.sha + '.' };
    changed++;
  }
  return changed;
}
function main() {
  const body = process.env.PR_BODY || '';
  if (process.argv.includes('--require-marker')) {
    assert.ok(hasProgressDeclaration(body), 'Every PR must declare progress with queue-progress or queue-progress: none.');
    console.log('PR progress declaration is valid.');
    return;
  }
  const updates = parseProgressMarker(body);
  if (!updates.length) { console.log('No queue-progress marker; registry unchanged.'); return; }
  const number = Number(process.env.PR_NUMBER), sha = String(process.env.MERGE_SHA || '');
  assert.ok(Number.isInteger(number) && number > 0, 'PR_NUMBER is required when progress marker exists');
  assert.match(sha, /^[0-9a-f]{40}$/i, 'MERGE_SHA must be a full 40-character SHA');
  const data = JSON.parse(fs.readFileSync(registryPath, 'utf8'));
  const changed = applyProgress(data, updates, { number, sha, url: process.env.PR_URL || '' });
  if (process.argv.includes('--write') && changed) fs.writeFileSync(registryPath, JSON.stringify(data, null, 2) + '\n');
  console.log('Merged PR #' + number + ': ' + changed + ' progress task(s) advanced; no task can regress or become verified through this marker.');
}
if (require.main === module) main();
module.exports = { parseProgressMarker, hasProgressDeclaration, applyProgress };
