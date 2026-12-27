'use strict';
/* "Connect two films" in a real browser: what a reader sees on the map while the
 * words run past it, and what a finger, a mouse and a keyboard do there. The
 * list, the sheet of posters and the markup come from the real build
 * (tests/connect-films-runtime.php --fixture); the styles and the scripts are
 * the shipped files. Each poster is one plain colour, so a check can find it on
 * the canvas. */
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
const uploads = fs.mkdtempSync(path.join(os.tmpdir(), 'lunara-connect-'));
const web = JSON.parse(execFileSync('php', ['tests/connect-films-runtime.php', '--fixture', uploads], { cwd: root, encoding: 'utf8', maxBuffer: 16 * 1024 * 1024 }));
const films = new Map(web.films.map(film => [film.name, film]));
const colours = web.films.filter(film => film.colour).map(film => [film.name, film.colour]);
const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css', 'assets/css/lunara-review-single.css', 'assets/css/lunara-connect-films.css'].map(read).join('\n');
const scripts = ['lunara-page-lifecycle', 'lunara-connect-films'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');

const pages = {
    '/debrief/': ['page', `<div id="primary" class="site-main"><div style="height:2400px"></div>${web.section}</div>`],
    // A page from a cache can name a film that is no longer on the map.
    '/old/': ['page', `<div id="primary" class="site-main">${web.section.replace('data-to="tt1000108"', 'data-to="tt7777777"')}</div>`],
    '/block/': ['page', `<div id="primary" class="site-main"><div class="wp-block-group" style="max-width:700px;margin:0 auto">${web.section}</div></div>`],
    '/reviews/film-101/': ['single single-review', `<div id="primary" class="site-main lunara-review-single-page"><article>${web.ends}</article></div>`]
};

let browser;
let checks = 0;
const same = (actual, expected, message) => { assert.deepEqual(actual, expected, message); checks++; };
const yes = (value, message) => { assert.ok(value, message); checks++; };

async function open(address, { width = 1440, height = 900, dense = 1, phone = false, calm = true, javaScriptEnabled = true, lost = false } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dense, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled });
    const page = await context.newPage();
    const errors = [], asked = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => {
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        // The shadow of a large poster would change the colours by which the checks know the posters around it.
        Object.defineProperty(CanvasRenderingContext2D.prototype, 'shadowColor', { set() {} });
        Object.defineProperty(navigator, 'clipboard', { value: { writeText: async text => { window.sent = text; } } });
        Object.defineProperty(navigator, 'share', { value: async what => { window.sent = what.url; } });
        // Safari throws an error at the 101st change of the address in 30 seconds. Here every browser does.
        const change = history.replaceState, times = [];
        history.replaceState = function (...what) {
            times.push(performance.now());
            if (times.filter(time => time > performance.now() - 30000).length > 100) throw new DOMException('Too many changes of the address', 'SecurityError');
            return change.apply(this, what);
        };
        // A link that would open says so, and the page stays.
        document.addEventListener('click', event => { const link = event.target.closest('a'); if (link) { event.preventDefault(); window.opened = link.getAttribute('href'); } });
    });
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.pathname.startsWith('/wp-content/uploads/lunara-connect/')) {
            asked.push(url.pathname.includes('/posters-large-') ? 'large sheet' : url.pathname.endsWith('.json') ? 'list' : 'sheet');
            const file = fs.readFileSync(path.join(uploads, 'lunara-connect', path.basename(url.pathname)));
            if (!url.pathname.endsWith('.json')) return route.fulfill({ body: file, contentType: url.pathname.endsWith('.webp') ? 'image/webp' : 'image/jpeg' });
            // The sharp posters come from this site here, because a test may not read a canvas with pictures of another one.
            return lost ? route.fulfill({ status: 404, body: '' }) : route.fulfill({ contentType: 'application/json', body: file.toString().replace('https://image.tmdb.org/', site) });
        }
        const poster = /-(\d+)\.jpg$/.exec(url.pathname);
        if (poster) {
            const n = Number(poster[1]) - 101, colour = [70 + 60 * (n % 4), 70 + 60 * ((n >> 2) % 4), 60 + 80 * (n >> 4)];
            return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="342" height="513"><rect width="342" height="513" fill="rgb(${colour})"/></svg>` });
        }
        if (!pages[url.pathname]) return route.abort();
        const [body, main] = pages[url.pathname];
        // The header of the site stays on the screen of a desktop only.
        const header = `<header class="lunara-header" style="position:${width > 1020 ? 'fixed' : 'absolute'};inset:0 0 auto;height:67px;z-index:50;background:#050b12"></header>`;
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en" style="overflow-x:clip"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Debrief</title><style>${styles}</style></head><body class="${body} lunara-has-granular-tokens">${header}<main id="main">${main}</main><div style="height:900px"></div>${scripts}</body></html>` });
    });
    await page.goto(site + address.replace(/^\//, ''));
    return { page, asked, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

const part = (page, name) => page.locator(`.lunara-connect-films-${name}`);
const settle = page => page.evaluate(() => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done))));
/** A pause, and then two more pictures of the page: a busy machine can draw none in a short time. */
const pause = async (page, time) => { await page.waitForTimeout(time); await settle(page); };
/** Wait for a second, and then until the map stands still: the same picture 10 times in a row. A busy machine draws few pictures, so the way takes longer there. */
const rest = page => page.evaluate(async () => {
    const canvas = document.querySelector('.lunara-connect-films-canvas'), different = new Set(), start = performance.now();
    for (let before = '', equal = 0, passed = 0; (equal < 10 || passed < 1000) && passed < 20000; passed = performance.now() - start) {
        await new Promise(requestAnimationFrame);
        const now = canvas.toDataURL('image/jpeg', 0.4);
        equal = now === before ? equal + 1 : 0;
        different.add(before = now);
    }
    return different.size;
});
const answer = async page => (await part(page, 'answer').textContent()).trim();
const opened = page => page.evaluate(() => window.opened || '');
const typed = (page, name) => page.inputValue(`#connect-films-${name}`);
/** The address of the page, which follows when a choice rests. The page itself counts the time: on a busy machine a wait outside of it can end before the timer of the page. */
const address = page => page.evaluate(() => new Promise(done => setTimeout(() => {
    const url = new URL(location);
    done([url.searchParams.get('from'), url.searchParams.get('to')]);
}, 400)));
/** The films that the words name, one after the other. */
const words = page => page.locator('.lunara-connect-films-film span').allTextContents();
const thread = (from, to) => [from, ...web.threads[from][to].map(step => step[1])];

/** The section stands at the top of the screen, with the whole map in view. */
async function awake(page) {
    await page.locator('.lunara-connect-films').scrollIntoViewIfNeeded();
    await page.waitForSelector('.lunara-connect-films.is-awake');
    await page.evaluate(() => document.querySelector('.lunara-connect-films').scrollIntoView());
    await page.waitForTimeout(150); // The observers that start the light answer in the next frames.
    await settle(page);
}

/** The posters on the map, by film: the box of their colour, and how bright they are. */
async function posters(page) {
    return new Map(await page.evaluate(list => {
        const canvas = document.querySelector('.lunara-connect-films-canvas'), ratio = canvas.width / canvas.clientWidth, solid = 6;
        const data = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
        const known = new Map(), found = {};
        const name = (x, y) => {
            const at = (y * canvas.width + x) * 4, [r, g, b, a] = [data[at], data[at + 1], data[at + 2], data[at + 3]];
            if (a < 60) return '';
            const key = (r >> 2) << 12 | (g >> 2) << 6 | b >> 2;
            if (!known.has(key)) known.set(key, (list.find(([, colour]) => Math.max(Math.abs(colour[0] - r), Math.abs(colour[1] - g), Math.abs(colour[2] - b)) < 20) || [''])[0]);
            return known.get(key);
        };
        for (let y = 0; y < canvas.height - solid; y += 1) for (let x = 0; x < canvas.width - solid; x += 1) {
            const film = name(x, y);
            if (!film || name(x + solid, y) !== film || name(x, y + solid) !== film || name(x + solid, y + solid) !== film || name(x + 3, y + 3) !== film) continue;
            const box = found[film] = found[film] || { left: x, right: x, top: y, bottom: y, light: 0 };
            box.left = Math.min(box.left, x); box.right = Math.max(box.right, x + solid); box.bottom = Math.max(box.bottom, y + solid);
            box.light = Math.max(box.light, data[(y * canvas.width + x) * 4 + 3]);
        }
        return Object.entries(found).map(([film, box]) => [film, { x: (box.left + box.right) / 2 / ratio, y: (box.top + box.bottom) / 2 / ratio, left: box.left / ratio, right: box.right / ratio, top: box.top / ratio, bottom: box.bottom / ratio, wide: (box.right - box.left + 1) / ratio, light: box.light }]);
    }, colours));
}
/** Where a poster of the map stands on the screen. */
async function place(page, name) {
    const at = await part(page, 'canvas').boundingBox(), box = (await posters(page)).get(name);
    return [at.x + box.x, at.y + box.y];
}
/**
 * The films that are not where the list puts them on the whole map: as large as it fits, in the middle.
 * The line of the thread may cover a part of a poster, and a poster of the thread or a name beside it may cover all of it.
 */
async function lost(page) {
    const box = await part(page, 'canvas').boundingBox(), map = await posters(page), lit = [...map.values()].filter(one => one.light > 250);
    const right = Math.max(...web.films.map(film => film.x)) + 50, floor = Math.max(...web.films.map(film => film.y)) + 75, edge = box.width < 600 ? 4 : 20;
    const scale = Math.min((box.width - edge * 2) / right, (box.height - edge * 2) / floor), size = scale * 100;
    return web.films.filter(film => film.colour).filter(film => {
        const x = box.width / 2 + (film.x - right / 2) * scale, y = box.height / 2 + (film.y - floor / 2) * scale, seen = map.get(film.name);
        const half = size / 2 * (film.url.startsWith('/reviews/') ? 1 : 0.62) + 1.5;
        if (seen) return seen.light < 250 && (seen.left < x - half || seen.right > x + half || seen.top < y - half * 1.5 || seen.bottom > y + half * 1.5);
        return !lit.some(one => Math.abs(one.x - x) < one.wide / 2 + size + 24 && Math.abs(one.y - y) < one.wide * 0.75 + size * 1.5 + 24);
    }).map(film => film.name);
}
/** The film that stands farthest from the thread. */
async function quiet(page) {
    const map = [...await posters(page)], lit = map.filter(([, box]) => box.light > 250);
    const far = ([name, box]) => box.light > 250 || !web.threads['Amber Harbor'][name].length ? 0 : Math.min(...lit.map(([, one]) => Math.hypot(one.x - box.x, one.y - box.y)));
    return map.sort((a, b) => far(b) - far(a))[0][0];
}
const lights = async page => [...await posters(page)].filter(([, box]) => box.light > 250).map(([name]) => name).sort();

/** A finger. Chromium takes real touch points; elsewhere the page gets the same events from a script. */
async function touch(page, points, { hold = 0 } = {}) {
    if (engine.name() === 'chromium') {
        const session = await page.context().newCDPSession(page);
        const send = (type, touchPoints) => session.send('Input.dispatchTouchEvent', { type, touchPoints });
        await send('touchStart', [{ x: points[0][0], y: points[0][1] }]);
        if (hold) await page.waitForTimeout(hold);
        for (const [x, y] of points.slice(1)) await send('touchMove', [{ x, y }]);
        const during = await answer(page);
        await send('touchEnd', []);
        await pause(page, 80);
        return during;
    }
    const during = await page.evaluate(async ([list, wait]) => {
        const canvas = document.querySelector('.lunara-connect-films-canvas');
        const send = (type, [clientX, clientY], Kind = PointerEvent) => canvas.dispatchEvent(new Kind(type, { bubbles: true, cancelable: true, clientX, clientY, pointerType: 'touch', isPrimary: true }));
        send('pointerdown', list[0]);
        if (wait) await new Promise(done => setTimeout(done, wait));
        for (const point of list.slice(1)) { send('pointermove', point); await new Promise(requestAnimationFrame); }
        const text = document.querySelector('.lunara-connect-films-answer').textContent.trim();
        send('pointerup', list[list.length - 1]);
        if (list.length === 1) send('click', list[0], MouseEvent);
        return text;
    }, [points, hold]);
    await pause(page, 80);
    return during;
}

/**
 * Scroll through the section. At each place: the two large posters on the map,
 * and the step whose name, kind and words all stand free on the screen.
 */
const walk = (page, pace) => page.evaluate(async ([list, by]) => {
    const section = document.querySelector('.lunara-connect-films'), canvas = section.querySelector('canvas'), brush = canvas.getContext('2d');
    const stops = [...section.querySelectorAll('.lunara-connect-films-stop')], header = document.querySelector('.lunara-header');
    const top = section.getBoundingClientRect().top + scrollY, places = [];
    const known = (r, g, b) => (list.find(([, colour]) => Math.max(Math.abs(colour[0] - r), Math.abs(colour[1] - g), Math.abs(colour[2] - b)) < 20) || [''])[0];
    for (let y = top - 100; y < top + section.offsetHeight - innerHeight * 0.5; y += by) {
        scrollTo(0, y);
        await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
        const row = brush.getImageData(0, canvas.height >> 1, canvas.width, 1).data, large = [];
        for (let x = 0, name = '', since = 0; x <= canvas.width; x++) {
            const now = x < canvas.width && row[x * 4 + 3] > 250 ? known(row[x * 4], row[x * 4 + 1], row[x * 4 + 2]) : '';
            if (now === name) continue;
            if (name && x - since > canvas.width * 0.2) large.push(name);
            [name, since] = [now, x];
        }
        const map = canvas.getBoundingClientRect(), beside = stops[0].getBoundingClientRect().left > map.left + map.width / 2;
        const edge = beside ? (getComputedStyle(header).position === 'fixed' ? header.offsetHeight : 0) : map.bottom;
        const free = stops.findIndex(stop => { const box = stop.firstElementChild.getBoundingClientRect(); return box.top >= edge - 1 && box.bottom <= innerHeight; });
        const seen = stops.map((stop, k) => { const box = stop.firstElementChild.getBoundingClientRect(); return box.bottom > edge + 20 && box.top < innerHeight - 20 ? k : -1; }).filter(k => k >= 0);
        places.push({ large, free, seen, map: Math.round(map.top) });
    }
    return places;
}, [colours, pace]);

const long = thread('Amber Harbor', 'Hollow Coast');
/** The words and the map say the same, at every place of the scroll. */
async function follow(page, what, pace, edge) {
    const places = await walk(page, pace), names = await words(page), steps = names.slice(1).map((name, k) => [names[k], name]);
    const at = place => steps.findIndex(step => step.join() === place.large.join());
    const large = places.filter(place => place.large.length);
    same(large.filter(place => at(place) < 0).map(place => place.large), [], `${what}: two large posters are always one step of the thread, its first film on the left`);
    same(large.filter(place => !place.seen.includes(at(place))).map(place => [at(place), place.seen]), [], `${what}: the words of the step are on the screen for as long as its posters are large`);
    same(steps.map((step, k) => places.filter(place => at(place) === k && place.free === k).length * pace >= 100), steps.map(() => true), `${what}: each step stays for a while, with all of its words free`);
    const order = large.map(at).filter((k, i, all) => k !== all[i - 1]);
    same(order, steps.map((step, k) => k), `${what}: the steps come in their order`);
    const last = places.findIndex(place => place.seen.includes(steps.length));
    same([...new Set(places.slice(places.indexOf(large[0]), last).map(place => place.map))], [edge], `${what}: the map stands still until the last film comes`);
    return places;
}

/* The parts of the test. `node tests/connect-films-browser-runtime.js phone sizes` runs only those. */
const parts = {
    async desktop() {
        // 1. The start, on a desktop.
        const { page, asked, done } = await open('/debrief/');
        same(asked.includes('list'), false, 'A section far below the screen does not ask for its list');
        const tall = await page.evaluate(() => document.documentElement.scrollHeight);
        await awake(page);
        same(await page.evaluate(() => document.documentElement.scrollHeight), tall, 'The start moves nothing on the page');
        same([await words(page), await answer(page)], [long, '6 steps from Amber Harbor to Hollow Coast'], 'The printed thread stays');
        same([await lights(page), await lost(page)], [[...long].sort(), []], 'The films of the thread are lit, and every other poster stands where the list puts it');
        const map = await posters(page);

        // 2. The scroll.
        await follow(page, 'Desktop', 40, 67);

        // 3. The browser finds the same threads as PHP, with the same words.
        const found = await page.evaluate(names => {
            const [from, to] = ['from', 'to'].map(name => document.querySelector(`#connect-films-${name}`));
            const pick = (input, name) => {
                input.value = name;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
            };
            const all = {};
            for (const start of names) {
                pick(from, start);
                all[start] = {};
                for (const end of names) if (end !== start) {
                    pick(to, end);
                    const stops = [...document.querySelectorAll('.lunara-connect-films-stop')];
                    all[start][end] = stops.slice(1).map((stop, k) => [Number(stops[k].dataset.kind), stop.querySelector('.lunara-connect-films-film').textContent, stops[k].querySelector('.lunara-connect-films-words').textContent]);
                }
            }
            return all;
        }, [...films.keys()]);
        const wrong = [];
        for (const from of films.keys()) for (const to of films.keys()) if (from !== to && JSON.stringify(found[from][to]) !== JSON.stringify(web.threads[from][to])) wrong.push(`${from} to ${to}`);
        same(wrong, [], 'The browser and PHP find the same thread between any two films');

        // 4. The search.
        await awake(page);
        await page.locator('#connect-films-from').click();
        same(await page.locator('#connect-films-from-films li').count(), films.size, 'A click on a field shows all films');
        same((await page.locator('#connect-films-from-films span').allTextContents()).slice(0, 2), ['Amber Harbor', 'Amber Harbor Nights'], 'They stand in the order of the alphabet');
        await page.keyboard.type('har am');
        same([await page.locator('#connect-films-from-films span').allTextContents(), await page.getAttribute('#connect-films-from', 'aria-expanded'), await part(page, 'spoken').textContent()], [['Amber Harbor', 'Amber Harbor Nights'], 'true', '2 films'], 'The start of each word is enough, and a screen reader hears how many films match');
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('ArrowDown');
        same(await page.evaluate(() => document.getElementById(document.querySelector('#connect-films-from').getAttribute('aria-activedescendant')).querySelector('span').textContent), 'Amber Harbor Nights', 'The arrows go through the matches');
        await page.keyboard.press('Enter');
        same([await typed(page, 'from'), (await address(page))[0], (await words(page))[0], await page.locator('#connect-films-from-films').isVisible()], ['Amber Harbor Nights', 'tt1000113', 'Amber Harbor Nights', false], 'Enter takes the film: the field, the address and the thread have it');
        await page.fill('#connect-films-to', 'zzz');
        same(await page.locator('#connect-films-to-films').textContent(), 'No film with this name is on the map.', 'A name without a film says so');
        const before = await words(page);
        await page.keyboard.press('Enter');
        await page.keyboard.press('Escape');
        same([await typed(page, 'to'), await words(page), await page.locator('#connect-films-to-films').isVisible()], [before[before.length - 1], before, false], 'Escape brings the last film back');
        await page.fill('#connect-films-to', '1977');
        await page.locator('#connect-films-to-films li').click();
        same([await words(page), await address(page)], [thread('Amber Harbor Nights', 'Juniper Gate'), ['tt1000113', 'tt1000109']], 'A click on a match takes it, and a year finds a film');
        await page.fill('#connect-films-from', 'Juniper');
        await page.keyboard.press('Enter');
        same([await typed(page, 'from'), await typed(page, 'to')], ['Juniper Gate', 'Amber Harbor Nights'], 'The film of the other field changes places with it');
        await page.fill('#connect-films-to', 'lost');
        await page.keyboard.press('Enter');
        same([await answer(page), await words(page)], ['No thread runs from Juniper Gate to Lost & Found yet.', []], 'Two films without a thread say so');
        await page.fill('#connect-films-to', 'elm');
        await page.keyboard.press('Enter');
        same([await page.locator('.lunara-connect-films-secret summary').allTextContents(), await page.locator('.lunara-connect-films-secret p').isVisible()], web.threads['Juniper Gate']['Elm Quarter'].some(step => step[2] === 'She dies & nobody asks.') ? [['This note can give away the ending of Elm Quarter. Read it'], false] : [[], false], 'A note that can tell an ending waits for a click');

        // 5. The mouse on the whole map.
        await page.fill('#connect-films-from', 'amber harbor');
        await page.keyboard.press('Enter');
        await page.fill('#connect-films-to', 'hollow');
        await page.keyboard.press('Enter');
        await page.evaluate(() => document.activeElement.blur());
        await awake(page);
        let [x, y] = await place(page, 'Old Mill');
        await page.mouse.move(x, y);
        await pause(page, 120);
        same([await answer(page), await typed(page, 'to'), await words(page), (await address(page))[1]], ['1 step from Amber Harbor to Old Mill', 'Old Mill', long, 'tt1000108'], 'The mouse on a film tries the thread to it');
        yes((await posters(page)).get('Old Mill').wide > map.get('Old Mill').wide * 2, 'The film under the mouse is large');
        const field = await page.locator('.lunara-connect-films-title').boundingBox();
        await page.mouse.move(field.x + 10, field.y + 10);
        await pause(page, 80);
        same([await answer(page), await typed(page, 'to')], ['6 steps from Amber Harbor to Hollow Coast', 'Hollow Coast'], 'When the mouse leaves, the chosen thread comes back');
        await page.mouse.click(x, y);
        same([await words(page), await address(page)], [thread('Amber Harbor', 'Old Mill'), ['tt1000101', 'tt2000001']], 'A click takes the thread');

        // 6. The mouse on a large poster. While the words start to run, it rests on a film: a browser sends a
        // move for a mouse that rests, and that move can arrive before the first picture of the new place.
        await page.fill('#connect-films-to', 'hollow');
        await page.keyboard.press('Enter');
        await page.evaluate(([x, y]) => {
            const stop = document.querySelectorAll('.lunara-connect-films-stop')[2];
            scrollBy(0, stop.getBoundingClientRect().top - innerHeight * 0.23 - 60);
            document.elementFromPoint(x, y).dispatchEvent(new PointerEvent('pointermove', { pointerType: 'mouse', clientX: x, clientY: y, bubbles: true }));
        }, [x, y]);
        await pause(page, 100);
        same([await answer(page), await typed(page, 'to')], ['6 steps from Amber Harbor to Hollow Coast', 'Hollow Coast'], 'When the words run, a mouse that rests on a film gives the thread back');
        const at = await part(page, 'canvas').boundingBox();
        await page.mouse.click(at.x + at.width * 0.75, at.y + at.height / 2);
        same(await opened(page), '/reviews/film-105/', 'A click on a large poster opens its review');

        // 7. Two other films, and a link to share.
        await part(page, 'share').click();
        same([await page.evaluate(() => window.sent), await part(page, 'share').textContent()], [`${site}debrief/?from=tt1000101&to=tt1000108#connect-films`, 'The link is copied'], 'The link to share names both films and opens the section');
        await part(page, 'act').locator('.lunara-connect-films-other').click();
        await pause(page, 150);
        const pair = await words(page);
        yes(web.pairs.some(([from, to]) => from === pair[0] && to === pair[pair.length - 1]), 'The button brings a pair that the critic’s words connect');
        yes(Math.abs(await page.evaluate(() => document.querySelector('.lunara-connect-films').getBoundingClientRect().top) - 67) < 2, 'At the end of the thread, it also goes back to the start of the section');

        // 8. The page leaves and comes back, as the navigation of the theme does it.
        await page.evaluate(async () => { const main = document.querySelector('#main'); await window.LunaraApp.destroy('navigation'); await window.LunaraApp.mount(main); });
        await awake(page);
        await page.fill('#connect-films-to', 'old mill');
        await page.keyboard.press('Enter');
        same((await words(page)).slice(-1), ['Old Mill'], 'A section that comes back works again');
        await done();
    },

    // A phone: the map stands above the words, and a finger pulls the thread.
    async phone() {
        const { page, done } = await open('/debrief/', { width: 390, height: 844, phone: true });
        await awake(page);
        same(await lights(page), [...long].sort(), 'On a phone the films of the thread are lit');
        const places = await follow(page, 'Phone', 30, 0);
        same([places[places.length - 1].large, await lights(page)], [[], [...long].sort()], 'After the last film the whole map comes back');
        await awake(page);
        await page.evaluate(() => scrollBy(0, document.querySelector('.lunara-connect-films-map').getBoundingClientRect().top - 160));
        await settle(page);
        const first = await quiet(page);
        await touch(page, [await place(page, first)]);
        same([await words(page), await address(page)], [thread('Amber Harbor', first), ['tt1000101', films.get(first).key]], 'A tap on a film takes the thread to it');
        const goal = await quiet(page), count = web.threads['Amber Harbor'][goal].length;
        const [from, end] = [await place(page, first), await place(page, goal)], height = await page.evaluate(() => scrollY);
        const during = await touch(page, Array.from({ length: 24 }, (none, i) => [from[0] + (end[0] - from[0]) * i / 23, from[1] + (end[1] - from[1]) * i / 23]), { hold: 240 });
        same([during, await words(page)], [`${count} step${count > 1 ? 's' : ''} from Amber Harbor to ${goal}`, thread('Amber Harbor', goal)], 'A finger pulls the thread, and the film under it stays when it leaves');
        same(await page.evaluate(() => scrollY), height, 'The page stands still under a finger that pulls the thread');
        if (engine.name() === 'chromium') {
            await touch(page, Array.from({ length: 20 }, (none, i) => [from[0], from[1] + 40 - i * 9]), { hold: 100 });
            await pause(page, 200);
            yes(await page.evaluate(() => scrollY) > height + 80, 'A finger that moves up scrolls the page');
            same(await words(page), thread('Amber Harbor', goal), 'It leaves the thread as it is');
        }
        await done();
    },

    // The posters travel to their places, and the light runs along the thread.
    async movement() {
        const { page, done } = await open('/debrief/', { calm: false });
        await page.locator('.lunara-connect-films').scrollIntoViewIfNeeded();
        await page.waitForSelector('.lunara-connect-films.is-awake');
        await page.evaluate(() => document.querySelector('.lunara-connect-films').scrollIntoView());
        const pictures = await rest(page);
        yes(pictures > 12, `The posters move (${pictures} different pictures)`);
        same(await lights(page), [...long].sort(), 'In the end the films of the thread are lit');

        // A reader turns the wheel, and the mouse rests on a film of the map: no browser tells the page about it.
        await page.mouse.move(...await place(page, 'Old Mill'), { steps: 4 });
        await page.waitForFunction(() => document.querySelector('.lunara-connect-films-answer').textContent.includes('Old Mill'));
        const whole = (await posters(page)).size, eye = await page.evaluate(() => scrollY);
        for (let k = 0; k < 6; k++) { await page.mouse.wheel(0, 100); await pause(page, 30); }
        await page.waitForFunction(() => document.querySelector('.lunara-connect-films-answer').textContent.includes('Hollow Coast'), null, { timeout: 5000 }).catch(() => {});
        await rest(page);
        same([await answer(page), (await posters(page)).size < whole / 2], ['6 steps from Amber Harbor to Hollow Coast', true], 'The camera goes with the words, also when the mouse rests on a film');
        await page.mouse.move(5, 5);
        await page.evaluate(top => scrollTo(0, top), eye);
        await rest(page);
        await page.evaluate(() => document.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true })));
        await page.locator('.lunara-connect-films-ask .lunara-connect-films-other').evaluate(button => button.click());
        await page.waitForTimeout(2200);
        same([await words(page), await address(page)], [long, [null, null]], 'New links wait while a finger is on the glass');
        await page.evaluate(() => {
            document.dispatchEvent(new PointerEvent('pointerup', { bubbles: true }));
            window.dimmest = 1;
            new MutationObserver(() => { document.querySelectorAll('.lunara-connect-films-stop').forEach(stop => { window.dimmest = Math.min(window.dimmest, getComputedStyle(stop).opacity); }); }).observe(document.querySelector('.lunara-connect-films-stops'), { childList: true });
        });
        await page.waitForTimeout(1000);
        same([(await words(page)).join() !== long.join(), await page.evaluate(() => window.dimmest > 0)], [true, true], 'They come after the finger has left, and never from nothing: Safari on an iPhone gives up a tap when a hidden link comes into view');
        await done();
    },

    // Every size: nothing runs past the page, everything can be tapped and read, and the map shows every film.
    async sizes() {
        for (const [address, width, height, dense] of [['/debrief/', 320, 640], ['/debrief/', 390, 844, 2], ['/block/', 390, 844], ['/debrief/', 844, 390], ['/debrief/', 820, 1180], ['/block/', 1440, 900], ['/debrief/', 1920, 940], ['/debrief/', 2560, 1270, 1.5], ['/debrief/', 3840, 1990]]) {
            const what = `${address} at ${width}x${height}`;
            const { page, done } = await open(address, { width, height, dense: dense || 1, phone: width < 900 });
            await awake(page);
            await page.evaluate(() => { const map = document.querySelector('.lunara-connect-films-map').getBoundingClientRect(); if (map.bottom > innerHeight) scrollBy(0, map.bottom - innerHeight); });
            await settle(page);
            const faults = () => page.evaluate(() => {
                const found = [], name = node => `${node.className || node.tagName} "${(node.textContent || node.value || '').trim().slice(0, 30)}"`;
                if (document.documentElement.scrollWidth > innerWidth) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                const all = document.querySelector('.lunara-connect-films');
                all.querySelectorAll('button, a, input, summary, li[role=option]').forEach(node => {
                    const box = node.getBoundingClientRect();
                    if (box.height && (box.height < 43.5 || box.width < 44)) found.push(`${name(node)} is ${Math.round(box.width)}x${Math.round(box.height)}px`);
                    if (box.right > innerWidth + 1 || box.left < -1) found.push(`${name(node)} runs past the screen`);
                });
                all.querySelectorAll('h2, h3, p, span, b, i, small, label, button, a, input, summary').forEach(node => { if (node.textContent.trim() && parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`${name(node)} is set in ${getComputedStyle(node).fontSize}`); });
                all.querySelectorAll('input').forEach(node => { if (parseFloat(getComputedStyle(node).fontSize) < 16) found.push('the search makes an iPhone zoom in'); });
                all.querySelectorAll('h2, h3, p, summary').forEach(node => { if (node.scrollWidth > node.clientWidth + 1 && node.clientWidth) found.push(`${name(node)} is cut`); });
                return found;
            });
            same(await faults(), [], what);
            same([await lights(page), await lost(page)], [[...long].sort(), []], `${what}: the map shows the thread and every other film`);
            await page.fill('#connect-films-to', 'a');
            same(await faults(), [], `${what}, with its matches`);
            await done();
        }
    },

    // Without the list, and without JavaScript, the thread stands there as words.
    async printed() {
        for (const [what, options] of [['the list is lost', { lost: true }], ['no JavaScript', { javaScriptEnabled: false }]]) {
            const { page, done } = await open('/debrief/', options);
            await page.locator('.lunara-connect-films').scrollIntoViewIfNeeded();
            if (options.lost) await page.waitForSelector('.lunara-connect-films.is-printed');
            same([await words(page), await answer(page)], [long, '6 steps from Amber Harbor to Hollow Coast'], `${what}: the thread is there as words`);
            same(await Promise.all(['ask', 'map', 'act'].map(name => part(page, name).isVisible())), [false, false, false], `${what}: nothing is there that can not work`);
            await done();
        }
        const { page, done } = await open('/old/');
        await awake(page);
        same([await words(page), await typed(page, 'to')], [thread(...web.pairs[0]), web.pairs[0][1]], 'A page from a cache that names a lost film shows a pair of the list');
        await done();
    },

    // The end of a review: three films, each with the line of its thread.
    async review() {
        for (const [width, height, phone] of [[320, 640, true], [390, 844, true], [1440, 900, false], [3840, 1990, false]]) {
            const { page, done } = await open('/reviews/film-101/', { width, height, phone });
            const ends = await page.evaluate(() => {
                const box = node => node.getBoundingClientRect(), all = document.querySelector('.lunara-review-leads'), rows = [...all.querySelectorAll('li a')];
                return {
                    wide: document.documentElement.scrollWidth <= innerWidth,
                    targets: [...all.querySelectorAll('a')].filter(node => box(node).height < 43.5).map(node => `${node.textContent.trim()} ${box(node).height}`),
                    small: [...all.querySelectorAll('h3, a, span')].filter(node => node.textContent.trim() && parseFloat(getComputedStyle(node).fontSize) < 13).map(node => node.className),
                    beside: box(rows[0]).top === box(rows[2]).top,
                    rings: rows.map(row => [...row.querySelectorAll('i')].filter(node => box(node).width >= 8).length),
                    names: rows.map(row => row.querySelector('.lunara-review-leads-film').textContent)
                };
            });
            const steps = ends.names.map(name => web.threads['Amber Harbor'][name].length);
            same([ends.wide, ends.targets, ends.small, ends.beside, ends.rings], [true, [], [], width > 900, steps], `The end of a review at ${width}x${height}: each line shows the steps of its thread`);
            if (!phone) await page.locator('.lunara-review-leads a').first().click();
            else await page.locator('.lunara-review-leads a').first().tap();
            const link = new URL(await opened(page));
            same([link.searchParams.get('from'), link.searchParams.get('to'), link.hash], ['tt1000101', films.get(ends.names[0]).key, '#connect-films'], 'A line opens its thread');
            await done();
        }
    }
};

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        for (const name of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts)) await parts[name]();
        console.log(`Connect two films in ${engine.name()}: ${checks} checks passed.`);
    } finally {
        await browser.close();
        fs.rmSync(uploads, { recursive: true, force: true });
    }
})().catch(error => { console.error(error); process.exit(1); });
