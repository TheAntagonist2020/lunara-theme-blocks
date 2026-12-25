'use strict';
/* The notice before a full spoiler review, in a real browser and in the real review template
 * (tests/article-layout-runtime.php): the text waits, never shows for a moment first, and comes where the
 * notice stood. One word of the reader counts for the visit. Without a script the text is open.
 * The way from a review without spoilers to its companion has the same form. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = more => JSON.parse(execFileSync('php', ['tests/article-layout-runtime.php'], { cwd: root, encoding: 'utf8', env: { ...process.env, LUNARA_TEST_DEBRIEF: 'stage', ...more } }));
const reviews = read();
// The files and the order of the live page. lunara-base.css gives every aside `display: block`, also a hidden one.
const css = ['lunara-block-canvas.css', 'lunara-base.css', 'generated/style-reviews.css', 'lunara-review-components.css', 'lunara-granular-tokens.css', 'lunara-shell-non-portal.css', 'lunara-review-single.css', 'generated/guardrails-reviews.css', 'lunara-editorial-cinema.css'].map(file => `assets/css/${file}`);
const document_ = review => `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>A review</title><style>*,*::before,*::after{box-sizing:border-box}body{margin:0}.test-header{position:sticky;top:0;height:68px;z-index:9}</style>${css.map(file => `<link rel="stylesheet" href="/${file}">`).join('')}${review.authority}</head><body class="single single-review"><header class="test-header"></header><main id="main">${review.html}</main><div style="height:900px"></div></body></html>`;
const whole = document_(reviews['review-spoiler']);
const pages = {
    'with-spoilers': whole,
    without: document_(reviews['review-with-rail']),
    'with-poster': document_(read({ LUNARA_TEST_SPOILER: 'poster' })['review-spoiler']),
    // An optimizer lets the page show before its stylesheets are there.
    late: whole.replaceAll('<link rel="stylesheet"', '<link rel="stylesheet" media="print" onload="this.media=\'all\'"'),
    long: whole.replace('<h2>', `${'<p>A long way to the part that the address names.</p>'.repeat(40)}<h2 id="the-turn">`),
    empty: '<!doctype html><title>Empty</title>',
};

let browser;
let checks = 0;
const yes = (value, message, seen) => { checks++; assert.ok(value, `${message}${seen === undefined ? '' : `: ${JSON.stringify(seen)}`}`); };

async function context(width, { arrive, ...more } = {}) {
    const room = await browser.newContext({ viewport: { width, height: 760 }, hasTouch: width < 900, ...more });
    await room.route('**/*', async route => {
        const url = new URL(route.request().url()), page = pages[url.pathname.slice(1, -1)];
        if (page) return route.fulfill({ contentType: 'text/html; charset=utf-8', body: page });
        if (css.includes(url.pathname.slice(1))) { await arrive; return route.fulfill({ contentType: 'text/css', body: fs.readFileSync(path.join(root, url.pathname), 'utf8') }); }
        if (url.pathname.endsWith('.svg')) return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" ${url.pathname.endsWith('poster.svg') ? 'width="1000" height="1500"' : 'width="1920" height="1080"'}><rect width="100%" height="100%" fill="#47a"/></svg>` });
        return route.fulfill({ status: 404, body: '' });
    });
    return room;
}
async function open(room, address) {
    const page = await room.newPage();
    page.faults = [];
    page.on('pageerror', error => page.faults.push(String(error)));
    await page.goto(`https://example.test/${address.replace(/(#|$)/, '/$1')}`, { waitUntil: address === 'late' ? 'domcontentloaded' : 'load' });
    return page;
}
const seen = page => page.evaluate(() => {
    const shows = node => !!node && node.getClientRects().length > 0;
    return {
        notice: shows(document.querySelector('#lunara-spoiler-gate')), button: shows(document.querySelector('#lunara-spoiler-gate button')),
        text: shows(document.querySelector('.lunara-review-single-content > p')), debrief: shows(document.querySelector('.lunara-debrief-stage')),
        letter: parseFloat(getComputedStyle(document.querySelector('.lunara-review-single-content > p'), '::first-letter').fontSize),
    };
});
/** The notice fills the column, every word shows, and nothing lies on something else. */
const form = (page, selector) => page.evaluate(selector => {
    const box = node => node.getBoundingClientRect(), notice = document.querySelector(selector), own = box(notice), column = box(document.querySelector('.lunara-review-single-body-grid'));
    const parts = [...notice.querySelectorAll('h2, p, button, a')].filter(node => node.getClientRects().length), faults = [];
    if (Math.abs(own.left - column.left) > 1 || Math.abs(own.right - column.right) > 1) faults.push('not the column');
    if (document.documentElement.scrollWidth > document.documentElement.clientWidth) faults.push('the page moves sideways');
    parts.forEach((node, index) => {
        const here = box(node), words = document.createRange();
        words.selectNodeContents(node);
        for (const line of words.getClientRects()) if (line.left < here.left - 1 || line.right > here.right + 1 || line.top < here.top - 1 || line.bottom > here.bottom + 1) faults.push(`cut: ${node.textContent}`);
        if (Math.abs((here.left + here.right) / 2 - (own.left + own.right) / 2) > 1 && !node.closest('.lunara-spoiler-notice-ways')) faults.push(`not in the middle: ${node.textContent}`);
        if (here.left < own.left || here.right > own.right || here.bottom > own.bottom) faults.push(`outside: ${node.textContent}`);
        parts.slice(index + 1).forEach(other => { const there = box(other); if (here.left < there.right - 1 && there.left < here.right - 1 && here.top < there.bottom - 1 && there.top < here.bottom - 1) faults.push(`${node.textContent} lies on ${other.textContent}`); });
        if (node.matches('button, a') && here.height < 44) faults.push(`too low for a finger: ${here.height}`);
        if (parseFloat(getComputedStyle(node).fontSize) < 15) faults.push(`small words: ${node.textContent}`);
    });
    const ways = [...notice.querySelectorAll('.lunara-spoiler-notice-way')].filter(node => node.getClientRects().length).map(box);
    const sides = [Math.min(...ways.map(way => way.left)) - own.left, own.right - Math.max(...ways.map(way => way.right))];
    if (Math.abs(sides[0] - sides[1]) > 1) faults.push(`the buttons are not in the middle: ${sides}`);
    return faults;
}, selector);

(async () => {
    browser = await engine.launch(engine.name() === 'chromium' ? { headless: true, executablePath: process.env.LUNARA_BROWSER_EXECUTABLE || undefined } : { headless: true });
    try {
        for (const width of [320, 390, 768, 1440]) {
            const room = await context(width);
            // From the first moment of the page: does the text ever show before the reader's word?
            await room.addInitScript(() => {
                window.early = 0;
                (function look() { const text = document.querySelector('.lunara-review-single-content'); if (text && !window.asked && text.getClientRects().length) window.early++; if (!window.asked) requestAnimationFrame(look); })();
                new MutationObserver(() => { const text = document.querySelector('.lunara-review-single-content'); if (text && !window.asked && getComputedStyle(text).display !== 'none') window.early++; }).observe(document, { childList: true, subtree: true });
            });
            const page = await open(room, 'with-spoilers');
            const closed = await seen(page);
            yes(closed.notice && closed.button && !closed.text && !closed.debrief, `${width}: the text and the Debrief wait behind the notice`, closed);
            yes(await page.evaluate(() => window.early) === 0, `${width}: the text never shows for a moment before the reader's word`);
            const faults = await form(page, '#lunara-spoiler-gate');
            yes(faults.length === 0, `${width}: the notice stands in its column, complete`, faults);
            const button = page.locator('#lunara-spoiler-gate button');
            await button.scrollIntoViewIfNeeded();
            const top = await page.evaluate(() => { window.asked = true; return document.querySelector('#lunara-spoiler-gate').getBoundingClientRect().top; });
            await (width < 900 ? button.tap() : button.click());
            const after = await page.evaluate(() => ({ top: document.querySelector('.lunara-review-single-content').getBoundingClientRect().top, focus: document.activeElement.className }));
            const opened = await seen(page);
            yes(!opened.notice && opened.text && opened.debrief, `${width}: one tap opens the text and the Debrief, and the notice leaves`, opened);
            yes(top < 96 ? after.top >= 68 && after.top <= 200 : Math.abs(after.top - top) < 2, `${width}: the text comes where the notice stood`, { top, after });
            yes(after.focus.includes('lunara-review-single-content'), `${width}: the keyboard goes on at the text`, after);
            yes(opened.letter > 40, `${width}: the first paragraph has its large letter, as in every review`, opened);
            await page.reload();
            const again = await seen(page);
            yes(!again.notice && again.text && again.debrief, `${width}: the notice asks one time in a visit`, again);
            yes(page.faults.length === 0, `${width}: no error on the page`, page.faults);
            await page.close();

            const other = await open(room, 'without');
            const way = await form(other, '.lunara-spoiler-review-bridge');
            yes(way.length === 0, `${width}: the way to the full spoiler review has the same form`, way);
            const order = await other.evaluate(() => { const text = document.querySelector('.lunara-review-single-content').getBoundingClientRect(), next = document.querySelector('.lunara-spoiler-review-bridge').getBoundingClientRect(), before = document.querySelector('.lunara-review-single-disclosure').getBoundingClientRect(); return { text: next.top - text.bottom, before: text.top - before.bottom, shows: text.height }; });
            yes(order.text >= 24 && order.before >= 16 && order.shows > 100, `${width}: it stands below the text, and the word about the screening above it`, order);
            await room.close();
        }

        const visitor = await context(1440);
        const fresh = await open(visitor, 'with-spoilers');
        yes((await seen(fresh)).notice, 'another visit gets the question again');
        await fresh.locator('#lunara-spoiler-gate button').focus();
        await fresh.keyboard.press('Enter');
        yes((await seen(fresh)).text, 'the keyboard opens the text too');
        await visitor.close();

        // A notice that is higher than the screen: the start of the text must not hide above the screen.
        const low = await context(320);
        const small = await open(low, 'with-spoilers');
        await small.setViewportSize({ width: 320, height: 300 });
        await small.evaluate(() => { const button = document.querySelector('#lunara-spoiler-gate button').getBoundingClientRect(); scrollTo(0, scrollY + button.top - 150); });
        await small.locator('#lunara-spoiler-gate button').tap();
        await small.waitForFunction(() => { const top = document.querySelector('.lunara-review-single-content').getBoundingClientRect().top; return top >= 68 && top < 200; });
        checks++;
        await low.close();

        // A browser that refuses storage asks on each page, and works.
        const closedStore = await context(390);
        await closedStore.addInitScript(() => Object.defineProperty(window, 'sessionStorage', { get() { throw new DOMException('No storage', 'SecurityError'); } }));
        const strict = await open(closedStore, 'with-spoilers');
        yes((await seen(strict)).notice && strict.faults.length === 0, 'without storage the notice asks', strict.faults);
        await strict.locator('#lunara-spoiler-gate button').tap();
        yes((await seen(strict)).text && strict.faults.length === 0, 'without storage the button works', strict.faults);
        await closedStore.close();

        // The stylesheets come after the page: the text waits, and the notice leaves after the tap.
        let release;
        const slow = await context(390, { arrive: new Promise(resolve => { release = resolve; }) });
        const bare = await open(slow, 'late');
        const waits = await seen(bare);
        yes(waits.notice && !waits.text && !waits.debrief, 'the text also waits while the stylesheets are not there', waits);
        await bare.locator('#lunara-spoiler-gate button').tap();
        release();
        await bare.waitForFunction(() => getComputedStyle(document.querySelector('.lunara-review-single-content > p'), '::first-letter').fontSize !== getComputedStyle(document.querySelector('.lunara-review-single-content > p')).fontSize);
        const dressed = await seen(bare);
        yes(!dressed.notice && dressed.text && dressed.debrief, 'the notice stays away when the stylesheets come', dressed);
        await slow.close();

        // A reader who is faster than the page: what comes after the tap is open too.
        for (const [place, mark] of [['the text', '<div id="lunara-review-text"'], ['the Debrief', '<section class="lunara-debrief-stage-section']]) {
            const fast = await context(390), half = await open(fast, 'empty'), cut = whole.indexOf(mark);
            await half.evaluate(part => { document.open(); document.write(part); }, whole.slice(0, cut));
            await half.locator('#lunara-spoiler-gate button').tap();
            await half.evaluate(part => { document.write(part); document.close(); }, whole.slice(cut));
            await half.waitForFunction(() => document.readyState === 'complete');
            const all = await seen(half);
            yes(cut > 0 && !all.notice && all.text && all.debrief && !half.faults.length, `a tap before ${place} has arrived opens the whole page`, [all, half.faults]);
            await fast.close();
        }

        // An address that names a part of the text leads there after the reader's word.
        const visit = await context(1440);
        const named = await open(visit, 'long#the-turn');
        await named.locator('#lunara-spoiler-gate button').hover();
        const colors = await named.locator('#lunara-spoiler-gate button').evaluate(node => { const style = getComputedStyle(node); return [style.borderTopColor, style.backgroundColor]; });
        yes(colors[0] === colors[1] && colors[0] === 'rgb(255, 246, 220)', 'the gold button changes its color as one piece', colors);
        await named.locator('#lunara-spoiler-gate button').click();
        await named.waitForFunction(() => { const top = document.querySelector('#the-turn').getBoundingClientRect().top; return top >= 68 && top < 200; });
        checks++;
        await visit.close();

        // A poster is no secret: it stands above the notice. The first words of the text are one, so they do not stand in its head.
        for (const width of [390, 1440]) {
            const room = await context(width), page = await open(room, 'with-poster');
            const art = await page.evaluate(() => {
                const [image, word, notice] = ['.lunara-review-single-cinematic-hero figure', '.lunara-review-single-disclosure', '#lunara-spoiler-gate'].map(part => document.querySelector(part).getBoundingClientRect());
                return { height: image.height, off: Math.abs(image.left + image.right - notice.left - notice.right) / 2, gaps: [word.top - image.bottom, notice.top - word.bottom], excerpt: document.querySelectorAll('.lunara-review-single-excerpt').length, top: notice.top + scrollY };
            });
            yes(art.height > 400 && art.off <= 1 && art.gaps.every(gap => Math.abs(gap - 40) < 1) && art.excerpt === 0, `${width}: a poster stands above the notice, and no words of the text do`, art);
            await (width < 900 ? page.locator('#lunara-spoiler-gate button').tap() : page.locator('#lunara-spoiler-gate button').click());
            const start = await page.evaluate(() => document.querySelector('.lunara-review-single-content').getBoundingClientRect().top + scrollY);
            yes(Math.abs(start - art.top) < 2, `${width}: below a poster, the text comes where the notice stood too`, { start, art });
            await room.close();
        }

        const plain = await context(390, { javaScriptEnabled: false });
        const still = await open(plain, 'with-spoilers');
        yes(await still.locator('.lunara-review-single-content > p').first().isVisible() && await still.locator('#lunara-spoiler-gate').isVisible(), 'without a script the text is open below the notice');
        yes(!await still.locator('#lunara-spoiler-gate button').isVisible(), 'without a script there is no button that does nothing');
        await plain.close();

        console.log(`Spoiler gate: ${checks} checks passed.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
