'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const postcss = require('postcss');
const { chromium } = require('playwright-core');
const {
    SOURCES,
    BUCKETS,
    canOmitForBucket,
    sliceCssForBucket,
    outputPathFor,
    runAll,
} = require('./tools/build-route-css.cjs');

const root = path.resolve(__dirname, '..');
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE
    || process.env.CHROME_PATH
    || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome'].find(fs.existsSync);

test('only positively anchored foreign body selectors are omitted per bucket', () => {
    assert.equal(canOmitForBucket('body.lunara-oscars-portal-page .card', 'home'), true);
    assert.equal(canOmitForBucket('html body.single-review .box', 'journal'), true);
    assert.equal(canOmitForBucket('body.single-journal .a, body.single-post .b', 'reviews'), true);
    assert.equal(canOmitForBucket('body.single-review .a', 'reviews'), false);
    assert.equal(canOmitForBucket('body.home .a, .shared', 'reviews'), false);
    assert.equal(canOmitForBucket('body:not(.home) .a', 'reviews'), false);
    assert.equal(canOmitForBucket('.unanchored-card', 'utility'), false);
    assert.equal(canOmitForBucket('body .single-review .a', 'home'), false);
});

test('all 10 committed route-sliced CSS artifacts match canonical sources and parse cleanly', () => {
    const summary = runAll(true);
    let totalRawSaved = 0;
    for (const sourceKey of Object.keys(SOURCES)) {
        for (const bucket of BUCKETS) {
            const outPath = outputPathFor(sourceKey, bucket);
            assert.ok(fs.existsSync(outPath), `Missing ${outPath}`);
            const css = fs.readFileSync(outPath, 'utf8');
            assert.doesNotThrow(() => postcss.parse(css), `Invalid CSS in ${outPath}`);
            totalRawSaved += summary[sourceKey][bucket].rawSaved;
        }
    }
    assert.ok(totalRawSaved > 100000, `Expected meaningful cumulative route CSS savings, got ${totalRawSaved} bytes`);
});

test('sliced route CSS preserves computed styles and geometry across viewports', async () => {
    const browser = await chromium.launch({ headless: true, ...(executablePath ? { executablePath } : {}) });
    try {
        const canonicalStyle = fs.readFileSync(SOURCES.style.file, 'utf8');
        const canonicalGuard = fs.readFileSync(SOURCES.guardrails.file, 'utf8');

        const cases = [
            {
                bucket: 'home',
                bodyClass: 'home page-template-front-page',
                html: '<main><section class="lunara-home-section lunara-home-slot-dispatch"><div class="lunara-journal-home-deskbar"><span class="lunara-pillar-desk-fresh is-live"><span class="lunara-pillar-desk-mark"></span><strong>Latest file:</strong> Today</span></div></section></main>',
                selector: '.lunara-journal-home-deskbar',
            },
            {
                bucket: 'reviews',
                bodyClass: 'single single-review',
                html: '<main><article class="lunara-review-single"><div class="lunara-search-overlay-panel"><button class="lunara-search-overlay-close">×</button><a class="lunara-search-hit" href="#"><span>Title</span></a></div></article></main>',
                selector: '.lunara-search-hit',
            },
            {
                bucket: 'journal',
                bodyClass: 'single single-journal',
                html: '<main><div class="lunara-journal-single-page"><article><p class="entry-content">Journal story body copy.</p></article></div></main>',
                selector: '.lunara-journal-single-page',
            },
        ];

        for (const c of cases) {
            const slicedStyle = fs.readFileSync(outputPathFor('style', c.bucket), 'utf8');
            const slicedGuard = fs.readFileSync(outputPathFor('guardrails', c.bucket), 'utf8');
            for (const width of [390, 1440]) {
                const measure = async (styleText, guardText) => {
                    const page = await browser.newPage({ viewport: { width, height: 900 }, javaScriptEnabled: false });
                    await page.setContent(`<!doctype html><html><head><style>${styleText}\n${guardText}</style></head><body class="${c.bodyClass}">${c.html}</body></html>`, { waitUntil: 'load' });
                    const metrics = await page.locator(c.selector).evaluate(el => {
                        const cs = getComputedStyle(el);
                        const r = el.getBoundingClientRect();
                        return {
                            display: cs.display,
                            color: cs.color,
                            bg: cs.backgroundColor,
                            radius: cs.borderRadius,
                            minHeight: cs.minHeight,
                            w: Math.round(r.width),
                            h: Math.round(r.height),
                        };
                    });
                    await page.close();
                    return metrics;
                };
                const canonMetrics = await measure(canonicalStyle, canonicalGuard);
                const sliceMetrics = await measure(slicedStyle, slicedGuard);
                assert.deepEqual(sliceMetrics, canonMetrics, `${c.bucket}@${width} must match canonical CSS`);
            }
        }
    } finally {
        await browser.close();
    }
});
