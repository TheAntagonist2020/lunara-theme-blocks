'use strict';
/* Draw your line in a real browser: what a finger, a mouse and a keyboard do with
 * the chart, and what a reader sees when the line of the site comes. The markup
 * comes from the real code (tests/draw-line-runtime.php --fixture); the styles and
 * the scripts are the shipped files. Each poster is one plain colour, so a check
 * finds it on the canvas and reads its score from the lines of the chart, as a
 * reader does. */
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
const folder = fs.mkdtempSync(path.join(os.tmpdir(), 'lunara-line-'));
const line = JSON.parse(execFileSync('php', ['tests/draw-line-runtime.php', '--fixture', folder], { cwd: root, encoding: 'utf8' }));
fs.rmSync(folder, { recursive: true, force: true });
const colours = new Map(line.reviews.map(review => [review.id, review.colour]));
const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css', 'assets/css/lunara-draw-line.css'].map(read).join('\n');
const scripts = ['lunara-page-lifecycle', 'lunara-draw-line', 'lunara-editorial-dynamics'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');

const card = id => `<article class="lunara-review-grid-card"><h3><a href="/reviews/film-${id}/">Film ${id}</a></h3></article>`;
const among = html => `<div id="primary" class="site-main"><div style="height:700px"></div>${html}<div style="height:1500px"></div></div>`;
const pages = {
    '/at-sea/': among(line.block),
    '/many/': among(line.many),
    '/director/omar-reed/': among(line.three),
    '/column/': among(`<div class="wp-block-group" style="max-width:700px;margin:0 auto">${line.block}</div>`),
    '/director/iris-vale/': `<div id="primary" class="site-main lunara-archive-page lra lunara-review-archive-page">${line.director}<section class="lunara-home-section lunara-review-archive-shell"><div class="lunara-review-grid">${card(1)}${card(2)}${card(3)}</div></section></div>`
};
// The posters come from this site here, because a test may not read a canvas with pictures of another one.
for (const address in pages) pages[address] = pages[address].replace(/data-poster="[^"]*?(\d+)\.jpg[^"]*"/g, `data-poster="${site}poster-$1.jpg?resize=342%2C513"`);

/** The films of a page from left to right, as the printed list has them. */
const filmsOf = address => [...pages[address].matchAll(/<li data-film="([^"]*)" data-year="(\d+)" data-score="([\d.]+)"[\s\S]*?href="\/reviews\/film-(\d+)\/"[\s\S]*?lunara-draw-line-name">([^<]*)</g)].map(([, key, year, score, id, name]) => ({ key, id: Number(id), name, year, score: Number(score) }));
const films = filmsOf('/at-sea/'), theirs = films.map(film => film.score);

let browser;
let checks = 0;
const same = (actual, expected, message) => { assert.deepEqual(actual, expected, message); checks++; };
const yes = (value, message) => { assert.ok(value, message); checks++; };

async function open(address, { width = 1440, height = 900, dense = 1, phone = false, calm = true, javaScriptEnabled = true, stored = {}, closed = false } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dense, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled });
    const page = await context.newPage();
    const errors = [], asked = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(([scores, shut]) => {
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        // A shadow or a poster that waits half dark would change the colours by which the checks know a poster.
        for (const what of ['shadowColor', 'globalAlpha']) Object.defineProperty(CanvasRenderingContext2D.prototype, what, { get: () => 1, set() {} });
        // Safari clears a part of a pixel only in part. Here every browser does.
        CanvasRenderingContext2D.prototype.clearRect = function (...box) { this.save(); this.globalCompositeOperation = 'destination-out'; this.fillRect(...box); this.restore(); };
        Object.defineProperty(navigator, 'clipboard', { value: { writeText: async text => { window.sent = text; } } });
        Object.defineProperty(navigator, 'share', { value: async data => { window.sent = data.text + '\n' + data.url; }, configurable: true });
        if (shut) Object.defineProperty(window, 'localStorage', { get() { throw new Error('This window keeps nothing'); } });
        for (const name in scores) localStorage.setItem(name, JSON.stringify(scores[name]));
        const frame = window.requestAnimationFrame;
        window.drawn = 0;
        window.requestAnimationFrame = callback => { window.drawn++; return frame.call(window, callback); };
        // A link that would open says so, and the page stays.
        document.addEventListener('click', event => { const link = event.target.closest('a'); if (link) { event.preventDefault(); window.opened = link.getAttribute('href'); } });
    }, [stored, closed]);
    await page.route('**/*', route => {
        const url = new URL(route.request().url()), poster = /-(\d+)\.jpg$/.exec(url.pathname);
        if (poster) {
            asked.push(Number((/resize=(\d+)/.exec(url.search) || [])[1]));
            return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="342" height="513"><rect width="342" height="513" fill="rgb(${colours.get(Number(poster[1]))})"/></svg>` });
        }
        if (!pages[url.pathname]) return route.abort();
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Line</title><style>${styles}</style></head><body><header class="lunara-header" style="height:66px"></header><div id="main" class="site-content">${pages[url.pathname]}</div>${scripts}</body></html>` });
    });
    await page.goto(site + address.replace(/^\//, ''));
    return { page, asked, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

const part = (page, name) => page.locator('.lunara-draw-line-' + name);
const text = async (page, name) => (await part(page, name).innerText()).replace(/\s+/g, ' ').trim();
const shown = async (page, ...names) => Promise.all(names.map(name => part(page, name).isVisible()));
const rate = (page, whose = 'mine') => page.locator(`.lunara-draw-line-${whose} .lunara-draw-line-stars`).getAttribute('aria-label');
/** The scores that the browser keeps, for the films from left to right. */
const kept = async page => { await page.waitForTimeout(300); const all = await page.evaluate(() => JSON.parse(localStorage.getItem('lunara-scores')) || {}); return films.map(film => all[film.key] || 0); };
const none = films.map(() => 0);
const settle = page => page.evaluate(() => new Promise(done => setTimeout(() => requestAnimationFrame(() => requestAnimationFrame(done)), 60)));
/** How often the page draws while nobody does anything. */
const frames = async page => { await page.evaluate(() => { window.drawn = 0; }); await page.waitForTimeout(300); return page.evaluate(() => window.drawn); };

/** Bring the chart to the middle of the screen, with its posters. A click leaves the mouse where the button was, and the chart must not come under it: the poster under a mouse grows. */
async function awake(page) {
    await page.waitForSelector('.lunara-draw-line.is-on');
    await page.mouse.move(5, 5);
    await part(page, 'stage').evaluate(stage => stage.scrollIntoView({ block: 'center' }));
    await page.waitForTimeout(150);
    await settle(page);
}

/** What the canvas shows: the height of each score, from the five lines at its right edge, and the box of each poster. */
async function chart(page, list = films) {
    const seen = await page.evaluate(known => {
        const canvas = document.querySelector('.lunara-draw-line-canvas'), at = canvas.getBoundingClientRect();
        const ratio = canvas.width / at.width, data = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
        const rows = [], inks = [], boxes = {}, solid = 4;
        for (let y = 0, before = false; y < canvas.height; y++) {
            const ink = data[(y * canvas.width + canvas.width - 1) * 4 + 3] > 60; // A canvas can end in the middle of a pixel.
            if (ink && !before) { rows.push(y / ratio); inks.push(`${Math.round(y / ratio)}px rgb(${data.slice((y * canvas.width + canvas.width - 1) * 4, (y * canvas.width + canvas.width) * 4)})`); }
            before = ink;
        }
        const name = (x, y) => {
            const k = (y * canvas.width + x) * 4;
            const found = data[k + 3] > 250 && known.find(([, colour]) => Math.max(Math.abs(colour[0] - data[k]), Math.abs(colour[1] - data[k + 1]), Math.abs(colour[2] - data[k + 2])) < 20);
            return found ? found[0] : 0;
        };
        for (let y = 0; y < canvas.height - solid; y += 2) for (let x = 0; x < canvas.width - solid; x += 2) {
            const id = name(x, y);
            if (!id || name(x + solid, y) !== id || name(x, y + solid) !== id || name(x + solid, y + solid) !== id) continue;
            const box = boxes[id] = boxes[id] || [x, y, x, y];
            box[0] = Math.min(box[0], x); box[1] = Math.min(box[1], y); box[2] = Math.max(box[2], x + solid); box[3] = Math.max(box[3], y + solid);
        }
        return { left: at.left, top: at.top, width: at.width, height: at.height, rows, inks, boxes: Object.fromEntries(Object.entries(boxes).map(([id, box]) => [id, box.map(value => value / ratio)])) };
    }, list.map(film => [film.id, colours.get(film.id)]));
    same(seen.rows.length, 5, `The chart of ${page.url()} (${Math.round(seen.width)}x${Math.round(seen.height)}px) has 5 lines, from 5 stars to 1: ${seen.inks.join(', ')}`);
    const star = (seen.rows[4] - seen.rows[0]) / 4;
    const boxes = list.map(film => seen.boxes[film.id]);
    return {
        ...seen, star, boxes,
        /** Where a finger goes for a film and a score. */
        at: (i, score) => [seen.left + (boxes[i][0] + boxes[i][2]) / 2, seen.top + seen.rows[4] + (1 - score) * star],
        /** The middle of a poster. */
        on: i => [seen.left + (boxes[i][0] + boxes[i][2]) / 2, seen.top + (boxes[i][1] + boxes[i][3]) / 2],
        /** The score on which each poster stands; a poster that waits on the floor has none. */
        scores: boxes.map(box => box ? Math.max(0, Math.round((1 + (seen.rows[4] - box[3]) / star) * 2) / 2) : null)
    };
}
const stands = async (page, list) => (await chart(page, list)).scores;
/** The posters stand on these scores. The large one can hide a poster behind it, and hangs below its own score at the upper edge. */
async function sees(page, expected, message) {
    const { scores, boxes } = await chart(page), wide = boxes.map(box => box ? box[2] - box[0] : 0), large = wide.indexOf(Math.max(...wide));
    const clear = scores.map((score, i) => i === large || score === null ? null : score);
    yes(clear.filter(score => score !== null).length >= expected.length - 3, 'Most posters are clear to see');
    same(clear, expected.map((score, i) => clear[i] === null ? null : score), message);
}

/** A finger. Chromium takes real touch points; elsewhere the chart gets the same events from a script. */
async function touch(page, points, rest = 0) {
    if (engine.name() === 'chromium') {
        const session = await page.context().newCDPSession(page);
        const send = (type, touchPoints) => session.send('Input.dispatchTouchEvent', { type, touchPoints });
        await send('touchStart', [{ x: points[0][0], y: points[0][1] }]);
        if (rest) await page.waitForTimeout(rest);
        for (const [x, y] of points.slice(1)) await send('touchMove', [{ x, y }]);
        await send('touchEnd', []);
    } else {
        await page.evaluate(async ([list, wait]) => {
            const canvas = document.querySelector('.lunara-draw-line-canvas');
            const send = (type, [clientX, clientY]) => canvas.dispatchEvent(new PointerEvent(type, { bubbles: true, cancelable: true, clientX, clientY, pointerId: 7, pointerType: 'touch', isPrimary: true }));
            send('pointerdown', list[0]);
            if (wait) await new Promise(done => setTimeout(done, wait));
            for (const point of list.slice(1)) { send('pointermove', point); await new Promise(requestAnimationFrame); }
            send('pointerup', list[list.length - 1]);
        }, [points, rest]);
    }
    await settle(page);
}
/** Points between two places. A finger does not jump. */
const path_ = (from, to, steps = 6) => Array.from({ length: steps + 1 }, (_, k) => from.map((value, axis) => value + (to[axis] - value) * k / steps));

const stars = value => value === 0 ? 'no score' : value === 0.5 ? 'half a star' : value === 1 ? '1 star' : `${String(value).replace('.5', '½')} stars`;
/** What the page has to say about two lines. */
function result(mine, scores = theirs) {
    const both = mine.map((score, i) => [score, scores[i], i]).filter(([score, other]) => score && other);
    const far = both.reduce((best, [score, other, i]) => Math.abs(score - other) > best[1] ? [i, Math.abs(score - other)] : best, [0, -1]);
    const more = both.reduce((sum, [score, other]) => sum + score - other, 0) / both.length;
    return { count: `${both.filter(([score, other]) => Math.abs(score - other) <= 0.5).length} of ${both.length}`, far: far[0], more: Math.abs(more) < 0.15 ? '' : `On average, you give ${Math.abs(more).toFixed(1)} stars ${more > 0 ? 'more' : 'less'}.` };
}

/** A line that the mouse draws from the first film to the last. */
async function mouse(page, from, to = from) {
    const now = await chart(page);
    await page.mouse.move(...now.at(0, from));
    await page.mouse.down();
    await page.mouse.move(...now.at(films.length - 1, to), { steps: 24 });
    await page.mouse.up();
    await page.mouse.move(5, 5);
    await settle(page);
}

/* The parts of the test. `node tests/draw-line-browser-runtime.js finger sizes` runs only those. */
const parts = {
    async finger() {
        const { page, asked, done } = await open('/at-sea/', { width: 390, height: 844, phone: true });
        await awake(page);
        let now = await chart(page);
        same(now.scores, none, 'At the start all posters wait on the floor');
        same([await text(page, 'film'), await part(page, 'show').isDisabled(), ...await shown(page, 'theirs', 'result', 'list')], [`${films[0].name} ${films[0].year}`, true, false, false, false], 'The card shows the oldest film, and nothing tells the scores of the site');
        if (engine.name() === 'chromium') {
            const before = await page.evaluate(() => scrollY), start = now.at(6, 4.5);
            await touch(page, path_(start, [start[0], start[1] - 160], 12));
            yes(await page.evaluate(() => scrollY) > before + 80, 'A finger that moves up over an empty place moves the page');
            same(await kept(page), none, 'And gives no score');
            await awake(page);
            now = await chart(page);
        }
        const still = await page.evaluate(() => scrollY);
        const [edge, up] = now.at(0, 4);
        await touch(page, [[edge - 4, now.at(0, 1)[1]], [edge - 3, now.at(0, 2.5)[1]], [edge, up], now.at(3, 2.5), now.at(6, 5), now.at(11, 1)]);
        const mine = [4, 3.5, 3, 2.5, 3.5, 4, 5, 4, 3.5, 2.5, 2, 1];
        same(await stands(page), mine, 'One movement from the left edge lifts all posters, also those that a fast finger passes');
        same([await text(page, 'say'), await part(page, 'show').isEnabled()], ['Tap a film to change its score.', true], 'Then the line of the site can come');
        same(await kept(page), mine, 'The scores stay in this browser');

        now = await chart(page);
        let hold = now.on(4);
        await touch(page, path_(hold, [hold[0] + 6, hold[1] + now.star]));
        mine[4] = 2.5;
        same(await stands(page), mine, 'A finger that takes hold of one poster moves only that one, by as much as the finger moves');
        same(await text(page, 'film'), `${films[4].name} ${films[4].year}`, 'The card shows it');
        await touch(page, [now.at(8, 5)]);
        mine[8] = 5;
        same(await stands(page), mine, 'A tap over a film sets its score');
        now = await chart(page);
        await touch(page, path_(now.at(10, 4.5), now.at(10, 3)), 320);
        mine[10] = 3;
        same(await stands(page), mine, 'A finger that rests on the chart draws, whichever way it moves then');
        now = await chart(page);
        hold = now.on(11);
        await touch(page, path_(hold, [hold[0], hold[1] + now.star * 3]));
        mine[11] = 0;
        same([await stands(page), await text(page, 'say')], [mine, '1 film has no score. Tap it.'], 'A poster on the floor has no score');
        same(await page.evaluate(() => scrollY), still, 'The page stays where it is while a finger draws');

        // The line of the site.
        const score = result(mine), far = films[score.far];
        await part(page, 'show').click();
        await settle(page);
        await sees(page, theirs, 'Each poster goes to the score of the site');
        same([await text(page, 'count'), await text(page, 'film')], [score.count, `${far.name} ${far.year}`], 'The page counts the films on which both agree, and shows the film with the biggest gap');
        same([await rate(page), await rate(page, 'theirs')], [stars(mine[score.far]), stars(far.score)], 'The card has both scores');
        same(await text(page, 'say'), `films on which you agree with Lunara Film, give or take half a star. The biggest gap is ${far.name}. ${score.more}`.trim(), 'The page says it in words');
        same([await part(page, 'read').getAttribute('href'), await text(page, 'read'), await text(page, 'take')], [`/reviews/film-${far.id}/`, `Read the review of ${far.name}`, `“Take ${far.id}”`], 'And leads to the review of that film');
        same(await shown(page, 'show', 'theirs', 'result', 'list'), [false, true, true, true], 'The scores of the site are on the card and in a list');
        const view = await page.evaluate(() => ['card', 'stage', 'result'].map(name => document.querySelector('.lunara-draw-line-' + name).getBoundingClientRect()).map(box => box.top >= 0 && box.bottom <= innerHeight));
        same(view, [true, true, true], 'The card, the chart and the result are on one screen');
        await part(page, 'list').locator('summary').click();
        same(await page.locator('.lunara-draw-line-own').allInnerTexts(), mine.map(value => `You: ${stars(value)}`), 'The list has both scores of each film');
        await awake(page);
        now = await chart(page);
        await touch(page, [now.at(7, 1)]);
        same(await text(page, 'film'), `${films[7].name} ${films[7].year}`, 'After that a tap shows a film');
        await touch(page, path_(now.at(7, 1), now.at(3, 2)));
        same(await text(page, 'film'), `${films[3].name} ${films[3].year}`, 'And a finger moves along the films');
        await sees(page, theirs, 'It moves no poster');

        // The next visit, and a second try.
        await page.reload();
        await awake(page);
        await sees(page, theirs, 'On the next visit the result is still there');
        same([await text(page, 'count'), ...await shown(page, 'show', 'result')], [score.count, false, true], 'With its words');
        await part(page, 'again').click();
        await awake(page);
        same([await stands(page), ...await shown(page, 'show', 'result', 'theirs', 'list')], [mine, true, false, false, false], 'Draw again brings back the line of the reader, and hides the other scores');
        await touch(page, [(await chart(page)).at(11, theirs[11])]);
        mine[11] = theirs[11];
        await part(page, 'show').click();
        await settle(page);
        same(await text(page, 'count'), result(mine).count, 'A changed line counts again');
        yes(Math.max(...asked) >= 92 && Math.max(...asked) <= 342, `A phone asks for posters of the size that it shows (${Math.max(...asked)}px)`);
        await done();
    },

    async mouse() {
        const { page, done } = await open('/at-sea/');
        await awake(page);
        let now = await chart(page);
        await page.mouse.move(...now.at(5, 4));
        await settle(page);
        same([await text(page, 'film'), await kept(page)], [`${films[5].name} ${films[5].year}`, none], 'The mouse shows a film, and gives it no score');
        const grown = (await chart(page)).boxes[5];
        yes(grown[2] - grown[0] > now.boxes[5][2] - now.boxes[5][0] + 20, 'And its poster grows');
        await mouse(page, 2, 4.75);
        const mine = await stands(page);
        same(mine.map((value, i) => Math.abs(value - 2 - 2.75 * i / 11) <= 0.5), mine.map(() => true), `The mouse draws a line (${mine})`);
        now = await chart(page);
        const hold = now.on(3);
        await page.mouse.move(...hold);
        await page.mouse.down();
        await page.mouse.move(hold[0], hold[1] - now.star, { steps: 6 });
        await page.mouse.up();
        await page.mouse.move(5, 5);
        await settle(page);
        mine[3] += 1;
        same(await stands(page), mine, 'The mouse moves one poster');
        const marks = await page.locator('.lunara-draw-line-mine .lunara-draw-line-stars').boundingBox();
        await page.mouse.click(marks.x + marks.width * 0.28, marks.y + marks.height / 2);
        await page.mouse.move(5, 5);
        await settle(page);
        mine[3] = 1.5;
        same([await stands(page), await rate(page)], [mine, '1½ stars'], 'The stars on the card give half stars too');
        now = await chart(page);
        const mark = await page.evaluate(async ([touches, [x, y]]) => {
            const canvas = document.querySelector('.lunara-draw-line-canvas'), at = canvas.getBoundingClientRect(), ratio = canvas.width / at.width;
            touches.forEach(([clientX, clientY], i) => ['pointerdown', 'pointerup'].forEach(type => canvas.dispatchEvent(new PointerEvent(type, { bubbles: true, cancelable: true, clientX, clientY, pointerId: 20 + i, pointerType: 'touch', isPrimary: true }))));
            await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
            return canvas.getContext('2d').getImageData((x - at.left) * ratio, (y - at.top) * ratio, 1, 1).data[3];
        }, [[now.at(1, 1.5), now.at(3, 1.5)], now.at(2, 1.5)]);
        mine[1] = 1.5;
        same([await stands(page), mark], [mine, 0], 'Two quick taps set two scores, and leave no mark between them');

        // The keyboard.
        const range = part(page, 'range');
        await range.focus();
        for (const key of ['ArrowRight', 'ArrowRight', 'ArrowRight', 'Enter', 'Home', 'Enter', 'End']) await page.keyboard.press(key);
        same([await range.getAttribute('aria-label'), await range.getAttribute('aria-valuetext')], [`Your score for ${films[5].name}, ${films[5].year}`, '5 stars'], 'The arrow keys change the score, and Enter goes to the next film. A screen reader hears both');
        await page.getByRole('button', { name: 'Next film' }).click();
        await page.mouse.move(5, 5);
        await settle(page);
        mine.splice(3, 3, 3, 0, 5);
        same([await stands(page), await kept(page)], [mine, mine], 'The chart shows the same scores');
        same([await text(page, 'film'), await part(page, 'spoken').textContent()], [`${films[6].name} ${films[6].year}`, `${films[6].name}, ${films[6].year}. You: ${stars(mine[6])}.`], 'The buttons go from film to film');
        const at = () => page.evaluate(() => document.activeElement.className.split(' ').pop());
        await part(page, 'show').focus();
        await page.keyboard.press('Enter');
        same(await at(), 'lunara-draw-line-read', 'After Show, the keyboard goes on from the review');
        yes((await part(page, 'spoken').textContent()).startsWith(`${result(mine).count} films on which you agree`), 'And a screen reader hears the result');
        await part(page, 'again').focus();
        await page.keyboard.press('Enter');
        same(await at(), 'lunara-draw-line-range', 'After Draw again, it goes on from the stars');
        await done();
    },

    async share() {
        let { page, done } = await open('/at-sea/');
        await awake(page);
        await mouse(page, 2, 4.75);
        const friend = await stands(page);
        await part(page, 'show').click();
        await part(page, 'share').click();
        same(await text(page, 'share'), 'Copied', 'The line is ready to send');
        const sent = (await page.evaluate(() => window.sent)).split('\n'), address = sent[2];
        same([sent[0], [...sent[1]].length, address.split('#')[0]], [`Films at Sea: I agree with Lunara Film on ${result(friend).count} films.`, 12, `${site}at-sea/`], 'It says how many scores are close, with one square for each film, and where to draw');
        await done();
        for (const phone of [true, false]) {
            ({ page, done } = await open(address.replace(site, '/'), phone ? { width: 390, height: 844, phone } : {}));
            await page.waitForSelector('.lunara-draw-line.is-on');
            await settle(page);
            const top = await page.locator('.lunara-draw-line').evaluate(section => section.getBoundingClientRect().top);
            yes(top >= -1 && top < 70, `The link opens the chart (${top}px)`);
            same([await text(page, 'say'), await stands(page)], ['A friend sent you a line. Draw yours first, then see both.', none], 'The line of the friend does not show before the reader has one');
            await awake(page);
            await mouse(page, 3);
            await part(page, 'show').click();
            yes((await text(page, 'say')).endsWith(`You and your friend agree on ${result(films.map(() => 3), friend).count}.`), 'Then the page compares all three lines');
            await part(page, 'share').click();
            same((await page.evaluate(() => window.sent)).split('\n')[2] !== address, true, 'The reader sends their own line');
            await done();
        }
        ({ page, done } = await open('/at-sea/#line=zz'));
        await awake(page);
        same(await text(page, 'say'), 'Each poster stands on your score.', 'A link that makes no sense is no line');
        await done();
    },

    async store() {
        let { page, done } = await open('/director/iris-vale/', { stored: { 'lunara-lines': { 'omar-reed': [3, 3, 2], 'films-at-sea': [11, 11, 4] } } });
        await page.waitForSelector('.lunara-draw-line.is-on');
        same((await page.locator('.lunara-draw-line-more .is-drawn').allInnerTexts()).map(value => value.replace(/\s+/g, ' ')), ['Omar Reed 2 of 3'], 'A line that the reader has finished says how many scores were close');
        same(await page.locator('.lunara-archive-command-bar').count(), 0, 'The line has every film of the director, so the page needs no filters');
        await done();
        ({ page, done } = await open('/at-sea/', { stored: { 'lunara-lines': { 'films-at-sea': [11, 11, 4] }, 'lunara-scores': Object.fromEntries(films.slice(0, 11).map(film => [film.key, 4])) } }));
        await awake(page);
        same([await stands(page), await text(page, 'say'), ...await shown(page, 'result')], [films.map((film, i) => i < 11 ? 4 : 0), '1 film has no score. Tap it.', false], 'After a new review the line waits for a score of the new film');
        await done();
        ({ page, done } = await open('/at-sea/', { closed: true }));
        await awake(page);
        await mouse(page, 3);
        await part(page, 'show').click();
        same(await text(page, 'count'), result(films.map(() => 3)).count, 'A window that keeps nothing works too');
        await done();
    },

    async motion() {
        const { page, done } = await open('/at-sea/', { width: 390, height: 844, phone: true, calm: false });
        await awake(page);
        await page.waitForTimeout(900);
        const now = await chart(page);
        yes(now.boxes.some(box => box && box[3] < now.height * 0.8) && await frames(page) > 3, 'Until somebody draws, the chart shows how');
        same(await kept(page), none, 'The example gives no scores');
        await page.evaluate(() => scrollTo(0, document.documentElement.scrollHeight));
        await page.waitForTimeout(400);
        same(await frames(page), 0, 'Off the screen, nothing moves');
        await awake(page);
        const box = await part(page, 'canvas').boundingBox();
        await touch(page, path_([box.x + 34, box.y + box.height * 0.45], [box.x + box.width - 14, box.y + box.height * 0.45], 24));
        await page.waitForTimeout(1200);
        const mine = await stands(page);
        yes(mine.every(value => value === mine[0] && value), `A finger draws a level line (${mine})`);
        same(await frames(page), 0, 'A finished line rests');
        await part(page, 'show').click();
        const counts = await page.evaluate(async () => {
            const seen = new Set(), end = performance.now() + 5200, count = document.querySelector('.lunara-draw-line-count');
            while (performance.now() < end && !document.querySelector('.lunara-draw-line.is-told')) { seen.add(count.textContent); await new Promise(done => setTimeout(done, 30)); }
            return [...seen];
        });
        yes(counts.length > 2 && counts[0].startsWith('0 of 12'), `The count grows while the line comes (${counts.join(', ')})`);
        await page.waitForTimeout(1500);
        await sees(page, theirs, 'In the end every poster stands on the score of the site');
        same([await text(page, 'count'), await frames(page)], [result(mine).count, 0], 'And the chart rests');
        // A page change without a reload stops the chart, and the way back starts it again.
        await page.evaluate(async () => { const main = document.querySelector('#main'); await window.LunaraApp.destroy('navigation'); await window.LunaraApp.mount(main); });
        await awake(page);
        await page.waitForTimeout(900);
        await sees(page, theirs, 'The way back to the page shows the line again');
        same(await page.locator('.lunara-draw-line-own').count(), 12, 'And writes each score once');
        await done();
        const fresh = await open('/at-sea/', { width: 390, height: 844, phone: true, calm: false });
        await awake(fresh.page);
        await fresh.page.waitForTimeout(900);
        const held = await chart(fresh.page), lines = await part(fresh.page, 'say').evaluate(say => say.getClientRects().length && say.offsetHeight);
        await touch(fresh.page, [held.on(0)]);
        same([held.scores[0] > 0, (await kept(fresh.page))[0]], [true, held.scores[0]], 'A finger can take a poster that the example holds up. It stays where it stands');
        same([await text(fresh.page, 'say'), await part(fresh.page, 'say').evaluate(say => say.offsetHeight)], ['11 films have no score. Tap one.', lines], 'The words under the chart keep their height while a finger draws');
        await fresh.done();
    },

    /* Every size: nothing runs past the page, everything can be tapped and read, before and after the line of the site. */
    async sizes() {
        for (const [where, width, height, dense, cut = 0] of [['/at-sea/', 320, 568], ['/at-sea/', 390, 844, 2], ['/many/', 390, 844], ['/column/', 390, 844], ['/at-sea/', 844, 390], ['/director/iris-vale/', 820, 1180], ['/column/', 1440, 900], ['/director/omar-reed/', 1440, 900], ['/director/omar-reed/', 1440, 900, 1, 0.37], ['/many/', 1920, 940], ['/at-sea/', 2560, 1270, 1.5], ['/many/', 3840, 1990]]) {
            const { page, done } = await open(where, { width, height, dense, phone: width < 900 });
            const list = filmsOf(where);
            // A chart can end in the middle of a pixel.
            if (cut) await part(page, 'stage').evaluate((stage, less) => { stage.style.width = `${Math.floor(stage.getBoundingClientRect().width) - less}px`; }, cut);
            await awake(page);
            for (const phase of ['before', 'after']) {
                const name = `${where} at ${width}x${height}${cut ? ` less ${cut}px` : ''}, ${phase}`;
                const faults = await page.evaluate(() => {
                    const found = [], all = document.querySelector('.lunara-draw-line'), name = node => `${node.className || node.tagName} "${node.textContent.trim().slice(0, 30)}"`;
                    if (document.documentElement.scrollWidth > innerWidth) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                    all.querySelectorAll('button, a, input, summary').forEach(node => {
                        const box = node.getBoundingClientRect();
                        if (box.height && (box.height < 43.5 || box.width < 43.5)) found.push(`${name(node)} is ${Math.round(box.width)}x${Math.round(box.height)}px`);
                        if (box.height && (box.right > innerWidth + 1 || box.left < -1) && !node.closest('.lunara-draw-line-more')) found.push(`${name(node)} runs past the screen`); // That row moves sideways by itself.
                        if (parseFloat(getComputedStyle(node).borderRadius)) found.push(`${name(node)} has round corners`);
                    });
                    all.querySelectorAll('h2, h3, p:not(.lunara-screen-reader-text), span, small, button, a, summary').forEach(node => {
                        if (node.textContent.trim() && node.getClientRects().length && parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`${name(node)} is set in ${getComputedStyle(node).fontSize}`);
                        if (node.matches('h2, h3, p') && node.clientWidth && node.scrollWidth > node.clientWidth + 1) found.push(`${name(node)} is cut`);
                    });
                    const [chart, card] = ['stage', 'card'].map(part => document.querySelector('.lunara-draw-line-' + part).getBoundingClientRect());
                    if (chart.height > innerHeight) found.push('the chart is taller than the screen');
                    if (card.right > chart.left + 1 && card.left < chart.right - 1 && card.bottom > chart.top + 1 && card.top < chart.bottom - 1) found.push('the card covers the chart');
                    return found;
                });
                same(faults, [], name);
                const { boxes, width: wide, height: tall } = await chart(page, list);
                yes((phase === 'after' || boxes.filter(Boolean).length >= list.length - 1) && boxes.every(box => !box || (box[0] >= -1 && box[1] >= -1 && box[2] <= wide + 1 && box[3] <= tall + 1)), `${name}: the posters are on the chart`); // One film of the long list has no poster.
                if (phase === 'after') break;
                await part(page, 'range').focus();
                for (let i = 0; i < 3; i++) { await page.keyboard.press('End'); await page.keyboard.press('Enter'); }
                await part(page, 'show').click();
                await settle(page);
            }
            await done();
        }
    },

    /* Without JavaScript the page prints the chart: each poster on its score, and a link to its review. */
    async plain() {
        for (const width of [390, 1440]) {
            const { page, done } = await open('/at-sea/', { width, javaScriptEnabled: false });
            same(await shown(page, 'copy', 'canvas', 'card', 'show', 'result', 'films'), [false, false, false, false, false, true], `Without JavaScript only what works is there (${width}px)`);
            const places = await page.locator('.lunara-draw-line-films > li').evaluateAll(items => items.map(item => { const link = item.querySelector('a'), box = (item.querySelector('img') || link).getBoundingClientRect(); return [link.getAttribute('href'), Math.round(box.left), Math.round(box.bottom)]; }));
            same(places.map(([href]) => href), films.map(film => `/reviews/film-${film.id}/`), 'Each poster leads to its review');
            yes(places.every(([, left], i) => !i || left > places[i - 1][1]), 'The films stand from left to right');
            yes(places.every(([,, foot], i) => places.every(([,, other], k) => theirs[i] === theirs[k] || (foot < other) === (theirs[i] > theirs[k]))), 'A film with a higher score stands higher');
            same(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true, 'The page does not move sideways');
            await done();
        }
    }
};

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        for (const name of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts)) await parts[name]();
        console.log(`Draw your line in ${engine.name()}: ${checks} checks passed.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
