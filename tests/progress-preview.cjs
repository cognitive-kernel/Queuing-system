#!/usr/bin/env node
'use strict';
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const root = path.resolve(__dirname, '..');
const { parseProgressMarker } = require('./progress-pr-sync.cjs');
const { calculate } = require('./progress-dynamic.cjs');
function preview(body, files = {}) {
  const updates = parseProgressMarker(body);
  const read = (name) => {
    if (files[name] !== undefined) return files[name];
    if (process.env.PROGRESS_BASE_REF) return execFileSync('git', ['show', process.env.PROGRESS_BASE_REF + ':' + name], { cwd: root, encoding: 'utf8' });
    return fs.readFileSync(path.join(root, name), 'utf8');
  };
  const current = calculate(
    JSON.parse(read('docs/PROGRESS_BASELINE.json')),
    JSON.parse(read('docs/M15_FILE_OWNERSHIP.json')),
    read('docs/PROJECT_ACCEPTANCE_EVIDENCE.fa.md'),
    JSON.parse(read('docs/PROGRESS_TASKS.json'))
  );
  const tasks = new Map(current.modules.flatMap(module => module.tasks.map(task => [task.id, task])));
  let addedPoints = 0;
  const rows = updates.map(update => {
    const task = tasks.get(update.id);
    assert.ok(task, 'Unknown progress task: ' + update.id);
    const next = task.status === 'verified' ? task.progress : Math.max(task.progress, update.progress);
    const added = task.weight * (next - task.progress) / 100;
    addedPoints += added;
    return { ...update, title: task.title, current: task.progress, projected: next, added };
  });
  const projected = Number((current.overall_percent + addedPoints / 21).toFixed(3));
  return { current: current.overall_percent, projected, addedPoints, rows };
}
function markdown(result) {
  const lines = [
    '## پیش‌نمایش زنده پیشرفت این PR',
    '',
    '**وضعیت فعلی main:** ' + result.current.toFixed(3) + '٪',
    '**در صورت ادغام این PR:** ' + result.projected.toFixed(3) + '٪',
    '**افزایش قابل‌اندازه‌گیری:** +' + (result.projected - result.current).toFixed(3) + ' واحد درصد',
    '',
    'این پیش‌نمایش فقط بر اساس marker معتبر queue-progress محاسبه شده و registry رسمی main را تغییر نمی‌دهد. مقدار نهایی پس از merge و CI موفق در main ثبت می‌شود.',
    ''
  ];
  if (!result.rows.length) lines.push('این PR پیشرفتی اعلام نکرده است (queue-progress: none یا بدون marker).');
  else {
    lines.push('| وظیفه | پیشرفت فعلی | پس از ادغام | افزایش وزن‌دار |', '|---|---:|---:|---:|');
    for (const row of result.rows) lines.push('| ' + row.id + ' — ' + row.title + ' | ' + row.current + '٪ | ' + row.projected + '٪ | +' + row.added.toFixed(3) + ' |');
  }
  return lines.join('\n') + '\n';
}
function main() {
  const result = preview(process.env.PR_BODY || '');
  const output = markdown(result);
  if (process.env.GITHUB_STEP_SUMMARY) fs.appendFileSync(process.env.GITHUB_STEP_SUMMARY, output);
  process.stdout.write(output);
}
if (require.main === module) main();
module.exports = { preview, markdown };
