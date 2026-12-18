#!/usr/bin/env node
// Antigravity PreToolUse hook: stops an agent from committing on, or pushing
// to, `main` in a Lunara repository (AGENTS.md, "The loop", step 1), and from
// merging a PR with an administrator bypass. GitHub branch protection is the
// real guard; this catches the mistake before it reaches GitHub. Any error
// fails open: the hook prints `{}` and the command runs as normal.
'use strict';

const { execFileSync } = require('node:child_process');
const path = require('node:path');

const PROTECTED = new Set(['main', 'master']);
const LUNARA_REMOTE = /(TheAntagonist2020|Lunara-Film)\/(lunara-|academy-awards-sql)/i;

function git(dir, args) {
  try {
    return execFileSync('git', ['-C', dir, ...args], {
      encoding: 'utf8',
      stdio: ['ignore', 'pipe', 'ignore'],
      timeout: 3000,
    }).trim();
  } catch {
    return '';
  }
}

// Split a shell line into simple commands, tracking `cd DIR` so each git
// invocation is checked in the directory it would actually run in.
function gitInvocations(commandLine, startDir) {
  const found = [];
  let dir = startDir;
  for (const raw of commandLine.split(/&&|\|\||;|\n/)) {
    const part = raw.trim();
    const cd = part.match(/^cd\s+("[^"]+"|'[^']+'|\S+)\s*$/);
    if (cd) {
      const target = cd[1].replace(/^["']|["']$/g, '').replace(/^~(?=\/|$)/, process.env.HOME || '~');
      dir = path.resolve(dir, target);
      continue;
    }
    const m = part.match(/(?:^|\s|\()git((?:\s+-C\s+\S+|\s+-c\s+\S+)*)\s+([a-z-]+)(.*)$/);
    if (!m) continue;
    let gitDir = dir;
    const c = m[1].match(/-C\s+(\S+)/);
    if (c) gitDir = path.resolve(dir, c[1].replace(/^["']|["']$/g, ''));
    found.push({ dir: gitDir, sub: m[2], rest: m[3] });
  }
  return found;
}

function pushTargetsProtected(rest, branch) {
  const args = rest.trim().split(/\s+/).filter((a) => a && !a.startsWith('-'));
  const refspecs = args.slice(1); // first positional is the remote
  if (refspecs.length === 0) return PROTECTED.has(branch);
  return refspecs.some((spec) => {
    const dst = spec.replace(/^\+/, '').split(':').pop().replace(/^refs\/heads\//, '');
    return PROTECTED.has(dst) || (dst === 'HEAD' && PROTECTED.has(branch));
  });
}

function decide(input) {
  const call = input && input.toolCall;
  if (!call || call.name !== 'run_command') return {};
  const args = call.args || {};
  const commandLine = String(args.CommandLine || '');
  const startDir = String(args.Cwd || input.cwd || process.cwd());

  if (/\bgh\s+pr\s+merge\b[^\n;&|]*--admin\b/.test(commandLine)) {
    return { decision: 'deny', reason: 'AGENTS.md: never merge with an administrator bypass. Wait for the required checks.' };
  }

  for (const inv of gitInvocations(commandLine, startDir)) {
    if (inv.sub !== 'commit' && inv.sub !== 'push') continue;
    if (!LUNARA_REMOTE.test(git(inv.dir, ['remote', 'get-url', 'origin']))) continue;
    const branch = git(inv.dir, ['symbolic-ref', '--short', 'HEAD']);
    if (inv.sub === 'commit' && PROTECTED.has(branch)) {
      return { decision: 'deny', reason: `AGENTS.md: never commit to ${branch}. Create a <agent>/<topic> branch first (in ${inv.dir}).` };
    }
    if (inv.sub === 'push' && pushTargetsProtected(inv.rest, branch)) {
      return { decision: 'deny', reason: 'AGENTS.md: never push to main. Push your <agent>/<topic> branch and open a PR.' };
    }
  }
  return {};
}

module.exports = { decide, gitInvocations, pushTargetsProtected };

if (require.main === module) {
  let data = '';
  process.stdin.setEncoding('utf8');
  process.stdin.on('data', (chunk) => { data += chunk; });
  process.stdin.on('end', () => {
    let out = {};
    try { out = decide(JSON.parse(data || '{}')); } catch { out = {}; }
    process.stdout.write(JSON.stringify(out));
  });
}
