'use strict';
/* The Debrief scene of the homepage in a real browser: what stands there before
 * and without the script, how the four films open, where each step leads, and that
 * every word keeps its place on a phone, a tablet and a large screen. The markup and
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

/** `answer` is what the list of all Debriefs comes with, and `long` puts a very long note and title on the stage. */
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
        data.films.tt1000002.k[0][1] = 'A note that goes on and on, because the critic has much to say about this film. '.repeat(7);
        data.films.tt1000007.t = 'Mission: Impossible: The Further Adventures of an Automobile';
    }
    await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (/\.jpg$/.test(url.pathname)) return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="${/wide/.test(url.pathname) ? 1280 : 480}" height="720"><rect width="1280" height="720" fill="#e8e4d8"/><rect width="640" height="360" fill="#c63"/></svg>` }).catch(() => {});
        if (/\.json$/.test(url.pathname)) { await wait; return route.fulfill({ status: answer, contentType: 'application/json', headers: { 'access-control-allow-origin': '*' }, body: JSON.stringify(data) }).catch(() => {}); }
        if (url.pathname !== '/') return route.abort();
        const text = '<section class="lunara-home-section" style="height:700px;order:1"><h2>Reviews</h2></section>';
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Home</title><style>${shared}</style></head><body class="home"><main id="main"><div id="primary" class="site-main lunara-front-page">${text}${made.home}${text.replace('order:1', 'order:9')}</div></main>${scripts}</body></html>` });
    });
    await page.goto('https://example.test/', { waitUntil: 'load' });
    // The stage stands on the screen, as after a scroll.
    await page.evaluate(selector => { const at = document.querySelector(`${selector}-stage`).getBoundingClientRect(); window.scrollTo({ top: Math.round(scrollY + at.top - Math.max(0, (innerHeight - at.height) / 2)), behavior: 'instant' }); }, SECTION);
    return { page, go, done: async name => { same(errors, [], `${name} has no script errors`); await context.close(); } };
}
/** The script has the list and shows its first film, and nothing goes on by itself. */
async function live(page, pause = true) {
    await page.waitForSelector(`${SECTION}.is-live`);
    if (pause) await page.evaluate(() => document.querySelector('.lunara-debrief-walk-play').click());
    await run(page, 50);
}
/** Let some time go by. Pictures and sizes come with the frames of the browser itself. */
async function run(page, time) {
    for (let gone = 0; gone < time; gone += 100) {
        await page.clock.runFor(100);
        await page.evaluate(() => new Promise(done => frame(() => frame(done))));
    }
}
/** Which film has the words, which ones only have their names, and where the reader came through. */
const on = page => page.evaluate(() => {
    const all = selector => [...document.querySelectorAll(selector)], text = node => node.textContent.replace(/\s+/g, ' ').trim();
    return { film: all('.is-on .lunara-debrief-walk-title').map(text).join(), note: all('.is-on .lunara-debrief-walk-note').map(text).join(), names: all('.is-named .lunara-debrief-walk-name b').map(text), trail: all('.lunara-debrief-walk-trail button').map(text) };
});
const name = (page, part) => page.locator(`.lunara-debrief-walk-panel[data-part="${part}"] .lunara-debrief-walk-name`).click();
/** Where the first picture stands on the screen. */
const stands = page => page.evaluate(() => { const at = document.querySelector('.lunara-debrief-walk-picture').getBoundingClientRect(); return [at.left, at.top, at.width].map(Math.round); });
const near = (one, other) => one.every((value, n) => Math.abs(value - other[n]) <= 2);

/** What is wrong with the words that a reader sees now. */
const look = () => {
    const found = [], stage = document.querySelector('.lunara-debrief-walk-stage').getBoundingClientRect(), wide = document.documentElement.clientWidth;
    const bar = (innerWidth - wide) / 2; // A scroll bar that takes room is part of 100vw, so the stage goes under it.
    const say = node => `"${node.textContent.trim().replace(/\s+/g, ' ').slice(0, 24)}"`;
    const lines = node => { const range = document.createRange(); range.selectNodeContents(node); return [...range.getClientRects()].filter(at => at.width > 1); };
    const over = (one, other) => Math.min(one.right, other.right) - Math.max(one.left, other.left) > 3 && Math.min(one.bottom, other.bottom) - Math.max(one.top, other.top) > 3;
    if (document.documentElement.scrollWidth > Math.ceil(wide + bar)) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
    if (Math.abs(stage.left + bar) > 1 || Math.abs(stage.right - wide - bar) > 1) found.push(`the stage goes from ${stage.left} to ${stage.right} on a screen of ${wide} (${innerWidth}, ${scrollX}, ${visualViewport.scale})`);
    const texts = [...document.querySelectorAll('.lunara-debrief-walk *')].filter(node => node.checkVisibility({ checkVisibilityCSS: true, checkOpacity: true }) && [...node.childNodes].some(one => one.nodeType === 3 && one.data.trim()));
    texts.forEach(node => {
        if (parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`${say(node)} is set in ${getComputedStyle(node).fontSize}`);
        const inside = node.closest('.lunara-debrief-walk-words');
        if (lines(node).some(at => at.left < 15 || at.right > wide - 2 || (inside && (at.top < stage.top + 2 || at.bottom > stage.bottom - 4)))) found.push(`${say(node)} leaves its place`);
    });
    texts.forEach((node, n) => texts.slice(n + 1).forEach(other => { if (!node.contains(other) && !other.contains(node) && lines(node).some(at => lines(other).some(one => over(at, one)))) found.push(`${say(node)} lies on ${say(other)}`); }));
    document.querySelectorAll('.lunara-debrief-walk :is(a, button)').forEach(node => { if (node.checkVisibility({ checkVisibilityCSS: true }) && node.getBoundingClientRect().height < 43.5) found.push(`${say(node)} is ${Math.round(node.getBoundingClientRect().height)}px high`); });
    return found;
};

const parts = {
    async plain() {
        for (const [width, height] of [[390, 844], [1440, 900]]) {
            const { page, done } = await open({ width, height, javaScriptEnabled: false });
            const seen = await page.locator(SECTION).evaluate(section => [section.querySelector('.is-on .lunara-debrief-walk-title').firstChild.textContent.trim(), section.querySelector('.is-on a').getAttribute('href'), [...section.querySelectorAll('.lunara-debrief-walk-list li')].filter(item => item.checkVisibility()).length, [...section.querySelectorAll('button')].filter(one => one.checkVisibility({ checkVisibilityCSS: true })).length]);
            same(seen, [FIRST, '/reviews/film-19/', 3, 0], `Without JavaScript at ${width}px the first film stands there with its three notes, and no button that does nothing`);
            same(await page.evaluate(look), [], `Its words at ${width}px`);
            await done(`Without JavaScript at ${width}px`);
        }
        const { page, done } = await open({ answer: 404 });
        await run(page, 4000);
        same([(await on(page)).film, await page.locator(`${SECTION} .is-on a`).count()], [`${FIRST} 1999`, 1], 'When the list does not come, the first film stays with its link');
        await done('Without the list');
    },
    async start() {
        for (const [width, height] of [[390, 844], [820, 1180], [1440, 900]]) {
            const { page, go, done } = await open({ width, height, hold: true });
            await page.evaluate(() => { const image = document.querySelector('.lunara-debrief-walk-picture'); image.loading = 'eager'; return image.decode(); });
            const before = await stands(page), words = await page.locator('.is-on .lunara-debrief-walk-title').boundingBox(), high = () => page.locator(SECTION).evaluate(section => Math.round(section.getBoundingClientRect().height)), room = await high();
            go();
            await page.waitForSelector(`${SECTION}.is-live`);
            const after = await stands(page), now = await page.locator('.is-on .lunara-debrief-walk-title').boundingBox();
            yes(near(before, after), `The picture stays where it was when the script takes it at ${width}px: ${before} and ${after}`);
            yes(near([words.x, words.y], [now.x, now.y]), `So do its words at ${width}px: ${words.x} ${words.y} and ${now.x} ${now.y}`);
            for (const part of [1, 1, 1]) { // Some steps on, and the line of films below the stage has become long.
                await run(page, 4700);
                await name(page, part);
                await run(page, 1800);
                if (!await page.locator('.is-on .lunara-debrief-walk-go').count()) break;
                await page.locator('.is-on .lunara-debrief-walk-go').click();
                await run(page, 3500);
                if (await page.locator('.is-on .lunara-debrief-walk-role').count()) await name(page, 0);
            }
            same([(await on(page)).trail.length >= 2, await high()], [true, room], `The section keeps its height at ${width}px, so nothing below it moves`);
            await done(`The start at ${width}px`);
        }
    },
    async words() {
        for (const long of [false, true]) for (const [width, height] of [[360, 700], [390, 844], [820, 1180], [844, 390], [1440, 900], [2560, 1300]]) {
            const { page, done } = await open({ width, height, long, calm: true });
            await live(page);
            for (const part of [1, 2, 3, 0]) {
                if (part === 1) await run(page, 3100); // The first film has opened by itself.
                await name(page, part);
                await run(page, 200);
                await page.evaluate(() => Promise.all(document.querySelector('.lunara-debrief-walk').getAnimations({ subtree: true }).map(one => one.finished)));
                await page.evaluate(() => scrollTo({ left: 0, top: scrollY, behavior: 'instant' })); // The click of the test itself moves WebKit 10px to the side, the width of its scroll bar.
                same([(await on(page)).names.length, await page.evaluate(look)], [3, []], `Part ${part} at ${width} by ${height}${long ? ' with long words' : ''}`);
            }
            await done(`The words at ${width}px`);
        }
    },
    async alone() {
        const { page, done } = await open();
        await live(page, false);
        await page.waitForFunction(() => [...document.images].every(image => image.complete));
        same([(await on(page)).film, (await on(page)).names], [`${FIRST} 1999`, []], 'The scene begins with one film');
        await run(page, 3300);
        same((await on(page)).names, ['Bright Room', 'Rope', 'A Film Without a Number'], 'It opens into the three films that speak with it');
        await run(page, 6000);
        same([(await on(page)).film, (await on(page)).note], ['Bright Room 2015', 'A second look at the lamp.'], 'It goes on by itself, and each film says why it is there');
        await page.locator('.lunara-debrief-walk-play').click();
        const held = await on(page);
        await run(page, 20000);
        same([await on(page), await page.locator('.lunara-debrief-walk-play').textContent()], [held, 'Play'], 'Pause keeps the film');
        await done('The scene by itself');
        const still = await open({ calm: true });
        await live(still.page, false);
        await run(still.page, 20000);
        same([(await on(still.page)).names.length, await still.page.locator('.lunara-debrief-walk-play').textContent()], [3, 'Play'], 'For a reader who wants less movement it opens once and then waits');
        await still.done('Less movement');
    },
    async ways() {
        const { page, done } = await open();
        await live(page);
        await run(page, 4700);
        await name(page, 1);
        await run(page, 100);
        await page.evaluate(() => Promise.all(document.querySelector('.is-on .lunara-debrief-walk-say').getAnimations().map(one => one.finished))); // A change of style has the clock of the browser itself.
        await run(page, 2300);
        same(await page.evaluate(() => document.activeElement.className), 'lunara-debrief-walk-say', 'After a turn the keyboard stands on the words that came');
        // Bright Room has no review, so the walk goes on with another review that names it.
        const go = page.locator('.is-on .lunara-debrief-walk-go');
        same(await go.textContent(), 'Also in the Debrief of Low Candle', 'A film without a review leads to another Debrief that names it');
        await go.click();
        await run(page, 3500);
        same(await on(page), { film: 'Bright Room 2015', note: 'The same night with every lamp on, and nobody in the film sees more for it.', names: ['Low Candle', 'The Long Echo', 'First Match'], trail: [FIRST, 'Low Candle'] }, 'The film stays, and the other review speaks about it');
        await name(page, 3);
        await run(page, 1700);
        same(await page.locator('.is-on .lunara-debrief-walk-read').evaluate(link => [link.textContent, link.href, link.target, link.rel]), ['The film on IMDb', 'https://www.imdb.com/title/tt1000004/', '_blank', 'noopener noreferrer'], 'A link to another site says so and opens beside the page');
        same(await page.locator('.lunara-debrief-walk-poster').evaluateAll(all => all.map(image => getComputedStyle(image).objectFit !== 'cover' && image.getBoundingClientRect().height < image.closest('.lunara-debrief-walk-stage').getBoundingClientRect().height)), [true], 'A film without a frame shows its whole poster');
        await name(page, 1);
        await run(page, 1700);
        await page.locator('.is-on .lunara-debrief-walk-go').click();
        await run(page, 3500);
        same([(await on(page)).film, (await on(page)).trail], [`${FIRST} 1999`, [FIRST, 'Low Candle', FIRST]], 'A film with a review opens its own Debrief');
        await page.locator('.lunara-debrief-walk-trail button').nth(1).click();
        await run(page, 3500);
        same([(await on(page)).film, (await on(page)).trail], ['Low Candle 2026', [FIRST, 'Low Candle']], 'The way back leads to a film before');
        await page.locator('.lunara-debrief-walk-other').click();
        await run(page, 3500);
        yes(!['Low Candle 2026', ''].includes((await on(page)).film) && (await on(page)).trail.length === 1, 'Another film begins a new walk');
        await done('The ways on');
    },
    async hands() {
        const { page, done } = await open();
        await live(page);
        await run(page, 4700);
        const box = await page.locator('.lunara-debrief-walk-stage').boundingBox();
        await page.mouse.move(box.x + box.width * .95, box.y + 200);
        await run(page, 2000);
        same((await on(page)).film, 'A Film Without a Number 1970', 'The mouse opens the film below it');
        await done('The mouse');
        const phone = await open({ width: 390, height: 844 });
        await live(phone.page);
        await run(phone.page, 4700);
        // No engine has the same way to make a finger, so the test makes the events.
        const swipe = (x, y) => phone.page.evaluate(([x, y]) => {
            const node = document.querySelector('.lunara-debrief-walk-stage'), send = (type, x, y) => { const event = new Event(type, { bubbles: true }), touch = { clientX: x, clientY: y }; Object.assign(event, { touches: type === 'touchend' ? [] : [touch], changedTouches: [touch] }); node.dispatchEvent(event); };
            send('touchstart', 200, 300);
            send('touchend', 200 + x, 300 + y);
        }, [x, y]);
        await swipe(-120, 8);
        await run(phone.page, 1700);
        same((await on(phone.page)).film, 'Bright Room 2015', 'A finger to the side turns to the next film');
        await swipe(-60, 200);
        await run(phone.page, 1700);
        same((await on(phone.page)).film, 'Bright Room 2015', 'A finger that scrolls the page turns nothing');
        await phone.done('The finger');
        for (const [width, height] of [[390, 844], [844, 390], [1440, 900]]) {
            const { page, done } = await open({ width, height, calm: true });
            await live(page);
            await run(page, 3100);
            // The click comes from the page, because the click of the test brings its button to the middle of the screen first.
            const take = async (part, move) => {
                await page.evaluate(([part, move]) => { scrollBy({ top: move, behavior: 'instant' }); window.before = scrollY; document.querySelector(`.lunara-debrief-walk-panel[data-part="${part}"] .lunara-debrief-walk-name`).click(); }, [part, move]);
                await run(page, 1800);
                return page.evaluate(() => { const at = document.querySelector('.is-on .lunara-debrief-walk-say').getBoundingClientRect(); return [at.top >= 0 && at.bottom <= innerHeight, scrollY === window.before]; });
            };
            if (height > 500) same(await take(1, 0), [true, true], `At ${width}px the page stands still while the words are on the screen`);
            same(await take(2, height * .8), [true, false], `At ${width}px the page goes back to the words above the screen`);
            same(await take(3, -height * .5), [true, false], `At ${width}px the page goes on to the words below the screen`);
            await done(`The words on the screen at ${width}px`);
        }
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
