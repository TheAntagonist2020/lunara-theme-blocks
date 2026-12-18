'use strict';
// Run: node --test .agents/hooks/guard-main.test.cjs
// Builds throwaway git repos so the guard is checked against real branches.

const test = require('node:test');
const assert = require('node:assert');
const { execFileSync, spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { decide } = require('./guard-main.cjs');

function repo(remote, branch) {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'guard-main-'));
  const run = (...a) => execFileSync('git', ['-C', dir, ...a], { stdio: 'ignore' });
  run('init', '-q', '-b', branch);
  run('remote', 'add', 'origin', remote);
  return dir;
}

const call = (CommandLine, Cwd) => ({ toolCall: { name: 'run_command', args: { CommandLine, Cwd } } });
const LUNARA = 'https://github.com/TheAntagonist2020/lunara-plugin-core.git';

test('denies a commit on main in a Lunara repo', () => {
  const dir = repo(LUNARA, 'main');
  assert.strictEqual(decide(call('git commit -m x', dir)).decision, 'deny');
  assert.strictEqual(decide(call(`cd ${dir} && git add -A && git commit -m x`, '/')).decision, 'deny');
  assert.strictEqual(decide(call(`git -C ${dir} commit -m x`, '/')).decision, 'deny');
});

test('allows a commit on an agent branch', () => {
  const dir = repo(LUNARA, 'gemini/topic');
  assert.deepStrictEqual(decide(call('git commit -m x', dir)), {});
});

test('denies pushes that land on main, allows branch pushes', () => {
  const onBranch = repo(LUNARA, 'gemini/topic');
  const onMain = repo(LUNARA, 'main');
  assert.strictEqual(decide(call('git push origin main', onBranch)).decision, 'deny');
  assert.strictEqual(decide(call('git push origin HEAD:refs/heads/main', onBranch)).decision, 'deny');
  assert.strictEqual(decide(call('git push', onMain)).decision, 'deny');
  assert.deepStrictEqual(decide(call('git push -u origin gemini/topic', onBranch)), {});
});

test('ignores repositories outside Lunara', () => {
  const dir = repo('https://github.com/someone/else.git', 'main');
  assert.deepStrictEqual(decide(call('git commit -m x', dir)), {});
});

test('denies an administrator-bypass merge', () => {
  assert.strictEqual(decide(call('gh pr merge 12 --squash --admin', '/')).decision, 'deny');
  assert.deepStrictEqual(decide(call('gh pr merge 12 --merge --match-head-commit abc', '/')), {});
});

test('ignores other tools and fails open on bad input', () => {
  assert.deepStrictEqual(decide({ toolCall: { name: 'view_file', args: {} } }), {});
  const out = spawnSync('node', [path.join(__dirname, 'guard-main.cjs')], { input: 'not json', encoding: 'utf8' });
  assert.strictEqual(out.stdout, '{}');
});
