'use strict';
/* The ballot in a real browser: what a mark does, the sheet at the end, the
 * ballot of a friend, the night of the show, and the screen where an editor sets
 * the winners. The markup comes from the real code (tests/ballot-runtime.php
 * --fixture); the styles and the scripts are the shipped files. The clock of the
 * page stands still, and each check moves it as far as it needs. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const site = 'https://example.test/';
const made = JSON.parse(execFileSync('php', ['tests/ballot-runtime.php', '--fixture'], { cwd: root, encoding: 'utf8', maxBuffer: 1e7 }));
const SHOW = Date.UTC(2027, 2, 14, 23); // Six in the evening in Chicago.

const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css', 'assets/css/lunara-ballot.css'].map(read).join('\n');
const portal = read('assets/css/lunara-oscars-portal.css') + read('inc/oscars-portal-critical.php').match(/<<<'CSS'\n([\s\S]*?)\nCSS/)[1];
const scripts = ['lunara-page-lifecycle', 'lunara-ballot', 'lunara-editorial-dynamics'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');
// Home orders its sections by number, and on a phone in another way.
const orders = '.lunara-home-slot-dispatch{order:1 !important}.lunara-home-slot-featured{order:2 !important}.lunara-home-slot-latest-reviews{order:10 !important}@media(max-width:820px){.lunara-home-slot-featured{order:4 !important}.lunara-home-slot-latest-reviews{order:2 !important}}';
const slot = (name, height) => `<section class="lunara-home-section lunara-home-slot-${name}"><p style="height:${height}px">Words</p></section>`;
const around = html => `<div style="height:300px"></div>${html}<div style="height:1200px"></div>`;
const oscars = html => `<div id="primary" class="site-main lunara-oscars-portal"><style>${portal}</style><p style="height:1000px">The Wall</p><div class="lunara-oscars-live lunara-oscars-portal-slot-board">${html}</div><p style="height:1200px">More</p></div>`;
const pages = {
    '/': () => `<div id="primary" class="site-main lunara-front-page"><style>${orders}</style>${slot('featured', 400)}${made.home}${slot('latest-reviews', 1200)}${slot('dispatch', 700)}</div>`,
    '/oscars/': () => oscars(made.page),
    '/nominees/': () => oscars(made.nominees),
    '/all/': () => oscars(made.real),
    '/far/': () => `<div id="primary" class="site-main"><div style="height:4000px"></div>${around(made.page)}</div>`,
    '/record/': () => `<div id="primary" class="site-main">${around(made.record)}</div>`,
    '/column/': () => `<div id="primary" class="site-main"><div class="wp-block-group" style="max-width:560px;margin:0 auto">${around(made.page)}</div></div>`
};
// Many rules of the theme look at the class of the body, as on the live pages.
const bodies = { '/': 'home page', '/oscars/': 'page lunara-oscars-family lunara-oscars-portal-page', '/nominees/': 'page lunara-oscars-family lunara-oscars-portal-page', '/all/': 'page lunara-oscars-family lunara-oscars-portal-page' };
const admin = `<style>body{margin:0;font:13px/1.4 sans-serif}#wpcontent{margin-left:160px;padding-left:20px}#wpbody-content{padding-bottom:65px}.wrap{margin:10px 20px 0 2px}.wrap h1{margin:0;padding:9px 0 4px;font-size:23px}p{margin:1em 0;font-size:13px}@media(max-width:782px){#wpcontent{margin-left:0;padding-left:10px}}${read('assets/css/lunara-oscar-night.css')}</style>`;

let browser;
let checks = 0;
const same = (actual, expected, message) => { assert.deepEqual(actual, expected, message); checks++; };
const yes = (value, message) => { assert.ok(value, message); checks++; };

/**
 * now      The time for the reader.
 * kept     The ballot that this browser holds from an earlier visit; false for a window that keeps nothing.
 * facts    Changes to what the page tells its script.
 * night    What the site answers about the winners.
 * without  Which files do not come.
 */
async function open(address, { width = 1440, height = 900, dense = 1, phone = false, calm = false, javaScriptEnabled = true, now = '2026-12-24T18:00:00Z', zone = 'America/Chicago', kept, facts = {}, night = { winners: {}, asked: 0 }, without = /^$/, fonts = '' } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dense, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled, timezoneId: zone });
    const page = await context.newPage();
    page.setDefaultTimeout(8000);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    if (javaScriptEnabled) {
        await page.clock.install({ time: new Date(now) });
        await page.clock.pauseAt(new Date(Date.parse(new Date(now).toISOString()) + 1000));
    }
    await page.addInitScript(value => {
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        Object.defineProperty(navigator, 'clipboard', { value: { writeText: async text => { if (window.refuses) throw new Error('No'); window.sent = text; } } });
        Object.defineProperty(navigator, 'share', { value: async data => { window.sent = data.text + '\n' + data.url; }, configurable: true });
        Object.defineProperty(document, 'hidden', { get: () => Boolean(window.away) });
        if (value === false) Object.defineProperty(window, 'localStorage', { get() { throw new Error('This window keeps nothing'); } });
        else if (value && !localStorage.getItem('lunara-ballot')) localStorage.setItem('lunara-ballot', JSON.stringify(value));
    }, kept);
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (without.test(url.pathname)) return route.abort();
        if (/\.jpg$/.test(url.pathname)) return route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="800"><rect width="1200" height="800" fill="#47a"/><rect width="600" height="500" fill="#c63"/></svg>' });
        if (url.pathname === '/wp-json/lunara/v1/ballot') {
            night.asked++;
            return night.down ? route.abort() : route.fulfill({ contentType: 'application/json', body: JSON.stringify({ winners: night.winners }) });
        }
        if (!pages[url.pathname]) return route.abort();
        const body = pages[url.pathname]().replace(/data-lunara-ballot="([^"]*)"/, (all, json) => `data-lunara-ballot="${JSON.stringify({ ...JSON.parse(json.replaceAll('&quot;', '"')), opens: SHOW / 1000, ...facts }).replaceAll('"', '&quot;')}"`);
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Ballot</title><style>${styles}${fonts}</style></head><body class="${bodies[url.pathname] || 'page'}"><header class="lunara-header" style="height:66px"></header><main id="main">${body}</main>${scripts}</body></html>` });
    });
    await page.goto(site + address.replace(/^\//, ''));
    return { page, night, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

const part = (page, name) => page.locator('.lunara-ballot-' + name);
const plain = words => words.replace(/\s+/g, ' ').trim();
const text = async (page, name) => plain(await part(page, name).innerText());
const shown = async (page, ...names) => Promise.all(names.map(name => part(page, name).isVisible()));
const kept = page => page.evaluate(() => JSON.parse(localStorage.getItem('lunara-ballot')));
/** Every movement is at its end. The line under "Next race" is a movement too, so it is left alone. */
const settle = page => page.evaluate(() => document.getAnimations().forEach(one => one.effect.target.closest('.lunara-ballot-next') ? 0 : one.effect.getComputedTiming().iterations === Infinity ? one.cancel() : one.finish()));
/** The top of the section comes to the top of the screen, and its script knows it. */
async function awake(page) {
    await page.locator('.lunara-ballot').evaluate(section => section.scrollIntoView({ block: 'start', behavior: 'instant' }));
    await page.waitForSelector('.lunara-ballot.is-seen');
    await page.waitForTimeout(60);
    await page.clock.runFor(100);
    await settle(page);
}
/** The race on the stage. */
const race = page => page.locator('.lunara-ballot-race.is-open .lunara-ballot-race-name').innerText();
const name = (page, words) => page.locator('.lunara-ballot-race.is-open .lunara-ballot-names button').filter({ hasText: words }).first();
/** What stands beside the picture: who, and the name. */
const told = page => page.evaluate(() => [...document.querySelectorAll('.lunara-ballot-told > div')].map(side => [side.querySelector('.lunara-ballot-who').textContent, side.querySelector('b').textContent, side.querySelector('i')?.textContent || '']));
/** Mark a name with a finger or a mouse, and wait for the call. */
async function mark(page, words) {
    const { x, y, width, height } = await name(page, words).boundingBox(), phone = await page.evaluate(() => navigator.maxTouchPoints > 0 || 'ontouchstart' in window);
    await (phone ? page.touchscreen.tap(x + Math.min(width / 2, 60), y + height / 2) : page.mouse.click(x + Math.min(width / 2, 60), y + height / 2));
    await page.clock.runFor(1000);
    await page.waitForSelector('.lunara-ballot.is-told');
    await settle(page);
}
/** The next race comes. */
async function on(page, locator = part(page, 'next')) {
    await locator.click();
    await page.clock.runFor(1200);
    await settle(page);
}
/** One line for each tile of the sheet: the name, the words under it, and what it shows. */
const tiles = page => page.evaluate(() => [...document.querySelectorAll('.lunara-ballot-tile')].map(tile => [...tile.querySelectorAll('p:not([hidden]):not(.lunara-ballot-tile-note)')].map(line => line.textContent).join(' / ') + [...tile.classList].filter(one => /^is-(same|blank|waiting|won|lost|news)$/.test(one)).sort().map(one => ` [${one.slice(3)}]`).join('')));
/** The races on the sheet in their order, and the size of each place. */
const order = page => page.evaluate(() => [...document.querySelectorAll('.lunara-ballot-tile')].map(tile => tile.dataset.race));
const places = page => page.evaluate(() => [...document.querySelectorAll('.lunara-ballot-tile')].map(tile => [...tile.classList].filter(one => /^is-(large|wide)/.test(one)).join(' ')));
/** How much light the picture of each tile has. */
const light = page => page.evaluate(() => [...document.querySelectorAll('.lunara-ballot-tile')].map(tile => tile.querySelector('img:not([hidden])')).map(image => image ? Number(getComputedStyle(image).opacity) : null));
const door = (page, slug) => page.locator(`.lunara-ballot-tile[data-race="${slug}"] button`);

const LETTERS = '0123456789abcdefghijklmnopqrstuvwxyz';
/** A ballot as this browser keeps it. */
const ballot = (marks, more = {}) => ({ year: 2027, letter: 'a', marks, friend: '', ...more });
const MINE = { 'best-picture': 'tt1000001', 'best-director': 'tt1000003:iris-vale-and-omar-reed', 'best-original-song': 'tt1000001:the-tide', 'best-actor': 'tt1000001:paul-north', 'best-casting': 'tt1000004:sam-birch', 'best-editing': 'tt1000001:mia-snow', 'best-sound': 'tt1000001' };
const CALLS = { 'best-picture': 'tt1000002', 'best-director': 'tt1000003:iris-vale-and-omar-reed', 'best-original-song': 'tt1000001:the-tide', 'best-actor': 'tt1000001:bjorn-ek', 'best-casting': 'tt1000004:sam-birch', 'best-editing': 'lantern-story:ida-north', 'best-sound': 'low-candle:nora-bell' };
const LINK = 'a0201200'; // The same marks as MINE, as an address.
const NIGHT = '2027-03-15T01:00:00Z';

/* The parts of the test. `node tests/ballot-browser-runtime.js night sizes` runs only those. */
const parts = {
    async marks() {
        const { page, done } = await open('/oscars/', { width: 390, height: 844, phone: true, dense: 3 });
        await page.waitForSelector('.lunara-ballot.is-on');
        await page.clock.runFor(3000);
        same(await page.locator('.lunara-ballot-race.is-in').count(), 0, 'Far below the screen, the names wait');
        await awake(page);
        same([await race(page), await page.locator('.lunara-ballot-race.is-in').count(), await text(page, 'days')], ['Best Picture', 1, '80 days'], 'The first race is there, and the names came');
        same(await shown(page, 'stage', 'sheet', 'result', 'told', 'back', 'next'), [true, false, false, false, false, true], 'One race at a time');
        same([await text(page, 'copy'), await text(page, 'next')], ['Mark 7 winners. Compare with Lunara Film.', 'Skip'], 'It says what to do');

        await mark(page, 'Amber Harbor');
        same(await told(page), [['You', 'Amber Harbor', ''], ['Lunara Film', 'Glass Orchard', '']], 'After a mark, the call stands beside it');
        same([(await text(page, 'note')), await kept(page)], ['Glass Orchard is the call of the desk – today.', ballot({ 'best-picture': 'tt1000001' })], 'It says why, and this browser keeps the mark');
        yes(await page.locator('.lunara-ballot-picture.is-on img').evaluate(image => image.complete && image.naturalWidth > 0), 'The picture of the call is there');
        same(await name(page, 'Amber Harbor').evaluate(button => [button.getAttribute('aria-pressed'), button.querySelectorAll('.lunara-ballot-pen').length]), ['true', 1], 'The name has a mark');
        same(await page.locator('.lunara-ballot-names button.is-call').textContent(), 'Glass Orchard', 'And the call shines in the list');
        same(await page.locator('[aria-live]').textContent(), 'You, Amber Harbor. Lunara Film, Glass Orchard. Glass Orchard is the call of the desk – today.', 'A screen reader hears both');
        same(await page.locator('.lunara-ballot-marks li').evaluateAll(all => all.map(one => one.className)), ['is-now is-own', '', '', '', '', '', ''], 'The row of small boxes shows a mark that differs');

        // Another mind: the same race again.
        await on(page, part(page, 'back'));
        same([await race(page), await name(page, 'Amber Harbor').getAttribute('aria-pressed'), await text(page, 'next')], ['Best Picture', 'true', 'Next'], '"Change" brings the names back, with the mark');
        await mark(page, 'Glass Orchard');
        same([await told(page), (await kept(page)).marks], [[['You and Lunara Film', 'Glass Orchard', '']], { 'best-picture': 'tt1000002' }], 'The same name stands once, for both');
        same(await page.locator('.lunara-ballot-names .lunara-ballot-pen').count(), 1, 'Only one name has a mark');

        // The next race comes by itself, when there was time to read.
        await page.clock.runFor(1000);
        await page.waitForSelector('.lunara-ballot.is-running');
        const time = await page.evaluate(() => document.getAnimations().filter(one => one.effect.target.closest('.lunara-ballot-next')).map(one => one.effect.getComputedTiming().duration));
        same(time, [2400 + 'Glass Orchard is the call of the desk – today.'.length * 32], 'It waits as long as the words need');
        await page.evaluate(() => document.getAnimations().filter(one => one.effect.target.closest('.lunara-ballot-next')).forEach(one => one.finish()));
        await page.waitForSelector('.lunara-ballot.is-leaving');
        await page.clock.runFor(600);
        await settle(page);
        same([await race(page), await page.locator('.lunara-ballot-race.is-open.is-in').count(), ...await shown(page, 'back', 'told')], ['Best Director', 1, true, false], 'Then the next race comes');

        // A tap on the picture does not wait.
        await mark(page, 'Iris Vale');
        same(await told(page), [['You and Lunara Film', 'Omar Reed', 'Lantern Story']], 'The call can name one of two people');
        await page.clock.runFor(1000);
        await page.waitForSelector('.lunara-ballot.is-running');
        const stage = await part(page, 'stage').boundingBox();
        await page.touchscreen.tap(stage.x + stage.width - 40, stage.y + 60);
        await page.clock.runFor(1200);
        await settle(page);
        same(await race(page), 'Best Original Song', 'A tap on the picture goes on');
        await on(page);
        same([await race(page), (await kept(page)).marks['best-original-song']], ['Best Actor', undefined], '"Skip" leaves a race without a mark');
        await on(page, part(page, 'back'));
        same(await race(page), 'Best Original Song', '"Back" goes to the race before');
        await on(page);
        for (const [title, words] of [['Best Actor', 'Paul North'], ['Best Casting', 'Sam Birch'], ['Best Editing', 'Mia Snow'], ['Best Sound', 'Amber Harbor']]) {
            same(await race(page), title, `${title} is the next one`);
            await mark(page, words);
            if (title === 'Best Sound') same([await text(page, 'next'), await told(page)], ['Your ballot', [['You', 'Amber Harbor', ''], ['Lunara Film', 'Nora Bell', 'Low Candle']]], 'After the last race comes the sheet');
            await on(page);
        }
        await page.clock.runFor(2500);
        await settle(page);
        same(await shown(page, 'stage', 'sheet', 'result', 'share', 'again', 'open', 'copy'), [false, true, true, true, true, false, false], 'The sheet shows all races');
        same([await text(page, 'score'), await text(page, 'verdict'), await text(page, 'wins')], ['3 of 7', 'You and Lunara Film agree.', 'On your ballot, Amber Harbor wins 3 Oscars.'], 'It counts');
        same(await tiles(page), ['Picture / Glass Orchard [same]', 'Director / Omar Reed / Lantern Story [same]', 'Original Song / Not marked [blank]', 'Actor / Paul North / Amber Harbor / Bjorn Ek', 'Casting / Sam Birch / Birch Station [same]', 'Editing / Mia Snow / Amber Harbor / Ida North', 'Sound / Amber Harbor / Nora Bell'], 'A tile has the name of the reader, and the call where it differs');
        yes(await page.locator('.lunara-ballot').evaluate(section => section.getBoundingClientRect().top >= -1), 'The top of the sheet is on the screen');

        // From the sheet to one race, and back.
        await on(page, page.locator('.lunara-ballot-tile').nth(2).getByRole('button'));
        same([await race(page), await text(page, 'back'), ...await shown(page, 'next')], ['Best Original Song', 'Your ballot', false], 'A race that waits opens for a mark');
        await mark(page, 'The Tide');
        same([await text(page, 'next'), await page.locator('.is-running').count()], ['Your ballot', 0], 'Then only the sheet comes, when the reader wants it');
        await on(page);
        same([await text(page, 'score'), await text(page, 'wins')], ['4 of 7', 'On your ballot, Amber Harbor wins 4 Oscars.'], 'The sheet counts again');
        await on(page, page.locator('.lunara-ballot-tile').nth(1).getByRole('button', { name: 'Best Director. You: Iris Vale and Omar Reed. Lunara Film: Omar Reed.' }));
        same([await told(page), await text(page, 'back')], [[['You and Lunara Film', 'Omar Reed', 'Lantern Story']], 'Change'], 'A race with a mark opens with the call');
        await on(page, part(page, 'back'));
        await mark(page, 'Ada Coal');
        await on(page);
        same(await text(page, 'score'), '3 of 7', 'And a mark can still change');
        await page.reload();
        await awake(page);
        same([await text(page, 'score'), ...await shown(page, 'stage', 'sheet')], ['3 of 7', false, true], 'On the next visit the sheet is there');

        await part(page, 'again').click();
        same([await text(page, 'again'), Object.keys((await kept(page)).marks).length], ['Delete all marks?', 7], 'It asks before it deletes');
        await page.clock.runFor(4100);
        same(await text(page, 'again'), 'Start again', 'Without an answer nothing happens');
        await part(page, 'again').click();
        await on(page, part(page, 'again'));
        same([await race(page), (await kept(page)).marks, await page.locator('.lunara-ballot-pen').count()], ['Best Picture', {}, 0], 'The second tap starts again');
        await done();

        // The film with the most wins, and the record.
        const terms = [...made.record.matchAll(/lunara-ballot-race[^>]*data-race="([^"]+)"/g)].map(found => found[1]);
        for (const [count, words] of [[13, 'You and Lunara Film agree on every race. On your ballot, Amber Harbor wins 13 Oscars. No film ever won more than 11.'], [11, 'You and Lunara Film agree. On your ballot, Amber Harbor wins 11 Oscars. That ties the record.'], [0, 'You and Lunara Film never agree. On your ballot, Glass Orchard wins 13 Oscars. No film ever won more than 11.']]) {
            const record = await open('/record/', { kept: ballot(Object.fromEntries(terms.map((term, n) => [term, n < count ? 'tt1000001' : n % 2 && count ? 'tt1000003' : 'tt1000002']))) });
            await awake(record.page);
            same(await text(record.page, 'verdict') + ' ' + await text(record.page, 'wins'), words, `${count} wins for one film`);
            await record.done();
        }
    },

    async friend() {
        // The link says the marks by their places, so it stays right when a race joins.
        const { page, done } = await open('/oscars/', { kept: ballot(MINE) });
        await awake(page);
        await part(page, 'share').click();
        same(await page.evaluate(() => window.sent), `My 2027 Oscar ballot: Amber Harbor wins 5 Oscars. Mark yours, and see where we agree.\nhttps://example.test/oscars/?ballot=${LINK}#ballot`, 'A mouse copies the words and the link');
        same(await text(page, 'share'), 'Copied', 'And the button says it');
        await page.clock.runFor(2700);
        same(await text(page, 'share'), 'Send to a friend', 'For a moment');
        await page.evaluate(() => { window.refuses = true; });
        await part(page, 'share').click();
        same([await text(page, 'share'), page.url()], ['Copy the address of this page', `https://example.test/oscars/?ballot=${LINK}#ballot`], 'A browser that does not copy shows the address');
        await done();
        const phone = await open('/oscars/', { width: 390, height: 844, phone: true, kept: ballot({ 'best-sound': 'tt1000001', 'best-picture': 'low-candle' }) });
        await awake(phone.page);
        await on(phone.page, part(phone.page, 'next'));
        for (let n = 0; n < 4; n++) await on(phone.page, part(phone.page, 'next'));
        await part(phone.page, 'share').click();
        yes((await phone.page.evaluate(() => window.sent)).endsWith('?ballot=a4-----0#ballot'), 'A phone opens its own way to send, and a race without a mark is a line');
        await phone.done();

        // The friend opens the link.
        const other = await open(`/oscars/?ballot=${LINK}`, { width: 390, height: 844, phone: true });
        await other.page.clock.runFor(200);
        yes(await other.page.locator('.lunara-ballot').evaluate(section => Math.abs(section.getBoundingClientRect().top) < 90), 'The page opens at the ballot');
        await awake(other.page);
        same([await text(other.page, 'copy'), await race(other.page)], ['A friend sent you a ballot. Mark yours, and see where you agree.', 'Best Picture'], 'It says what this is, and does not say the marks');
        await mark(other.page, 'Glass Orchard');
        same([await told(other.page), await text(other.page, 'mate')], [[['You and Lunara Film', 'Glass Orchard', '']], 'Your friend: Amber Harbor'], 'After the mark, the friend is there too');
        await on(other.page);
        await mark(other.page, 'Iris Vale');
        same([await told(other.page), ...await other.page.locator('.lunara-ballot-mate').allInnerTexts()], [[['You, your friend and Lunara Film', 'Omar Reed', 'Lantern Story']]], 'All three have the same name');
        await on(other.page);
        await on(other.page);
        await mark(other.page, 'Paul North');
        same(await told(other.page), [['You and your friend', 'Paul North', 'Amber Harbor'], ['Lunara Film', 'Bjorn Ek', 'Amber Harbor']], 'Two against one');
        same((await kept(other.page)).friend, LINK, 'This browser keeps the ballot of the friend');
        for (let n = 0; n < 4; n++) await on(other.page);
        same(await text(other.page, 'wins'), 'You and your friend agree on 2.', 'The sheet counts for both');
        await other.done();

        for (const [what, address, marks, more] of [
            ['A link with the names of an earlier list', `/oscars/?ballot=b${LINK.slice(1)}`, {}, {}],
            ['A link that is not one', '/oscars/?ballot=%3Cscript%3E', {}, {}],
            ['A link without a mark', '/oscars/?ballot=a', {}, {}],
            ['My own link', `/oscars/?ballot=${LINK}`, MINE, {}]
        ]) {
            const one = await open(address, { kept: ballot(marks, more) });
            await awake(one.page);
            yes(!/friend/i.test(await text(one.page, Object.keys(marks).length ? 'wins' : 'copy')), `${what} brings no friend`);
            await one.done();
        }
        const again = await open('/oscars/', { kept: ballot(CALLS, { friend: LINK }) });
        await awake(again.page);
        same([await text(again.page, 'verdict'), await text(again.page, 'wins')], ['You and Lunara Film agree on every race.', 'You and your friend agree on 3. On your ballot, Lantern Story wins 2 Oscars.'], 'On the next visit the friend is still there');
        await again.done();
        same(LINK.slice(1).split('').map(sign => LETTERS.indexOf(sign)), [0, 2, 0, 1, 2, 0, 0], 'The signs of the link are the places of the names');
    },

    async keyboard() {
        const { page, done } = await open('/oscars/', { width: 1280, height: 800 });
        await awake(page);
        const focused = () => page.evaluate(() => { const at = document.activeElement; return (at.closest('.lunara-ballot-stage, .lunara-ballot-result') ? '' : 'outside: ') + at.textContent.trim(); });
        await name(page, 'Lantern Story').focus();
        await page.keyboard.press('Enter');
        await page.clock.runFor(1000);
        await settle(page);
        same(await focused(), 'Next race', 'After a mark the keyboard is on "Next race"');
        await page.clock.runFor(30000);
        same([await race(page), await page.locator('.is-running').count()], ['Best Picture', 0], 'Nothing goes on by itself');
        await page.keyboard.press('Enter');
        await page.clock.runFor(1200);
        same([await race(page), await focused()], ['Best Director', 'Best Director'], 'Then it is on the name of the next race');
        await part(page, 'back').focus();
        await page.keyboard.press('Enter');
        await page.clock.runFor(200);
        same([await focused(), await name(page, 'Lantern Story').getAttribute('aria-pressed')], ['Best Picture', 'true'], 'Back is a step back');
        for (let n = 0; n < 7; n++) {
            await part(page, 'next').focus();
            await page.keyboard.press('Enter');
            await page.clock.runFor(1200);
        }
        same(await focused(), 'You and Lunara Film never agree.', 'At the end it is on the result');
        const door = page.locator('.lunara-ballot-tile button').nth(3);
        await door.focus();
        await page.keyboard.press('Enter');
        await page.clock.runFor(200);
        same([await race(page), await focused()], ['Best Actor', 'Best Actor'], 'A tile opens its race');
        await name(page, 'Otto Vale').focus();
        await page.keyboard.press('Space');
        await page.clock.runFor(1000);
        same(await focused(), 'Your ballot', 'After the mark, the way back');
        await done();
    },

    async mouse() {
        const { page, done } = await open('/oscars/', {});
        await awake(page);
        /** How large each poster is, and how much light it has. */
        const wall = () => page.evaluate(() => [...document.querySelectorAll('.is-open .lunara-ballot-film')].map(one => {
            const style = getComputedStyle(one.querySelector('img') || one);
            return [style.scale === 'none' ? 1 : Number(style.scale), Number(style.opacity)];
        }));
        const words = () => page.evaluate(() => [...document.querySelectorAll('.is-open .lunara-ballot-names b')].map(one => one.offsetHeight + ' ' + getComputedStyle(one).color));
        const all = [[1, 1], [1, 1], [1, 1], [1, 1], [1, 1]];
        await page.waitForFunction(() => document.querySelectorAll('.is-open .lunara-ballot-film img.is-here').length === 4);
        await settle(page);
        const before = await words(), heights = await page.evaluate(() => [...document.querySelectorAll('.is-open .lunara-ballot-film')].map(one => Math.round(one.getBoundingClientRect().top)));
        same([await wall(), new Set(heights).size], [all, 5], 'Five posters hang at different heights, and all have their light');
        await name(page, 'Lantern Story').hover();
        await page.clock.runFor(100);
        await settle(page);
        same(await wall(), [[1, 0.5], [1, 0.5], [1.13, 1], [1, 0.5], [1, 1]], 'The poster under the mouse comes nearer, and the others lose light');
        const now = await words();
        same([now.map(one => one.split(' ')[0]), now.map((one, n) => one !== before[n])], [before.map(one => one.split(' ')[0]), [false, false, true, false, false]], 'Its name gets the light, and no name changes its lines');
        const glow = () => page.evaluate(() => [...document.querySelectorAll('.lunara-ballot-light.is-on img')].map(image => image.src.replace(/.*\/t\/p/, '')));
        same(await glow(), ['/w780/lantern.jpg'], 'The stage has the light of this poster');
        await name(page, 'Amber Harbor').hover();
        await page.clock.runFor(1000);
        await settle(page);
        same([await glow(), await page.locator('.lunara-ballot-light').count()], [['/w342/harbor-poster.jpg'], 1], 'Then that of the next one');
        await page.mouse.move(700, 5);
        await page.clock.runFor(1000);
        await settle(page);
        same([await wall(), await page.locator('.lunara-ballot-light').count()], [all, 0], 'All of it goes when the mouse leaves');

        // The next race waits while a reader reads.
        await mark(page, 'Amber Harbor');
        await page.clock.runFor(1000);
        await page.waitForSelector('.lunara-ballot.is-running');
        const note = await part(page, 'note').boundingBox();
        await page.mouse.move(note.x + 30, note.y + 8);
        await page.mouse.move(note.x + 40, note.y + 10);
        same(await page.evaluate(() => document.getAnimations().filter(one => one.effect.target.closest('.lunara-ballot-next')).map(one => one.playState)), ['paused'], 'With the mouse on the words, the next race waits');
        await page.mouse.move(note.x + 700, note.y - 200);
        await page.mouse.move(note.x + 710, note.y - 200);
        same(await page.evaluate(() => document.getAnimations().filter(one => one.effect.target.closest('.lunara-ballot-next')).map(one => one.playState)), ['running'], 'And then it goes on');
        await done();

        // On a phone a mark brings the two posters together.
        const phone = await open('/oscars/', { width: 390, height: 844, phone: true, dense: 3 });
        await awake(phone.page);
        await phone.page.waitForFunction(() => document.querySelectorAll('.is-open .lunara-ballot-film img.is-here').length === 4);
        await name(phone.page, 'Amber Harbor').tap();
        await phone.page.clock.runFor(20);
        await settle(phone.page);
        same(await phone.page.locator('.is-open .lunara-ballot-film').evaluateAll(all => all.map(one => one.classList.contains('is-out'))), [false, false, true, true, true], 'All names leave but the mark and the call');
        await phone.page.evaluate(() => {
            const animate = Element.prototype.animate;
            window.flown = [];
            Element.prototype.animate = function (...all) { if (this.closest('.lunara-ballot-told') && !this.matches('.lunara-ballot-sign')) window.flown.push(this.textContent || `${this.srcset} in place of ${getComputedStyle(this).backgroundImage}`.replace(/[^ ]*\/|\).*|"/g, '')); return animate.apply(this, all); };
        });
        await phone.page.clock.runFor(1000);
        await phone.page.waitForSelector('.lunara-ballot.is-told');
        same((await phone.page.evaluate(() => window.flown)).sort(), ['Amber Harbor', 'Glass Orchard', 'harbor-poster.jpg 185w, harbor-poster.jpg 342w, harbor-poster.jpg 500w, harbor-poster.jpg 780w in place of harbor-poster.jpg', 'orchard-poster.jpg 185w, orchard-poster.jpg 342w, orchard-poster.jpg 500w, orchard-poster.jpg 780w in place of orchard-poster.jpg'], 'Their posters and their words move to their new place, and the small file stays until the large one is here');
        await settle(phone.page);
        const [one, two] = await phone.page.locator('.lunara-ballot-told img').evaluateAll(all => all.map(image => { const { left, top, width, height } = image.getBoundingClientRect(); return { left, top, width, shape: height / width }; }));
        yes(one.top === two.top && two.left > one.left + one.width && one.width > 160 && Math.abs(one.shape - 1.5) < 0.01 && Math.abs(two.shape - 1.5) < 0.01, `They stand side by side, complete (${JSON.stringify([one, two])})`);
        await phone.done();
    },

    async pictures() {
        // Each name hangs under the poster of its film, or else under another picture of it.
        const { page, done } = await open('/far/', { width: 390, height: 844, phone: true, dense: 3 });
        await page.waitForSelector('.lunara-ballot.is-on');
        same(await page.locator('.lunara-ballot-stage img').count(), 0, 'Far below the screen no picture loads');
        await awake(page);
        const films = () => page.evaluate(() => [...document.querySelectorAll('.is-open .lunara-ballot-film')].map(one => {
            const image = one.querySelector('img');
            return image ? [one.querySelector('b').textContent, image.currentSrc.replace(/.*\/t\/p/, ''), image.className].join(' ') : one.textContent;
        }));
        await page.waitForFunction(() => document.querySelectorAll('.is-open .lunara-ballot-film img.is-here').length === 4);
        same(await films(), ['Amber Harbor /w500/harbor-poster.jpg is-poster is-here', 'Glass Orchard /w500/orchard-poster.jpg is-poster is-here', 'Lantern Story /w1280/lantern.jpg is-here', 'Birch Station /w500/station.jpg is-poster is-here', 'Low Candle'], 'A phone loads the posters that it needs. A film without one has the middle of its wide picture, and a film without any shows its name');
        same(await page.locator('.lunara-ballot-race').evaluateAll(all => all.map(one => one.querySelectorAll('.lunara-ballot-film img').length)), [4, 3, 0, 0, 0, 0, 0], 'The next race has its pictures already, and no other one');
        same(await page.locator('.is-open .lunara-ballot-film').evaluateAll(all => all.map(one => { const at = one.querySelector('img') || one, style = getComputedStyle(at, at === one ? '::before' : null); return Math.round(parseFloat(style.height) / parseFloat(style.width) * 100) / 100; })), [1.5, 1.5, 1.5, 1.5, 1.5], 'All of them have the shape of a poster');
        for (let n = 0; n < 3; n++) await on(page);
        same((await films()).map(one => one.replace(/ is-here/, '')), ['Björn Ek /w500/harbor-poster.jpg is-poster', 'Paul North /w500/harbor-poster.jpg is-poster', 'Otto Vale /w500/station.jpg is-poster'], 'Two people of one film have its poster');
        same(await page.locator('.is-open .lunara-ballot-film img').evaluateAll(all => all.map(one => [one.alt, one.decoding])), [['', 'async'], ['', 'async'], ['', 'async']], 'A screen reader hears the names, and not the pictures');
        await done();

        // A poster that the site has as an upload, and a page from a cache that does not know posters yet.
        const upload = 'https://i0.wp.com/example.test/wp-content/uploads/harbor-tall.jpg?w=';
        const own = await open('/oscars/', { facts: { posters: { tt1000001: [`${upload}342`, [185, 342, 500, 780].map(size => `${upload}${size} ${size}w`).join(', ')] } } });
        await awake(own.page);
        await own.page.waitForFunction(() => document.querySelectorAll('.is-open .lunara-ballot-film img.is-here').length === 4);
        same(await own.page.locator('.is-open .lunara-ballot-film img').first().evaluate(image => [image.currentSrc.replace(/.*\//, ''), image.className]), ['harbor-tall.jpg?w=342', 'is-poster is-here'], 'An upload comes in the size that the page needs');
        await own.done();
        const old = await open('/oscars/', { facts: { posters: undefined } });
        await awake(old.page);
        await old.page.waitForFunction(() => document.querySelectorAll('.is-open .lunara-ballot-film img.is-here').length === 4);
        await mark(old.page, 'Amber Harbor');
        same(await told(old.page), [['You', 'Amber Harbor', ''], ['Lunara Film', 'Glass Orchard', '']], 'Without posters the wide pictures are there, and a mark works');
        await old.done();

        // The connection brings no pictures.
        const none = await open('/oscars/', { without: /\.jpg$/ });
        await awake(none.page);
        await none.page.waitForFunction(() => !document.querySelector('.is-open .lunara-ballot-film img'));
        await mark(none.page, 'Amber Harbor');
        same(await told(none.page), [['You', 'Amber Harbor', ''], ['Lunara Film', 'Glass Orchard', '']], 'Without pictures the names are there, and a mark works');
        yes(await none.page.waitForFunction(() => ![...document.images].some(image => image.checkVisibility())).catch(() => false), 'And no sign of a broken picture stays beside them');
        await none.done();
        for (const [name, marks] of [['that agrees with Lunara Film', CALLS], ['of my own', MINE]]) {
            const sheet = await open('/oscars/', { without: /\.jpg$/, kept: ballot(marks) });
            await awake(sheet.page);
            yes(await sheet.page.waitForFunction(() => {
                const tiles = [...document.querySelectorAll('.lunara-ballot-tile')].filter(tile => tile.checkVisibility());
                const pictures = tiles.flatMap(tile => [...tile.querySelectorAll('img')]).filter(image => image.checkVisibility());
                pictures.forEach(image => { image.loading = 'eager'; });
                return tiles.length > 4 && !pictures.length;
            }).catch(() => false), `Nor on the sheet of a ballot ${name}`);
            await sheet.done();
        }
    },

    async days() {
        for (const [now, words, zone] of [
            ['2026-12-24T05:30:00Z', '81 days to the show'], ['2026-12-24T06:30:00Z', '80 days to the show'],
            ['2027-03-13T12:00:00Z', '1 day to the show'], ['2027-03-14T12:00:00Z', 'Today'], ['2027-03-14T12:00:00Z', '1 day to the show', 'Asia/Tokyo']
        ]) {
            const { page, done } = await open('/oscars/', { now, zone });
            await awake(page);
            same(await text(page, 'days'), words, `${now} in ${zone || 'Chicago'}`);
            await done();
        }

        // The page is open when the show begins.
        const { page, night, done } = await open('/oscars/', { now: SHOW - 40000, kept: ballot({ 'best-picture': 'tt1000001' }) });
        await awake(page);
        same([await race(page), night.asked], ['Best Director', 0], 'A minute before the show a reader can mark');
        await page.clock.runFor(45000);
        await settle(page);
        same([await text(page, 'copy'), await text(page, 'verdict'), ...await shown(page, 'stage', 'sheet', 'days', 'again', 'score')], ['All ballots are final.', 'The show is on. Each winner comes here.', false, true, false, false, false], 'Then all ballots are final');
        yes(night.asked >= 1, 'And the page asks for the winners');
        await part(page, 'share').click();
        same(await page.evaluate(() => window.sent.split('\n')[0]), 'My 2027 Oscar ballot.', 'Before the first winner there is no score to send');
        await done();

        // A computer that slept: the clock jumps, and the reader still sees the race.
        const late = await open('/oscars/', { now: SHOW - 5 * 864e5 });
        await awake(late.page);
        await late.page.clock.fastForward(5 * 864e5 + 60000);
        await name(late.page, 'Amber Harbor').click();
        same([await text(late.page, 'copy'), await kept(late.page)], ['All ballots are final.', null], 'A mark after the start does not count');
        await late.done();
    },

    async night() {
        const night = { winners: {}, asked: 0 };
        const { page, done } = await open('/oscars/', { width: 390, height: 844, phone: true, now: NIGHT, kept: ballot(MINE, { friend: 'a1-0-2-3' }), night });
        await awake(page);
        same([await text(page, 'verdict'), ...await shown(page, 'sheet', 'score', 'again', 'share', 'days')], ['The show is on. Each winner comes here.', true, false, false, true, false], 'The sheet waits for the first winner');
        same((await tiles(page))[3], 'Actor / Paul North / Amber Harbor / Bjorn Ek [waiting]', 'Each race waits with the name of the reader, and the call');
        same((await tiles(page))[1], 'Director / Omar Reed / Lantern Story / You and Lunara Film [waiting]', 'And who called it');
        const first = night.asked, sizes = await places(page), board = await order(page);
        yes(first >= 1, 'The page asked at once');
        same([...new Set((await light(page)).filter(Boolean))], [0.3], 'The sheet is dark');

        night.winners = { 'best-picture': ['tt1000002'] };
        await page.clock.runFor(20500);
        await page.waitForSelector('.lunara-ballot-tile.is-won');
        await settle(page);
        same([night.asked, (await tiles(page))[0]], [first + 1, 'Latest winner: Picture / Glass Orchard / Your friend and Lunara Film [lost] [news] [same] [won]'], 'Twenty seconds later a winner lights its picture');
        same([await text(page, 'score'), await text(page, 'verdict'), await text(page, 'wins')], ['0 of 1', 'Lunara Film leads by 1.', 'You: 0. Your friend: 1. Lunara Film: 1. 6 races to go.'], 'All ballots score');
        same((await page.locator('[aria-live]').textContent()).replace(/\s/g, ' '), 'Latest winner: Glass Orchard, Best Picture. Lunara Film leads by 1. You: 0. Your friend: 1. Lunara Film: 1. 6 races to go.', 'A screen reader hears the winner and the score');
        same(await order(page), board, 'Best Picture has the large tile already');

        night.winners = { ...night.winners, 'best-actor': ['tt1000001:paul-north', 'tt1000004:otto-vale'], 'best-sound': ['tt1000003'] };
        await door(page, 'best-sound').focus();
        await page.evaluate(() => {
            const animate = Element.prototype.animate;
            window.slid = [];
            Element.prototype.animate = function (...all) { if (this.matches('.lunara-ballot-tile')) window.slid.push(this.dataset.race); return animate.apply(this, all); };
        });
        await page.clock.runFor(20000);
        await page.waitForSelector('.lunara-ballot-tile.is-won[data-race="best-sound"]');
        await settle(page);
        same((await tiles(page)).slice(0, 3), ['Latest winner: Sound / Lantern Story / No one called it [lost] [news] [won]', 'Actor / Paul North and Otto Vale / Amber Harbor and Birch Station / You [news] [won]', 'Picture / Glass Orchard / Your friend and Lunara Film [lost] [same] [won]'], 'The newest winner is first, and a tie has 2 names');
        same([await order(page), await places(page)], [['best-sound', 'best-actor', 'best-picture', ...board.filter(slug => !/sound|actor|picture/.test(slug))], sizes], 'The races that wait come last, and each place keeps its size');
        same(await page.evaluate(() => window.slid), board.filter(slug => !/sound|actor/.test(slug)), 'All other tiles slide to their new places');
        same(await page.evaluate(() => document.activeElement.closest('.lunara-ballot-tile')?.dataset.race), 'best-sound', 'A tile that moves keeps the focus');
        const box = await page.locator('.lunara-ballot-tile').evaluateAll(all => all.slice(0, 2).map(tile => tile.offsetWidth));
        yes(box[0] > 380 && box[1] < 200, 'On a phone it is as wide as the screen');
        const lights = await light(page);
        same([lights[0], lights[2], [...new Set(lights.slice(3).filter(Boolean))]], [1, 0.62, [0.3]], 'The newest winner has all its light, a winner that the reader missed less, and the others wait in the dark');
        same([await text(page, 'score'), await text(page, 'verdict')], ['1 of 3', 'You and Lunara Film are even.'], 'One of 2 winners is enough');

        // One race: the winner is first, and then each ballot.
        await on(page, door(page, 'best-actor'));
        same([await told(page), await page.locator('.lunara-ballot-mate').evaluateAll(all => all.map(one => one.textContent + (one.classList.contains('is-right') ? ' +' : ''))), ...await shown(page, 'back')], [[['Winner', 'Paul North and Otto Vale', 'Amber Harbor and Birch Station']], ['You: Paul North +', 'Lunara Film: Bjorn Ek'], false], 'A race shows the winner first');
        await on(page);
        await on(page, door(page, 'best-casting'));
        same([await told(page), await part(page, 'back').isVisible()], [[['You, your friend and Lunara Film', 'Sam Birch', 'Birch Station']], false], 'A race without a winner shows the ballots, and the mark stays');
        await on(page);

        // The site corrects a winner. Then it does not answer for a while.
        night.winners = { ...night.winners, 'best-picture': ['tt1000001'] };
        await page.clock.runFor(20000);
        await page.waitForFunction(() => document.querySelector('.lunara-ballot-tile[data-race="best-picture"] .lunara-ballot-tile-name').textContent === 'Amber Harbor');
        same([await text(page, 'verdict'), (await order(page))[2]], ['You lead Lunara Film by 2.', 'best-picture'], 'A corrected winner corrects the score, and stays in its place');
        night.down = true;
        await page.clock.runFor(60000);
        same(await text(page, 'verdict'), 'You lead Lunara Film by 2.', 'Without an answer the score stays');
        night.down = false;
        night.winners = Object.fromEntries(Object.keys(MINE).map((slug, n) => [slug, [n < 3 ? CALLS[slug] : MINE[slug]]]));
        await page.clock.runFor(21000);
        await page.waitForFunction(() => document.querySelectorAll('.lunara-ballot-tile.is-won').length === 7);
        await page.waitForTimeout(60);
        same([await text(page, 'score'), await text(page, 'verdict'), await text(page, 'wins'), ...await shown(page, 'copy')], ['6 of 7', 'You beat Lunara Film by 2.', 'You: 6. Your friend: 3. Lunara Film: 4.', false], 'At the end somebody won');
        same((await tiles(page))[0], 'Sound / Amber Harbor / You [news] [won]', 'And no winner is the latest');
        await part(page, 'share').click();
        same(await page.evaluate(() => window.sent.split('\n')[0]), 'My 2027 Oscar ballot: 6 of 7 right.', 'And the reader can tell a friend');

        // Nobody asks from a page that nobody sees.
        await page.waitForTimeout(60);
        const seen = night.asked;
        await page.evaluate(() => { window.away = true; document.dispatchEvent(new Event('visibilitychange')); });
        await page.clock.runFor(60000);
        same(night.asked, seen, 'A hidden page does not ask');
        await page.evaluate(() => { window.away = false; document.dispatchEvent(new Event('visibilitychange')); });
        await page.waitForTimeout(60);
        same(night.asked, seen + 1, 'It asks when it comes back');
        await page.evaluate(() => scrollTo({ top: document.body.scrollHeight, behavior: 'instant' }));
        await page.waitForSelector('.lunara-ballot:not(.is-seen)');
        const far = night.asked;
        await page.clock.runFor(60000);
        same(night.asked, far, 'Nor a ballot far from the screen');
        await page.evaluate(() => window.LunaraApp.destroy());
        await page.evaluate(() => scrollTo({ top: 300, behavior: 'instant' }));
        await page.clock.runFor(60000);
        same(night.asked, far, 'Nor a page that a reader left');
        await done();

        // A reader without a ballot, and a page from a cache on the next day.
        const guest = await open('/oscars/', { now: SHOW + 20 * 36e5, night: { winners: { 'best-picture': ['tt1000002'], 'best-director': ['tt1000001:ada-coal'] }, asked: 0 } });
        await awake(guest.page);
        await guest.page.waitForSelector('.lunara-ballot-tile.is-won');
        await settle(guest.page);
        same([await text(guest.page, 'score'), await text(guest.page, 'verdict'), await text(guest.page, 'wins'), ...await shown(guest.page, 'share')], ['1 of 2', 'Right calls by Lunara Film.', '5 races to go.', false], 'A guest sees how Lunara Film does');
        same((await tiles(guest.page)).slice(0, 3), ['Latest winner: Director / Ada Coal / Amber Harbor / No one called it [lost] [news] [won]', 'Picture / Glass Orchard / Lunara Film [news] [same] [won]', 'Original Song / “The Tide” / Amber Harbor / Lunara Film [waiting]'], 'With the calls on the sheet');
        const once = guest.night.asked;
        await guest.page.clock.runFor(60000);
        same([once >= 1, guest.night.asked], [true, once], 'A page from a cache asks on the day after too, but only once');
        await guest.done();

        // On Home the night is one line, and the sheet comes with a tap.
        const home = await open('/', { width: 390, height: 844, phone: true, now: NIGHT, kept: ballot(MINE), night: { winners: { 'best-picture': ['tt1000001'] }, asked: 0 } });
        await awake(home.page);
        await home.page.waitForFunction(() => /1 of 1/.test(document.querySelector('.lunara-ballot-score').textContent));
        same([await text(home.page, 'open'), ...await shown(home.page, 'sheet', 'stage', 'result')], ['See all races', false, false, true], 'Home shows the score');
        same(await text(home.page, 'wins'), 'You: 1. Lunara Film: 0. 6 races to go. Latest winner: Amber Harbor, Best Picture.', 'And the newest winner in words');
        yes((await part(home.page, 'inner').boundingBox()).height < 330, 'It is short');
        await on(home.page, part(home.page, 'open'));
        same(await shown(home.page, 'sheet', 'open'), [true, false], 'A tap brings the sheet');
        await home.done();
    },

    async nominees() {
        // The nominations change the names. A mark stays when its name is still there.
        const now = '2027-01-22T18:00:00Z';
        const { page, done } = await open('/nominees/', { now, kept: ballot({ ...MINE, 'best-sound': 'low-candle:nora-bell' }) });
        await awake(page);
        same([await text(page, 'copy'), await race(page), await text(page, 'next')], ['The nominations are out. 1 of your marks is not nominated. Choose again.', 'Best Sound', 'Skip'], 'A lost mark opens its race');
        await mark(page, 'Birch Station');
        same(await kept(page), { year: 2027, letter: 'b', marks: { ...Object.fromEntries(Object.entries(MINE).filter(([slug]) => slug !== 'best-editing')), 'best-sound': 'tt1000004' }, friend: '' }, 'All other marks are still there');
        await on(page);
        same([await text(page, 'score'), (await tiles(page)).length], ['3 of 6', 6], 'A race without a call of the desk is not on the ballot');
        await page.reload();
        await awake(page);
        same(await shown(page, 'sheet', 'copy'), [true, false], 'It says it once');
        await done();

        for (const [what, marks, words, more] of [
            ['Two lost marks', { 'best-sound': 'low-candle:nora-bell', 'best-picture': 'gone' }, 'The nominations are out. 2 of your marks are not nominated. Choose again.'],
            ['A film that got its number after the mark', { 'best-picture': 'amber-harbor' }, 'Mark 6 winners. Compare with Lunara Film.'],
            ['A race that left the ballot', { 'best-editing': 'tt1000001:mia-snow' }, 'Mark 6 winners. Compare with Lunara Film.'],
            ['A ballot of another year', { 'best-picture': 'gone' }, 'Mark 6 winners. Compare with Lunara Film.', { year: 2026 }]
        ]) {
            const one = await open('/nominees/', { now, kept: { ...ballot(marks), ...more } });
            await awake(one.page);
            same(await text(one.page, 'copy'), words, what);
            await one.done();
        }
    },

    async calm() {
        const { page, done } = await open('/oscars/', { width: 390, height: 844, phone: true, calm: true });
        await awake(page);
        await name(page, 'Amber Harbor').tap();
        await page.clock.runFor(20);
        same([await told(page), await page.evaluate(() => document.getAnimations().length)], [[['You', 'Amber Harbor', ''], ['Lunara Film', 'Glass Orchard', '']], 0], 'With less movement the call is there at once');
        await page.clock.runFor(60000);
        same([await race(page), await page.locator('.is-running').count()], ['Best Picture', 0], 'And no race comes by itself');
        for (let n = 0; n < 7; n++) {
            await part(page, 'next').tap();
            await page.clock.runFor(40);
        }
        same([await text(page, 'score'), await text(page, 'verdict'), await page.evaluate(() => document.getAnimations().length)], ['0 of 7', 'You and Lunara Film never agree.', 0], 'The sheet too');
        await done();
        const night = await open('/oscars/', { calm: true, now: NIGHT, kept: ballot(MINE), night: { winners: { 'best-actor': ['tt1000001:paul-north'] }, asked: 0 } });
        await awake(night.page);
        await night.page.waitForSelector('.lunara-ballot-tile.is-won');
        same([await text(night.page, 'verdict'), (await order(night.page))[0], await night.page.evaluate(() => document.getAnimations().length)], ['You lead Lunara Film by 1.', 'best-actor', 0], 'A winner does not turn, and no tile slides');
        await night.done();
    },

    async bare() {
        const { page, done } = await open('/oscars/', { width: 390, height: 844, phone: true, javaScriptEnabled: false });
        same([...await shown(page, 'stage', 'sheet', 'days'), await page.locator('.lunara-ballot-tile').count()], [false, true, false, 7], 'Without JavaScript all calls are on the sheet');
        same((await page.locator('.lunara-ballot-tile').nth(1).innerText()).split('\n').filter(Boolean), ['Director', 'Omar Reed', 'Lantern Story'], 'With name and film');
        await done();

        // A private window that keeps nothing, and a connection that brings no pictures.
        const secret = await open('/oscars/', { width: 390, height: 844, phone: true, kept: false, without: /\.jpg$/ });
        await awake(secret.page);
        await mark(secret.page, 'Glass Orchard');
        same(await told(secret.page), [['You and Lunara Film', 'Glass Orchard', '']], 'A mark works in a window that keeps nothing');
        await on(secret.page);
        same(await race(secret.page), 'Best Director', 'And the next race comes');
        for (let n = 0; n < 6; n++) await on(secret.page);
        same([await text(secret.page, 'score'), (await tiles(secret.page))[0]], ['1 of 7', 'Picture / Glass Orchard [same]'], 'The sheet too');
        await secret.done();

        // The site does not answer on the night.
        const early = { 'best-casting': ['tt1000004:sam-birch'] };
        const quiet = await open('/oscars/', { now: NIGHT, kept: ballot(MINE), facts: { winners: early }, night: { winners: {}, asked: 0, down: true } });
        await awake(quiet.page);
        await quiet.page.clock.runFor(60000);
        same([await text(quiet.page, 'verdict'), (await order(quiet.page)).slice(0, 2), quiet.night.asked >= 3], ['You and Lunara Film are even.', ['best-casting', 'best-picture'], true], 'The page shows the winners that it brought, and asks again until the site answers');
        quiet.night.down = false;
        quiet.night.winners = { ...early, 'best-actor': ['tt1000001:paul-north'] };
        await quiet.page.clock.runFor(21000);
        await quiet.page.waitForSelector('.lunara-ballot-tile.is-won[data-race="best-actor"]');
        same([await text(quiet.page, 'verdict'), (await order(quiet.page)).slice(0, 3)], ['You lead Lunara Film by 1.', ['best-actor', 'best-casting', 'best-picture']], 'And then it scores');
        await quiet.done();
    },

    async sizes() {
        // All races of this year, with the longest name as the mark: a race, the call beside it, and the sheet.
        const real = [...made.real.matchAll(/data-race="([^"]+)" data-place="\d+" data-call="(\d+)">([\s\S]*?)(?=<div class="lunara-ballot-race|<ol)/g)].map(([, slug, call, names]) => {
            const all = [...names.matchAll(/data-key="([^"]+)"[^>]*><b>([^<]*)/g)].map(([, key, words], n) => ({ key, words, n }));
            const [own, mate] = all.filter(({ n }) => n !== Number(call)).sort((a, b) => b.words.length - a.words.length);
            return [slug, own.key, all[Number(call)].key, LETTERS[mate.n]];
        });
        same(real.length, 20, 'All races of this year are there');
        const long = ballot(Object.fromEntries(real)), mates = 'a' + real.map(one => one[3]).join(''), still = '*,*::before,*::after{animation:none!important;transition:none!important}';
        const phones = [[320, 568], [360, 740], [390, 844], [430, 932], [640, 360], [667, 375], [844, 390]], screens = [[768, 1024], [1024, 768], [1280, 720], [1366, 641], [1440, 900], [1920, 940], [2560, 1270], [3840, 1990]];
        /** Everything that is wrong with what the section shows now. */
        const look = () => {
            const section = document.querySelector('.lunara-ballot'), wide = document.documentElement.clientWidth, found = [], range = document.createRange();
            const box = node => node.getBoundingClientRect(), get = name => section.querySelector('.lunara-ballot-' + name);
            const there = node => node.getClientRects().length > 0 && getComputedStyle(node).visibility === 'visible' && !node.closest('.lunara-screen-reader-text');
            const say = node => `${node.className || node.tagName} "${node.textContent.trim().slice(0, 34)}"`;
            const lines = node => { // The lines of a text; one that is too long for its place ends in three dots.
                const own = box(node), cut = getComputedStyle(node).overflowX === 'hidden';
                range.selectNodeContents(node);
                return [...range.getClientRects()].filter(at => at.width > 1 && !(cut && at.top > own.bottom - at.height / 2)).map(at => ({ left: at.left, right: cut ? Math.min(at.right, own.right) : at.right, top: at.top, bottom: at.bottom }));
            };
            const over = (a, b, by = 1) => a.left < b.right - by && b.left < a.right - by && a.top < b.bottom - by && b.top < a.bottom - by;
            if (document.documentElement.scrollWidth > wide) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
            section.querySelectorAll('button').forEach(node => {
                const at = box(node);
                if (there(node) && (at.height < 43.5 || at.width < 43.5)) found.push(`${say(node)} is ${Math.round(at.width)}x${Math.round(at.height)}px`);
            });
            const texts = [...section.querySelectorAll('*')].filter(node => there(node) && [...node.childNodes].some(one => one.nodeType === 3 && one.data.trim()));
            texts.forEach(node => {
                const own = node.closest('.lunara-ballot-tile, .lunara-ballot-film, .lunara-ballot-told, .lunara-ballot-ways button'), holder = own ? box(own) : { left: 0, right: wide, top: box(section).top, bottom: box(section).bottom };
                const card = Boolean(own) && own.matches('.lunara-ballot-film'); // It can be next to the screen, where a swipe brings it. In 2 rows its words can be wider.
                const left = card ? holder.left : Math.max(holder.left, 0), right = !card ? Math.min(holder.right, wide) : own.closest('.is-many') && get('inner').clientWidth >= 860 ? wide : holder.right;
                if (parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`${say(node)} is set in ${getComputedStyle(node).fontSize}`);
                if (lines(node).some(at => at.left < left - 1 || at.right > right + 1 || at.top < holder.top - 1 || at.bottom > holder.bottom + 3)) found.push(`${say(node)} leaves its place`);
            });
            // Each poster is complete and legible, and nothing lies on it.
            const posters = [...section.querySelectorAll('.lunara-ballot-film img, .lunara-ballot-told img')].filter(there);
            posters.forEach((image, n) => {
                const at = box(image), name = () => say(image.closest('.lunara-ballot-film, .lunara-ballot-told > *'));
                if (Math.abs(at.height / at.width - 1.5) > 0.02) found.push(`the poster of ${name()} is ${Math.round(at.width)}x${Math.round(at.height)}px`);
                if (at.width < 88) found.push(`the poster of ${name()} is only ${Math.round(at.width)}px wide`);
                posters.slice(n + 1).forEach(other => { if (over(at, box(other), 2)) found.push(`the poster of ${name()} lies on ${say(other.closest('.lunara-ballot-film, .lunara-ballot-told > *'))}`); });
                texts.forEach(node => { if (lines(node).some(one => over(at, one, 2))) found.push(`${say(node)} lies on the poster of ${name()}`); });
            });
            // No words lie on other words, on the foot or on the sign of a call.
            const parts = texts.filter(node => !node.contains(texts.find(other => other !== node && node.contains(other))));
            parts.forEach((node, n) => parts.slice(n + 1).forEach(other => { if (lines(node).some(at => lines(other).some(one => over(at, one, 3)))) found.push(`${say(node)} lies on ${say(other)}`); }));
            return found;
        };
        /** The same for each race, with the call and with the names. */
        const each = look => {
            const faults = [], high = {}, box = name => document.querySelector(name).getBoundingClientRect();
            document.querySelectorAll('.lunara-ballot-door').forEach(door => ['told', 'ask'].forEach(state => {
                (state === 'told' ? door : document.querySelector('.lunara-ballot-back')).click();
                const race = document.querySelector('.lunara-ballot-race.is-open'), say = words => faults.push(`${race.dataset.race}, ${state}: ${words}`);
                race.classList.add('is-in');
                look().forEach(say);
                const stage = box('.lunara-ballot-stage'), foot = box('.lunara-ballot-foot'), ground = box('.lunara-ballot-ground'), words = box(state === 'told' ? '.lunara-ballot-told' : '.lunara-ballot-race.is-open');
                if (words.bottom > foot.top + 1) say(`it lies ${Math.round(words.bottom - foot.top)}px on the buttons`);
                const line = box('.lunara-ballot-inner').width, poster = document.querySelector('.lunara-ballot-told img'); // Beside the picture, the posters after a mark take the room that the words leave.
                if (state === 'told' && line >= 860 && innerHeight > 480 && foot.top - words.bottom > 24 && poster.offsetWidth < line * (poster.closest('.is-one') ? .24 : .21) - 2) say(`its posters are ${poster.offsetWidth}px wide, and ${Math.round(foot.top - words.bottom)}px under the words are free`);
                if (ground.left > .5 || ground.right < document.documentElement.clientWidth - .5) say('the light ends before the screen does');
                if (state === 'ask') {
                    const wide = document.documentElement.clientWidth, names = race.querySelector('.lunara-ballot-names'), cards = [...race.querySelectorAll('.lunara-ballot-film')].map(one => one.getBoundingClientRect());
                    const swipe = names.scrollWidth > names.clientWidth + 1 && getComputedStyle(names).overflowX === 'auto', last = Math.max(...cards.map(one => one.right));
                    if (innerHeight > 480 && swipe !== (wide < 550 && cards.length > 6)) say(swipe ? 'it needs a swipe' : 'it needs no swipe');
                    if (swipe && !cards.some(one => one.left < wide - 12 && one.right > wide)) say('no poster at the edge of the screen says that there are more');
                    if (!swipe && last > wide - 15) say(`the last poster ends ${Math.round(wide - last)}px before the edge of the screen`);
                    names.scrollLeft = 1e5;
                    if (swipe && Math.max(...[...race.querySelectorAll('.lunara-ballot-film')].map(one => one.getBoundingClientRect().right)) > wide - 15) say('a swipe does not bring the last poster');
                    names.scrollLeft = 0;
                }
                high[`${race.dataset.race}, ${state}`] = Math.round(stage.height * 10) / 10;
            }));
            return { faults, high, whole: Math.round(box('.lunara-ballot').height) };
        };
        /** The races that need more height than another one, so the page would move. */
        const higher = high => Object.keys(high).filter(one => high[one] >= Math.min(...Object.values(high)) + 1).map(one => `${one}: ${high[one]}px`);
        for (const [width, height] of [...phones, ...screens]) {
            const { page, done } = await open('/all/', { width, height, phone: width < 900 && height < 1000, kept: { ...long, friend: height < 500 ? '' : mates }, fonts: still });
            await awake(page);
            const size = `at ${width}x${height}`;
            same(await page.evaluate(look), [], `The sheet ${size}`);
            same(await page.evaluate(() => {
                const sheet = document.querySelector('.lunara-ballot-sheet'), style = getComputedStyle(sheet), gap = parseFloat(style.columnGap), found = [];
                const columns = style.gridTemplateColumns.split(' ').map(parseFloat), rows = style.gridTemplateRows.split(' ').map(parseFloat);
                const places = [...sheet.children].reduce((all, tile) => all + Math.round((tile.offsetWidth + gap) / (columns[0] + gap)) * Math.round((tile.offsetHeight + gap) / (rows[0] + gap)), 0);
                if (places !== columns.length * rows.length) found.push(`${columns.length * rows.length - places} places are empty`);
                const at = sheet.getBoundingClientRect();
                if (at.left > .5 || at.right < document.documentElement.clientWidth - .5) found.push('it ends before the screen does');
                sheet.querySelectorAll('.is-same').forEach(tile => { // The sign of Lunara Film stands in a corner.
                    const corner = tile.getBoundingClientRect(), sign = getComputedStyle(tile, '::after'), left = corner.right - parseFloat(sign.right) - parseFloat(sign.width), low = corner.top + parseFloat(sign.top) + parseFloat(sign.height);
                    if ([...tile.querySelectorAll('p')].some(line => { const range = document.createRange(); range.selectNodeContents(line); return [...range.getClientRects()].some(one => one.right > left && one.top < low); })) found.push('the sign lies on a name');
                });
                return found;
            }), [], `The places of the sheet ${size}`);
            await page.evaluate(() => document.querySelectorAll('.lunara-ballot-door').forEach(door => { door.click(); document.querySelector('.lunara-ballot-back').click(); })); // The posters of all races.
            await page.waitForFunction(() => document.querySelectorAll('.lunara-ballot-film').length === document.querySelectorAll('.lunara-ballot-film img.is-here').length);
            const { faults, high, whole } = await page.evaluate(`(${each})(${look})`);
            same(faults, [], `All races ${size}`);
            const lowest = Math.min(...Object.values(high));
            same(higher(high), [], `The stage keeps its height of ${lowest}px ${size}`);
            yes(lowest <= (height < 500 ? 460 : Math.max(height, 640)), `A race fits on the screen ${size} (${lowest}px)`);
            if (width >= 1140 && height >= 700) yes(whole <= height - 66, `The whole section fits under the header ${size} (${whole}px)`);
            await done();
        }

        // Another computer has wider letters. The posters give the room for them.
        for (const [width, height] of [phones[6], screens[2], screens[5]]) {
            const { page, done } = await open('/all/', { width, height, phone: height < 500, kept: { ...long, friend: height < 500 ? '' : mates }, fonts: still + '.lunara-ballot-told *{letter-spacing:.08em!important}' });
            await awake(page);
            const { high } = await page.evaluate(`(${each})(${look})`);
            same(higher(high), [], `The stage keeps its height with wider letters at ${width}x${height}`);
            await done();
        }

        // The night: a tie with the longest names, and three ballots.
        const winners = Object.fromEntries(real.map(([slug, own, call], n) => [slug, n % 4 ? [own] : [own, call]]));
        for (const [width, height] of [phones[0], phones[2], phones[4], screens[1], screens[4], screens[6]]) {
            const { page, done } = await open('/all/', { width, height, phone: width < 900 && height < 1000, now: NIGHT, kept: { ...long, friend: 'a' + '0'.repeat(20) }, fonts: still, night: { winners, asked: 0 } });
            await awake(page);
            await page.waitForSelector('.lunara-ballot-tile.is-won');
            same(await page.evaluate(look), [], `The night at ${width}x${height}`);
            await done();
        }

        // Beside other blocks it keeps to its own place, and on Home it is the last section.
        for (const width of [390, 1440]) {
            const { page, done } = await open('/column/', { width, height: 900, kept: ballot(MINE), fonts: still });
            await awake(page);
            const sides = await page.evaluate(() => ['.wp-block-group', '.lunara-ballot-sheet'].map(name => { const box = document.querySelector(name).getBoundingClientRect(); return [Math.round(box.left), Math.round(box.right)]; }));
            same([await page.evaluate(look), sides[1]], [[], sides[0]], `In a column at ${width}px`);
            await done();
            const home = await open('/', { width, height: 900, fonts: still });
            await awake(home.page);
            const places = await home.page.evaluate(() => ['.lunara-home-slot-featured', '.lunara-home-slot-dispatch', '.lunara-home-slot-latest-reviews', '.lunara-ballot'].map(name => { const box = document.querySelector(name).getBoundingClientRect(); return [Math.round(box.top), Math.round(box.bottom)]; }));
            yes(places.slice(0, 3).every(place => place[1] <= places[3][0]), `On Home it is the last section at ${width}px (${JSON.stringify(places)})`);
            same(await home.page.evaluate(look), [], `On Home at ${width}px`);
            await home.done();
        }
    },

    async screen() {
        /** The screen of the editor, with a stand-in for the site. */
        const desk = async ({ width = 390, height = 844, now = NIGHT, winners = {} } = {}) => {
            const context = await browser.newContext({ viewport: { width, height }, hasTouch: width < 800, isMobile: width < 800, timezoneId: 'America/Chicago' });
            const page = await context.newPage(), errors = [];
            page.setDefaultTimeout(8000);
            page.on('pageerror', error => errors.push(error.message));
            await page.clock.install({ time: new Date(now) });
            await page.clock.pauseAt(new Date(Date.parse(new Date(now).toISOString()) + 1000));
            await page.addInitScript(start => {
                Object.defineProperty(document, 'hidden', { get: () => Boolean(window.away) });
                window.site = { winners: start, sent: [], wait: 100 };
                window.wp = {
                    apiFetch: async ({ path, method = 'GET', data }) => {
                        window.site.sent.push([method, path, ...(data ? [data.race, data.keys] : [])]);
                        await new Promise(done => { setTimeout(done, window.site.wait); });
                        if (window.site.down) throw new Error('You are offline');
                        if (data) window.site.winners = { ...window.site.winners, [data.race]: data.keys };
                        return { winners: window.site.winners };
                    }
                };
            }, winners);
            await page.route('**/*', route => route.request().url() === site ? route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Oscar night</title>${admin}</head><body><div id="wpcontent"><div id="wpbody-content">${made.screen.replace(/data-opens="\d+"/, `data-opens="${SHOW / 1000}"`)}</div></div><script>${read('assets/js/lunara-oscar-night.js')}</script></body></html>` }) : route.abort());
            await page.goto(site);
            const row = title => page.locator('details').filter({ has: page.locator('summary span', { hasText: title }) });
            return {
                page, row,
                tap: async (title, words) => {
                    if (!await row(title).evaluate(one => one.open)) await row(title).locator('summary').click();
                    if (words) await row(title).getByRole('button', { name: words }).first().click();
                },
                says: async () => plain(await page.locator('.lunara-oscar-night-word').textContent()),
                line: async title => row(title).evaluate(one => [one.querySelector('summary b').textContent, one.className, one.open]),
                sent: () => page.evaluate(() => window.site.sent.splice(0)),
                wait: async time => { await page.clock.runFor(time); await page.waitForTimeout(20); await page.clock.runFor(1); await page.waitForTimeout(20); },
                done: async () => { same(errors, [], 'The screen has no script errors'); await context.close(); }
            };
        };

        // Weeks before the show: practice.
        const early = await desk({ now: '2027-03-01T18:00:00Z' });
        same(plain(await early.page.locator('.lunara-oscar-night-state').textContent()), 'The show begins on March 14 at 6:00 PM CDT. Until then, tap for practice: nothing is saved.', 'It says when the show begins, in the time of the editor');
        await early.tap('Best Picture', 'Glass Orchard');
        same([await early.line('Best Picture'), await early.says(), await early.sent()], [['Glass Orchard', 'is-won is-right', false], 'Practice: nothing is saved.', []], 'A tap sets a winner and closes the race, and nothing goes to the site');
        same(plain(await early.page.locator('.lunara-oscar-night-score').textContent()), '1 of 1 calls right, 6 to go', 'It counts');
        await early.page.clock.fastForward(SHOW + 5000 - Date.parse('2027-03-01T18:00:01Z'));
        await early.wait(2500);
        same([await early.line('Best Picture'), await early.sent(), plain(await early.page.locator('.lunara-oscar-night-state').textContent())], [['', '', false], [['GET', '/lunara/v1/ballot']], 'The show is on. Tap a race, and then its winner.'], 'When the show begins, the practice goes');
        await early.done();

        // The night.
        const { page, row, tap, says, line, sent, wait, done } = await desk({ winners: { 'best-sound': ['tt1000001'] } });
        await wait(200);
        same([await sent(), await line('Best Sound'), plain(await page.locator('.lunara-oscar-night-score').textContent())], [[['GET', '/lunara/v1/ballot']], ['Amber Harbor', 'is-won', false], '0 of 1 calls right, 6 to go'], 'It shows what the site has');
        await tap('Best Picture');
        await tap('Best Director');
        same([(await line('Best Picture'))[2], (await line('Best Director'))[2]], [false, true], 'One race is open at a time');
        await tap('Best Director', 'Ada Coal');
        same([await line('Best Director'), await says()], [['Ada Coal', 'is-won is-saving', false], 'Saving…'], 'One tap sets the winner');
        await wait(150);
        same([await line('Best Director'), await says(), await sent()], [['Ada Coal', 'is-won', false], 'Saved. All ballots show it in about 20 seconds.', [['POST', '/lunara/v1/ballot', 'best-director', ['tt1000001:ada-coal']]]], 'And the site has it');
        await wait(6100);
        same(await says(), '', 'The message goes');
        await tap('Best Director', 'Ada Coal');
        same([(await line('Best Director'))[2], await sent()], [false, []], 'The same name again changes nothing');
        await tap('Best Director', 'Iris Vale');
        await wait(150);
        same([await line('Best Director'), await sent()], [['Iris Vale and Omar Reed', 'is-won is-right', false], [['POST', '/lunara/v1/ballot', 'best-director', ['tt1000003:iris-vale-and-omar-reed']]]], 'Another name takes its place');

        // A tie, and a winner that was wrong.
        await tap('Best Director', 'It is a tie');
        same([await says(), (await line('Best Director'))[2], await sent()], ['Tap the second winner.', true, []], 'A tie asks for the second name');
        await tap('Best Director', 'Lena Holm');
        await wait(150);
        same([(await line('Best Director')).slice(0, 2), await sent()], [['Lena Holm and Iris Vale and Omar Reed', 'is-won is-right'], [['POST', '/lunara/v1/ballot', 'best-director', ['tt1000003:iris-vale-and-omar-reed', 'tt1000002:lena-holm']]]], 'Both are winners');
        await tap('Best Director', 'Take it back');
        await wait(150);
        same([(await line('Best Director')).slice(0, 2), await sent()], [['', ''], [['POST', '/lunara/v1/ballot', 'best-director', []]]], 'A winner can go again');
        await tap('Best Director');
        same(await row('Best Director').getByRole('button', { name: /tie|back/ }).count(), 0, 'Without a winner there is no tie and nothing to take back');

        // A fault: the race opens again, and the site and the screen say the same.
        await page.evaluate(() => { window.site.down = true; });
        await tap('Best Picture', 'Lantern Story');
        await wait(150);
        same([await line('Best Picture'), await says()], [['', '', true], 'Best Picture is not saved. Tap the winner again. (You are offline)'], 'A winner that is not saved opens its race again');
        await wait(10000);
        yes((await says()).startsWith('Best Picture is not saved'), 'And the message stays');
        await page.evaluate(() => { window.site.down = false; window.site.sent = []; });

        // Two quick taps: the second waits for the first.
        await page.evaluate(() => { window.site.wait = 3000; });
        await tap('Best Picture', 'Lantern Story');
        await tap('Best Picture', 'Glass Orchard');
        await wait(100);
        same((await sent()).length, 1, 'The second tap waits');
        await page.evaluate(() => { window.site.wait = 100; });
        await wait(3000);
        await wait(200);
        same([await sent(), await line('Best Picture'), await page.evaluate(() => window.site.winners['best-picture'])], [[['POST', '/lunara/v1/ballot', 'best-picture', ['tt1000002']]], ['Glass Orchard', 'is-won is-right', false], ['tt1000002']], 'And the last tap is the winner');

        // Another device set a winner while this one slept.
        await page.evaluate(() => { window.site.winners = { ...window.site.winners, 'best-casting': ['low-candle:rosa-pike'] }; window.away = true; document.dispatchEvent(new Event('visibilitychange')); });
        await wait(150);
        same(await sent(), [], 'A hidden screen does not ask');
        await page.evaluate(() => { window.away = false; document.dispatchEvent(new Event('visibilitychange')); });
        await wait(150);
        same([await sent(), (await line('Best Casting')).slice(0, 2)], [[['GET', '/lunara/v1/ballot']], ['Rosa Pike', 'is-won']], 'It reads again when it comes back');
        await done();

        // One thumb: all rows and names are large, and nothing leaves the screen.
        for (const [width, height] of [[320, 568], [390, 844], [844, 390], [1440, 900]]) {
            const one = await desk({ width, height, winners: Object.fromEntries(Object.entries(MINE)) });
            await one.wait(200);
            for (const title of ['Best Picture', 'Best Director', 'Best Sound']) {
                await one.tap(title);
                same(await one.page.evaluate(() => {
                    const found = [], wide = document.documentElement.clientWidth;
                    if (document.documentElement.scrollWidth > wide) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                    document.querySelectorAll('.lunara-oscar-night :is(summary, button)').forEach(node => {
                        const at = node.getBoundingClientRect();
                        if (node.checkVisibility() && at.width && (at.height < 43.5 || at.width < 43.5 || at.left < 0 || at.right > wide)) found.push(`"${node.textContent.trim().slice(0, 20)}" is ${Math.round(at.width)}x${Math.round(at.height)} at ${Math.round(at.left)}`);
                    });
                    document.querySelectorAll('.lunara-oscar-night *').forEach(node => { if (node.textContent.trim() && parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`"${node.textContent.trim().slice(0, 20)}" is small`); });
                    return found;
                }), [], `${title} at ${width}x${height}`);
                await one.row(title).locator('summary').click(); // On a computer its names lie on the rows below.
            }
            await one.done();
        }
    }
};

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        for (const name of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts)) await parts[name]();
        console.log(`The ballot in ${engine.name()}: ${checks} checks passed.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
