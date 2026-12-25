'use strict';
/* The headlines of the Journal in a real browser: complete words and a whole picture on
 * every screen, the turn of each headline while a reader scrolls, the mouse and the keys,
 * the search, the stories, the change from a headline to its article, a quick reader, a
 * page without the script, and the bar of WordPress. The markup comes from the real code
 * (tests/journal-headlines-runtime.php --fixture); the styles and the scripts are the
 * shipped files, in the order of the live pages. Each picture has a magenta disc at the
 * point that must stay in view. */
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { isDeepStrictEqual } = require('node:util');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || undefined;

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const made = JSON.parse(execFileSync('php', ['tests/journal-headlines-runtime.php', '--fixture'], { cwd: root, encoding: 'utf8', maxBuffer: 1e7 }));
const css = (...files) => files.map(file => read(`assets/css/${file}.css`)).join('\n');
const styles = Object.fromEntries(Object.entries({ home: ['home', 'home-modules'], journal: ['journal', 'journal-archive', 'journal-single'], utility: ['utility', 'page-canvas'] }).map(([kind, [route, ...own]]) => [kind,
    css('lunara-block-canvas', 'lunara-base', `generated/style-${route}`, 'lunara-granular-tokens', 'lunara-shell-non-portal', ...own.map(name => 'lunara-' + name), `generated/guardrails-${route}`, 'lunara-editorial-cinema', 'lunara-headlines')]));
// The header as on the live pages: on a computer it stays, on a phone it goes with the page. And the bar of WordPress for a person who is logged in.
const around = `:root{--lf-header-height:66px}.lunara-header{position:absolute;z-index:99;inset:var(--bar,0px) 0 auto;height:67px;background:#07111d}@media(min-width:1021px){.lunara-header{position:fixed}}body{margin:0}#main{margin-top:67px}.around{padding:40px 5vw}
    #wpadminbar{position:absolute;z-index:999;inset:0 0 auto;height:46px;background:#222}.admin-bar{--bar:46px;margin-top:46px!important}html:has(.admin-bar){--wp-admin--admin-bar--height:46px}@media(min-width:783px){#wpadminbar{position:fixed;height:32px}.admin-bar{--bar:32px;margin-top:32px!important}html:has(.admin-bar){--wp-admin--admin-bar--height:32px}}`;
const scripts = ['lunara-page-lifecycle', 'lunara-headlines'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');
const early = `<script>${read('assets/js/lunara-headlines-change.js')}</script>`;

let browser;
let checks = 0;
const faults = []; // One run tells every fault: the engine of Safari runs on GitHub only.
const yes = (value, message) => { if (value) checks++; else faults.push(message); };
const same = (actual, expected, message) => yes(isDeepStrictEqual(actual, expected), `${message}: ${JSON.stringify(actual)}, not ${JSON.stringify(expected)}`);

/** The copy of a picture that the image server sends: in the width that the page asks for. */
function picture(url, white) {
    const [width, height, x, y] = made.pictures[path.basename(url.pathname)], wide = Math.min(width, Number(url.searchParams.get('w')) || width);
    return `<svg xmlns="http://www.w3.org/2000/svg" width="${wide}" height="${Math.round(wide * height / width)}" viewBox="0 0 ${width} ${height}"><rect width="${width}" height="${height}" fill="${white ? '#fff' : '#3a5a6a'}"/>${white ? '' : `<circle cx="${x * width}" cy="${y * height}" r="${Math.min(width, height) * .06}" fill="#f0f"/>`}</svg>`;
}

async function open(address, { width = 1440, height = 900, dense = 1, phone = width < 900 && height > 500, touch = phone, calm = false, javaScriptEnabled = true, white = false, editor = false, saver = false, colors = null, letters = 100, from = browser } = {}) {
    const context = await from.newContext({ viewport: { width, height }, deviceScaleFactor: dense, hasTouch: touch, isMobile: touch, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled, ...(colors ? { forcedColors: colors } : {}) });
    const page = await context.newPage(), errors = [], asked = [], slow = { gate: Promise.resolve() }; // A test can hold the pictures back.
    page.setDefaultTimeout(8000);
    // A busy browser can leave out the movement of a page change, and says so. The page is there all the same.
    page.on('pageerror', error => { if (!/^Transition was (aborted|skipped)/.test(error.message)) errors.push(error.message); });
    await page.addInitScript(data => {
        if (data) Object.defineProperty(navigator, 'connection', { value: { saveData: true } });
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        addEventListener('lunara:page:mount', () => { window.ready = true; });
    }, saver);
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (/\.jpg$/.test(url.pathname)) {
            asked.push(path.basename(url.pathname));
            return slow.gate.then(() => route.fulfill({ contentType: 'image/svg+xml', body: picture(url, white) })).catch(() => 0);
        }
        if (url.pathname === made.looks[0]) {
            asked.push('looks');
            return route.fulfill({ json: made.looks[1], headers: { 'access-control-allow-origin': '*' } });
        }
        const [kind, html] = made.pages[url.pathname + (url.searchParams.has('story') ? url.search : '')] || ['wp-singular page', '<div id="primary"><h1>Another page</h1></div>'];
        const looks = styles[/^home/.test(kind) ? 'home' : /journal/.test(kind) ? 'journal' : 'utility'], has = /class="lunara-headlines /.test(html);
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Journal</title><style>${around}${looks}html{font-size:${letters}%}</style>${has ? early : ''}${/id="lunara-journal-opening"/.test(html) ? '<link rel="expect" href="#lunara-journal-opening" blocking="render">' : ''}</head><body class="${kind}${editor ? ' admin-bar logged-in' : ''}">${editor ? '<div id="wpadminbar"></div>' : ''}<header class="lunara-header"></header><main id="main" class="site-main">${html}</main><footer class="lunara-site-footer around">Lunara Film</footer>${scripts}</body></html>` });
    });
    await page.goto('https://example.test' + address);
    if (javaScriptEnabled) await page.waitForFunction(() => window.ready);
    return { page, asked, slow, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

const SCREENS = [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 768], [1440, 900], [1920, 940], [2560, 1270], [3840, 1990]];
/** The engine of Safari is slow on GitHub, and its time there is short. It gets the screens of phones and of one computer. */
const some = sizes => engine.name() === 'webkit' ? sizes.filter(([width]) => [320, 390, 844, 1440].includes(width)) : sizes;
const at = page => new URL(page.url()).pathname;
/** Do some work for each member of a list, 3 at a time. */
async function each(list, act) {
    const rest = [...list];
    await Promise.all([1, 2, 3].map(async () => { while (rest.length) { const one = rest.shift(); await act(...one).catch(error => faults.push(`${one.join(' ')}: ${error.message}`)); } }));
}
/** Go to a place of the page, and wait until the page has drawn it. */
const go = (page, y) => page.evaluate(top => new Promise(done => { scrollTo({ top, behavior: 'instant' }); requestAnimationFrame(() => requestAnimationFrame(() => requestAnimationFrame(done))); }), y);
/** The headline that is bright in a part of the page: its place in the list, when its picture is the one that shows. A picture comes when it is ready. */
const bright = (page, part = '.lunara-headlines') => page.evaluate(async name => {
    const stage = document.querySelector(name), lines = [...stage.querySelectorAll('.lunara-headlines-line')], shots = [...stage.querySelector('.lunara-headlines-screen').querySelectorAll('.lunara-headlines-picture')];
    const look = () => {
        const on = lines.flatMap((line, n) => line.classList.contains('is-on') ? [n] : []), seen = shots.flatMap((shot, n) => shot.classList.contains('is-on') ? [n] : []);
        const high = shots.map(shot => Number(getComputedStyle(shot).zIndex) || 0), first = Math.max(...high) === 0 && on[0] === 0; // The picture that comes lies on the one that goes.
        return on.length === 1 && String(on) === String(seen) && (first || high.every((one, n) => n === on[0] || one < high[on[0]])) ? on[0] : `lines ${on}, pictures ${seen}, heights ${high}`;
    };
    const line = lines.findIndex(one => one.classList.contains('is-on'));
    for (let tries = 0; tries < 120 && look() !== line; tries++) await new Promise(done => requestAnimationFrame(done));
    return look();
}, part);
/** Scroll until a headline has its turn. */
const turn = (page, n) => page.evaluate(async k => {
    const line = document.querySelectorAll('.lunara-headlines-line')[k];
    for (let y = 0; y < document.documentElement.scrollHeight && !line.classList.contains('is-on'); y += 40) {
        scrollTo({ top: y, behavior: 'instant' });
        await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
    }
}, n);
/** The pixels of a part of the screen, for a function that runs in the page. */
async function pixels(page, [x, y, width, height], read, ...with_) {
    const shot = (await page.screenshot({ scale: 'css' })).toString('base64');
    return page.evaluate(async ([data, box, act, more]) => {
        const image = new Image(), pen = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
        image.src = 'data:image/png;base64,' + data;
        await image.decode();
        pen.canvas.width = image.width;
        pen.canvas.height = image.height;
        pen.drawImage(image, 0, 0);
        const dots = pen.getImageData(...box).data;
        return (0, eval)(`(${act})`)((left, top) => [...dots.slice((top * box[2] + left) * 4, (top * box[2] + left) * 4 + 3)], ...more);
    }, [shot, [x, y, width, height].map(Math.round), String(read), with_]);
}
/** Wait until the page stands still. */
const rest = page => page.evaluate(() => new Promise(done => { let last = -1, still = 0; const look = () => { still = scrollY === last ? still + 1 : 0; last = scrollY; if (still > 8) done(); else requestAnimationFrame(look); }; look(); }));
/** Wait until something is true in the page. */
const until = (page, test, ...with_) => page.waitForFunction(test, ...with_);

/** How many pixels of a disc are in a box of the screen. */
async function disc(page, box) {
    const shot = (await page.screenshot({ scale: 'css' })).toString('base64');
    return page.evaluate(async ([data, [x, y, width, height]]) => {
        const image = new Image(), pen = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
        image.src = 'data:image/png;base64,' + data;
        await image.decode();
        pen.canvas.width = image.width;
        pen.canvas.height = image.height;
        pen.drawImage(image, 0, 0);
        const { data: dots } = pen.getImageData(x, y, width, height);
        let count = 0;
        for (let i = 0; i < dots.length; i += 4) if (dots[i] > 90 && dots[i + 2] > 90 && dots[i + 1] < dots[i] * .45) count++;
        return count;
    }, [shot, box.map(Math.round)]);
}

const parts = {
    /* Every page on every screen: the words are complete, large enough and easy to hit, and the picture has its place. */
    async layout() {
        const pages = ['/journal/', '/journal/?story=ada-coal', '/', '/a-home/', '/a-page/', '/journal/article-120/', '/journal/article-124/', '/journal/article-126/', '/journal/article-140/', '/journal/article-142/'];
        await each(some(SCREENS).flatMap(([width, height]) => pages.map(address => [width, height, address])), async (width, height, address) => {
            const { page, done } = await open(address, { width, height, calm: true });
            same(await page.evaluate(() => {
                const say = [], wide = document.documentElement.clientWidth, box = node => node.getBoundingClientRect(), beside = innerWidth / innerHeight >= 1.1;
                const past = (innerWidth - wide) / 2; // A scroll bar that takes a place of its own: a list goes on under it, and as far past the other side.
                const what = node => `"${node.textContent.trim().slice(0, 24)}"`;
                if (document.documentElement.scrollWidth > wide) say.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                document.querySelectorAll('.lunara-headlines').forEach(stage => {
                    if (Math.abs(box(stage).left + past) > 1 || Math.abs(box(stage).right - wide - past) > 1) say.push(`a list is ${Math.round(box(stage).width)}px wide, from ${Math.round(box(stage).left)}px`);
                    const write = document.createTreeWalker(stage, NodeFilter.SHOW_TEXT);
                    while (write.nextNode()) {
                        const text = write.currentNode, node = text.parentElement;
                        if (!text.data.trim() || !node.checkVisibility() || node.closest('.lunara-headlines-screen, .screen-reader-text, .lunara-trailer-module')) continue;
                        const range = document.createRange();
                        range.selectNodeContents(text);
                        const words = range.getBoundingClientRect();
                        if (parseFloat(getComputedStyle(node).fontSize) < 13) say.push(`${what(node)} is small`);
                        if (words.left < 15 || words.right > wide - 15) say.push(`${what(node)} comes to the edge of the screen`);
                        if (beside && node.closest('.lunara-headlines-line, h1') && !node.closest('.is-words, .is-trailer') && words.right > wide * .53) say.push(`${what(node)} goes ${Math.round(100 * words.right / wide)}% over the picture`);
                    }
                    stage.querySelectorAll('.lunara-headlines-words, h1, h2, .lunara-index-month li span').forEach(node => {
                        if (!node.checkVisibility()) return;
                        const looks = getComputedStyle(node);
                        if (node.scrollWidth > node.clientWidth + 1 && looks.display !== 'inline') say.push(`${what(node)} is cut`);
                        if (looks.webkitLineClamp !== 'none' || looks.textOverflow === 'ellipsis' || looks.overflow === 'hidden') say.push(`${what(node)} can be cut`);
                    });
                    stage.querySelectorAll('a, summary, button, input:not([type="hidden"])').forEach(node => { if (node.checkVisibility() && box(node).height < 43.5) say.push(`${what(node)} is hard to hit: ${Math.round(box(node).height)}px`); });
                    [...stage.querySelectorAll('.lunara-headlines-line')].forEach((line, n, all) => { if (n && box(line).top < box(all[n - 1]).bottom - 1) say.push(`${what(line)} lies on the one before`); });
                    const screen = stage.querySelector('.lunara-headlines-screen'), shot = screen && screen.querySelector('.is-on');
                    if (!shot) return;
                    if (Math.abs(box(screen).width - innerWidth) > 1) say.push('the picture has not the width of the screen');
                    if (beside ? Math.abs(box(shot).right - wide - past) > 1 : box(shot).height > innerHeight * .63) say.push(beside ? 'the picture ends before the screen' : 'the picture is too high');
                    if (!beside && box(stage.querySelector('.lunara-headlines-lists')).top < box(screen).bottom - 1) say.push('words lie on the picture');
                });
                const opening = document.querySelector('.lunara-journal-opening:not(.is-words, .is-trailer)');
                if (opening && beside && innerHeight > 600 && Math.abs(box(opening).bottom - Math.max(innerHeight, box(opening.querySelector('.lunara-headlines-lists')).bottom)) > 2) say.push(`the picture of the article ends at ${Math.round(box(opening).bottom)}px of ${innerHeight}px`);
                if ([...document.querySelectorAll('.is-home .lunara-headlines-deck')].some(node => node.checkVisibility())) say.push('Home has a line under a headline');
                const last = [...document.querySelectorAll('.lunara-headlines:is(.is-page, .is-end, .is-index)')].pop();
                if (last && Math.abs(box(document.querySelector('footer')).top - box(last).bottom) > 1) say.push('a strip stands between the last list and the footer');
                return say;
            }), [], `${address} at ${width}x${height}`);
            await done();
        });
    },

    /* The point that an editor chose stays in view, for a picture of each kind. */
    async faces() {
        const free = (width, height) => width / height >= 1.1 ? [width * .5, 0, width * .5, height] : [0, 0, width, height * .63];
        await each(some([[390, 844], [768, 1024], [844, 390], [1440, 900], [1920, 940]]), async (width, height) => {
            for (const id of [120, 121, 122, 126, 140, 145]) {
                const { page, done } = await open(`/journal/article-${id}/`, { width, height, calm: true });
                await page.evaluate(() => document.querySelector('.lunara-journal-opening img').decode());
                yes(await disc(page, free(width, height)) > 60, `Article ${id} at ${width}x${height}: the face is in view`);
                await done();
            }
            const { page, done } = await open('/journal/', { width, height, calm: true });
            const all = await page.evaluate(() => [...document.querySelector('.lunara-headlines-screen').children].map((shot, n) => shot.matches('.is-words') ? 0 : n + 1).filter(Boolean).map(n => n - 1));
            for (const n of all) {
                await turn(page, n);
                same(await bright(page), n, `The headline ${n} at ${width}x${height} has its turn`);
                yes(await disc(page, free(width, height)) > 60, `The headline ${n} at ${width}x${height}: the face is in view`);
            }
            await done();
        });
    },

    /* While a reader scrolls, each headline has its turn: from the first to the last one, and it is on the screen then. */
    async turns() {
        const lists = [['/journal/', '.is-page'], ['/journal/?story=ada-coal', '.is-page'], ['/', '.is-home'], ['/a-page/', '.is-block'], ['/journal/article-120/', '.is-end'], ['/journal/article-124/', '.is-end']];
        await each(some([[390, 844], [768, 1024], [844, 390], [1440, 900], [2560, 1270]]).flatMap(([width, height]) => lists.map(list => [width, height, ...list])).concat([[844, 390, '/journal/', '.is-page', 150]]), async (width, height, address, part, letters = 100) => { // The last one has a reader with large letters.
            const { page, done } = await open(address, { width, height, letters, calm: true });
            const found = await page.evaluate(async name => {
                const stage = document.querySelector('.lunara-headlines' + name), lines = [...stage.querySelectorAll('.lunara-headlines-line')], say = [], turns = [];
                const header = document.querySelector('.lunara-header'), beside = innerWidth / innerHeight >= 1.1, step = innerHeight / 14;
                const list = stage.querySelector('.lunara-headlines-lists'), end = document.documentElement.scrollHeight - innerHeight;
                for (let y = 0; ; y = Math.min(end, y + step)) {
                    scrollTo({ top: y, behavior: 'instant' });
                    await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
                    const box = list.getBoundingClientRect(), on = lines.findIndex(line => line.classList.contains('is-on'));
                    if (box.top < innerHeight && box.bottom > 0 && turns[turns.length - 1] !== on) turns.push(on);
                    const top = Math.max(getComputedStyle(header).position === 'fixed' ? header.getBoundingClientRect().bottom : 0, beside ? 0 : stage.querySelector('.lunara-headlines-screen').getBoundingClientRect().bottom - 22);
                    const seen = lines.flatMap((line, n) => { const words = line.querySelector('.lunara-headlines-words').getBoundingClientRect(); return Math.min(words.bottom, innerHeight) - Math.max(words.top, top) >= Math.min(words.height, 30) * .5 ? [n] : []; });
                    if (seen.length && !seen.includes(on)) say.push(`at ${Math.round(y)}px the headline ${on} is bright, and the screen shows ${seen}`);
                    if (y >= end) break;
                }
                return { say, turns, count: lines.length };
            }, part);
            same(found.say, [], `${address} at ${width}x${height}: the bright headline is on the screen`);
            same(found.turns, Array.from({ length: found.count }, (one, n) => n), `${address} at ${width}x${height}: each headline has its turn, one after the other`);
            await done();
        });
    },

    /* The last movement of a reader decides: a scroll, a mouse, a key or a tap. */
    async hands() {
        const { page, done } = await open('/journal/', { calm: true });
        const line = n => page.locator('.is-page .lunara-headlines-line a').nth(n);
        const under = (x, y) => page.evaluate(([left, top]) => [...document.querySelectorAll('.is-page .lunara-headlines-line')].findIndex(one => one.contains(document.elementFromPoint(left, top))), [x, y]);
        await go(page, 700);
        const read = await bright(page), next = await line(read + 1).boundingBox(), place = [next.x + 34, next.y + 14].map(Math.round); // Here the next headline comes under a mouse that rests.
        await go(page, 300);
        const first = await bright(page);
        const box = await line(first + 1).boundingBox();
        await page.mouse.move(box.x + 30, box.y + 10);
        await page.mouse.move(box.x + 34, box.y + 14);
        await until(page, n => document.querySelectorAll('.lunara-headlines-line')[n].classList.contains('is-on'), first + 1);
        same(await bright(page), first + 1, 'The headline under a mouse is bright, with its picture');
        await page.mouse.move(...place);
        await go(page, 700);
        same(await under(...place), read + 1, `The mouse rests on the headline after the headline ${read}`);
        await page.evaluate(([x, y]) => document.elementFromPoint(x, y).dispatchEvent(new PointerEvent('pointermove', { bubbles: true, pointerType: 'mouse', clientX: x, clientY: y })), place); // Safari says that something else is under the mouse.
        same(await bright(page), read, 'A page that scrolls under a mouse that rests: the scroll decides');
        await done();

        // The keys, also in a narrow window. There the picture stands above the headlines.
        for (const [width, height] of [[1440, 900], [600, 800]]) {
            const { page, done } = await open('/journal/', { width, height, touch: false });
            await page.locator('.is-page .lunara-headlines-line a').first().focus();
            for (const key of ['Tab', 'Tab', 'Tab', 'Tab', 'Tab', 'Tab', 'Shift+Tab', 'Shift+Tab', 'Shift+Tab', 'Shift+Tab', 'Shift+Tab']) {
                await page.keyboard.press(key);
                await rest(page);
                const [focus, seen] = await page.evaluate(() => {
                    const lines = [...document.querySelectorAll('.is-page .lunara-headlines-line')], box = document.activeElement.getBoundingClientRect(), screen = document.querySelector('.lunara-headlines-screen').getBoundingClientRect();
                    return [lines.findIndex(one => one.contains(document.activeElement)), box.top >= Math.max(document.querySelector('.lunara-header').getBoundingClientRect().bottom, innerWidth > innerHeight ? 0 : screen.bottom) && box.bottom <= innerHeight];
                });
                same([await bright(page), seen], [focus, true], `At ${width}px, after ${key}: the headline ${focus} has the focus. It is bright, and it is on the screen`);
            }
            await page.mouse.wheel(0, 900);
            await rest(page);
            yes(await bright(page) > 1, `At ${width}px a scroll by hand decides again`);
            await done();
        }

        const back = await open('/journal/', { calm: true }), hidden = [];
        await back.page.evaluate(() => { const month = [...document.querySelectorAll('.lunara-index-month[open] summary')].pop(); month.scrollIntoView({ block: 'end', behavior: 'instant' }); month.focus({ preventScroll: true }); });
        let count = 0;
        for (let more = true; more; count++) {
            await back.page.keyboard.press('Shift+Tab');
            await rest(back.page);
            const place = await back.page.evaluate(() => { const own = document.activeElement; return own.closest('.is-index') && [own.tagName, own.textContent.trim().slice(0, 20), Math.round(own.getBoundingClientRect().top - document.querySelector('.lunara-header').getBoundingClientRect().bottom)]; });
            more = Boolean(place);
            if (more && place[2] < 0) hidden.push(place);
        }
        yes(count > 5, 'The keys go back through the long list');
        same(hidden, [], 'The header lies on nothing that has the focus');
        await back.done();

        const pocket = await open('/journal/', { width: 390, height: 844, calm: true });
        await pocket.page.evaluate(() => document.addEventListener('click', event => event.preventDefault()));
        await pocket.page.locator('.lunara-headlines-line a').nth(2).tap();
        same(await bright(pocket.page), 2, 'A tap makes its headline bright, so its picture comes with it');
        await pocket.done();
    },

    /* Only the pictures that a reader can see soon are fetched. */
    async loads() {
        const shots = page => page.evaluate(() => [...document.querySelector('.lunara-headlines-screen').children].map(shot => shot.classList.contains('is-near')));
        const phone = await open('/journal/', { width: 390, height: 844 });
        same((await shots(phone.page)).filter(Boolean).length, 2, 'On a phone the first picture and the next one are there');
        yes(!phone.asked.includes('looks'), 'A phone does not ask for the pictures of the long list');
        await go(phone.page, 900);
        yes((await shots(phone.page)).filter(Boolean).length > 2, 'The others come one after the other');
        await phone.done();
        const desk = await open('/journal/');
        await until(desk.page, () => [...document.querySelector('.lunara-headlines-screen').children].every(shot => shot.classList.contains('is-near')));
        checks++; // A mouse can go to any headline at once.
        await desk.done();
        const saver = await open('/journal/', { saver: true });
        await saver.page.waitForTimeout(900);
        same((await shots(saver.page)).filter(Boolean).length, 2, 'A reader who saves data gets only the next ones');
        await saver.done();
        const late = await open('/journal/', { width: 390, height: 844, calm: true }), on = () => late.page.evaluate(() => ['.lunara-headlines-line', '.lunara-headlines-picture'].map(name => [...document.querySelectorAll(`.is-page ${name}`)].findIndex(one => one.classList.contains('is-on'))));
        await late.page.evaluate(() => document.querySelector('.lunara-headlines-picture img').decode());
        let free;
        late.slow.gate = new Promise(done => { free = done; });
        await turn(late.page, 3);
        await late.page.waitForTimeout(150);
        same(await on(), [3, 1], 'On a slow line the last picture that is there stays until the next one comes');
        await turn(late.page, 1);
        free();
        await until(late.page, () => document.querySelectorAll('.is-page .lunara-headlines-picture img')[3].complete);
        await late.page.evaluate(() => document.querySelectorAll('.is-page .lunara-headlines-picture img')[3].decode());
        await late.page.waitForTimeout(100);
        same(await on(), [1, 1], 'A picture that comes too late does not show');
        await turn(late.page, 3);
        same(await bright(late.page), 3, 'It shows when the reader is there again');
        await late.done();
    },

    /* The search answers with each letter. */
    async search() {
        for (const [width, height] of [[1440, 900], [390, 844]]) {
            const { page, done } = await open('/journal/', { width, height, calm: true });
            const field = page.locator('.lunara-index-search input[type="search"]');
            const seen = () => page.evaluate(() => ({ lines: [...document.querySelectorAll('.lunara-index-month li')].filter(line => line.checkVisibility()).map(line => line.querySelector('span').textContent), marks: [...new Set([...document.querySelectorAll('.lunara-index-month mark')].map(mark => mark.textContent))], counts: [...document.querySelectorAll('.lunara-index-month:not([hidden]) summary span')].reduce((sum, one) => sum + Number(one.textContent), 0), says: document.querySelector('.lunara-index-found').checkVisibility() ? document.querySelector('.lunara-index-found [role="status"]').textContent : '', months: [...document.querySelectorAll('.lunara-index-month')].map(month => month.hidden ? 'gone' : month.open ? 'open' : 'closed') }));
            const before = await seen();
            yes(before.months.includes('open') && before.months.includes('closed') && before.lines.length >= 20 && before.lines.length < before.counts && before.counts === await page.locator('.lunara-index-month li').count(), `At ${width}px the newest headlines are open`);
            await field.fill('Bjorn');
            same(await seen().then(now => [now.lines, now.marks, now.says]), [['Björn Ek Says No to a Sequel'], ['Björn'], '1 headline'], 'A name without its accent finds the headline');
            await field.fill('coal NEXT');
            same(await seen().then(now => [now.lines, now.marks, now.counts]), [['Coal’s Next Film Has a Name'], ['Coal', 'Next'], 1], 'Two words find what has both, in any letters, and a month counts what it has');
            await field.fill('old news');
            same(await seen().then(now => [now.lines, now.months.filter(month => month !== 'gone')]), [['Old News From a Festival'], ['open']], 'A month that was closed opens for what it has');
            await field.fill('oal');
            same(await seen().then(now => [now.lines, now.says]), [[], 'No headline has these words.'], 'A part inside of a word finds nothing, and the page says so');
            await field.fill('coals');
            same(await seen().then(now => now.lines), ['Coal’s Next Film Has a Name'], 'An apostrophe is not needed');
            await field.fill('');
            same(await seen(), { ...before, marks: [], says: '' }, 'Without words the list is as before');

            // The list gets shorter, and the field stays under the eyes of the reader.
            const place = () => field.evaluate(node => Math.round(node.getBoundingClientRect().top));
            await field.blur();
            await go(page, await field.evaluate(node => scrollY + node.getBoundingClientRect().top - innerHeight * .4));
            const was = await place();
            await field.focus();
            await rest(page);
            const start = await place();
            if (width > 800) same(start, was, 'On a computer the field opens where it is');
            for (const letter of 'zzz') {
                await page.keyboard.type(letter);
                await rest(page);
                same(await place(), start, `At ${width}px the field stays at its place`);
            }
            if (width < 800) { // The keyboard of a phone takes half of the screen, and on a small one a headline lies where the field was.
                for (const [words, found] of [['se', true], ['z', false]]) {
                    await field.fill('');
                    await field.blur();
                    await go(page, await field.evaluate(node => scrollY + node.getBoundingClientRect().top - 500));
                    const box = await field.boundingBox();
                    await page.touchscreen.tap(Math.round(box.x + 90), Math.round(box.y + box.height / 2));
                    await rest(page);
                    same([await field.evaluate(node => node === document.activeElement), Math.abs(await place() - 14) < 2, new URL(page.url()).pathname], [true, true, '/journal/'], 'A finger opens the field, and the field goes to the top');
                    for (const letter of words) {
                        await page.keyboard.type(letter);
                        await rest(page);
                        same([Math.abs(await place() - 14) < 2, await page.evaluate(() => [...document.querySelectorAll('.lunara-index-month li')].some(line => line.checkVisibility() && line.getBoundingClientRect().bottom < 380))], [true, found], `The letter ${letter}: the field stays there, and the first match stands above the keyboard`);
                    }
                }
            }
            await field.fill('Bjorn');
            await field.evaluate(node => node.form.reset()); // Safari does this in a page that comes back.
            same(await field.inputValue(), 'Bjorn', 'The words stay when the browser empties the field');

            // A reader opens an article and comes back: the words, the open months and the place are the same.
            const link = words => page.locator('.lunara-index-month a', { hasText: words }).first();
            const state = async () => ({ ...await seen(), words: await field.inputValue() }), top = () => page.evaluate(() => scrollY);
            for (const [words, title] of [['sequel', 'Sequel 36'], ['', 'Old News From a Festival']]) {
                await field.fill(words);
                if (!words) await page.locator('.lunara-index-month', { hasText: title }).locator('summary').click();
                await link(title).scrollIntoViewIfNeeded();
                await rest(page);
                const left = await state(), was = await top();
                await link(title).evaluate(node => node.click());
                await page.waitForURL(/article-\d+\/$/);
                await page.goBack();
                await until(page, () => window.ready);
                same(await state(), left, `At ${width}px a reader finds the list as it was: ${words || 'an old month'}`);
                await until(page, y => Math.abs(scrollY - y) < 3, was);
                checks++; // And the page stands at the same place.
            }

            await field.fill('harbor');
            const button = page.locator('.lunara-index-found button');
            yes((await button.boundingBox()).height >= 44, 'The way to the whole search is easy to hit');
            await Promise.all([page.waitForURL(/\?q=harbor/), button.click()]);
            same(page.url(), 'https://example.test/search/?q=harbor', 'It asks the site for the articles');
            await done();
        }
    },

    /* The names of the stories, and the pictures beside the long list. */
    async stories() {
        const { page, asked, done } = await open('/journal/', { calm: true });
        const name = page.locator('.lunara-index-names a').first(), index = page.locator('.is-index');
        same(await name.evaluate(link => link.firstChild.data.trim()), 'Ada Coal', 'A story has its name on the page');
        yes(!asked.includes('looks'), 'Its picture is not there before a reader comes near');
        await name.scrollIntoViewIfNeeded();
        await name.hover();
        await until(page, () => document.querySelector('.is-index .lunara-headlines-picture.is-on img[src*="tank-wide"]'));
        await index.evaluate(async node => { // A mouse that crosses some lines.
            for (const one of [...[...node.querySelectorAll('.lunara-index-month a')].slice(1, 9), node.querySelector('.lunara-index-search')]) {
                one.dispatchEvent(new PointerEvent('pointerover', { bubbles: true, pointerType: 'mouse' }));
                await new Promise(done => setTimeout(done, 8));
            }
            await new Promise(done => setTimeout(done, 200));
        });
        same(await index.evaluate(node => node.querySelectorAll('.lunara-headlines-picture').length), 1, 'It changes no picture');
        const row = page.locator('.lunara-index-month a', { hasText: 'Björn Ek' });
        await row.hover();
        await until(page, () => document.querySelector('.is-index .lunara-headlines-picture.is-words.is-on')?.textContent.includes('Björn Ek said no.'));
        same(await index.evaluate(node => node.querySelectorAll('.lunara-headlines-picture.is-on').length), 1, 'A mouse that rests on a line shows its picture, or its first words');
        same(asked.filter(one => one === 'looks').length, 1, 'All these pictures come from one file');
        yes(await index.evaluate(node => { const a = node.querySelector('.lunara-headlines-picture.is-on p').getBoundingClientRect(), b = [...node.querySelectorAll('.lunara-index-month li span')].map(one => one.getBoundingClientRect().right); return a.left > Math.max(...b); }), 'They do not lie on the headlines');
        await Promise.all([page.waitForURL(/story=ada-coal/), name.click()]);
        await until(page, () => window.ready);
        same(await page.evaluate(() => [document.querySelector('h1:not(.screen-reader-text)').textContent, document.querySelectorAll('.is-thread .lunara-headlines-line').length]), ['Ada Coal', 4], 'A name opens the story');
        const way = () => page.evaluate(() => { const thread = document.querySelector('.is-thread'), parts = [...thread.children], box = thread.getBoundingClientRect(); return [Number(getComputedStyle(thread).getPropertyValue('--way')), parts.findIndex(part => part.classList.contains('is-on')), parts.map(part => (part.getBoundingClientRect().top - box.top) / box.height)]; });
        let [gold, on] = await way();
        same([gold, on], [0, 0], 'The gold line starts at the first part');
        const last = await page.evaluate(() => document.querySelector('.is-page').getBoundingClientRect().height);
        for (let y = 100; y < last && on < 2; y += 60) { await go(page, y); [gold, on] = await way(); }
        const places = (await way())[2];
        yes(on === 2 && Math.abs(gold - places[2]) < .06, `It goes as far as the reader is: ${gold} for ${places[2]}`);
        await go(page, last);
        same((await way()).slice(0, 2), [1, 3], 'And it is complete at the end');
        await done();
    },

    /* From a headline to its article and back: the picture stays. Safari before 26.2 does not say where a reader goes, so there only a tap tells it. */
    async change() {
        for (const [width, height] of [[1440, 900], [390, 844]]) {
            const { page, done } = await open('/journal/', { width, height });
            const older = width < 900;
            await page.addInitScript(old => {
                if (old && 'PageSwapEvent' in window) Object.defineProperty(PageSwapEvent.prototype, 'activation', { value: null });
                addEventListener('pagehide', () => { window.moved = undefined; }); // A browser can bring a page back as it was.
                addEventListener('pagereveal', event => {
                    const change = event.viewTransition;
                    const say = () => { window.moved = [...new Set(document.getAnimations().map(one => one.effect.pseudoElement).filter(Boolean))].map(name => name.replace('::view-transition-', '')).concat([...(change.types || [])]); };
                    if (change) change.ready.then(say, () => { window.moved = []; });
                    else window.moved = [];
                });
            }, older);
            await page.goto('https://example.test/journal/');
            await until(page, () => window.ready);
            const plays = await page.evaluate(() => 'onpagereveal' in window && 'onpageswap' in window);
            /** Go from one page to another, and see what moves. A busy browser can leave a movement out, so it has 5 tries. */
            const move = async (from, act, to, message) => {
                for (let tries = 0; tries < 5; tries++) {
                    if (at(page) !== from) {
                        await page.goto('https://example.test' + from);
                        await until(page, () => window.ready);
                        await page.waitForTimeout(150 * tries);
                    }
                    await act();
                    await page.waitForURL('https://example.test' + to);
                    await until(page, () => window.ready);
                    if (!plays) return [];
                    const moved = await (await until(page, () => window.moved)).jsonValue();
                    if (moved.length) return moved;
                    if (tries < 4) await page.goto('https://example.test/another/');
                }
                throw new Error(`${message}: nothing moved in 5 tries`);
            };
            const link = page.locator('.is-page .lunara-headlines-line a').first();
            const there = await move('/journal/', () => link.click(), '/journal/article-120/', 'From a headline');
            const back = await move('/journal/article-120/', () => page.evaluate(() => { history.back(); }), '/journal/', 'Back to the headlines');
            if (plays) {
                for (const [way, moved] of older ? [['There', there]] : [['There', there], ['Back', back]]) {
                    same(['group(lunara-lead)', 'new(lunara-lead)', 'group(lunara-words)', 'new(lunara-words)', 'lunara-headlines'].filter(one => !moved.includes(one)), [], `${way}, at ${width}px, the picture stays and the words change`);
                    yes(!moved.includes('old(lunara-lead)'), `${way}, at ${width}px, the picture never changes its light`);
                }
            }
            await until(page, () => ![...document.querySelectorAll('*')].some(node => node.style?.viewTransitionName)); // After a change no element keeps a name.
            await page.goto('https://example.test/journal/');
            await until(page, () => window.ready);
            await go(page, await page.evaluate(() => document.querySelector('.lunara-index-month').getBoundingClientRect().top - 200));
            await move('/journal/', () => page.locator('.lunara-index-month a').first().click(), '/journal/article-120/', 'From the long list');
            same(await page.locator('h1').textContent(), 'Ada Coal Builds a "Harbor" in a Studio', 'A line of the long list opens its article too');
            await done();
        }
    },

    /* A reader who does not wait for the end of a change: a finger, and a mouse. */
    async quick() {
        for (const [width, height] of [[390, 844], [1440, 900]]) {
            if (width < 900 && engine.name() !== 'chromium') continue; // Only there a test can touch the glass.
            const { page, done } = await open('/journal/', { width, height });
            const glass = width < 900 && await page.context().newCDPSession(page), touch = (type, ...where) => glass.send('Input.dispatchTouchEvent', { type, touchPoints: where.length ? [{ x: where[0], y: where[1] }] : [] });
            const tap = (x, y) => glass ? Promise.all([touch('touchStart', x, y), touch('touchEnd')]) : page.mouse.click(x, y);
            await page.addInitScript(() => addEventListener('pagereveal', event => {
                const change = event.viewTransition, say = plays => () => { window.plays = plays; };
                if (change) { change.ready.then(say(true), say(false)); change.finished.then(say(false), say(false)); } else window.plays = false;
            }));
            const targets = { // A tap during a change does what it does at another time.
                '<details><summary>A month</summary></details>': () => document.querySelector('#target details').open,
                '<input type="search">': () => document.activeElement.matches('#target input'),
                '<a href="/another/">Another page</a>': () => location.pathname === '/another/'
            };
            for (const [target, test] of Object.entries(targets)) {
                await page.goto('https://example.test/journal/');
                await until(page, () => window.ready);
                const line = await page.locator('.is-page .lunara-headlines-line a').first().boundingBox();
                await tap(line.x + 40, line.y + 30);
                await page.waitForURL('**/journal/article-120/');
                await until(page, () => window.ready && (window.plays !== undefined || !('onpagereveal' in window)));
                await page.evaluate(html => document.body.insertAdjacentHTML('beforeend', `<style>#target :is(a, summary, input){position:fixed;z-index:999;left:20px;bottom:20px;box-sizing:border-box;width:200px;height:60px}</style><div id="target">${html}</div>`), target);
                await tap(70, height - 44);
                await until(page, test);
                checks++;
            }
            await done();
        }
    },

    /* A reader without the script, and one who wants no movement. */
    async still() {
        const { page, done } = await open('/journal/', { javaScriptEnabled: false });
        same(await page.evaluate(() => [...document.querySelectorAll('.is-page .lunara-headlines-line a')].filter(link => getComputedStyle(link).opacity !== '1').length), 0, 'Without the script every headline is bright');
        same(await page.evaluate(() => [...document.querySelector('.lunara-headlines-screen').children].filter(shot => getComputedStyle(shot).display !== 'none' && getComputedStyle(shot).opacity === '1').length), 1, 'And the first picture is there');
        const old = page.locator('.lunara-index-month:not([open]) summary').first();
        await old.click();
        yes(await page.locator('.lunara-index-month').evaluateAll(months => months.every((month, n) => month.open || n > 0)), 'A month opens with a tap');
        await done();
        const small = await open('/journal/', { width: engine.name() === 'webkit' ? 1031 : 1021, height: 700, javaScriptEnabled: false }); // The smallest screen where the header stays. The engine of Safari does not count its scroll bar.
        same(await small.page.evaluate(() => { scrollTo({ top: 500, behavior: 'instant' }); return [document.querySelector('.lunara-headlines-screen'), document.querySelector('.lunara-header')].map(node => Math.round(node.getBoundingClientRect()[node.matches('header') ? 'bottom' : 'top'])); }), [67, 67], 'The picture stands under the header, also before the script is there');
        await small.done();
        if (engine.name() === 'chromium') { // Playwright has these colors only there.
            const own = await open('/journal/', { colors: 'active' });
            same(await own.page.evaluate(() => [...document.querySelectorAll('.is-page .lunara-headlines-line a')].filter(link => getComputedStyle(link).opacity !== '1').length), 0, 'With the colors of the reader every headline is bright');
            await own.done();
        }
        const paper = await open('/journal/', { calm: true });
        await paper.page.emulateMedia({ media: 'print' });
        same(await paper.page.evaluate(() => [...document.querySelectorAll('.is-page .lunara-headlines-line a')].filter(link => getComputedStyle(link).opacity !== '1').length), 0, 'On paper every headline is bright');
        await paper.done();
        const lights = await open('/journal/article-145/', { calm: true });
        same(await lights.page.evaluate(() => getComputedStyle(document.querySelector('.lunara-trailer-title')).textAlign), 'center', 'The title of a trailer stands over the middle of its picture');
        await lights.page.evaluate(() => document.body.classList.add('lunara-cinema-reading-mode'));
        await until(lights.page, () => Number(getComputedStyle(document.querySelector('.lunara-headlines.is-end')).opacity) < .3);
        checks++; // "Dim Lights" also dims the headlines after the text.
        await lights.done();
        const calm = await open('/journal/', { calm: true });
        same(await calm.page.evaluate(() => [...document.querySelectorAll('.lunara-headlines *')].filter(node => getComputedStyle(node).transitionDuration.split(',').some(time => parseFloat(time) > 0)).length), 0, 'A reader who wants no movement gets none');
        await calm.done();
    },

    /* The bar of WordPress, another size of the window, and a page that a browser brings back. */
    async frame() {
        for (const [width, height, top, phoneTop] of [[1440, 900, 99], [820, 1180, 32], [390, 844, 0]]) {
            const { page, done } = await open('/journal/', { width, height, editor: true, calm: true });
            await go(page, 900);
            same(await page.evaluate(() => Math.round(document.querySelector('.lunara-headlines-screen').getBoundingClientRect().top)), phoneTop ?? top, `At ${width}px the picture stands under the bar of WordPress and the header`);
            await done();
        }
        for (const [width, height] of [[1440, 900], [390, 844]]) {
            const { page, done } = await open('/journal/', { width, height, calm: true });
            await go(page, 900);
            const top = () => page.evaluate(() => Math.round(document.querySelector('.lunara-headlines-screen').getBoundingClientRect().top)), before = await top();
            await page.evaluate(() => document.body.classList.add('lunara-search-open'));
            same(await top(), before, `At ${width}px the picture stays in its place while the search of the site is open`);
            await done();
        }
        if (engine.name() === 'chromium') { // A scroll bar that takes a place of its own. A page must not move to the side beside it.
            const bars = await engine.launch({ headless: true, executablePath, ignoreDefaultArgs: ['--hide-scrollbars'] });
            try {
                for (const address of ['/journal/', '/', '/a-page/', '/journal/article-120/']) {
                    const { page, done } = await open(address, { from: bars });
                    same(await page.evaluate(() => { scrollTo({ left: 60, behavior: 'instant' }); return [innerWidth > document.documentElement.clientWidth, scrollX]; }), [true, 0], `${address} beside a scroll bar`);
                    await done();
                }
            } finally { await bars.close(); }
        }
        const grows = await open('/journal/', { width: 960, height: 1000, touch: false, calm: true });
        await grows.page.locator('.lunara-index-month a').nth(3).hover();
        await grows.page.waitForTimeout(200);
        yes(!grows.asked.includes('looks'), 'A window that is too narrow for the pictures of the long list does not ask for them');
        await grows.page.setViewportSize({ width: 1440, height: 900 });
        await until(grows.page, () => document.querySelector('.is-index .lunara-headlines-picture.is-on'));
        checks++; // When it gets wide, they come.
        await grows.done();
        const { page, done } = await open('/journal/', { width: 390, height: 844, calm: true });
        await go(page, 500);
        await page.setViewportSize({ width: 844, height: 390 });
        await page.waitForTimeout(100);
        same(await page.evaluate(async () => {
            const stage = document.querySelector('.lunara-headlines'), lines = [...stage.querySelectorAll('.lunara-headlines-line')], seen = new Set();
            for (let y = 0; y < stage.offsetHeight; y += 40) {
                scrollTo({ top: y, behavior: 'instant' });
                await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
                seen.add(lines.findIndex(line => line.classList.contains('is-on')));
            }
            return [...seen];
        }), [0, 1, 2, 3, 4, 5, 6, 7], 'A phone that turns gives each headline its turn again');
        await done();
    },

    /* The Customizer changes the ground of the list on Home at once, and shows the colors that the page has after a save. */
    async preview() {
        const start = async saved => {
            const seen = await open('/', { calm: true });
            await seen.page.evaluate(sheets => {
                for (const [id, textContent] of sheets) document.head.append(Object.assign(document.createElement('style'), { id, textContent })); // The order of the live page.
                window.choose = {};
                window.wp = { customize: (id, act) => act({ bind: run => { window.choose[id] = run; } }) };
            }, [['lunara-editorial-surface-customizer', made.tones[saved]], ['last', css('lunara-headlines')]]);
            await seen.page.addScriptTag({ content: read('assets/js/lunara-customizer-preview.js') });
            return seen;
        };
        const colors = page => page.evaluate(() => [...document.querySelectorAll('.lunara-headlines.is-home, .lunara-headlines.is-home *')].map(node => { const { color, backgroundColor } = getComputedStyle(node); return `${node.className.replace(' is-near', '')}: ${color} on ${backgroundColor}`; })); // The pictures come near one after another, at any time.
        const wanted = {};
        for (const tone of ['dark', 'ivory']) {
            const { page, done } = await start(tone);
            wanted[tone] = await colors(page);
            await done();
        }
        yes(wanted.dark.filter((one, n) => one !== wanted.ivory[n]).length > 5, 'A light ground has other colors than a dark one');
        for (const [saved, ...steps] of [['dark', 'ivory', 'dark', 'ivory'], ['ivory', 'dark', 'ivory', 'dark']]) {
            const { page, done } = await start(saved);
            for (const tone of steps) {
                await page.evaluate(ground => window.choose.lunara_home_surface_journal_headlines(ground), tone);
                same(await colors(page), wanted[tone], `Saved as ${saved}, then ${tone}: the preview has the colors of the page`);
            }
            await done();
        }
    },

    /* From one picture to another one: no hard edge stands between them. */
    async seams() {
        const { page, done } = await open('/journal/');
        const kinds = await page.evaluate(() => [...document.querySelectorAll('.is-page .lunara-headlines-picture')].map(shot => shot.className.match(/is-(wide|tall|face|print|words)/)[1]));
        const pairs = kinds.flatMap((kind, n) => n && kind !== 'wide' && kinds[n - 1] === 'wide' ? [n] : []);
        yes(pairs.length > 1, 'The page has a wide picture before a narrow one');
        for (const n of pairs) {
            await turn(page, n - 1);
            same(await bright(page), n - 1, `The headline ${n - 1} has its picture`);
            await page.evaluate(() => document.getAnimations().forEach(one => one.finish()));
            await turn(page, n);
            same(await bright(page), n, `The headline ${n} has its picture`);
            const edge = await page.evaluate(k => {
                document.getAnimations().forEach(one => { one.pause(); one.currentTime = 440; }); // The new picture is nearly there, and the old one goes now.
                return document.querySelectorAll('.is-page .lunara-headlines-picture')[k].getBoundingClientRect().left;
            }, n);
            const step = await pixels(page, [edge - 4, 100, 8, 500], dot => Math.max(...Array.from({ length: 50 }, (one, y) => Math.abs(dot(0, y * 10)[1] - dot(7, y * 10)[1]))));
            yes(step < 9, `Between a wide picture and the next one (${kinds[n]}) the light changes by ${step} of 255`);
        }
        await done();
        const home = await open('/', { calm: true });
        await go(home.page, await home.page.evaluate(() => scrollY + document.querySelector('.lunara-headlines').getBoundingClientRect().bottom - 400));
        const colors = await pixels(home.page, [2, 380, 4, 40], dot => [dot(1, 5), dot(1, 28)]);
        same(colors[1], colors[0], 'On Home the space after the list has its color');
        await home.done();
    },

    /* The words on a white picture, on a low screen, and in a credit. */
    async words() {
        for (const [width, height] of [[844, 390], [667, 375], [568, 320]]) {
            const { page, done } = await open('/journal/', { width, height, calm: true });
            same(await page.evaluate(() => {
                const screen = document.querySelector('.lunara-headlines-screen'), frame = screen.getBoundingClientRect();
                return [...screen.querySelectorAll('.is-words')].map(shot => { shot.classList.add('is-near'); const box = shot.querySelector('p').getBoundingClientRect(); return box.height > 0 && box.top >= frame.top && box.bottom <= frame.bottom - frame.height * .1; });
            }), [true], `At ${width}x${height} the words that stand in the place of a picture are complete`);
            await done();
        }
        for (const [width, height] of [[1440, 900], [844, 390], [390, 844]]) {
            const { page, done } = await open('/journal/article-145/', { width, height, calm: true });
            const box = await page.evaluate(() => { const node = document.querySelector('.lunara-journal-cinematic-hero-credit'); node.scrollIntoView({ block: 'end', behavior: 'instant' }); const { left, top, width: wide, height: high } = node.getBoundingClientRect(); return [left, top, wide, high]; });
            const light = await pixels(page, box, (dot, wide, high) => Math.max(...Array.from({ length: wide * high }, (one, n) => dot(n % wide, Math.floor(n / wide))[1])), Math.round(box[2]), Math.round(box[3]));
            yes(light > 185, `At ${width}x${height} the credit of a picture is clear: ${light} of 255`);
            await done();
        }
        await each(some([[1440, 900], [1920, 940], [844, 390], [2560, 1270]]).flatMap(size => [[...size, '/journal/'], [...size, '/journal/article-120/'], [...size, '/']]), async (width, height, address) => {
            const { page, done } = await open(address, { width, height, calm: true, white: true });
            const stage = page.locator('.lunara-headlines').first();
            await go(page, await stage.evaluate(node => Math.max(0, node.getBoundingClientRect().top - 67)));
            await stage.evaluate(node => node.querySelector('.lunara-headlines-picture.is-on img').decode());
            const lines = await stage.evaluate(node => {
                const found = [], write = document.createTreeWalker(node.querySelector('.lunara-headlines-line.is-on') || node.querySelector('.lunara-headlines-lists'), NodeFilter.SHOW_TEXT);
                while (write.nextNode()) {
                    const text = write.currentNode, own = text.parentElement, range = document.createRange(), looks = getComputedStyle(own);
                    if (!text.data.trim() || !own.checkVisibility()) continue;
                    range.selectNodeContents(text);
                    for (const box of range.getClientRects()) if (box.width > 4 && box.bottom < innerHeight) found.push({ text: text.data.trim().slice(0, 30), color: looks.color.match(/[\d.]+/g).map(Number), large: parseFloat(looks.fontSize) >= 24, box: [box.left, box.top, box.width, box.height].map(Math.round) });
                }
                node.querySelectorAll('.lunara-headlines-lists, .lunara-headlines-lists *').forEach(own => { for (const part of ['color', 'text-decoration-color']) own.style.setProperty(part, 'transparent', 'important'); });
                return found;
            });
            const shot = (await page.screenshot({ scale: 'css' })).toString('base64');
            const weak = await page.evaluate(async ([data, all]) => {
                const image = new Image(), pen = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
                image.src = 'data:image/png;base64,' + data;
                await image.decode();
                pen.canvas.width = image.width;
                pen.canvas.height = image.height;
                pen.drawImage(image, 0, 0);
                const part = value => (value /= 255) <= .03928 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4;
                const light = (dots, n) => .2126 * part(dots[n]) + .7152 * part(dots[n + 1]) + .0722 * part(dots[n + 2]);
                return all.map(line => {
                    const { data: dots } = pen.getImageData(...line.box), behind = [];
                    for (let n = 0; n < dots.length; n += 16) behind.push(light(dots, n));
                    const glare = behind.sort((a, b) => a - b)[Math.floor(behind.length * .95)], own = light(line.color, 0), contrast = (Math.max(own, glare) + .05) / (Math.min(own, glare) + .05);
                    return contrast < (line.large ? 3 : 4.5) ? `${line.text}: ${contrast.toFixed(1)}` : '';
                }).filter(Boolean);
            }, [shot, lines]);
            yes(lines.length > 1, `${address} at ${width}px has its words`);
            same(weak, [], `${address} at ${width}px: the words are clear on a white picture`);
            await done();
        });
    }
};

(async () => {
    browser = await engine.launch(engine.name() === 'chromium' ? { headless: true, executablePath, args: ['--disable-background-networking', '--no-first-run', '--disable-features=OptimizationHints,MediaRouter'] } : { headless: true });
    try {
        const wanted = (process.env.LUNARA_PARTS || '').split(',').filter(Boolean), times = []; // For work on one part: LUNARA_PARTS=turns,search
        for (const [name, part] of Object.entries(parts)) {
            if (wanted.length && !wanted.includes(name)) continue;
            const start = Date.now();
            await part().catch(error => faults.push(`${name}: ${error.stack}`));
            times.push(`${name} ${Math.round((Date.now() - start) / 1000)}`);
        }
        console.log(`Seconds: ${times.join(', ')}`);
    } finally {
        await browser.close();
    }
    console.log(`journal-headlines-browser-runtime (${engine.name()}): ${checks} checks passed, ${faults.length} failed.`);
    if (faults.length) throw new Error(faults.join('\n'));
})().catch(error => { console.error(error); process.exitCode = 1; });
