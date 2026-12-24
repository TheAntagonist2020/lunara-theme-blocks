'use strict';
/* The row of reviews below a Debrief in a real browser: complete posters, words
 * that nothing cuts, and a row that slides without the page. The markup comes from
 * inc/more-reviews.php (tests/more-reviews-runtime.php --fixture) and stands in the
 * real review template with the shipped styles. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const php = (...args) => JSON.parse(execFileSync('php', args, { cwd: root, encoding: 'utf8', maxBuffer: 1e7 }));
const rows = php('tests/more-reviews-runtime.php', '--fixture');
const review = php('tests/article-layout-runtime.php')['review-normal'];
const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-review-components.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-review-single.css'].map(file => fs.readFileSync(path.join(root, file), 'utf8')).join('\n');

// The live page holds a review in this column (functions.php). The row goes over the full width of the screen all the same.
const held = 'body.single-review .lunara-review-single-page{width:100%!important;max-width:min(1480px,calc(100vw - 48px))!important;margin-inline:auto!important;padding-inline:clamp(22px,3vw,54px)!important}';

let browser;
let checks = 0;
const wrong = []; // A run names everything that is wrong, because a run in the engine of Safari needs GitHub.
const same = (actual, expected, message) => {
    checks++;
    try { assert.deepEqual(actual, expected); } catch { wrong.push(`${message}\n  is      ${JSON.stringify(actual)}\n  must be ${JSON.stringify(expected)}`); }
};
const yes = (value, message, seen) => { checks++; if (!value) wrong.push(`${message}${seen === undefined ? '' : `\n  is      ${JSON.stringify(seen)}`}`); };

async function open(row, width, height, { phone = width < 900, calm = false, missing = /^$/ } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference' });
    const page = await context.newPage();
    page.setDefaultTimeout(8000);
    const html = review.html.replace(/<\/article>(?![\s\S]*<\/article>)/, `${rows[row]}</article>`);
    await page.route('**/*', route => {
        const { pathname } = new URL(route.request().url());
        if (missing.test(pathname)) return route.fulfill({ status: 404, body: '' });
        if (/\.(jpg|svg)$/.test(pathname)) return route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="500" height="750"><rect width="500" height="750" fill="#47a"/></svg>' });
        if (pathname !== '/') return route.abort();
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>A review</title><style>*,*::before,*::after{box-sizing:border-box}body{margin:0}</style><style>${styles}</style>${review.authority}<style>${held}</style></head><body class="wp-singular review-template-default single single-review"><main>${html}</main></body></html>` });
    });
    await page.goto('https://example.test/');
    await page.evaluate(async () => {
        document.querySelector('.lunara-more-reviews').scrollIntoView({ block: 'start', behavior: 'instant' });
        await Promise.all([...document.querySelectorAll('.lunara-more-reviews img')].map(image => { image.loading = 'eager'; return image.decode().catch(() => {}); }));
    });
    return { page, close: () => context.close() };
}

/** What a reader sees of the row. */
const look = page => page.evaluate(async () => {
    const row = document.querySelector('.lunara-more-reviews-row'), box = node => { const { left, right, top, width, height } = node.getBoundingClientRect(); return { left, right, top, width, height }; };
    /** Words that stand in two lines, and lines that something cuts. */
    const faults = node => {
        const text = node.firstChild, found = [];
        for (const word of text.textContent.matchAll(/\S+/g)) {
            const range = document.createRange();
            range.setStart(text, word.index);
            range.setEnd(text, word.index + word[0].length);
            if (range.getClientRects().length > 1 && !/[-–—]/.test(word[0])) found.push(word[0]);
        }
        if (node.scrollWidth > node.clientWidth + 1 && getComputedStyle(node).display !== 'inline') found.push('cut: ' + text.textContent);
        return found;
    };
    /** The width that the browser takes for the picture before it knows the page. */
    const slot = image => {
        const parts = image.sizes.split(/,\s*(?![^(]*\))/), part = parts.find(one => { const when = one.match(/^\((?:max|min)-width:[^)]+\)/); return !when || matchMedia(when[0]).matches; });
        const probe = document.body.appendChild(Object.assign(document.createElement('i'), { style: `position:absolute;width:${part.replace(/^\([^)]+\)\s*/, '')}` }));
        const { width } = probe.getBoundingClientRect();
        probe.remove();
        return width;
    };
    /** How much of each poster the screen shows. A column that cuts the row does not change the place of a poster. */
    const shares = await new Promise(done => {
        const seen = new Map(), all = [...row.querySelectorAll('.lunara-more-reviews-poster')];
        const watch = new IntersectionObserver(entries => { for (const entry of entries) seen.set(entry.target, Math.round(entry.intersectionRatio * 100)); if (seen.size === all.length) { watch.disconnect(); done(all.map(poster => seen.get(poster))); } });
        all.forEach(poster => watch.observe(poster));
    });
    const cards = [...row.children].map(card => {
        const poster = card.querySelector('.lunara-more-reviews-poster'), image = card.querySelector('img');
        return { card: box(card), poster: poster && box(poster), image: image && box(image), slot: image && slot(image), faults: ['reason', 'film', 'take'].flatMap(part => { const node = card.querySelector('.lunara-more-reviews-' + part); return node ? faults(node) : []; }) };
    });
    // A scroll bar that takes room is part of 100vw, so the row goes under it. Every page of the site cuts what is wider than the screen.
    const bar = Math.ceil((innerWidth - document.documentElement.clientWidth) / 2);
    return { page: document.documentElement.scrollWidth - bar, wide: document.documentElement.clientWidth, high: innerHeight, shares, title: box(document.querySelector('.lunara-more-reviews h2')), all: box(document.querySelector('.lunara-more-reviews-all')), section: box(document.querySelector('.lunara-more-reviews')), row: { scroll: row.scrollWidth, width: row.clientWidth }, cards };
});

const near = (one, other, by = 1) => Math.abs(one - other) <= by;

async function sizes() {
    for (const [width, height] of [[320, 568], [390, 760], [430, 850], [768, 1024], [844, 390], [899, 700], [932, 430], [1024, 768], [1280, 660], [1440, 900], [1920, 1000], [2560, 1300], [3840, 2000]]) {
        for (const kind of ['five', 'three', 'one']) {
            const { page, close } = await open(kind, width, height), at = await look(page), where = `${kind} at ${width} by ${height}`;
            at.cards.filter(card => !card.poster).forEach(card => yes(near(card.card.top, at.cards[0].card.top), `${where}: a card without a picture is only words`, card));
            at.cards = at.cards.filter(card => card.poster);
            same(at.page, at.wide, `${where}: the page does not slide to the side`);
            yes(at.cards.every(({ poster }) => near(poster.width / poster.height, 2 / 3, .01) && poster.height <= at.high * .62 + 1), `${where}: each poster is complete, and lower than the screen`, at.cards.map(card => card.poster));
            yes(at.cards.every(({ poster, image }) => near(poster.width, image.width) && near(poster.height, image.height)), `${where}: the picture fills its field`, at.cards.map(card => card.image));
            same(at.cards.flatMap(card => card.faults), [], `${where}: no word is cut, and no word stands in two lines`);
            yes(near(at.cards[0].poster.left, at.title.left) && at.cards.every(card => near(card.poster.top, at.cards[0].poster.top)), `${where}: the posters start under the title, in one line`, [at.title.left, at.cards.map(card => card.poster)]);
            yes(at.all.right <= at.wide && at.all.height >= 44 && at.all.left >= at.title.right, `${where}: the link to all reviews is large enough for a finger, beside the title`, [at.title, at.all]);
            if (kind !== 'five') { await close(); continue; }
            if (at.wide >= 900) {
                yes(at.row.scroll <= at.row.width + 1 && at.cards.every(({ poster }) => near(poster.width, at.cards[0].poster.width)), `${where}: all posters stand on the screen, equally wide`, [at.row, at.cards.map(card => card.poster)]);
                same(at.shares, [100, 100, 100, 100, 100], `${where}: nothing cuts a poster`);
            } else {
                const hidden = at.cards.filter(({ poster }) => poster.right > at.wide);
                yes(hidden.length && hidden[0].poster.left < at.wide - 12 || at.row.scroll <= at.row.width + 1, `${where}: a piece of the next poster says that the row goes on`, at.cards.map(card => card.poster));
                yes(await page.evaluate(() => { const row = document.querySelector('.lunara-more-reviews-row'); row.scrollTo({ left: 9999, behavior: 'instant' }); return row.lastElementChild.getBoundingClientRect().right <= innerWidth; }), `${where}: the row slides to its last poster, complete`);
            }
            yes(at.section.height < at.high * (width > 1100 ? 1.05 : 1.35), `${where}: the section is about one screen high at most`, [at.section.height, at.high]);
            yes(at.cards.every(({ poster, slot }) => slot >= poster.width * .9 && slot <= poster.width * 1.35), `${where}: the browser asks for a picture as large as the poster`, at.cards.map(({ poster, slot }) => [poster.width, slot]));
            await close();
        }
    }
}

async function reader() {
    const lifted = page => page.locator('.lunara-more-reviews-poster').nth(1).evaluate(async node => { await Promise.all(node.getAnimations().map(one => one.finished)); return new DOMMatrix(getComputedStyle(node).transform).m42; });
    const mouse = await open('five', 1440, 900);
    same(await lifted(mouse.page), 0, 'a poster rests in its place');
    await mouse.page.locator('.lunara-more-reviews-card').nth(1).hover();
    same(await lifted(mouse.page), -8, 'the poster under the pointer rises');
    await mouse.close();

    const calm = await open('five', 1440, 900, { calm: true });
    await calm.page.locator('.lunara-more-reviews-card').nth(1).hover();
    same(await lifted(calm.page), 0, 'a reader who asked for less movement sees none');
    await calm.close();

    const keys = await open('five', 390, 760);
    const last = keys.page.locator('.lunara-more-reviews-card').last();
    await last.focus();
    await keys.page.waitForFunction(() => { const box = document.activeElement.getBoundingClientRect(); return box.left >= 0 && box.right <= innerWidth; });
    yes(true, 'the row brings the card that a keyboard reaches');
    await keys.close();

    const large = await open('five', 390, 760);
    same(await large.page.evaluate(() => {
        document.documentElement.style.fontSize = '200%';
        document.querySelector('.lunara-more-reviews-film').textContent = 'Donaudampfschifffahrtsgesellschaft';
        return [...document.querySelectorAll('.lunara-more-reviews-card')].flatMap(card => [...card.children].filter(part => part.getBoundingClientRect().right > card.getBoundingClientRect().right + 1).map(part => part.textContent));
    }), [], 'large letters and a very long name stay in their card');
    await large.close();

    const empty = await open('five', 390, 760, { missing: /\.jpg$/ }), at = await look(empty.page);
    yes(at.cards.every(({ poster }) => near(poster.width / poster.height, 2 / 3, .01)), 'a poster that does not come keeps its place', at.cards.map(card => card.poster));
    await empty.close();
}

(async () => {
    browser = await engine.launch(engine.name() === 'chromium' ? { headless: true, ignoreDefaultArgs: ['--hide-scrollbars'], executablePath: process.env.LUNARA_BROWSER_EXECUTABLE || undefined } : { headless: true });
    try { await Promise.all([sizes(), reader()]); } finally { await browser.close(); }
    if (wrong.length) throw new Error(`${wrong.length} of ${checks} checks are wrong:\n- ${wrong.join('\n- ')}`);
    console.log(`The row of reviews: ${checks} checks passed.`);
})().catch(error => { console.error(error.stack); process.exit(1); });
