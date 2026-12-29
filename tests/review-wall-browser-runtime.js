'use strict';
/* The Review Wall in a real browser: what a reader sees on the canvas, and what a
 * finger, a mouse and a keyboard do there. The two files of the Wall and the
 * markup come from the real build (tests/review-wall-runtime.php --fixture); the
 * styles and the scripts are the shipped files. Each poster is one plain colour,
 * so a check can find it on the canvas. */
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
const uploads = fs.mkdtempSync(path.join(os.tmpdir(), 'lunara-wall-'));
const wall = JSON.parse(execFileSync('php', ['tests/review-wall-runtime.php', '--fixture', uploads], { cwd: root, encoding: 'utf8' }));
const reviews = new Map(wall.reviews.map(review => [review.id, { ...review, score: Number(review.score), year: Number(review.year) }]));
const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css', 'assets/css/lunara-review-wall.css'].map(read).join('\n');
const scripts = ['lunara-page-lifecycle', 'lunara-review-wall', 'lunara-editorial-dynamics'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');

const card = id => `<article class="lunara-review-grid-card"><h3><a href="/reviews/film-${id}/">Film ${id}</a></h3><span class="lunara-review-grid-stars" aria-label="4 out of 5">★★★★</span></article>`;
const pages = {
    '/': `<div id="primary" class="site-main lunara-front-page"><div style="height:2400px"></div>${wall.home}</div>`,
    '/reviews/': `<div id="primary" class="site-main lunara-archive-page lra lunara-review-archive-page">${wall.archive}<section class="lunara-home-section lunara-review-archive-utility"><a class="lunara-review-archive-sort-link" href="?sort=rating_desc">Highest rated</a></section><section class="lunara-home-section lunara-review-archive-shell"><div class="lunara-review-grid">${card(1)}${card(2)}${card(3)}</div></section></div>`,
    '/words/': `<div id="primary" class="site-main"><div class="wp-block-group" style="max-width:700px;margin:0 auto">${wall.block}</div></div>`
};
const classes = { '/': 'home', '/reviews/': 'post-type-archive post-type-archive-review', '/words/': 'page' };

let browser;
let checks = 0;
const same = (actual, expected, message) => { assert.deepEqual(actual, expected, message); checks++; };
const yes = (value, message) => { assert.ok(value, message); checks++; };

async function open(address, { width = 1440, height = 900, dense = 1, phone = false, calm = true, javaScriptEnabled = true, lost = false, hold = null, saves = false } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dense, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled });
    const page = await context.newPage();
    const errors = [], asked = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(saves => {
        if (saves) Object.defineProperty(navigator, 'connection', { value: { saveData: true } });
        // Where the first picture of the canvas puts each poster of the sheet, and how wide the sheet of the last one is.
        const draw = CanvasRenderingContext2D.prototype.drawImage;
        window.first = [];
        CanvasRenderingContext2D.prototype.drawImage = function (picture, ...at) {
            if (at.length === 8 && this.canvas.isConnected) {
                window.sheet = picture.naturalWidth;
                if (!document.querySelector('.lunara-review-wall.is-awake')) window.first.push([at[0] / picture.naturalWidth, at[1] / picture.naturalHeight, at[4], at[5]]);
            }
            return draw.call(this, picture, ...at);
        };
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        // The shadow of the large poster would change the colours by which the checks know the posters around it.
        Object.defineProperty(CanvasRenderingContext2D.prototype, 'shadowColor', { set() {} });
        // A link that would open says so, and the page stays.
        document.addEventListener('click', event => { const link = event.target.closest('a'); if (link) { event.preventDefault(); window.opened = link.getAttribute('href'); } });
    }, saves);
    await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.pathname.startsWith('/wp-content/uploads/lunara-wall/')) {
            asked.push(url.pathname.includes('/posters-large-') ? 'large sheet' : url.searchParams.get('w') === '560' ? 'small copy' : path.extname(url.pathname));
            if (url.searchParams.has('w')) return route.fulfill({ body: fs.readFileSync(path.join(uploads, 'lunara-wall', 'half.png')), contentType: 'image/png' });
            if (hold && !url.pathname.endsWith('.json')) await hold;
            const file = fs.readFileSync(path.join(uploads, 'lunara-wall', path.basename(url.pathname)));
            if (!url.pathname.endsWith('.json')) return route.fulfill({ body: file, contentType: url.pathname.endsWith('.webp') ? 'image/webp' : 'image/jpeg' });
            // The large posters come from this site here, because a test may not read a canvas with pictures of another one.
            return lost ? route.fulfill({ status: 404, body: '' }) : route.fulfill({ contentType: 'application/json', body: file.toString().replace('https://image.tmdb.org/', site) });
        }
        const poster = /-(\d+)\.jpg$/.exec(url.pathname);
        if (poster) return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="342" height="513"><rect width="342" height="513" fill="rgb(${reviews.get(Number(poster[1])).colour})"/></svg>` });
        if (!pages[url.pathname]) return route.abort();
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Wall</title><style>${styles}</style><style>body.lunara-has-granular-tokens .lunara-home-section{padding-block:64px}</style></head><body class="${classes[url.pathname]} lunara-has-granular-tokens"><main id="main">${pages[url.pathname]}</main><div style="height:900px"></div>${scripts}</body></html>` });
    });
    await page.goto(site + address.replace(/^\//, ''), { waitUntil: hold ? 'domcontentloaded' : 'load' }); // A page has not loaded while one of its pictures is on its way.
    return { page, asked, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

const stage = page => page.locator('.lunara-review-wall-stage');
const say = page => page.locator('.lunara-review-wall-say').textContent();
const film = page => page.locator('.lunara-review-wall-film').textContent();
const opened = page => page.evaluate(() => window.opened || '');
const settle = page => page.evaluate(() => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done))));
async function awake(page) {
    await stage(page).scrollIntoViewIfNeeded();
    await page.waitForSelector('.lunara-review-wall.is-awake');
    await page.evaluate(() => document.querySelector('.lunara-review-wall-stage').scrollIntoView({ block: 'center' }));
    await page.waitForTimeout(120); // The observer that starts the movement answers in the next frames.
    await settle(page);
}

/** The posters on the canvas, by review: the box of their colour. The soft edge of a letter or a line is not a poster. */
async function posters(page) {
    const boxes = await page.evaluate(list => {
        const canvas = document.querySelector('.lunara-review-wall-canvas');
        const ratio = canvas.width / canvas.clientWidth, floor = canvas.height - (canvas.clientWidth > 1700 ? 80 : 44) * ratio;
        const data = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
        const known = new Map(), found = {}, solid = 4;
        const name = (x, y) => {
            const at = (y * canvas.width + x) * 4, [r, g, b, a] = [data[at], data[at + 1], data[at + 2], data[at + 3]];
            if (a < 250) return 0;
            const key = (r >> 2) << 12 | (g >> 2) << 6 | b >> 2;
            if (!known.has(key)) known.set(key, (list.find(([, colour]) => Math.max(Math.abs(colour[0] - r), Math.abs(colour[1] - g), Math.abs(colour[2] - b)) < 22) || [0])[0]);
            return known.get(key);
        };
        for (let y = 0; y < floor - solid; y++) for (let x = 0; x < canvas.width - solid; x++) {
            const id = name(x, y);
            if (!id || name(x + solid, y) !== id || name(x, y + solid) !== id || name(x + solid, y + solid) !== id) continue;
            const box = found[id] = found[id] || { left: x, right: x, top: y, bottom: y };
            box.left = Math.min(box.left, x); box.right = Math.max(box.right, x + solid); box.top = Math.min(box.top, y); box.bottom = Math.max(box.bottom, y + solid);
        }
        return Object.entries(found).map(([id, box]) => ({ id: Number(id), x: (box.left + box.right) / 2 / ratio, y: (box.top + box.bottom) / 2 / ratio, left: box.left / ratio, right: box.right / ratio, top: box.top / ratio, wide: (box.right - box.left + 1) / ratio }));
    }, wall.reviews.map(review => [review.id, review.colour]));
    return new Map(boxes.map(box => [box.id, box]));
}
/** The columns from left to right, each with the values that stand in it. The large poster hides some of its neighbours, so it is not counted. */
function columns(boxes, value, picked) {
    const groups = new Map();
    for (const box of boxes.values()) {
        if (box.id === picked) continue;
        const key = value(reviews.get(box.id));
        groups.set(key, [...(groups.get(key) || []), box]);
    }
    return [...groups].map(([key, list]) => ({ key, left: Math.min(...list.map(box => box.left)), right: Math.max(...list.map(box => box.right)), list })).sort((a, b) => a.left - b.left);
}
const apart = groups => groups.every((group, i) => !i || group.left > groups[i - 1].right);
const decade = ({ year }) => year > 2023 ? String(year) : year > 2019 ? '2020–23' : year > 1989 ? `${year - year % 10}s` : 'Pre-1990';
const place = async (page, box) => { const at = await page.locator('.lunara-review-wall-canvas').boundingBox(); return [at.x + box.x, at.y + box.y]; };
const pressed = (page, order) => page.locator(`.lunara-review-wall-order [data-order=${order}]`).click();

/** A finger. Chromium takes real touch points; elsewhere the page gets the same events from a script. */
async function touch(page, points) {
    if (engine.name() === 'chromium') {
        const session = await page.context().newCDPSession(page);
        const send = (type, touchPoints) => session.send('Input.dispatchTouchEvent', { type, touchPoints });
        await send('touchStart', [{ x: points[0][0], y: points[0][1] }]);
        for (const [x, y] of points.slice(1)) await send('touchMove', [{ x, y }]);
        await send('touchEnd', []);
    } else {
        await page.evaluate(async list => {
            const canvas = document.querySelector('.lunara-review-wall-canvas');
            const send = (type, [clientX, clientY], Kind = PointerEvent) => canvas.dispatchEvent(new Kind(type, { bubbles: true, cancelable: true, clientX, clientY, pointerType: 'touch', isPrimary: true }));
            send('pointerdown', list[0]);
            for (const point of list.slice(1)) { send('pointermove', point); await new Promise(requestAnimationFrame); }
            send('pointerup', list[list.length - 1]);
            if (list.length === 1) send('click', list[0], MouseEvent);
        }, points);
    }
    await page.waitForTimeout(60);
}

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        // 1. Home on a desktop: the start.
        let { page, asked, done } = await open('/');
        same(asked, [], 'A Wall far below the screen asks for nothing');
        same([await film(page), await opened(page)], ['Film 140', ''], 'The printed card shows the newest review');
        const before = await stage(page).evaluate(box => [box.offsetHeight, document.documentElement.scrollHeight]);
        await awake(page);
        same([...new Set(asked)].sort(), ['.json', asked.includes('.jpg') ? '.jpg' : '.webp', 'large sheet'], 'Near the Wall the page asks for the list and the sheet, and for the large sheet when the posters need its pixels');
        same(await stage(page).evaluate(box => [box.offsetHeight, document.documentElement.scrollHeight]), before, 'The start moves nothing on the page');

        // 2. The three orders.
        let boxes = await posters(page);
        same([boxes.has(136), boxes.has(137), boxes.size], [false, false, 38], 'By score, 38 of 40 posters show: one review has no score and one has no poster, but a letter');
        let groups = columns(boxes, review => review.score, 140);
        same(groups.map(group => group.key), [1, 2, 2.5, 3, 3.5, 4, 4.5, 5], 'The columns go from the lowest score to the highest');
        yes(apart(groups), 'No column stands in another');
        same(await say(page), '8 reviews have 5 stars. Average score: 3.5 of 5. 1 review has no score yet.', 'The line under the Wall counts');
        await pressed(page, 'year');
        await settle(page);
        boxes = await posters(page);
        groups = columns(boxes, decade, 140);
        same([boxes.has(135), groups.map(group => group.key), apart(groups)], [false, ['Pre-1990', '1990s', '2000s', '2010s', '2020–23', '2024', '2025', '2026'], true], 'By year, the columns go from the oldest films to the newest, without the film that has no year');
        yes(groups.every(({ list }) => Math.max(...list.map(box => reviews.get(box.id).score)) === reviews.get(list.reduce((top, box) => box.top < top.top - 2 || (Math.abs(box.top - top.top) <= 2 && reviews.get(box.id).score > reviews.get(top.id).score) ? box : top).id).score), 'The best film stands on top of each column');
        await pressed(page, 'newest');
        await settle(page);
        boxes = await posters(page);
        const line = box => Math.floor(box.y / (box.wide * 1.5 + 1));
        const order = [...boxes.values()].filter(box => box.id !== 140).sort((a, b) => line(a) - line(b) || a.x - b.x).map(box => box.id);
        same(order, [...order].sort((a, b) => b - a), 'Newest first runs like a text, from left to right and down');
        await pressed(page, 'score');

        // 3. The search.
        const small = (await posters(page)).get(105).wide;
        await page.fill('.lunara-review-wall-find', 'coal');
        await page.waitForTimeout(150);
        boxes = await posters(page);
        same([...boxes.keys()].sort(), [101, 102, 103, 104, 105], 'A search for a director leaves only those films');
        yes(boxes.get(105).wide > small * 1.2, `The posters that are left are larger (${boxes.get(105).wide}px, before ${small}px)`);
        same([await say(page), await film(page)], ['5 reviews match. Average score: 4.2 of 5.', 'Film 101'], 'The line counts the matches, and the card shows the best one');
        same(await page.locator('.lunara-review-wall-names [aria-pressed=true]').allTextContents(), ['Coal'], 'The name beside the search shows that it is used');
        await page.fill('.lunara-review-wall-find', 'nothing at all');
        await settle(page);
        same([(await posters(page)).size, await say(page)], [0, 'No review matches. Try a film, a director or a year.'], 'Without a match, the posters go dark and the line says what to try');
        await page.locator('.lunara-review-wall-names button', { hasText: 'Iris Vale' }).click();
        same(await page.inputValue('.lunara-review-wall-find'), 'Iris Vale', 'A name fills the search');
        await page.locator('.lunara-review-wall-names button', { hasText: 'Iris Vale' }).click();
        await settle(page);
        same([await page.inputValue('.lunara-review-wall-find'), (await posters(page)).size], ['', 38], 'The same name again brings all posters back');

        // 4. The mouse.
        boxes = await posters(page);
        const [x, y] = await place(page, boxes.get(121));
        await page.mouse.move(x, y);
        await page.waitForTimeout(260);
        same([await film(page), await page.getAttribute('.lunara-review-wall-read', 'href'), await opened(page)], ['Film 121', '/reviews/film-121/', ''], 'The mouse on a poster shows its review');
        same(await page.locator('.lunara-review-wall-facts').textContent(), `${reviews.get(121).year} · ${reviews.get(121).director}`, 'The card says the year and the director');
        const bar = await page.locator('.lunara-review-wall-tools').boundingBox();
        // The way is one task of the page. A slow machine would hold a mouse of the test on a poster until that one counts.
        const crossed = await page.evaluate(([x, y, toX, toY]) => {
            const canvas = document.querySelector('.lunara-review-wall-canvas'), films = new Set();
            for (let part = 1 / 12, over = true; over && part <= 1; part += 1 / 12) {
                const point = { pointerType: 'mouse', clientX: x + (toX - x) * part, clientY: y + (toY - y) * part };
                over = document.elementFromPoint(point.clientX, point.clientY) === canvas;
                canvas.dispatchEvent(new PointerEvent(over ? 'pointermove' : 'pointerleave', point));
                if (over) films.add(document.querySelector('.lunara-review-wall-film').textContent);
            }
            return films.size;
        }, [x, y, bar.x + 20, bar.y + 20]);
        await page.mouse.move(bar.x + 20, bar.y + 20);
        await page.waitForTimeout(80);
        yes(crossed > 1, `The way to the buttons goes over other posters (${crossed})`);
        same(await film(page), 'Film 121', 'On its way to the buttons, the mouse does not change the review that it rested on');
        await page.mouse.click(x, y);
        same(await opened(page), '/reviews/film-121/', 'A click on a poster opens its review');
        await page.locator('.lunara-review-wall-card').click();
        same(await opened(page), '/reviews/film-121/', 'A click on the card opens it too');

        // 5. The keyboard.
        await page.locator('.lunara-review-wall-canvas').focus();
        const walk = async key => { await page.keyboard.press(key); return Number(/film-(\d+)/.exec(await page.getAttribute('.lunara-review-wall-read', 'href'))[1]); };
        const steps = [121, await walk('ArrowLeft'), await walk('ArrowLeft'), await walk('ArrowRight')].map(id => boxes.get(id).x);
        yes(steps[1] < steps[0] && steps[2] < steps[1] && steps[3] > steps[2], `The left and the right arrow go to the next film on that side (${steps.map(Math.round)})`);
        const low = await walk('ArrowDown');
        yes(boxes.get(low).y > boxes.get(await walk('ArrowUp')).y, 'The down and the up arrow go to the film below and above');
        for (let i = 0; i < 9; i++) await walk('ArrowRight');
        same(reviews.get(await walk('ArrowRight')).score, 5, 'The right arrow stops in the last column');
        same(await page.locator('.lunara-review-wall-spoken').textContent(), `${await film(page)}. ${(await page.locator('.lunara-review-wall-facts').textContent()).replace(' · ', ', ')}. 5 of 5 stars`, 'A screen reader hears the film, the year, the director and the score');
        await page.keyboard.press('Enter');
        same(await opened(page), await page.getAttribute('.lunara-review-wall-read', 'href'), 'Enter opens the review');
        await page.keyboard.press('Tab');
        same(await page.evaluate(() => document.activeElement.className), 'lunara-review-wall-button lunara-review-wall-seen', 'Tab goes on to the buttons');

        // 6. Films a reader has seen.
        await page.fill('.lunara-review-wall-find', 'film 104');
        await page.keyboard.press('Tab');
        await page.locator('.lunara-review-wall-seen').click();
        await page.fill('.lunara-review-wall-find', '');
        same([await page.getAttribute('.lunara-review-wall-seen', 'aria-pressed'), (await say(page)).split(':')[0]], ['true', 'You have seen 1 of 39 films. The best one left'], 'A film that is marked counts once, also with two reviews');
        await page.locator('.lunara-review-wall-next').click();
        same([(await say(page)).endsWith(await film(page)), await page.getAttribute('.lunara-review-wall-seen', 'aria-pressed')], [true, 'false'], 'The best film that is left comes to the card');
        await page.reload();
        await awake(page);
        yes((await say(page)).startsWith('You have seen 1 of 39 films.'), 'The browser remembers the marks');

        // 7. The page leaves and comes back, as the navigation of the theme does it.
        await pressed(page, 'year');
        await page.evaluate(async () => { const main = document.querySelector('#main'); await window.LunaraApp.destroy('navigation'); await window.LunaraApp.mount(main); });
        await awake(page);
        groups = columns(await posters(page), decade, 140);
        same([groups.length, apart(groups)], [8, true], 'A Wall that comes back stands in the order that its button shows');
        await done();

        // 8. The Reviews page on a phone.
        ({ page, done } = await open('/reviews/', { width: 390, height: 844, phone: true }));
        await awake(page);
        same([await page.locator('.lunara-review-archive-utility').isVisible(), await page.locator('.lunara-archive-command-bar').count()], [false, 0], 'The Wall takes the place of both filter bars');
        boxes = await posters(page);
        const height = await page.evaluate(() => scrollY);
        await touch(page, [await place(page, boxes.get(121))]);
        same([await film(page), await opened(page)], ['Film 121', ''], 'A tap shows the review and does not open it');
        await touch(page, [await place(page, boxes.get(121))]);
        same(await opened(page), '/reviews/film-121/', 'A second tap on the large poster opens it');
        const [left, floor] = await place(page, boxes.get(109));
        await page.evaluate(() => { window.films = new Set(); new MutationObserver(() => window.films.add(document.querySelector('.lunara-review-wall-film').textContent)).observe(document.querySelector('.lunara-review-wall-film'), { childList: true, characterData: true, subtree: true }); });
        await touch(page, Array.from({ length: 30 }, (_, i) => [left + i * (340 - left) / 30, floor]));
        yes(await page.evaluate(() => window.films.size) >= 7, 'A finger that slides across the Wall shows film after film');
        same(await page.evaluate(() => scrollY), height, 'The page stands still under a finger that slides to the side');
        yes((await page.evaluate(() => getComputedStyle(document.querySelector('.lunara-review-wall-canvas')).touchAction)).includes('pan-y'), 'A finger that moves up or down scrolls the page');
        await done();

        // 9. Every size: nothing runs past the page, and everything can be tapped and read.
        for (const [address, width, tall] of [['/', 320, 640], ['/reviews/', 390, 844], ['/', 844, 390], ['/reviews/', 820, 1180], ['/words/', 390, 844], ['/words/', 1440, 900], ['/', 1440, 900], ['/words/', 2560, 1270], ['/', 1920, 940], ['/reviews/', 2560, 1270], ['/', 3840, 1990]]) {
            ({ page, done } = await open(address, { width, height: tall, phone: width < 900 }));
            await awake(page);
            const faults = await page.evaluate(() => {
                const found = [], name = node => `${node.className || node.tagName} "${(node.textContent || node.placeholder || '').trim().slice(0, 30)}"`;
                if (document.documentElement.scrollWidth > innerWidth) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                const all = document.querySelector('.lunara-review-wall');
                all.querySelectorAll('button, a, input').forEach(node => {
                    const box = node.getBoundingClientRect();
                    if (box.height && (box.height < 44 || box.width < 44)) found.push(`${name(node)} is ${Math.round(box.width)}x${Math.round(box.height)}px`);
                    if (box.right > innerWidth + 1 || box.left < -1) found.push(`${name(node)} runs past the screen`);
                    if (parseFloat(getComputedStyle(node).borderRadius)) found.push(`${name(node)} has round corners`);
                });
                all.querySelectorAll('h2, h3, p, span, button, a, input').forEach(node => { if (parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`${name(node)} is set in ${getComputedStyle(node).fontSize}`); });
                all.querySelectorAll('input').forEach(node => { if (parseFloat(getComputedStyle(node).fontSize) < 16) found.push('the search makes an iPhone zoom in'); });
                const card = all.querySelector('.lunara-review-wall-card'), words = card.querySelector('.lunara-review-wall-take').getBoundingClientRect();
                if (words.bottom > card.getBoundingClientRect().bottom + 1) found.push('the words run out of the card');
                return found;
            });
            same(faults, [], `${address} at ${width}x${tall}`);
            const all = await posters(page);
            same([all.size, [...all.values()].every(box => box.left >= -1 && box.right <= width + 1)], [38, true], `${address} at ${width}x${tall} shows every poster`);
            const corner = await page.evaluate(() => { const box = document.querySelector('.lunara-review-wall-card'); return [box.offsetWidth, box.offsetHeight]; });
            same([...all.values()].filter(box => box.left < corner[0] && box.top < corner[1]).map(box => box.id), [], `${address} at ${width}x${tall}: no poster stands behind the card`);
            await done();
        }

        // 10. A large screen: the Wall fills it, everything on it is larger, and the posters get the pixels they need.
        const measure = async (address, options) => {
            ({ page, asked, done } = await open(address, options));
            await awake(page);
            const [x, y] = await place(page, (await posters(page)).get(121));
            await page.mouse.move(x, y);
            await page.waitForTimeout(200);
            const all = await posters(page), box = async name => page.locator(`.lunara-review-wall-${name}`).boundingBox();
            const found = { poster: all.get(105).wide, lifted: all.get(121).wide, stage: await box('stage'), card: await box('card'), head: await box('head'), act: await box('act'), tools: await box('tools'), title: await page.locator('.lunara-review-wall-film').evaluate(node => parseFloat(getComputedStyle(node).fontSize)), asked };
            await done();
            return found;
        };
        const laptop = await measure('/', { width: 1440, height: 900 }), screen = await measure('/', { width: 2560, height: 1270, dense: 1.5 });
        yes(screen.stage.width > 2560 * 0.9, `On a large screen the Wall runs from edge to edge (${screen.stage.width} of 2560px)`);
        for (const what of ['poster', 'lifted', 'title']) yes(screen[what] > laptop[what] * 1.4, `The ${what} is larger there (${screen[what]}px, on a laptop ${laptop[what]}px)`);
        yes(screen.card.width > laptop.card.width * 1.4, 'The card is larger there');
        same(Math.round(screen.act.y), Math.round(screen.tools.y), 'All buttons stand in one row');
        yes(screen.act.y + screen.act.height - screen.head.y < 1270 - 66, 'The heading, the Wall and the buttons fit on one screen, under the header');
        same((await measure('/reviews/', { width: 390, height: 844 })).asked.includes('large sheet'), false, 'A small Wall asks only for the small sheet');

        // 11. The movement: the posters travel into their columns, and stand there at once for a reader who asked for less motion.
        for (const calm of [false, true]) {
            ({ page, done } = await open('/reviews/', { calm }));
            await page.waitForSelector('.lunara-review-wall.is-awake');
            const pictures = await page.evaluate(async () => {
                const canvas = document.querySelector('.lunara-review-wall-canvas'), different = new Set(), end = performance.now() + 1800;
                while (performance.now() < end) { await new Promise(requestAnimationFrame); different.add(canvas.toDataURL('image/jpeg', 0.5)); }
                return different.size;
            });
            yes(calm ? pictures < 5 : pictures > 8, `${calm ? 'With less motion, the posters stand still' : 'The posters move'} (${pictures} different pictures)`);
            groups = columns(await posters(page), review => review.score, 140);
            same([groups.length, apart(groups)], [8, true], 'In the end each poster stands in its column');
            await done();
        }

        // 12. Without the list, and without JavaScript, the page keeps the printed card, its links and the sort bar.
        for (const [what, options] of [['the list is lost', { lost: true }], ['no JavaScript', { javaScriptEnabled: false }]]) {
            ({ page, done } = await open('/reviews/', options));
            if (options.lost) await page.waitForSelector('.lunara-review-wall.is-printed');
            same(await film(page), 'Film 140', `${what}: the card shows the newest review`);
            const shows = async name => page.locator(name).isVisible();
            same([await shows('.lunara-review-wall-read'), await shows('.lunara-review-wall-seen'), await shows('.lunara-review-wall-tools'), await shows('.lunara-review-wall-canvas'), await shows('.lunara-review-archive-utility')], [true, false, false, false, true], `${what}: only what works is there`);
            await done();
        }

        // 13. A phone starts with a small copy of the sheet, and gets the whole one after it.
        const whole = asked.includes('.jpg') ? '.jpg' : '.webp';
        ({ page, asked, done } = await open('/reviews/', { width: 390, height: 844, phone: true, javaScriptEnabled: false }));
        same(asked, ['small copy'], 'A phone that shows only the printed page gets the small copy');
        await done();
        for (const [width, copy] of [[390, 560], [1000, 1120]]) {
            ({ page, done } = await open('/reviews/', { width, height: 844, phone: true }));
            const printed = await page.locator('.lunara-review-wall-sheet').evaluate(sheet => { const box = sheet.getBoundingClientRect(), wall = sheet.closest('.lunara-review-wall-stage').getBoundingClientRect(); return [sheet.naturalWidth, box.width, box.height, box.top - wall.top]; });
            await awake(page);
            const away = await page.evaluate(([, wide, high, top]) => window.first.map(([across, down, x, y]) => Math.max(Math.abs(across * wide - x), Math.abs(down * high + top - y))), printed);
            same([printed[0], away.length, away.filter(far => far > 1.5)], [copy, 39, []], `At ${width}px each poster leaves the printed sheet from its own place`);
            await done();
        }
        let come;
        ({ page, asked, done } = await open('/reviews/', { width: 390, height: 844, phone: true, hold: new Promise(go => { come = go; }) }));
        await awake(page);
        groups = columns(await posters(page), review => review.score, 140);
        same([asked[0], [...asked].sort(), await page.evaluate(() => window.sheet), groups.length, apart(groups)], ['small copy', ['.json', whole, 'small copy'].sort(), 560, 8, true], 'The Wall does not wait for the whole sheet: all posters stand in their columns');
        come();
        await page.waitForFunction(() => window.sheet === 1120);
        same((await posters(page)).size, 38, 'Then the posters come from the whole sheet');
        await page.setViewportSize({ width: 844, height: 390 });
        await page.waitForFunction(() => document.querySelector('.lunara-review-wall-canvas').width > 700);
        await settle(page);
        same((await posters(page)).size, 38, 'All posters stay when the phone is turned');
        await done();
        ({ page, asked, done } = await open('/reviews/', { width: 390, height: 844, phone: true, saves: true }));
        await awake(page);
        same([[...asked].sort(), (await posters(page)).size], [['.json', 'small copy'], 38], 'A reader who saves data keeps the small copy');
        await done();
        console.log(`Review Wall in ${engine.name()}: ${checks} checks passed.`);
    } finally {
        await browser.close();
        fs.rmSync(uploads, { recursive: true, force: true });
    }
})().catch(error => { console.error(error); process.exit(1); });
