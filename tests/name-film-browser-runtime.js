'use strict';
/* Name the film in a real browser: when the words come, what a tap on a poster
 * does, what the next day brings, and what a friend gets. The markup and the list
 * come from the real code (tests/name-film-runtime.php --fixture); the styles and
 * the scripts are the shipped files. The clock of the page stands still, and each
 * check moves it as far as it needs, so the number of words is always the same. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const site = 'https://example.test/';
const folder = fs.mkdtempSync(path.join(os.tmpdir(), 'lunara-film-'));
const made = JSON.parse(execFileSync('php', ['tests/name-film-runtime.php', '--fixture', folder], { cwd: root, encoding: 'utf8' }));
const list = fs.readFileSync(path.join(folder, 'lunara-film', made.list), 'utf8');
fs.rmSync(folder, { recursive: true, force: true });
const { films, days } = JSON.parse(list);
const [NAME, , , , URL_, KEY, , TAKE, LINE, FOUR] = films[0].map((_, i) => i);
const film = key => films.find(one => one[KEY] === key);
const today = films[days[0]], tomorrow = films[days[1]];
const harbor = film('tt1000104'), keeper = film('tt1000123'), mill = film('tt1000124'), water = film('tt1000125');
const left = films.find(one => [0, 1].includes(one[FOUR].indexOf(films.indexOf(keeper)))); // The long name stands above "Show all words".
const words = one => one[LINE].match(/(?:\|[^|]*\||[^\s|])+/g).length; // The name of the film is one word.

const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css', 'assets/css/lunara-name-film.css'].map(read).join('\n');
const scripts = ['lunara-page-lifecycle', 'lunara-name-film', 'lunara-editorial-dynamics'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');
// Home orders its sections by number, and on a phone in another way.
const orders = '.lunara-home-slot-dispatch{order:1 !important}.lunara-home-slot-featured{order:2 !important}.lunara-home-slot-latest-reviews{order:10 !important}@media(max-width:820px){.lunara-home-slot-featured{order:4 !important}.lunara-home-slot-latest-reviews{order:2 !important}}';
const slot = (name, height) => `<section class="lunara-home-section lunara-home-slot-${name}"><p style="height:${height}px">Words</p></section>`;
const home = html => `<div id="primary" class="site-main lunara-front-page"><style>${orders}</style>${slot('featured', 400)}${html}${slot('latest-reviews', 1200)}${slot('dispatch', 1200)}</div>`;
const plain = html => html.replace(/ style="--film-order[^"]*"/, '');
const pages = {
    '/': url => home(made.sent[url.searchParams.get('name-the-film')] || made.today),
    '/cached/': () => home(made.old), // A page that was printed yesterday, whatever the address says.
    '/games/': () => `<div id="primary" class="site-main"><div style="height:900px"></div>${plain(made.today)}<div style="height:900px"></div></div>`,
    '/column/': () => `<div id="primary" class="site-main"><div class="wp-block-group" style="max-width:700px;margin:0 auto">${plain(made.sent[keeper[KEY]])}</div></div>`
};

let browser;
let checks = 0;
const same = (actual, expected, message) => { assert.deepEqual(actual, expected, message); checks++; };
const yes = (value, message) => { assert.ok(value, message); checks++; };

/**
 * now      The time for the reader, in the time zone of the reader.
 * running  Whether the clock of the page goes by itself.
 * kept     What this browser holds from an earlier visit; false for a window that keeps nothing.
 * without  Which files do not come.
 */
async function open(address, { width = 1440, height = 900, dense = 1, phone = false, calm = false, javaScriptEnabled = true, now = '2027-03-10T18:00:00Z', zone = 'America/Chicago', running = false, kept, without = /^$/, late = false } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dense, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled, timezoneId: zone });
    const page = await context.newPage();
    page.setDefaultTimeout(8000);
    const errors = [], asked = [];
    page.on('pageerror', error => errors.push(error.message));
    if (javaScriptEnabled) {
        await page.clock.install({ time: new Date(now) });
        if (!running) await page.clock.pauseAt(new Date(Date.parse(now) + 1000));
    }
    await page.addInitScript(value => {
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        Object.defineProperty(navigator, 'clipboard', { value: { writeText: async text => { if (window.refuses) throw new Error('No'); window.sent = text; } } });
        Object.defineProperty(navigator, 'share', { value: async data => { window.sent = data.text + '\n' + data.url; }, configurable: true });
        if (value === false) Object.defineProperty(window, 'localStorage', { get() { throw new Error('This window keeps nothing'); } });
        else if (value && !localStorage.getItem('lunara-name-film')) localStorage.setItem('lunara-name-film', JSON.stringify(value));
        // A link that would open says so, and the page stays.
        document.addEventListener('click', event => { const link = event.target.closest('a'); if (link) { event.preventDefault(); window.opened = link.getAttribute('href'); } });
    }, kept);
    await page.route('**/*', route => {
        const url = new URL(route.request().url()), poster = /^\/t\/p\/w(\d+)\/poster-(\d+)\.jpg$/.exec(url.pathname);
        if (without.test(url.pathname)) return route.abort();
        if (poster) {
            asked.push(Number(poster[1]));
            return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="342" height="513"><rect width="342" height="513" fill="hsl(${poster[2] * 47}, 45%, 45%)"/></svg>` });
        }
        if (url.pathname.endsWith(made.list)) return route.fulfill({ contentType: 'application/json', body: list });
        if (!pages[url.pathname]) return route.abort();
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Film</title><style>${styles}</style></head><body class="home"><header class="lunara-header" style="height:66px"></header><div id="main-container"><main id="main" class="site-main">${pages[url.pathname](url)}</main></div>${late ? '' : scripts}</body></html>` });
    });
    await page.goto(site + address.replace(/^\//, ''));
    return { page, asked, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

const part = (page, name) => page.locator('.lunara-name-film-' + name);
const text = async (page, name) => (await part(page, name).innerText()).replace(/\s+/g, ' ').trim();
const shown = async (page, ...names) => Promise.all(names.map(name => part(page, name).isVisible()));
const kept = page => page.evaluate(() => JSON.parse(localStorage.getItem('lunara-name-film')));
/** How many words a reader can see. */
const said = page => page.locator('.lunara-name-film-word.is-in').count();
/** The film that the words are about. */
const asks = page => page.evaluate(() => document.querySelector('.lunara-name-film-words').textContent.replace(/\s+/g, ' ').trim()).then(line => films.find(one => one[LINE].replaceAll('|', '') === line));
/** Every movement is at its end, and the posters do not float. */
const settle = page => page.evaluate(() => document.getAnimations().forEach(one => one.effect.getComputedTiming().iterations === Infinity ? one.cancel() : one.finish()));
/** The section comes to the middle of the screen, and its script knows it. */
async function awake(page) {
    await page.locator('.lunara-name-film').evaluate(section => section.scrollIntoView({ block: 'center', behavior: 'instant' }));
    await page.waitForSelector('.lunara-name-film.is-seen .lunara-name-film-four button, .lunara-name-film.is-seen.is-told');
    await page.waitForTimeout(60);
}
/** A finger or a mouse on the middle of this. The posters float, so it does not wait for them to stand still. */
async function press(page, locator) {
    const { x, y, width, height } = await locator.boundingBox(), phone = await page.evaluate(() => navigator.maxTouchPoints > 0 || 'ontouchstart' in window);
    await (phone ? page.touchscreen.tap(x + width / 2, y + height / 2) : page.mouse.click(x + width / 2, y + height / 2));
}
/** Choose the poster of a film; without a film, a wrong one. */
async function choose(page, one) {
    const now = await asks(page), wrong = films[now[FOUR].find(at => films[at] !== now)];
    await press(page, page.getByRole('button', { name: (one || wrong)[NAME], exact: true }).locator('img'));
    await page.waitForSelector('.lunara-name-film.is-told');
    await settle(page); // The poster of the film takes its place in the time of the browser, not in the one of the page.
    return one || wrong;
}
const height = page => page.locator('.lunara-name-film').evaluate(section => Math.round(section.getBoundingClientRect().height * 10) / 10);
const inWords = count => count + (count === 1 ? ' word' : ' words');

/* The parts of the test. `node tests/name-film-browser-runtime.js days sizes` runs only those. */
const parts = {
    async words() {
        const { page, asked, done } = await open('/', { width: 390, height: 844, phone: true, dense: 3 });
        await page.waitForSelector('.lunara-name-film.is-on');
        await page.clock.runFor(8000);
        same([await said(page), asked.length], [0, 0], 'Far below the screen, no word comes, and no poster is on its way');
        await awake(page);
        same([await asks(page), await text(page, 'count')], [today, `0 of ${inWords(words(today))}`], 'It asks for the film of the day');
        const line = await part(page, 'line').evaluate(node => [node.children[0].textContent, node.children[1].getAttribute('aria-hidden')]);
        same(line, [today[LINE], 'true'], 'A screen reader gets the whole line at once');
        await page.clock.runFor(990);
        same(await said(page), 0, 'The posters come first');
        await page.clock.runFor(20);
        same([await said(page), await text(page, 'count')], [1, `1 of ${inWords(words(today))}`], 'Then the first word');
        await page.clock.runFor(1500);
        const some = await said(page);
        yes(some > 3 && some < 9, `The words come at the speed of a voice (${some} after 1.5 seconds)`);
        await settle(page);
        const seen = await page.locator('.lunara-name-film-word > span').evaluateAll(all => all.map(one => getComputedStyle(one).opacity).join(''));
        same(seen, '1'.repeat(some) + '0'.repeat(words(today) - some), 'A word that did not come yet can not be read');
        await page.evaluate(() => scrollTo({ top: 0, behavior: 'instant' }));
        await page.waitForSelector('.lunara-name-film:not(.is-seen)');
        await page.clock.runFor(8000);
        same(await said(page), some, 'Off the screen, the words wait');
        await awake(page);
        await page.clock.runFor(1000);
        const more = await said(page);
        yes(more > some && more < words(today), 'Back on the screen, they go on');
        const hide = hidden => page.evaluate(value => { Object.defineProperty(document, 'hidden', { value, configurable: true }); document.dispatchEvent(new Event('visibilitychange')); }, hidden);
        await hide(true);
        await page.clock.runFor(8000);
        same(await said(page), more, 'In a tab that nobody sees, they wait too');
        await hide(false);
        await page.clock.runFor(12000);
        same([await said(page), await text(page, 'count'), ...await shown(page, 'all', 'told', 'ways')], [words(today), `${words(today)} of ${inWords(words(today))}`, false, false, false], 'At the end all words are there, and the answer is not');
        same([Math.min(...asked), Math.max(...asked)], [342, 342], 'A phone asks for posters of the size that it shows');
        await done();

        // The button brings all of them.
        const quick = await open('/', { width: 390, height: 844, phone: true });
        await awake(quick.page);
        await quick.page.clock.runFor(1300);
        yes(await said(quick.page) < 4, 'After a second there are only a few words');
        await press(quick.page, part(quick.page, 'all'));
        same([await said(quick.page), await text(quick.page, 'count'), ...await shown(quick.page, 'all')], [words(today), `${words(today)} of ${inWords(words(today))}`, false], 'Show all words brings the others at once');
        await quick.page.clock.runFor(3000);
        await choose(quick.page, today);
        same(await text(quick.page, 'verdict'), `Right, after ${inWords(words(today))}.`, 'And they count');
        await quick.done();
    },

    async answer() {
        let { page, done } = await open('/');
        await awake(page);
        await page.clock.runFor(2600);
        await settle(page);
        const before = await height(page), needed = await said(page);
        const poster = await page.getByRole('button', { name: today[NAME], exact: true }).boundingBox();
        await page.mouse.click(poster.x + poster.width / 2, poster.y + poster.height / 3);
        same([await text(page, 'verdict'), await text(page, 'name'), await text(page, 'facts'), await text(page, 'take')], [`Right, after ${inWords(needed)}.`, 'The Holdovers', '2023 · Alexander Payne ★★★★', 'A School'], 'The answer says how many words the reader needed, and what the film is');
        same([await part(page, 'facts').getByRole('img').getAttribute('aria-label'), await part(page, 'read').getAttribute('href'), await text(page, 'count')], ['4 out of 5 stars', today[URL_], 'Film of the day'], 'It leads to the review');
        same(await said(page), words(today), 'All other words come too');
        same(await kept(page), { day: Math.round(Date.UTC(2027, 2, 10) / 864e5), film: today[KEY], right: true, words: needed, days: 1, had: [today[KEY]] }, 'This browser keeps the day');
        await settle(page);
        const place = await page.locator('.is-film').boundingBox();
        await page.mouse.click(place.x + place.width / 2, place.y + place.height / 2);
        same(await page.evaluate(() => window.opened), undefined, 'The second click of a quick hand does not open the review');
        await page.clock.runFor(900);
        await page.mouse.click(place.x + place.width / 2, place.y + place.height / 2);
        same(await page.evaluate(() => window.opened), today[URL_], 'Later, the poster is a door to it');
        same([await height(page), await page.locator('.lunara-name-film-four li:visible').count()], [before, 1], 'The other posters are gone, and the page did not move');
        const glow = await part(page, 'flood').evaluate(canvas => [canvas.width, canvas.height, getComputedStyle(canvas).opacity]);
        same(glow, [96, 144, '0.72'], 'The colours of the poster fill the ground');
        await done();

        ({ page, done } = await open('/', { width: 390, height: 844, phone: true }));
        await awake(page);
        await page.clock.runFor(1010);
        const wrong = await choose(page, null);
        await settle(page);
        same([await text(page, 'verdict'), await text(page, 'name')], ['Not this time. The film is:', today[NAME]], 'A wrong poster brings the right film');
        const four = today[FOUR].map(at => films[at]);
        same(await page.locator('.lunara-name-film-four li').evaluateAll(all => all.map(one => ['is-film', 'is-gone', 'is-choice'].filter(name => one.classList.contains(name)).join(' '))), four.map(one => one === today ? 'is-film' : one === wrong ? 'is-gone is-choice' : 'is-gone'), 'The poster of the reader shakes and leaves, like the others');
        same([(await kept(page)).right, (await kept(page)).days], [false, 0], 'And the days in a row begin again');
        await done();

        // The name in the line, and a film without a score or a year.
        ({ page, done } = await open(`/?name-the-film=${harbor[KEY]}`));
        await awake(page);
        await press(page, part(page, 'all'));
        await settle(page);
        const gap = page.locator('.lunara-name-film-word .lunara-name-film-gap > span');
        same([await gap.textContent(), await gap.isVisible(), await part(page, 'line').locator('.lunara-screen-reader-text').textContent()], [harbor[NAME], false, harbor[LINE].replace(/\|[^|]+\|/, 'the film')], 'The line hides the name of its film, also from a screen reader');
        const half = await page.evaluate(name => {
            const gap = document.querySelector('.lunara-name-film-word .lunara-name-film-gap');
            Array.from(document.querySelectorAll('.lunara-name-film-four button')).find(button => button.getAttribute('aria-label') === name).click();
            const moves = document.getAnimations().filter(move => gap.contains(move.effect.target));
            moves.forEach(move => { move.pause(); move.currentTime = move.effect.getComputedTiming().delay + 250; });
            const covered = [new DOMMatrix(getComputedStyle(gap, '::before').transform).a * 100, parseFloat(/([\d.]+)%/.exec(getComputedStyle(gap.firstChild).clipPath)[1])];
            moves.forEach(move => move.play());
            return covered;
        }, harbor[NAME]);
        yes(half[0] > 5 && half[0] < 95 && Math.abs(half[0] - half[1]) < 1, 'The bar uncovers the name from the left, and no letter shows above the bar: ' + half.join(', '));
        await page.waitForSelector('.lunara-name-film.is-told');
        await settle(page);
        yes(await gap.isVisible(), 'The answer shows it');
        same([await text(page, 'count').catch(() => ''), await kept(page)], [`${words(harbor)} of ${inWords(words(harbor))}`, { had: [harbor[KEY]] }], 'A film of another day is no film of the day');
        await done();
        for (const [one, facts] of [[mill, '1938 · Paul North'], [water, 'Paul North ★★★']]) {
            ({ page, done } = await open(`/?name-the-film=${one[KEY]}`));
            await awake(page);
            await choose(page, one);
            same(await text(page, 'facts'), facts, 'The answer says only what the site knows');
            await done();
        }
    },

    async keyboard() {
        const { page, done } = await open('/games/');
        await awake(page);
        await page.clock.runFor(1500);
        const four = today[FOUR].map(at => films[at][NAME]), at = () => page.evaluate(() => document.activeElement.className || document.activeElement.textContent);
        const poster = name => page.getByRole('button', { name, exact: true });
        if (engine.name() === 'chromium') { // Safari goes to buttons with the Tab key only when its reader wants that.
            await poster(four[0]).focus();
            for (const name of four.slice(1)) {
                await page.keyboard.press('Tab');
                same(await at(), name, `The Tab key goes to ${name}`);
            }
        }
        await poster(today[NAME]).focus();
        const needed = await said(page);
        await page.keyboard.press('Enter');
        same([await at(), await page.locator('.lunara-name-film [aria-live]').textContent()], ['lunara-name-film-read', `Right, after ${inWords(needed)}. ${today[NAME]}.`], 'After Enter, the keyboard goes on from the review, and a screen reader hears the answer');
        await part(page, 'next').focus();
        await page.waitForTimeout(100);
        await page.keyboard.press('Space');
        await page.clock.runFor(300);
        const next = await asks(page);
        yes(next !== today, 'Another film comes');
        same(await at(), films[next[FOUR][0]][NAME], 'And the keyboard goes on from its first poster');
        await done();
    },

    async days() {
        const day = Math.round(Date.UTC(2027, 2, 10) / 864e5), before = { day: day - 1, film: 'tt1', right: true, words: 3, days: 4, had: ['tt1'] };
        const visit = async (options, act) => { const { page, done } = await open(options.address || '/', options); await awake(page); const answer = await act(page); await done(); return answer; };
        const right = async page => { const one = await asks(page); await page.clock.runFor(1010); await choose(page, one); return [one, await text(page, 'count'), (await kept(page)).days]; };

        same(await visit({ kept: before }, right), [today, '5 days in a row', 5], 'The next day makes the row longer');
        same(await visit({ kept: { ...before, day: day - 2 } }, right), [today, 'Film of the day', 1], 'A day without a film begins a new row');
        same(await visit({ kept: { ...before, right: false, days: 0 } }, right), [today, 'Film of the day', 1], 'And so does a wrong answer');
        same(await visit({ now: '2027-03-11T18:00:00Z', kept: { ...before, day } }, right), [tomorrow, '5 days in a row', 5], 'A page that a cache printed yesterday brings the film of today');
        same(await visit({ now: '2027-03-11T18:00:00Z', kept: { ...before, day }, without: /\.json$/ }, async page => { const one = await asks(page); await choose(page, one); return [one, (await kept(page)).days, await shown(page, 'next')]; }), [today, 4, [false]], 'Without the list, its film is one of any day, and there is no other film');
        same(await visit({ now: '2027-03-11T05:00:00Z', zone: 'Asia/Tokyo' }, asks), tomorrow, 'In the east it is already tomorrow');
        same(await visit({ now: '2027-03-11T05:00:00Z', zone: 'America/Los_Angeles' }, asks), today, 'In the west it is still today');
        same(await visit({ address: '/cached/' }, asks), today, 'The list knows the film of each day');

        // The same day again.
        const again = { ...before, day, film: today[KEY], days: 5, had: ['tt1', today[KEY]] };
        same(await visit({ kept: again }, async page => [await text(page, 'verdict'), await text(page, 'count'), await said(page), await page.locator('.is-still.is-told').count(), await page.evaluate(() => document.querySelector('.lunara-name-film').getAnimations({ subtree: true }).filter(one => one.playState === 'running' && one.effect.getComputedTiming().iterations !== Infinity).length)]), ['Right, after 3 words.', '5 days in a row', words(today), 1, 0], 'On the second visit of a day the answer is there, and nothing moves');
        same(await visit({ kept: { ...again, right: false, days: 0 } }, page => text(page, 'verdict')), 'Not this time. The film is:', 'Also a wrong one');
        same(await visit({ kept: false }, async page => { await choose(page, today); return text(page, 'verdict'); }), 'Right.', 'A window that keeps nothing works too');
    },

    async more() {
        const { page, asked, done } = await open('/', { width: 390, height: 844, phone: true });
        await awake(page);
        const seen = [];
        for (let i = 0; i <= films.length; i++) {
            const now = await asks(page);
            seen.push(now[KEY]);
            if (i === 1) {
                same([await said(page), ...await shown(page, 'told', 'ways', 'all')], [0, false, false, true], 'The words of another film begin again');
                await page.clock.runFor(1000);
                yes(await said(page) > 0, 'They come after its posters');
            }
            const needed = await said(page);
            await choose(page, now);
            if (i === 0) {
                for (let n = 0; n < 40 && asked.length < 5; n++) await page.waitForTimeout(50);
                yes(asked.length > 4, 'The posters of the next film are on their way before the tap that brings it');
            }
            if (i === 1) same(await text(page, 'count'), `${needed} of ${inWords(words(now))}`, 'One film is no row, so the words stay that the reader needed');
            if (i === 2) same(await text(page, 'count'), '2 in a row', 'Films in a row count on this visit');
            await press(page, part(page, 'next'));
            await page.clock.runFor(260);
        }
        same([new Set(seen.slice(0, films.length)).size, seen[films.length] !== seen[films.length - 1]], [films.length, true], 'No film comes twice before the reader had all of them. Then they begin again');
        await done();
    },

    async friend() {
        let { page, done } = await open(`/?name-the-film=${harbor[KEY]}#after-9`);
        await page.waitForSelector('.lunara-name-film.is-seen');
        await page.waitForTimeout(60);
        const box = await page.locator('.lunara-name-film').boundingBox();
        yes(box.y >= 0 && box.y + box.height <= 900, 'The link of a friend opens the page at the film');
        same([await asks(page), await text(page, 'copy')], [harbor, 'A friend named it after 9 words. Can you?'], 'It is the film of the friend, and the page says how many words they needed');
        await page.clock.runFor(1700);
        const needed = await said(page);
        await choose(page, harbor);
        same(await text(page, 'verdict'), `Right, after ${inWords(needed)}. Your friend: 9.`, 'The answer has both numbers');
        const answered = () => page.waitForSelector('.lunara-name-film-share.is-said');
        await press(page, part(page, 'share'));
        await answered();
        same([await page.evaluate(() => window.sent), await text(page, 'share')], [`“${harbor[LINE].replace(/\|[^|]+\|/, '▇▇▇▇')}”\nI named this film after ${inWords(needed)}. Can you?\n${site}?name-the-film=${harbor[KEY]}#after-${needed}`, 'Copied'], 'The reader sends the line without the name of the film');
        await page.clock.runFor(2600);
        same(await text(page, 'share'), 'Send to a friend', 'The button takes its words back');
        await page.evaluate(() => { window.refuses = true; });
        await press(page, part(page, 'share'));
        await answered();
        same([await text(page, 'share'), page.url()], ['Copy the address of this page', `${site}?name-the-film=${harbor[KEY]}#after-${needed}`], 'Where a page can not copy, its address is the link');
        await press(page, part(page, 'next'));
        await page.clock.runFor(300);
        same(await text(page, 'copy'), 'The first words of a review. Which film is it?', 'The film after it is not from the friend');
        await done();

        ({ page, done } = await open(`/cached/?name-the-film=${harbor[KEY]}#after-0`, { width: 390, height: 844, phone: true }));
        await awake(page);
        same([await asks(page), await text(page, 'copy')], [harbor, 'A friend did not name this film. Can you?'], 'A page from a cache finds the film of the friend in the list');
        await choose(page, null);
        same(await text(page, 'verdict'), 'Not this time. The film is:', 'Nobody named it');
        await press(page, part(page, 'share'));
        await page.waitForFunction(() => window.sent, null, { polling: 50 });
        yes((await page.evaluate(() => window.sent)).includes('”\nWhich film is it?\n') && (await page.evaluate(() => window.sent)).endsWith(`/cached/?name-the-film=${harbor[KEY]}#after-0`), 'A phone opens its own window to send it');
        await done();

        // The film of the day from a friend counts for the day.
        ({ page, done } = await open(`/?name-the-film=${today[KEY]}#after-2`));
        await awake(page);
        await choose(page, today);
        same([await text(page, 'count'), (await kept(page)).days], ['Film of the day', 1], 'A friend can send the film of the day');
        await done();
    },

    /* For readers who want less movement, the words are simply there. */
    async calm() {
        const { page, done } = await open('/', { width: 390, height: 844, phone: true, calm: true });
        await awake(page);
        const seen = await page.locator('.lunara-name-film-word > span').evaluateAll(all => all.every(one => getComputedStyle(one).opacity === '1'));
        same([seen, ...await shown(page, 'all', 'count')], [true, false, false], 'All words are there, and nothing counts them');
        await choose(page, today);
        same([await text(page, 'verdict'), await page.evaluate(() => document.querySelector('.lunara-name-film').getAnimations({ subtree: true }).length)], ['Right.', 0], 'The answer comes without a movement');
        await press(page, part(page, 'next'));
        await page.clock.runFor(20);
        yes(await asks(page) !== today && await said(page) === words(await asks(page)), 'And so does another film');
        await done();
    },

    /* Without the script the page prints the line and four links. */
    async bare() {
        for (const width of [390, 1440]) {
            const { page, done } = await open(`/?name-the-film=${harbor[KEY]}`, { width, javaScriptEnabled: false });
            same(await shown(page, 'line', 'four', 'told', 'ways', 'all', 'count'), [true, true, false, false, false, false], `Without JavaScript only what works is there (${width}px)`);
            same(await page.locator('.lunara-name-film-four a').evaluateAll(all => all.map(link => link.getAttribute('href'))), harbor[FOUR].map(at => films[at][URL_]), 'Each poster leads to its review');
            const line = await part(page, 'words').evaluate(node => [node.textContent.replace(/\s+/g, ' ').trim(), node.querySelector('.lunara-name-film-gap').getBoundingClientRect().width > 40, node.scrollHeight <= node.parentNode.clientHeight + 1, document.documentElement.scrollWidth <= innerWidth]);
            same(line, [harbor[LINE].replace(/\|[^|]+\|/, 'the film'), true, true, true], 'A bar stands for the name, and the line has its place');
            await done();
        }
        const { page, done } = await open('/', { late: true });
        same(await shown(page, 'line', 'four'), [false, false], 'While the script is on its way, the words wait');
        await page.waitForTimeout(5300);
        same(await shown(page, 'line', 'four'), [true, true], 'A script that does not come keeps nothing from the reader');
        await done();
    },

    /* With a clock that runs, and when the reader leaves the page without a reload. */
    async motion() {
        const { page, done } = await open('/', { width: 390, height: 844, phone: true, running: true });
        const play = () => page.locator('.lunara-name-film-four li').first().evaluate(item => getComputedStyle(item).animationPlayState);
        await page.waitForSelector('.lunara-name-film.is-on');
        same(await play(), 'paused', 'Off the screen, no poster moves');
        const markup = await page.evaluate(() => document.querySelector('#main').dataset.nothing);
        await awake(page);
        same(await play(), 'running', 'On the screen they float');
        await page.waitForFunction(() => document.querySelectorAll('.lunara-name-film-word.is-in').length > 2, null, { polling: 50, timeout: 8000 });
        same([markup, await page.locator('.lunara-name-film-four .is-new').count()], [undefined, 0], 'The posters and the words come by themselves');
        await page.evaluate(async () => { await window.LunaraApp.destroy('navigation'); });
        const left = await said(page);
        await page.waitForTimeout(900);
        same(await said(page), left, 'After a page change nothing goes on');
        await page.evaluate(async html => { const main = document.querySelector('#main'); main.innerHTML = html; await window.LunaraApp.mount(main); }, pages['/'](new URL(site)));
        await awake(page);
        await page.waitForFunction(() => document.querySelectorAll('.lunara-name-film-word.is-in').length > 1, null, { polling: 50, timeout: 8000 });
        await choose(page, today);
        await page.waitForSelector('.lunara-name-film.is-settled');
        same([await page.locator('.lunara-name-film-words').count(), await text(page, 'name')], [1, today[NAME]], 'The way back to the page begins again');
        await done();
    },

    /* Every size: nothing runs past the page or its place, everything can be tapped and read, and the answer moves nothing. */
    async sizes() {
        const all = [[320, 568], [360, 740, 3], [390, 844, 3], [430, 932], [640, 360], [667, 375], [844, 390, 3], [768, 1024], [1024, 768], [1280, 720], [1440, 900, 2], [1920, 940, 2], [2560, 1270, 1.5], [3840, 1990]];
        for (const [address, sizes] of [[`/?name-the-film=${keeper[KEY]}`, all], [`/?name-the-film=${left[KEY]}`, all.slice(0, 4)], [`/?name-the-film=${harbor[KEY]}`, [all[0], all[2], all[5], all[8], all[11]]], ['/column/', [all[2], all[10]]]]) for (const [width, height_, dense] of sizes) {
            const { page, done } = await open(address, { width, height: height_, dense, phone: width < 900 });
            const one = film(address.split('=')[1]) || today; // A page that prints a film without a day gets the one of today.
            await awake(page);
            let before = 0;
            for (const phase of ['before', 'after']) {
                if (phase === 'before') {
                    await page.clock.runFor(700);
                    await settle(page);
                    same(await page.evaluate(() => {
                        const found = [], names = Array.from(document.querySelectorAll('.lunara-name-film-four button > span')), range = document.createRange();
                        const lines = node => { range.selectNodeContents(node); return Array.from(range.getClientRects()).filter(at => at.width > 1 && at.bottom <= node.getBoundingClientRect().bottom + 2); };
                        const all = document.querySelector('.lunara-name-film-all'), below = all.checkVisibility && all.checkVisibility() ? lines(all) : [];
                        names.forEach((node, n) => {
                            const words = node.firstChild, next = names[n + 1] ? lines(names[n + 1]) : [];
                            for (const word of words.data.matchAll(/[^\s\u00AD-]+/g)) {
                                const rows = Array.from(word[0], (letter, i) => {
                                    range.setStart(words, word.index + i);
                                    range.setEnd(words, word.index + i + 1);
                                    return Math.round((Array.from(range.getClientRects()).pop() || {}).top);
                                });
                                if (new Set(rows).size > 1) found.push(`"${word[0]}" breaks without a hyphen`);
                            }
                            lines(node).forEach(one => {
                                if (next.some(other => Math.abs(other.top - one.top) < 9 && other.left < one.right + 3)) found.push(`${words.data} touches the next name`);
                                if (below.some(other => other.left < one.right && other.right > one.left && other.top < one.bottom + 2)) found.push(`${words.data} touches "${all.textContent}"`);
                            });
                            if (node.parentNode.getAttribute('aria-label') !== words.data.replace(/\u00AD/g, '')) found.push(`${words.data} is read in another way`);
                        });
                        return found;
                    }), [], `The names under the posters, ${address} at ${width}x${height_}`);
                    if (await part(page, 'all').isVisible()) await press(page, part(page, 'all'));
                } else {
                    await choose(page, one);
                    await page.clock.runFor(1000);
                }
                await settle(page);
                const name = `${address} at ${width}x${height_}, ${phase}`;
                const faults = await page.evaluate(long => {
                    const found = [], section = document.querySelector('.lunara-name-film'), get = part => section.querySelector('.lunara-name-film-' + part);
                    const name = node => `${node.className || node.tagName} "${node.textContent.trim().slice(0, 30)}"`, box = node => node.getBoundingClientRect();
                    const inside = (inner, outer, what) => { if (inner.left < outer.left - 1.5 || inner.right > outer.right + 1.5 || inner.top < outer.top - 1.5 || inner.bottom > outer.bottom + 1.5) found.push(`${what} is not in its place: ${[inner.left - outer.left, inner.top - outer.top, outer.right - inner.right, outer.bottom - inner.bottom].map(Math.round)}`); };
                    const there = node => node.checkVisibility ? node.checkVisibility({ visibilityProperty: true, opacityProperty: true }) : node.getClientRects().length && getComputedStyle(node).visibility === 'visible';
                    if (document.documentElement.scrollWidth > innerWidth) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                    section.querySelectorAll('button, a').forEach(node => {
                        if (!there(node)) return;
                        const at = box(node);
                        if (at.height < 43.5 || at.width < 43.5) found.push(`${name(node)} is ${Math.round(at.width)}x${Math.round(at.height)}px`);
                        if (at.right > innerWidth + 1 || at.left < -1) found.push(`${name(node)} runs past the screen`);
                        if (parseFloat(getComputedStyle(node).borderRadius)) found.push(`${name(node)} has round corners`);
                    });
                    section.querySelectorAll('h2, p:not(.lunara-screen-reader-text), li button > span, .lunara-name-film-words, .lunara-name-film-ways > *').forEach(node => {
                        const size = parseFloat(getComputedStyle(node).fontSize);
                        if (node.textContent.trim() && there(node) && size && size < 13) found.push(`${name(node)} is set in ${size}px`);
                        if (node.matches(long ? 'h2, p' : 'h2, p, button > span') && there(node) && (node.scrollWidth > node.clientWidth + 1 || getComputedStyle(node).overflowY !== 'visible' && node.scrollHeight > node.clientHeight + 2)) found.push(`${name(node)} is cut (${node.scrollWidth}x${node.scrollHeight} in ${node.clientWidth}x${node.clientHeight})`); // A very long name can end in three dots.
                    });
                    inside(box(get('words')), box(get('line')), 'The line');
                    const stage = box(get('stage'));
                    if (section.matches('.is-told')) {
                        const poster = section.querySelector('.is-film img');
                        ['verdict', 'name', 'facts', 'take', 'ways'].forEach(part => { const node = get(part); if (there(node)) inside(box(node), stage, 'The ' + part); });
                        if (box(get('told')).left < box(poster).right) found.push('the answer covers the poster');
                    } else section.querySelectorAll('.lunara-name-film-four li').forEach(item => inside(box(item), stage, 'A poster'));
                    if (!section.closest('.wp-block-group') && (box(get('ground')).left > 0.5 || box(get('ground')).right < document.documentElement.clientWidth - 0.5)) found.push('the light ends before the screen does');
                    if (box(section).height > innerHeight + (innerHeight < 600 ? 90 : 0)) found.push(`the section is ${Math.round(box(section).height)}px high`);
                    return found;
                }, one[FOUR].includes(films.indexOf(keeper)));
                same(faults, [], name);
                if (phase === 'before') before = await height(page);
                else same(await height(page), before, `${name}: the answer moves nothing`);
            }
            await done();
        }
        // It stands under the Wall, wherever Home puts that.
        for (const width of [390, 1440]) {
            const { page, done } = await open('/', { width });
            const places = await page.evaluate(() => ['.lunara-home-slot-featured', '.lunara-name-film', '.lunara-home-slot-latest-reviews'].map(name => { const box = document.querySelector(name).getBoundingClientRect(); return [Math.round(box.top), Math.round(box.bottom)]; }));
            yes(places[1][0] >= places[0][1] && (width === 390 ? places[2][1] <= places[0][0] : places[2][0] >= places[1][1]), `On Home it follows the Wall at ${width}px (${JSON.stringify(places)})`);
            await done();
        }
    }
};

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        for (const name of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts)) await parts[name]();
        console.log(`Name the film in ${engine.name()}: ${checks} checks passed.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
