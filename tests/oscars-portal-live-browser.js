'use strict';
/* The live Oscars front page (Theme 5.2.0) in a real browser: the closed sections
 * and the rows of posters. The page is the real template with a small ledger
 * (tests/fixtures/oscars-front-page.php); the styles, the structural seed and the
 * script are the shipped files. Every check is about what a visitor sees or does. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const php = (...args) => execFileSync('php', args, { cwd: root, encoding: 'utf8' });
const site = 'https://example.test/oscars/';
const seed = php('tests/oscars-portal-studio-runtime.php', '--emit-portal-critical').split('\n').slice(1).join('\n');
const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-oscars-portal.css', 'assets/css/lunara-public-guardrails.css'].map(read).join('\n');
const script = read('assets/js/lunara-oscars-portal-live.js');
const poster = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300"><rect width="200" height="300" fill="#29465a"/></svg>';
const markup = (query, mods = {}) => php('tests/fixtures/oscars-front-page.php', JSON.stringify({ query, mods }));
const pages = { '': markup({}), '?view=table': markup({ view: 'table' }), '?without=doors': markup({}, { lunara_oscars_show_portal_links: false }) };

let browser;
let checks = 0;
const same = (actual, expected, message) => { assert.deepEqual(actual, expected, message); checks++; };
const yes = (value, message) => { assert.ok(value, message); checks++; };

/** Opens the front page. The site header is a fixed bar here, as it is on the site. */
async function open({ width = 1440, height = 900, address = '', phone = false, scripts = true } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, hasTouch: phone, isMobile: phone, reducedMotion: 'reduce', javaScriptEnabled: scripts });
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/*', route => {
        const request = route.request();
        if (request.isNavigationRequest()) {
            const body = pages[new URL(request.url()).search];
            return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Oscars</title><style>${styles}</style><style>${seed}</style></head><body class="lunara-oscars-portal-page"><header id="bar" style="position:fixed;z-index:9;inset:0 0 auto;height:66px;background:#000"></header><div style="height:66px"></div>${body}<div style="height:900px"></div><script>${script}</script></body></html>` });
        }
        return request.resourceType() === 'image' ? route.fulfill({ contentType: 'image/svg+xml', body: poster }) : route.abort();
    });
    await page.goto(site + address);
    return { page, done: async () => { same(errors, [], 'The page has no script errors'); await context.close(); } };
}
const opened = page => page.$$eval('.lunara-oscars-fold[open]', folds => folds.map(fold => fold.dataset.lunaraOscarsFold));
/** What a visitor can see of a row: its place, its end, its arrows. */
const row = (page, selector) => page.$eval(selector, rail => {
    const nav = rail.closest('.lunara-home-section').querySelector('.lunara-oscars-rail-nav');
    return {
        left: Math.round(rail.scrollLeft),
        end: rail.scrollWidth - rail.clientWidth,
        arrows: nav && nav.getBoundingClientRect().height ? Array.from(nav.children, button => button.getAttribute('aria-disabled') === 'true' ? 'off' : 'on').join(' ') : 'none'
    };
});
const settle = page => page.evaluate(() => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done))));

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        // 1. The rows on a desktop.
        let { page, done } = await open();
        const board = '.lunara-oscars-board-list';
        let at = await row(page, board);
        yes(at.end > 1000, `The board runs past the right edge (${at.end}px more)`);
        same([at.left, at.arrows], [0, 'off on'], 'The board starts at its first poster, and only "next" can be used');
        const next = page.locator('.lunara-oscars-board .lunara-oscars-rail-button').nth(1);
        await next.focus();
        await page.keyboard.press('Enter');
        await settle(page);
        at = await row(page, board);
        yes(at.left > 900 && at.arrows === 'on on', `One press moves about one screen of posters (${JSON.stringify(at)})`);
        await page.$eval(board, rail => { rail.scrollLeft = rail.scrollWidth; });
        await settle(page);
        same((await row(page, board)).arrows, 'on off', 'At the end only "previous" can be used');
        await page.locator('.lunara-op-board-pill', { hasText: 'WATCHLIST' }).click();
        await settle(page);
        at = await row(page, board);
        same([await page.locator('.lunara-oscars-board-row:visible').count(), at.left, at.arrows], [4, 0, 'none'], 'A filter shows its 4 posters from the start, and arrows that lead nowhere go away');
        await page.locator('.lunara-op-board-pill', { hasText: 'All' }).click();
        await settle(page);
        same((await row(page, board)).arrows, 'off on', 'The arrows come back with the full board');

        // 2. The closed sections with the keyboard.
        same(await opened(page), ['spotlights'], 'The first section stands open');
        same((await row(page, '.lunara-oscars-portal-spotlight-grid')).arrows, 'none', 'Six posters fit a desktop, so they need no arrows');
        await page.locator('[data-lunara-oscars-fold="winners"] > summary').focus();
        await page.keyboard.press('Enter');
        await settle(page);
        same(await opened(page), ['spotlights', 'winners'], 'Enter opens a section');
        same((await row(page, '.lunara-ceremony-winners-grid')).arrows, 'off on', 'A row that was closed gets its arrows when it opens');
        await page.keyboard.press('Enter');
        same(await opened(page), ['spotlights'], 'Enter closes it again');
        same(await page.$$eval('.lunara-oscars-rail-nav', navs => navs.map(nav => nav.getAttribute('aria-label')).slice(0, 2)), ['The desk calls the 2027 ceremony, category by category.', 'Latest Ceremony, category by category.'], 'Each pair of arrows says which row it moves');
        await page.evaluate(() => { document.querySelector('.lunara-oscars-board-list').scrollLeft = 600; window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document } })); });
        same(await page.locator('.lunara-oscars-rail-nav').count(), 0, 'Leaving the page takes the arrows away');
        await done();

        // 3. An address that names a section opens it, and its line is in sight.
        for (const address of ['#oscars-winners', '?view=table#oscars-research']) {
            const name = address.split('#oscars-')[1];
            ({ page, done } = await open({ address }));
            await settle(page);
            yes((await opened(page)).includes(name), `${address} opens its section`);
            const top = await page.$eval(`[data-lunara-oscars-fold="${name}"] > summary`, line => line.getBoundingClientRect().top);
            yes(top >= 66 && top < 450, `${address} stops with its line under the site header (${top}px)`);
            await done();
        }
        ({ page, done } = await open());
        await page.evaluate(() => { location.hash = '#oscars-titles'; });
        await page.waitForSelector('[data-lunara-oscars-fold="titles"][open]');
        checks++;
        await done();

        // 4. Every size: nothing runs past the page, everything can be tapped and read.
        for (const width of [390, 768, 1440]) {
            const phone = width < 700;
            ({ page, done } = await open({ width, phone }));
            await page.$$eval('.lunara-oscars-fold', folds => folds.forEach(fold => { fold.open = true; }));
            await settle(page);
            const faults = await page.evaluate(() => {
                const found = [];
                const name = node => `${node.className || node.tagName}: ${node.textContent.trim().slice(0, 30)}`;
                if (document.documentElement.scrollWidth > innerWidth) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                document.querySelectorAll('.lunara-oscars-fold__line, .lunara-oscars-rail-button, .lunara-op-board-pill, .lunara-oscars-live .lunara-oscars-portal-actions a').forEach(node => {
                    const box = node.getBoundingClientRect();
                    if (box.height && (box.height < 44 || box.width < 44)) found.push(`${name(node)} is ${Math.round(box.width)}x${Math.round(box.height)}px`);
                });
                document.querySelectorAll('.lunara-oscars-fold__title, .lunara-oscars-fold__note, .lunara-oscars-live__name, .lunara-oscars-rail-button, .lunara-op-board-pill').forEach(node => {
                    const style = getComputedStyle(node);
                    if (parseFloat(style.fontSize) < 13) found.push(`${name(node)} is set in ${style.fontSize}`);
                    if (parseFloat(style.borderRadius)) found.push(`${name(node)} has round corners`);
                });
                document.querySelectorAll('#primary input').forEach(node => { if (parseFloat(getComputedStyle(node).fontSize) < 16) found.push(`${node.className} makes an iPhone zoom in`); });
                return found;
            });
            same(faults, [], `${width}px`);
            const rows = await page.$eval('.lunara-ceremony-winners-grid', rail => ({ lines: new Set(Array.from(rail.children, card => Math.round(card.getBoundingClientRect().top))).size, moves: getComputedStyle(rail).overflowX, more: rail.scrollWidth > rail.clientWidth }));
            same(rows, { lines: phone ? 3 : 1, moves: 'auto', more: true }, `${width}px: 12 winners stand in ${phone ? '3 lines that slide' : '1 line that slides'}`);
            if (phone) same((await row(page, board)).arrows, 'none', 'A finger moves the rows on a phone');
            await done();
        }

        // 5. The older timeline and duels are for an older plugin only.
        for (const address of ['', '?without=doors']) {
            ({ page, done } = await open({ address }));
            same(await page.locator('.lunara-op-console, .lunara-op-search').count(), 0, 'The older console stays away from the live page');
            await done();
        }

        // 6. Without scripts the sections still open and the rows still slide.
        ({ page, done } = await open({ scripts: false }));
        await page.locator('[data-lunara-oscars-fold="deep-cuts"] > summary').click();
        yes(await page.locator('.lunara-oscars-portal-facts-grid').isVisible(), 'A section opens without scripts');
        same(await page.locator('.lunara-oscars-rail-button').count(), 0, 'No arrow that does nothing');
        await done();
    } finally { await browser.close(); }
    console.log(`Live Oscars front page: ${checks} checks passed at phone, tablet and desktop.`);
})().catch(error => { console.error(error); process.exit(1); });
