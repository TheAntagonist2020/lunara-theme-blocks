'use strict';
/* The Debrief on the homepage in a real browser: what stands there before and without
 * the script, how the gold lines come and the films open, where each step leads, and
 * that every word keeps its place on a phone, a tablet and a large screen. The markup and
 * the list come from the real build (tests/debrief-walk-runtime.php --fixture); the
 * styles and the scripts are the shipped files. The clock of the page stands still,
 * and each check moves it as far as it needs. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const folder = fs.mkdtempSync(path.join(os.tmpdir(), 'lunara-walk-'));
const made = JSON.parse(execFileSync('php', ['tests/debrief-walk-runtime.php', '--fixture', folder], { cwd: root, encoding: 'utf8', maxBuffer: 1e7 }));
const list = fs.readFileSync(path.join(folder, 'lunara-walk', made.list), 'utf8');
fs.rmSync(folder, { recursive: true });

const shared = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-home-modules.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css', 'assets/css/lunara-debrief-walk.css'].map(read).join('\n');
const scripts = ['lunara-page-lifecycle', 'lunara-debrief-walk'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');
const SECTION = '.lunara-debrief-walk', FIRST = 'The Long Echo';

let browser;
let checks = 0;
const wrong = []; // A run names everything that is wrong, because a run in the engine of Safari needs GitHub.
const same = (actual, expected, message) => {
    checks++;
    try { assert.deepEqual(actual, expected); } catch { wrong.push(`${message}\n  is      ${JSON.stringify(actual)}\n  must be ${JSON.stringify(expected)}`); }
};
const yes = (value, message) => same(Boolean(value), true, message);

/** `answer` is what the list of all Debriefs comes with, and `long` puts very long notes and titles on the stage. */
async function open({ width = 1440, height = 900, phone = width < 900, calm = false, javaScriptEnabled = true, answer = 200, hold = false, long = false } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled });
    const page = await context.newPage(), errors = [];
    let go = () => {};
    const wait = hold ? new Promise(done => { go = done; }) : null;
    page.setDefaultTimeout(8000);
    page.on('pageerror', error => errors.push(error.message));
    await context.addInitScript(() => { window.frame = window.requestAnimationFrame.bind(window); }); // The frames of the browser itself, before the clock takes them.
    if (javaScriptEnabled) {
        await page.clock.install({ time: new Date('2026-12-24T18:00:00Z') });
        await page.clock.pauseAt(new Date('2026-12-24T18:00:01Z'));
    }
    await page.addInitScript(() => addEventListener('lunara:page:error', event => { throw event.detail.error; }));
    const data = JSON.parse(list);
    if (long) {
        data.films.tt1000002.t = 'Do Not Expect Too Much From the End of the World';
        data.films.tt1000007.t = 'The Assassination of Jesse James by the Coward Robert Ford';
        data.films.tt1000002.k[0][1] = 'A note that goes on and on, because the critic has much to say about this film. '.repeat(9);
        data.films.tt1000002.k[2].splice(2, 2, 'Same cameraman', 'Phil Lord and Christopher Miller');
    }
    await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (/\.jpg$/.test(url.pathname)) return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="${/wide/.test(url.pathname) ? 1280 : 480}" height="720"><rect width="1280" height="720" fill="#e8e4d8"/><rect width="640" height="360" fill="#c63"/></svg>` }).catch(() => {});
        if (/\.json$/.test(url.pathname)) { await wait; return route.fulfill({ status: answer, contentType: 'application/json', headers: { 'access-control-allow-origin': '*' }, body: JSON.stringify(data) }).catch(() => {}); }
        if (url.pathname !== '/') return route.abort();
        // Arial, because the last font of the list has other widths on each machine.
        const text = '<section class="lunara-home-section" style="height:900px;order:1"><h2>Reviews</h2></section>';
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Home</title><style>${shared}:root{--lunara-font-ui:Arial,sans-serif}</style></head><body class="home"><main id="main"><div id="primary" class="site-main lunara-front-page">${text}${made.home}${text.replace('order:1', 'order:9')}</div></main>${scripts}</body></html>` });
    });
    await page.goto('https://example.test/', { waitUntil: 'load' });
    // The stage stands on the screen, as after a scroll.
    await page.evaluate(selector => { const at = document.querySelector(`${selector}-stage`).getBoundingClientRect(); window.scrollTo({ top: Math.round(scrollY + at.top - Math.max(0, (innerHeight - at.height) / 2)), behavior: 'instant' }); }, SECTION);
    return { page, go, done: async name => { same(errors, [], `${name} has no script errors`); await context.close(); } };
}
/** Let some time go by. Pictures and sizes come with the frames of the browser itself. */
async function run(page, time) {
    for (let gone = 0; gone < time; gone += 100) {
        await page.clock.runFor(100);
        await page.evaluate(() => new Promise(done => frame(() => frame(done))));
    }
}
/** Let the time go by until the scene is as `wants` says, and answer how long it took. */
async function until(page, wants, most = 25000) {
    for (let gone = 0; gone <= most; gone += 100) {
        const now = await on(page);
        if (wants(now)) return gone;
        await run(page, 100);
    }
    return -1;
}
const live = page => page.waitForSelector(`${SECTION}.is-live`);
/** What the scene shows: the question, the films that a line has reached, the open film and its note. */
const on = page => page.evaluate(() => {
    const all = selector => [...document.querySelectorAll(`.lunara-debrief-walk-${selector}`)], text = node => node.textContent.replace(/\s+/g, ' ').trim(), films = all('stage > button');
    return { asks: text(document.querySelector('.lunara-debrief-walk h2')), reached: films.filter(film => film.matches('.is-lit, .is-dim')).length, open: films.findIndex(film => film.getAttribute('aria-expanded') === 'true'), note: all('note.is-on > p:first-child').map(text).join(), play: text(all('play')[0]) };
});
const film = (page, n) => page.locator(`${SECTION}-stage > button`).nth(n);
const tap = (page, n) => film(page, n).evaluate(node => node.click()); // The click of the test itself scrolls the page first.
const settled = page => page.evaluate(() => Promise.all(document.querySelector('.lunara-debrief-walk').getAnimations({ subtree: true }).map(one => one.finished.catch(() => {}))));
const high = page => page.locator(SECTION).evaluate(section => Math.round(section.getBoundingClientRect().height));

/** What is wrong with the words that a reader sees now. */
const look = () => {
    const found = [], stage = document.querySelector('.lunara-debrief-walk-stage').getBoundingClientRect(), wide = document.documentElement.clientWidth;
    const say = node => `"${node.textContent.trim().replace(/\s+/g, ' ').slice(0, 24)}"`;
    /** The lines of a text, as far as its boxes show them: a low row cuts a long title with three dots. */
    const lines = node => {
        const range = document.createRange(), box = node.closest('.is-small .lunara-debrief-walk-title, .is-brief .lunara-debrief-walk-title, .lunara-debrief-walk-row b');
        range.selectNodeContents(node);
        const cut = box && box.getBoundingClientRect();
        return [...range.getClientRects()].filter(at => at.width > 1 && (!cut || at.top < cut.bottom - 3)).map(at => ({ left: at.left, top: at.top, right: cut ? Math.min(at.right, cut.right) : at.right, bottom: at.bottom }));
    };
    const over = (one, other) => Math.min(one.right, other.right) - Math.max(one.left, other.left) > 3 && Math.min(one.bottom, other.bottom) - Math.max(one.top, other.top) > 4;
    if (document.documentElement.scrollWidth > innerWidth) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
    const texts = [...document.querySelectorAll('.lunara-debrief-walk *')].filter(node => node.checkVisibility({ checkVisibilityCSS: true, checkOpacity: true }) && [...node.childNodes].some(one => one.nodeType === 3 && one.data.trim()));
    texts.forEach(node => {
        if (parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`${say(node)} is set in ${getComputedStyle(node).fontSize}`);
        const inside = node.closest('.lunara-debrief-walk-stage');
        if (!node.closest('.lunara-debrief-walk-row') && lines(node).some(at => at.left < 15 || at.right > wide - 2 || (inside && (at.top < stage.top - 2 || at.bottom > stage.bottom + 4)))) found.push(`${say(node)} leaves its place`);
    });
    texts.forEach((node, n) => texts.slice(n + 1).forEach(other => { if (!node.contains(other) && !other.contains(node) && lines(node).some(at => lines(other).some(one => over(at, one)))) found.push(`${say(node)} lies on ${say(other)}`); }));
    document.querySelectorAll('.lunara-debrief-walk-pill.is-on').forEach(pill => { // The word on a line lies on the ground between the films.
        const at = pill.getBoundingClientRect();
        if (at.width) document.querySelectorAll('.lunara-debrief-walk-film').forEach(film => { if (over(at, film.getBoundingClientRect())) found.push(`${say(pill)} lies on a film`); });
    });
    document.querySelectorAll('.lunara-debrief-walk :is(a, button, input)').forEach(node => { if (node.checkVisibility({ checkVisibilityCSS: true }) && node.getBoundingClientRect().height < (node.matches('.lunara-debrief-walk-film') ? 41 : 43.5)) found.push(`${say(node)} is ${Math.round(node.getBoundingClientRect().height)}px high`); });
    return found;
};

const parts = {
    async plain() {
        for (const [width, height] of [[390, 844], [1440, 900]]) {
            const { page, done } = await open({ width, height, javaScriptEnabled: false });
            const seen = await page.locator(SECTION).evaluate(section => [section.querySelector('h2').textContent, section.querySelector('.is-start a').textContent, section.querySelector('.is-start a').getAttribute('href'), [...section.querySelectorAll('.lunara-debrief-walk-list li')].filter(item => item.checkVisibility()).length, [...section.querySelectorAll('button, input')].filter(one => one.checkVisibility({ checkVisibilityCSS: true })).length, section.querySelectorAll('.lunara-debrief-walk-row a[href^="/reviews/"]').length]);
            same(seen, [`Seen ${FIRST}? Watch these 3 next.`, 'Read the review', '/reviews/film-19/', 3, 0, 4], `Without JavaScript at ${width}px the first film stands there with its three notes, links to more reviews, and nothing that does nothing`);
            same(await page.evaluate(look), [], `Its words at ${width}px`);
            yes(await page.evaluate(() => { const poster = document.querySelector('.is-start .lunara-debrief-walk-poster').getBoundingClientRect(), say = document.querySelector('.lunara-debrief-walk-say').getBoundingClientRect(); return poster.right <= say.left + 1 && Math.abs(poster.bottom - say.bottom) < 20; }), `Its poster stands beside its words at ${width}px`);
            await done(`Without JavaScript at ${width}px`);
        }
        const { page, done } = await open({ answer: 404 });
        await run(page, 4000);
        same([(await on(page)).asks, await page.locator(`${SECTION} .is-start a`).count(), await page.evaluate(look)], [`Seen ${FIRST}? Watch these 3 next.`, 1, []], 'When the list does not come, the first film stays with its link');
        await done('Without the list');
    },
    async start() {
        for (const [width, height] of [[390, 844], [1440, 900]]) {
            const { page, go, done } = await open({ width, height, hold: true });
            const room = await high(page);
            go();
            await live(page);
            const rooms = [await high(page)];
            for (const key of ['tt1000006', 'tt1000010']) {
                await page.locator(`${SECTION}-row a[data-film="${key}"]`).evaluate(link => link.click());
                await until(page, now => now.reached === 3);
                rooms.push(await high(page));
                await tap(page, 0);
                await run(page, 1200);
                rooms.push(await high(page));
            }
            same(rooms, rooms.map(() => room), `The section keeps its height at ${width}px for each film, so nothing below it moves`);
            await done(`The start at ${width}px`);
        }
    },
    async words() {
        for (const long of [false, true]) await Promise.all([[360, 640], [390, 844], [820, 1180], [844, 390], [1440, 900], [2560, 1300]].map(async ([width, height]) => {
            const { page, done } = await open({ width, height, long, calm: true });
            await live(page);
            for (const part of [-1, 0, 1, 2]) {
                if (part >= 0) await tap(page, part);
                await run(page, 200);
                await settled(page);
                same([(await on(page)).open, await page.evaluate(look)], [part, []], `Film ${part} at ${width} by ${height}${long ? ' with long words' : ''}`);
            }
            await done(`The words at ${width}px`);
        }));
    },
    async alone() {
        const { page, done } = await open({ height: 1000 });
        await live(page);
        same([(await on(page)).reached, (await on(page)).asks], [0, `Seen ${FIRST}? Watch these 3 next.`], 'The scene begins with the film that the reader saw');
        const lines = [await until(page, now => now.reached === 1), await until(page, now => now.reached === 2), await until(page, now => now.reached === 3)];
        yes(lines[0] > 0 && lines[1] >= 800 && lines[2] >= 800, `The gold lines come one after another: ${lines}`);
        same((await on(page)).open, -1, 'Then all three stand there together');
        yes(await until(page, now => now.open === 0) >= 3500, 'The reader has time for this view');
        same((await on(page)).note, 'A second look at the lamp.', 'The first film opens and says why it stands there');
        yes(await until(page, now => now.open === 1) >= 6000 && await until(page, now => now.open === 2) >= 6000 && await until(page, now => now.open === -1) >= 6000, 'Each one has its turn, with time to read, and then the whole view comes back');
        yes(await until(page, now => /^Seen Harbor/.test(now.asks)) > 0, 'After that the next film of the list begins');
        await until(page, now => now.reached === 3);
        await page.locator(`${SECTION}-play`).evaluate(button => button.click());
        const held = await on(page);
        await run(page, 20000);
        same([await on(page), held.play], [held, 'Play'], 'Pause keeps the film');
        await done('The scene by itself');

        const mouse = await open({ height: 1000 });
        await live(mouse.page);
        await until(mouse.page, now => now.reached === 3);
        await film(mouse.page, 1).hover();
        await run(mouse.page, 12000);
        same((await on(mouse.page)).open, -1, 'While the mouse is on the scene, the scene waits');
        await mouse.page.mouse.move(700, 5);
        yes(await until(mouse.page, now => now.open === 0) > 0, 'It goes on when the mouse leaves');
        await mouse.done('The mouse');

        const still = await open({ calm: true });
        await live(still.page);
        await run(still.page, 15000);
        same(await on(still.page), { asks: `Seen ${FIRST}? Watch these 3 next.`, reached: 3, open: -1, note: '', play: 'Play' }, 'For a reader who wants less movement all lines are there at once, and nothing goes on by itself');
        await still.done('Less movement');
    },
    async ways() {
        const { page, done } = await open({ height: 1000 });
        await live(page);
        await until(page, now => now.reached === 1);
        await tap(page, 1);
        await run(page, 1200);
        same(await on(page), { asks: `Seen ${FIRST}? Watch these 3 next.`, reached: 3, open: 1, note: 'One room is enough.', play: 'Play' }, 'A tap opens a film at once, also before its line has come, and the scene waits for the reader');
        await tap(page, 1);
        await run(page, 1200);
        same((await on(page)).open, -1, 'A second tap closes it');
        const leads = [];
        for (const part of [0, 1, 2]) {
            await tap(page, part);
            await run(page, 1200);
            leads.push(await page.locator(`${SECTION}-note.is-on ${SECTION}-ways > *`).evaluateAll(all => all.map(one => [one.textContent, one.getAttribute('href'), one.target || ''])));
        }
        same(leads, [[['About the film', '/oscars/title/tt1000003/', '']], [['About the film', '/movies/film-30/', '']], []], 'Each film says where its link leads, and a film without a page has no link');

        // A film with a review of its own can take the first place.
        await page.locator(`${SECTION}-row a[data-film="tt1000010"]`).evaluate(link => link.click());
        yes(await until(page, now => /^Seen Last Door/.test(now.asks) && now.reached === 3) > 0, 'A poster below the scene brings its film onto it');
        same([page.url(), await page.locator(`${SECTION}-row [aria-current]`).getAttribute('data-film')], ['https://example.test/', 'tt1000010'], 'The page stays, and the poster is marked');
        await tap(page, 0);
        await run(page, 1200);
        same(await page.locator(`${SECTION}-note.is-on ${SECTION}-ways > *`).allTextContents(), ['What goes with it?', 'Read the review'], 'A companion with a review leads to it, and to its own three films');
        await page.locator(`${SECTION}-note.is-on ${SECTION}-go`).evaluate(button => button.click());
        yes(await until(page, now => /^Seen Low Candle/.test(now.asks)) > 0, 'Then it is the film that the reader saw');
        same(await page.evaluate(() => [document.activeElement.tagName, document.querySelector('.lunara-debrief-walk h2').getBoundingClientRect().top > 0]), ['H2', true], 'The keyboard stands on the new question, and the question is on the screen');
        await until(page, now => now.open === 2, 60000);
        await until(page, now => now.open === -1, 30000);
        await run(page, 15000);
        same([(await on(page)).asks, (await on(page)).play], ['Seen Low Candle? Watch these 3 next.', 'Play'], 'A film that the reader chose tells its story one time and stays');
        await tap(page, 2);
        await run(page, 1200);
        same(await page.locator(`${SECTION}-note.is-on a`).evaluate(link => [link.textContent, link.href, link.target, link.rel]), ['The film on IMDb', 'https://www.imdb.com/title/tt1000004/', '_blank', 'noopener noreferrer'], 'A link to another site says so and opens beside the page');
        await done('The ways on');
    },
    async find() {
        const { page, done } = await open({ width: 390, height: 844, calm: true });
        await live(page);
        const field = page.locator(`${SECTION}-find`), row = () => page.locator(`${SECTION}-row li`).allInnerTexts().then(all => all.map(text => text.trim())), room = await high(page);
        const all = await row();
        await field.fill('LONG écho');
        same(await row(), [FIRST], 'A title is found without its article and its accents');
        await field.fill('door');
        same(await row(), ['Last Door'], 'Also with a word from its middle');
        await field.fill('zzz');
        same([await row(), await high(page)], [['Lunara Film has no review of that film yet.'], room], 'A film without a review has a plain answer, and the section keeps its height');
        await field.fill('');
        same(await row(), all, 'An empty field brings the row back');
        await field.fill('harb');
        await field.press('Enter');
        yes(await until(page, now => /^Seen Harbor/.test(now.asks)) >= 0, 'Enter takes the first film');
        yes(await page.evaluate(() => { const at = document.querySelector('.lunara-debrief-walk h2').getBoundingClientRect(); return at.top >= 0 && at.bottom <= innerHeight; }), 'The page goes back up to the new question');
        await done('The search');
    },
    async screen() {
        await Promise.all([[390, 700], [844, 390], [1440, 700]].map(async ([width, height]) => {
            const { page, done } = await open({ width, height, calm: true });
            await live(page);
            for (const [part, move] of [[0, height * .5], [2, -height * .5]]) {
                await page.evaluate(top => scrollBy({ top, behavior: 'instant' }), move);
                await tap(page, part);
                await run(page, 1000);
                const at = await page.evaluate(() => { const one = document.querySelector('.lunara-debrief-walk-stage > [aria-expanded="true"]').getBoundingClientRect(), other = document.querySelector('.lunara-debrief-walk-note.is-on').getBoundingClientRect(); return [Math.min(one.top, other.top), Math.max(one.bottom, other.bottom), innerHeight].map(Math.round); });
                yes(at[0] >= 0 && at[1] <= at[2] + 1, `The page brings film ${part} and its note onto the screen at ${width} by ${height}: ${at}`);
            }
            await done(`The open film on the screen at ${width}px`);
        }));
    }
};

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        for (const part of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts)) await parts[part]().catch(error => wrong.push(`${part} stopped: ${error.stack}`));
        if (wrong.length) throw new Error(`${wrong.length} of ${checks} checks in ${engine.name()} found something wrong:\n${wrong.join('\n')}`);
        console.log(`The Debrief scene of the homepage in ${engine.name()}: ${checks} checks passed.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
