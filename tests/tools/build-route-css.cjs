#!/usr/bin/env node
'use strict';

// Development-only: node tests/tools/build-route-css.cjs [--check]
// Generates route-sliced copies of style.css and assets/css/lunara-public-guardrails.css
// under assets/css/generated/. Canonical files remain the source of truth and runtime fallback.
// build-page-css.cjs adds the smaller files of each type of page, and a small copy of each other stylesheet.
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const zlib = require('node:zlib');
const postcss = require('postcss');
const selectorParser = require('postcss-selector-parser');
const { runPages } = require('./build-page-css.cjs');

const root = path.resolve(__dirname, '../..');
const outDir = path.join(root, 'assets/css/generated');

const SOURCES = {
    style: {
        file: path.join(root, 'style.css'),
        label: 'style.css',
    },
    guardrails: {
        file: path.join(root, 'assets/css/lunara-public-guardrails.css'),
        label: 'assets/css/lunara-public-guardrails.css',
    },
};

const BUCKETS = ['home', 'reviews', 'journal', 'oscars', 'utility'];

// Each entry maps a positive body-class anchor to the single route bucket that
// can ever carry that WordPress body class. Rules without a positive body anchor
// in EVERY selector branch are always retained in all buckets (conservative).
const BODY_CLASS_OWNER = new Map([
    // Home
    ['home', 'home'],
    ['page-template-front-page', 'home'],
    ['lunara-front-page', 'home'],

    // Reviews
    ['single-review', 'reviews'],
    ['post-type-archive-review', 'reviews'],
    ['tax-film_genre', 'reviews'],
    ['tax-film_director', 'reviews'],
    ['tax-release_year', 'reviews'],
    ['page-template-page-reviews', 'reviews'],
    ['page-template-page-debrief', 'reviews'],

    // Journal
    ['single-journal', 'journal'],
    ['post-type-archive-journal', 'journal'],
    ['single-post', 'journal'],
    ['page-template-page-journal', 'journal'],
    ['page-template-page-journal-desk', 'journal'],

    // Oscars (portal + plugin ledger entity/hub/explorer routes)
    ['lunara-oscars-portal-page', 'oscars'],
    ['page-template-page-oscars', 'oscars'],
    ['aat-oscars-route', 'oscars'],
    ['aat-entity-page', 'oscars'],
    ['aat-hub-page', 'oscars'],
    ['aat-explorer-page', 'oscars'],
    ['lunara-oscars-route', 'oscars'],
]);

/**
 * Determine if a selector's branches are ALL positively anchored to body classes
 * owned by route buckets other than `targetBucket`.
 *
 * Returns true ONLY when every selector branch in the comma-separated list has
 * an explicit positive `body.<class>` anchor whose owner is a known bucket
 * different from `targetBucket`. Any unowned, ambiguous, `:not()`, `:is()`,
 * descendant, or non-body selector returns false (retained conservatively).
 */
function canOmitForBucket(selector, targetBucket) {
    let parsed;
    try {
        parsed = selectorParser().astSync(selector);
    } catch (e) {
        return false;
    }
    if (!parsed.nodes.length) {
        return false;
    }
    return parsed.nodes.every(branch => {
        const nodes = branch.nodes.filter(node => node.type !== 'comment');
        let idx = 0;
        // Allow optional `html ` prefix before `body.<class>`.
        if (nodes[0] && nodes[0].type === 'tag' && nodes[0].value.toLowerCase() === 'html' && nodes[0].namespace === undefined) {
            idx = 1;
            while (idx < nodes.length && nodes[idx].type !== 'combinator') {
                idx++;
            }
            if (!nodes[idx] || nodes[idx].type !== 'combinator' || nodes[idx].value.trim() !== '') {
                return false;
            }
            idx++;
        }
        const first = nodes[idx];
        if (!first || first.type !== 'tag' || first.value.toLowerCase() !== 'body' || first.namespace !== undefined) {
            return false;
        }
        let ownedBucket = null;
        for (const node of nodes.slice(idx + 1)) {
            if (node.type === 'combinator') {
                break;
            }
            if (node.type === 'class' && BODY_CLASS_OWNER.has(node.value)) {
                const owner = BODY_CLASS_OWNER.get(node.value);
                if (owner === targetBucket) {
                    return false;
                }
                ownedBucket = owner;
            }
        }
        return ownedBucket !== null && ownedBucket !== targetBucket;
    });
}

function collapseSelector(selector) {
    return selector
        .replace(/\s+/g, ' ')
        .replace(/\s*,\s*/g, ',')
        .replace(/\s*([>+~])\s*/g, '$1')
        .trim();
}

function minifyAst(root) {
    root.walkComments(comment => comment.remove());
    root.walkRules(rule => {
        if (!rule.nodes || rule.nodes.length === 0) {
            rule.remove();
            return;
        }
        rule.selector = collapseSelector(rule.selector);
        rule.raws.before = '';
        rule.raws.between = '';
        rule.raws.after = '';
        rule.raws.semicolon = false;
    });
    root.walkDecls(decl => {
        decl.raws.before = '';
        decl.raws.between = ':';
        if (decl.important) {
            decl.raws.important = '!important';
        }
    });
    root.walkAtRules(atRule => {
        if (atRule.nodes && atRule.nodes.length === 0) {
            atRule.remove();
            return;
        }
        atRule.params = atRule.params.replace(/\s+/g, ' ').replace(/\s*([,:])\s*/g, '$1').trim();
        atRule.raws.before = '';
        atRule.raws.between = '';
        atRule.raws.after = '';
        atRule.raws.afterName = atRule.params ? ' ' : '';
        atRule.raws.semicolon = false;
    });
    // Prune any outer @media/@supports that became empty after inner removals.
    let pruned = true;
    while (pruned) {
        pruned = false;
        root.walkAtRules(atRule => {
            if (Array.isArray(atRule.nodes) && atRule.nodes.length === 0) {
                atRule.remove();
                pruned = true;
            }
        });
    }
}

function sliceCssForBucket(source, sourceFile, sourceLabel, bucket) {
    const parsed = postcss.parse(source, { from: sourceFile });
    const removed = [];
    parsed.walkRules(rule => {
        for (let parent = rule.parent; parent && parent.type !== 'root'; parent = parent.parent) {
            if (parent.type !== 'atrule' || !['media', 'supports', 'layer', 'container'].includes(parent.name.toLowerCase())) {
                return;
            }
        }
        if (!canOmitForBucket(rule.selector, bucket)) {
            return;
        }
        removed.push([rule.source.start.offset, rule.source.end.offset]);
        rule.remove();
    });

    minifyAst(parsed);
    const retained = parsed.toString();
    const hash = crypto.createHash('sha256').update(source).digest('hex');
    const banner = `/* Generated by tests/tools/build-route-css.cjs for bucket "${bucket}"; edit ${sourceLabel} instead.\n` +
        ` * Source SHA-256: ${hash}\n */\n`;
    const css = banner + retained;
    return {
        css,
        retained,
        ranges: removed,
        sourceBytes: Buffer.byteLength(source),
        outputBytes: Buffer.byteLength(css),
        rawSaved: Buffer.byteLength(source) - Buffer.byteLength(css),
        gzipSaved: zlib.gzipSync(source).length - zlib.gzipSync(css).length,
    };
}

function outputPathFor(sourceKey, bucket) {
    return path.join(outDir, `${sourceKey}-${bucket}.css`);
}

function runAll(checkOnly) {
    const summary = {};
    if (!checkOnly) {
        fs.mkdirSync(outDir, { recursive: true });
    }
    for (const [sourceKey, meta] of Object.entries(SOURCES)) {
        const source = fs.readFileSync(meta.file, 'utf8');
        summary[sourceKey] = {};
        for (const bucket of BUCKETS) {
            const built = sliceCssForBucket(source, meta.file, meta.label, bucket);
            const target = outputPathFor(sourceKey, bucket);
            if (checkOnly) {
                if (!fs.existsSync(target)) {
                    throw new Error(`Missing generated route CSS: ${path.relative(root, target)}. Run node tests/tools/build-route-css.cjs`);
                }
                const existing = fs.readFileSync(target, 'utf8');
                if (existing !== built.css) {
                    throw new Error(`Stale generated route CSS: ${path.relative(root, target)}. Run node tests/tools/build-route-css.cjs`);
                }
            } else {
                fs.writeFileSync(target, built.css);
            }
            summary[sourceKey][bucket] = {
                removedRules: built.ranges.length,
                sourceBytes: built.sourceBytes,
                outputBytes: built.outputBytes,
                rawSaved: built.rawSaved,
                gzipSaved: built.gzipSaved,
            };
        }
    }
    return summary;
}

if (require.main === module) {
    const args = process.argv.slice(2);
    if (args.length > 1 || (args.length === 1 && args[0] !== '--check')) {
        throw new Error('Usage: node tests/tools/build-route-css.cjs [--check]');
    }
    const checkOnly = args[0] === '--check';
    const summary = runAll(checkOnly);
    const pages = runPages(checkOnly);
    console.log(JSON.stringify({ mode: checkOnly ? 'check' : 'build', summary, pages }, null, 2));
}

module.exports = {
    SOURCES,
    BUCKETS,
    BODY_CLASS_OWNER,
    canOmitForBucket,
    sliceCssForBucket,
    outputPathFor,
    runAll,
};
