'use strict';
/* About, Contact and the scoring policy in a real browser: complete words and a whole still on every screen, the
 * turn of each film while a reader scrolls, the mouse and the keys on the mail addresses, the scale of the scores
 * under a mouse, a finger and the keys, the address of one score, a slow line, a page without the script, and the
 * bar of WordPress. The markup comes from the real code (tests/page-scenes-runtime.php --fixture); the styles and
 * the scripts are the shipped files, in the order of the live pages. Each still has a magenta disc at the point
 * that must stay in view. */
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { isDeepStrictEqual } = require('node:util');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || undefined;

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const draw = mode => JSON.parse(execFileSync('php', ['tests/page-scenes-runtime.php', mode], { cwd: root, encoding: 'utf8', maxBuffer: 1e7 }));
/** The address of a still also carries its point and its shape, so the test can draw it. */
const point = (text, { x, y, r }) => text.replace(/\.jpg\?/g, `.jpg?x=${x}&y=${y}&r=${r}&`);
const made = draw('--fixture');
for (const [address, html] of Object.entries(made.pages)) {
    made.pages[address] = html.replace(/<img [^>]*--x:[^>]*>/g, tag => point(tag, Object.fromEntries(['x', 'y', 'r'].map(name => [name, tag.match(`--${name}:([\\d.]+)`)[1]]))));
}
made.list[1].films.forEach(film => { if (film.still) film.still = point(film.still, film); });
made.pages['/early/'] = draw('--early').pages['/editorial-policy/']; // A site that has not built its list of films yet.

const styles = ['lunara-block-canvas', 'lunara-base', 'generated/style-utility', 'lunara-granular-tokens', 'lunara-shell-non-portal', 'lunara-page-canvas', 'generated/guardrails-utility', 'lunara-editorial-cinema', 'lunara-scenes'].map(name => read(`assets/css/${name}.css`)).join('\n');
const scripts = ['lunara-page-lifecycle', 'lunara-scenes'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');
// The header as on the live pages: on a computer it stays, on a phone it goes with the page. And the bar of WordPress for a person who is logged in.
// Another font stands for the licensed ones, with the height of their letters: a headline is lower than in other fonts.
const letters = [['Headline', 78.3, 21.7], ['Text', 105.4, 24.6]].map(([name, up, down]) => `@font-face{font-family:"Tiempos ${name} Fallback";src:local("Liberation Serif"),local("DejaVu Serif"),local("Georgia");ascent-override:${up}%;descent-override:${down}%;line-gap-override:0%}`).join('');
const around = `${letters}:root{--lf-header-height:66px}.lunara-header{position:absolute;z-index:99;inset:var(--under,0px) 0 auto;height:67px;background:#07111d}@media(min-width:1021px){.lunara-header{position:fixed}}body{margin:0}#main{margin-top:67px}.lunara-site-footer{height:300px}
    #wpadminbar{position:absolute;z-index:999;inset:0 0 auto;height:46px;background:#222}.admin-bar{--under:46px;margin-top:46px!important}html:has(.admin-bar){--wp-admin--admin-bar--height:46px}@media(min-width:783px){#wpadminbar{position:fixed;height:32px}.admin-bar{--under:32px;margin-top:32px!important}html:has(.admin-bar){--wp-admin--admin-bar--height:32px}}`;

let browser;
let checks = 0;
const faults = []; // One run tells every fault: the engine of Safari runs on GitHub only.
const yes = (value, message, seen) => { if (value) checks++; else faults.push(message + (seen === undefined ? '' : `: ${JSON.stringify(seen)}`)); };
const same = (actual, expected, message) => yes(isDeepStrictEqual(actual, expected), `${message}: ${JSON.stringify(actual)}, not ${JSON.stringify(expected)}`);

/** The copy of a picture that the image server sends: in the width that the page asks for. */
function picture({ searchParams: of }, white) {
    const r = Number(of.get('r')) || 2 / 3, width = Number(of.get('w')) || 342, disc = of.has('x') && !white;
    return `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${Math.round(width / r)}" viewBox="0 0 ${1000 * r} 1000"><rect width="${1000 * r}" height="1000" fill="${white ? '#fff' : '#3a5a6a'}"/>${disc ? `<circle cx="${1000 * r * of.get('x')}" cy="${1000 * of.get('y')}" r="60" fill="#f0f"/>` : ''}</svg>`;
}

async function open(address, { width = 1440, height = 900, touch = width < 900, calm = false, javaScriptEnabled = true, white = false, editor = false, lost = false, looks = '', at = null, colors = null, from = browser } = {}) {
    const context = await from.newContext({ viewport: { width, height }, hasTouch: touch, isMobile: touch, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled, ...(colors ? { forcedColors: colors } : {}) });
    const page = await context.newPage(), errors = [], asked = [], slow = { gate: Promise.resolve() }; // A test can hold the pictures back.
    page.setDefaultTimeout(8000);
    // A busy browser can leave out the movement of a page change, and says so. The page is there all the same.
    page.on('pageerror', error => { if (!/^Transition was (aborted|skipped)/.test(error.message)) errors.push(error.message); });
    await page.addInitScript(() => {
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        addEventListener('lunara:page:mount', () => { window.ready = true; });
        const own = Element.prototype.scrollIntoView;
        window.brought = 0; // How many times a script moved the page to one of its parts.
        Element.prototype.scrollIntoView = function (...how) { window.brought++; return own.apply(this, how); };
    });
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (/\.jpg$/.test(url.pathname)) {
            asked.push(path.basename(url.pathname));
            return slow.gate.then(() => route.fulfill({ contentType: 'image/svg+xml', body: picture(url, white) })).catch(() => 0);
        }
        if (url.pathname === made.list[0]) {
            asked.push('list');
            return lost ? route.fulfill({ status: 404, body: 'Not here' }) : route.fulfill({ json: made.list[1] });
        }
        if (/\.woff2$/.test(url.pathname)) return route.abort(); // The fonts have a license, so the repository does not have them.
        let html = made.pages[url.pathname] || '<div id="primary"><h1>A review</h1></div>';
        if (at) html = html.replace(/--x:[\d.]+;--y:[\d.]+/g, `--x:${at[0]};--y:${at[1]}`).replace(/x=[\d.]+&y=[\d.]+/g, `x=${at[0]}&y=${at[1]}`); // Every still has its point there.
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>A page</title><style>${around}${styles}${looks}</style></head><body class="wp-singular page${editor ? ' admin-bar logged-in' : ''}">${editor ? '<div id="wpadminbar"></div>' : ''}<header class="lunara-header"></header><main id="main" class="site-main">${html}</main><footer class="lunara-site-footer"><a href="/">Lunara Film</a></footer>${scripts}</body></html>` });
    });
    await page.goto('https://example.test' + address);
    if (javaScriptEnabled) await page.waitForFunction(() => window.ready);
    return { page, asked, slow, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

const SCREENS = [[320, 568], [390, 664], [768, 1024], [844, 390], [1024, 768], [1440, 900], [1920, 940], [2560, 1270], [3840, 1990]];
/** The engine of Safari is slow on GitHub, and its time there is short. It gets the screens of phones and of one computer. */
const some = sizes => engine.name() === 'webkit' ? sizes.filter(([width]) => [320, 390, 844, 1440].includes(width)) : sizes;
/** Do some work for each member of a list, 3 at a time. */
async function each(list, act) {
    const rest = [...list];
    await Promise.all([1, 2, 3].map(async () => { while (rest.length) { const one = rest.shift(); await act(...one).catch(error => faults.push(`${one.join(' ')}: ${error.message}`)); } }));
}
/** Go to a place of the page, and wait until the page has drawn it. */
const go = (page, y) => page.evaluate(top => new Promise(done => { scrollTo({ top, behavior: 'instant' }); requestAnimationFrame(() => requestAnimationFrame(() => requestAnimationFrame(done))); }), y);
/** Wait until something is true in the page. */
const until = (page, test, ...with_) => page.waitForFunction(test, ...with_);
/** The scene of a section: the one whose words are bright, when its still is the one that shows. A still comes when it is ready. */
const scene = (page, part) => page.evaluate(async name => {
    const stage = document.querySelector(name), stills = [...stage.querySelector('.lunara-scenes-screen').children];
    const look = () => {
        const on = [...new Set([...stage.querySelectorAll('.lunara-scenes-part.is-on')].map(one => Number(one.dataset.scene)))], seen = stills.flatMap((still, k) => still.classList.contains('is-on') ? [k] : []);
        const high = stills.map(still => Number(getComputedStyle(still).zIndex) || 0), first = Math.max(...high) === 0 && on[0] === 0; // The still that comes lies on the one that goes.
        return on.length === 1 && String(on) === String(seen) && (first || high.every((one, k) => k === on[0] || one < high[on[0]])) ? on[0] : `words ${on}, stills ${seen}, heights ${high}`;
    };
    for (let tries = 0; tries < 120 && typeof look() === 'string'; tries++) await new Promise(done => requestAnimationFrame(done));
    return look();
}, part);
/** Scroll until a scene has its turn. */
const turn = (page, part, k) => page.evaluate(async ([name, scene]) => {
    const stage = document.querySelector(name), words = stage.querySelector(`.lunara-scenes-part[data-scene="${scene}"]`);
    for (let y = Math.max(0, scrollY + stage.getBoundingClientRect().top - innerHeight / 2); y < document.documentElement.scrollHeight && !words.classList.contains('is-on'); y += innerHeight / 24) {
        scrollTo({ top: y, behavior: 'instant' });
        await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
    }
}, [part, k]);
/** Scroll through a part of a page: the turns of its scenes, and each place where the bright words are not on the screen. */
const follow = (page, part) => page.evaluate(async name => {
    const stage = document.querySelector(name), stills = stage.querySelector('.lunara-scenes-screen'), parts = [...stage.querySelectorAll('.lunara-scenes-part')], say = [], turns = [];
    const beside = innerWidth / innerHeight >= 1.1, way = document.documentElement.scrollHeight - innerHeight, step = Math.min(innerHeight / 20, way / 30); // Contact is a short page.
    const start = scrollY + stage.getBoundingClientRect().top - innerHeight * .5, end = Math.min(way, start + innerHeight * .5 + stage.offsetHeight);
    for (let y = Math.max(0, start); ; y = Math.min(end, y + step)) {
        scrollTo({ top: y, behavior: 'instant' });
        await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
        const free = beside ? innerWidth > 1020 ? 67 : 0 : Math.max(0, stills.getBoundingClientRect().bottom), on = [...new Set(parts.filter(one => one.matches('.is-on')).map(one => Number(one.dataset.scene)))];
        const seen = [...new Set(parts.filter(one => { const { top, bottom, height } = one.getBoundingClientRect(); return Math.min(bottom, innerHeight) - Math.max(top, free) >= Math.min(height, 30) * .5; }).map(one => Number(one.dataset.scene)))];
        if (on.length !== 1) say.push(`at ${Math.round(y)}px the words of ${on} are bright`);
        if (seen.length && !seen.includes(on[0])) say.push(`at ${Math.round(y)}px the words of ${on} are bright, and the screen shows ${seen}`);
        if (turns[turns.length - 1] !== on[0]) turns.push(on[0]);
        if (y >= end) break;
    }
    return { say, turns, count: stills.children.length, short: way < innerHeight * .1 };
}, part);
/** The colors in a box of the screen, for a function that runs in the page. After a jump, Chrome can show a frame that has
 *  only a part of a still. So the picture is ready when the next one is the same. */
async function pixels(page, read, ...with_) {
    let shot = '';
    for (let before = null, tries = 0; shot !== before && tries < 9; tries++) [before, shot] = [shot, (await page.screenshot({ scale: 'css' })).toString('base64')];
    return page.evaluate(async ([data, act, more]) => {
        const image = new Image(), pen = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
        image.src = 'data:image/png;base64,' + data;
        await image.decode();
        pen.canvas.width = image.width;
        pen.canvas.height = image.height;
        pen.drawImage(image, 0, 0);
        return (0, eval)(`(${act})`)(([x, y, width, height]) => pen.getImageData(...[x, y, width, height].map(Math.round)).data, ...more);
    }, [shot, String(read), with_]);
}
/** What the scale shows. */
const scale = page => page.evaluate(() => {
    const row = document.querySelector('.lunara-scale-row.is-on'), strip = row.querySelector('.lunara-scale-strip'), field = document.querySelector('.lunara-scale-control input'), still = document.querySelector('.lunara-scale-screen .is-on img');
    return {
        score: row.dataset.score, says: field.getAttribute('aria-valuetext'), value: Number(field.value), count: row.querySelector('.lunara-scale-count').textContent.trim(), hash: location.hash,
        films: strip ? strip.children.length : -1, front: strip ? [...strip.children].findIndex(one => one.classList.contains('is-on')) : -1, left: strip ? Math.round(strip.scrollLeft) : 0,
        name: (row.querySelector('.lunara-scale-film') || { textContent: '' }).textContent.trim(), still: still ? still.src.match(/still-\d+/)[0] : '', stills: document.querySelector('.lunara-scale-screen').children.length,
        top: Math.round(document.querySelector('.lunara-scale').getBoundingClientRect().top), bottom: strip ? Math.round(strip.getBoundingClientRect().bottom) : 0, y: Math.round(scrollY), high: innerHeight,
    };
});
/** Wait until the page stands still. */
const rest = page => page.evaluate(() => new Promise(done => { let last = -1, still = 0; const look = () => { still = scrollY === last ? still + 1 : 0; last = scrollY; if (still > 8) done(); else requestAnimationFrame(look); }; look(); }));
const settled = (page, test, ...with_) => until(page, test, ...with_).catch(() => 0); // The check after it names what is wrong.

const parts = {
    /* Every page on every screen: the words are complete, large enough and easy to hit, and the still has its place. */
    async layout() {
        const pages = ['/about/', '/editorial-policy/', '/contact/', '/about-in-blocks/', '/contact-in-blocks/'];
        await each(some(SCREENS).flatMap(([width, height]) => pages.map(address => [width, height, address])), async (width, height, address) => {
            const { page, done } = await open(address, { width, height, calm: true });
            if (address === '/editorial-policy/') {
                await page.locator('.lunara-scale').scrollIntoViewIfNeeded();
                await until(page, () => document.querySelector('.is-on .lunara-scale-strip')); // The films are there.
                await go(page, 0);
            }
            same(await page.evaluate(async () => {
                const say = [], wide = document.documentElement.clientWidth, beside = innerWidth / innerHeight >= 1.1, past = (innerWidth - wide) / 2; // A scroll bar can take a place of its own.
                const box = node => node.getBoundingClientRect(), what = node => `"${(node.textContent.trim() || node.className).slice(0, 24)}"`, free = '.lunara-scale-strip, .screen-reader-text'; // The posters go on past the edge.
                if (document.documentElement.scrollWidth > wide) say.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                const stages = [...document.querySelectorAll('.lunara-scenes, .lunara-doors, .lunara-scale')];
                stages.forEach((stage, n) => {
                    if (Math.abs(box(stage).left + past) > 1 || Math.abs(box(stage).right - wide - past) > 1) say.push(`${what(stage)} is ${Math.round(box(stage).width)}px wide, from ${Math.round(box(stage).left)}px`);
                    const next = stages[n + 1] || document.querySelector('footer');
                    if (Math.abs(box(next).top - box(stage).bottom) > 1) say.push(`a strip stands below ${what(stage)}`);
                    const write = document.createTreeWalker(stage, NodeFilter.SHOW_TEXT);
                    while (write.nextNode()) {
                        const node = write.currentNode.parentElement;
                        if (!write.currentNode.data.trim() || !node.checkVisibility({ visibilityProperty: true }) || node.closest(free)) continue;
                        const range = document.createRange();
                        range.selectNodeContents(write.currentNode);
                        const words = range.getBoundingClientRect();
                        if (parseFloat(getComputedStyle(node).fontSize) < 13) say.push(`${what(node)} is small`);
                        if (words.left < (node.closest('.lunara-scenes-film') ? 9 : 15) || words.right > wide - 9) say.push(`${what(node)} comes to the edge of the screen`);
                        if (beside && words.right > wide * .5 && node.closest('.lunara-scenes:not(.is-words) .lunara-scenes-words, .lunara-scale-head, .lunara-scale-says')) say.push(`${what(node)} goes ${Math.round(100 * words.right / wide)}% over the still`);
                        if (node.scrollWidth > node.clientWidth + 1 && getComputedStyle(node).display !== 'inline') say.push(`${what(node)} is cut`);
                    }
                    const screen = stage.querySelector('.lunara-scenes-screen'), words = stage.querySelector('.lunara-scenes-words');
                    if (!screen) return;
                    const { height } = box(screen), top = innerWidth > 1020 ? 67 : 0; // The header stays on a computer.
                    if (Math.abs(box(screen.querySelector('.is-on')).right - wide - past) > 1) say.push(`the still of ${what(words)} ends before the screen`);
                    if (beside ? stage.matches('.is-opening') ? Math.abs(height - box(stage).height) > 1 || height < innerHeight - 68 : Math.abs(height - innerHeight + top) > 1 : height > innerHeight * .63 || height < innerHeight * .2) say.push(`the still of ${what(words)} is ${Math.round(height)}px high`);
                    if (!beside && Math.abs(box(words).top - box(screen).bottom) > 1) say.push(`${what(words)} do not start below their still`);
                });
                // A finger needs 44px. A link in the middle of a sentence can not have them.
                for (const link of document.querySelectorAll('main :is(a, button)')) {
                    if (!link.checkVisibility({ visibilityProperty: true }) || link.closest('.lunara-scale-strip') || link.parentElement.matches('p') && !link.closest('.lunara-scenes-verse, .lunara-scenes-mail, .lunara-scale-film, .lunara-scale-all')) continue;
                    link.scrollIntoView({ block: 'center', behavior: 'instant' });
                    await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
                    if (!link.checkVisibility({ visibilityProperty: true })) continue; // Here another still has its turn.
                    for (const { left, right, top, bottom } of link.getClientRects()) { // One for each line.
                        const finds = y => (document.elementFromPoint((left + right) / 2, y) || link.parentElement).closest('a, button') === link, middle = (top + bottom) / 2;
                        let from = middle, to = middle;
                        while (finds(from - 1) && middle - from < 50) from--;
                        while (finds(to + 1) && to - middle < 50) to++;
                        if (to - from < 43) say.push(`${what(link)} is hard to hit: ${Math.round(to - from + 1)}px`);
                    }
                }
                return say;
            }), [], `${address} at ${width}x${height}`);
            await done();
        });
    },

    /* The point that was chosen for a still stays in view, on each shape of a screen. */
    async faces() {
        const pages = ['/about/', '/editorial-policy/', '/contact/'];
        const edges = some([[390, 664], [2560, 1080]]).flatMap(([width, height]) => pages.flatMap(address => [[.1, .1], [.9, .9]].map(at => [width, height, address, at]))); // Points near the edge of a still.
        await each(some([[390, 664], [768, 1024], [844, 390], [1440, 900], [2560, 1080]]).flatMap(([width, height]) => pages.map(address => [width, height, address])).concat(edges), async (width, height, address, at) => {
            // Without the script each still can show without a scroll. And nothing lies on it here.
            const { page, done } = await open(address, { width, height, at, calm: true, javaScriptEnabled: false, looks: '.lunara-scenes-picture::after,.lunara-doors-still::after{content:none!important}.lunara-scenes-words,.lunara-scenes-film,.lunara-doors-words{visibility:hidden}' });
            const stills = page.locator('main img[style*="--x"]'), lost = [], count = await stills.count();
            for (let n = 0; n < count; n++) {
                const at = await stills.nth(n).evaluate(async image => {
                    const shot = image.closest('.lunara-scenes-picture'), frame = image.parentElement;
                    if (shot) [...shot.parentElement.children].forEach(one => { one.classList.toggle('is-on', one === shot); one.classList.toggle('is-near', one === shot); });
                    await image.decode();
                    frame.scrollIntoView({ block: 'center', behavior: 'instant' });
                    const { left, right, top, bottom } = frame.getBoundingClientRect(), from = Math.max(top, innerWidth > 1020 ? 67 : 0);
                    return [Math.max(0, left), from, Math.min(innerWidth, right) - Math.max(0, left), Math.min(innerHeight, bottom) - from];
                });
                const dots = await pixels(page, (cut, box) => {
                    const all = cut(box);
                    let sum = 0;
                    for (let i = 0; i < all.length; i += 4) if (all[i] > 90 && all[i + 2] > 90 && all[i + 1] < all[i] * .45) sum++;
                    return sum;
                }, at);
                if (dots < 60) lost.push([await stills.nth(n).getAttribute('style'), at.map(Math.round), dots]);
            }
            same(lost, [], `${address} at ${width}x${height}${at ? `, points at ${at}` : ''}: the point of each still is in view`);
            yes(count >= { '/about/': 14, '/editorial-policy/': 4, '/contact/': 5 }[address], `${address} has its stills`, count);
            await done();
        });
    },

    /* While a reader scrolls, each film has its turn, from the first to the last one, and its words are on the screen then. */
    async turns() {
        const lists = [['/about/', '.is-critic'], ['/about/', '.is-prose'], ['/about/', '.is-desk'], ['/editorial-policy/', '.is-rules'], ['/contact/', '.is-contact'], ['/about-in-blocks/', '.is-prose']];
        const tall = [[820, 1600, '/contact/', '.is-contact']]; // Here the whole page is on the screen, and nothing scrolls.
        await each(some([[390, 664], [768, 1024], [844, 390], [1440, 900], [2560, 1270]]).flatMap(([width, height]) => lists.map(list => [width, height, ...list])).concat(tall), async (width, height, address, part) => {
            const { page, done } = await open(address, { width, height, calm: true });
            const found = await follow(page, part);
            const quiet = part === '.is-contact' && (width / height >= 1.1 || found.short); // There all the addresses are on one screen, so only the mouse and the keys decide.
            same(quiet ? [] : found.say, [], `${address} ${part} at ${width}x${height}: the bright words are on the screen`);
            same(found.turns, quiet ? [0] : Array.from({ length: found.count }, (one, k) => k), `${address} ${part} at ${width}x${height}: each film has its turn, one after the other`);
            await done();
        });
        for (const [width, height] of [[390, 664], [1440, 900]]) {
            const { page, done } = await open('/about/', { width, height });
            for (const k of [0, 1, 2, 3]) {
                await turn(page, '.is-prose', k);
                same(await scene(page, '.is-prose'), k, `At ${width}px the still ${k} comes with its words, and lies on the one before it`);
            }
            await done();
        }
    },

    /* The mail addresses answer the mouse, the keys and a finger. */
    async hands() {
        const { page, done } = await open('/contact/', { calm: true }), links = page.locator('.lunara-scenes-verse a, .lunara-scenes-mail a'), count = await links.count();
        same([count, await scene(page, '.is-contact')], [4, 0], 'Contact opens with its first still');
        for (let k = 0; k < count; k++) {
            const box = await links.nth(k).boundingBox();
            await page.mouse.move(Math.round(box.x + 20), Math.round(box.y + 8));
            await page.mouse.move(Math.round(box.x + 24), Math.round(box.y + 12));
            same(await scene(page, '.is-contact'), k + 1, `The mouse on the address ${k + 1} brings its film`);
        }
        const box = await links.first().boundingBox(), place = [box.x + 20, box.y + 8].map(Math.round);
        await page.evaluate(([x, y]) => document.elementFromPoint(x, y).dispatchEvent(new PointerEvent('pointermove', { bubbles: true, pointerType: 'mouse', clientX: x, clientY: y })), place);
        await page.evaluate(([x, y]) => document.elementFromPoint(x, y).dispatchEvent(new PointerEvent('pointermove', { bubbles: true, pointerType: 'mouse', clientX: x + 1, clientY: y })), place);
        same(await scene(page, '.is-contact'), 1, 'A mouse that moves on a link brings its film');
        await page.evaluate(([x, y]) => { const other = document.querySelectorAll('.lunara-scenes-verse a')[2]; other.dispatchEvent(new PointerEvent('pointermove', { bubbles: true, pointerType: 'mouse', clientX: x + 1, clientY: y })); }, place);
        same(await scene(page, '.is-contact'), 1, 'A page that moves under a mouse that rests changes nothing');
        await done();

        for (const [width, height] of [[1440, 900], [600, 800], [440, 420]]) { // In a narrow window the still stands above the words. In a low one the browser scrolls to a link that gets the focus.
            const { page, done } = await open('/contact/', { width, height, touch: false, calm: true });
            await page.locator('.lunara-scenes-verse a').first().focus();
            for (const [key, k] of [['Tab', 2], ['Tab', 3], ['Tab', 4], ['Shift+Tab', 3], ['Shift+Tab', 2]]) {
                await page.keyboard.press(key);
                await rest(page);
                same(await scene(page, '.is-contact'), k, `At ${width}px, after ${key}: the address with the focus has its film`);
                yes(await page.evaluate(() => { const { top, bottom } = document.activeElement.getBoundingClientRect(), still = document.querySelector('.lunara-scenes-screen').getBoundingClientRect(); return top >= (innerWidth > innerHeight ? 67 : Math.max(0, still.bottom - 1)) && bottom <= innerHeight; }), `At ${width}px, after ${key}: the address is on the screen`);
            }
            await done();
        }

        // The keys go back through a whole page: the header and the still lie on nothing that has the focus.
        const focus = () => {
            const own = document.activeElement, words = own.closest('.lunara-scenes-words'), part = own.closest('.lunara-scenes-part'), stage = own.closest('.lunara-scenes');
            if (!own.closest('main')) return null;
            const still = innerWidth / innerHeight < 1.1 && words && stage.querySelector('.lunara-scenes-screen'), { top, bottom, height } = own.getBoundingClientRect();
            const free = Math.max(0, document.querySelector('.lunara-header').getBoundingClientRect().bottom, still ? still.getBoundingClientRect().bottom : 0);
            const seen = height > innerHeight - free || top >= free - 1 && bottom <= innerHeight + 1, bright = !part || !stage.matches('.is-live') || part.matches('.is-on');
            return { name: own.textContent.trim().slice(0, 20), above: Math.round(top - free), below: Math.round(innerHeight - bottom), good: seen && bright };
        };
        await each(some([[600, 800], [390, 560], [1440, 900]]).flatMap(([width, height]) => ['/about/', '/contact/', '/editorial-policy/#score-4-5'].map(address => [width, height, address])), async (width, height, address) => {
            const { page, done } = await open(address, { width, height, touch: false, calm: true }), hidden = [];
            if (/policy/.test(address)) await until(page, () => document.querySelector('.is-on .lunara-scale-strip'));
            await page.locator('footer a').focus();
            await rest(page); // Its smooth scroll takes a moment, and would go on under the next key.
            let count = 0;
            for (let own; count < 40; count++) {
                await page.keyboard.press('Shift+Tab');
                await rest(page);
                own = await page.evaluate(focus);
                if (own && !own.good) { // On a busy computer the smooth scroll of the browser can start later.
                    await settled(page, look => (0, eval)(`(${look})`)().good, String(focus), { timeout: 1500 });
                    own = await page.evaluate(focus);
                }
                if (!own) break;
                if (!own.good) hidden.push(own);
            }
            yes(count > 3 && count < 40, `${address} at ${width}x${height}: the keys go back through the page`, count);
            same(hidden, [], `${address} at ${width}x${height}: what has the focus stands free, with its film`);
            await done();
        });

        const pocket = await open('/contact/', { width: 390, height: 664, calm: true });
        await pocket.page.evaluate(() => document.addEventListener('click', event => event.preventDefault()));
        await pocket.page.locator('.lunara-scenes-verse a').nth(1).tap();
        same(await scene(pocket.page, '.is-contact'), 2, 'A tap on an address brings its film');
        await pocket.done();
    },

    /* The scale under a mouse and the keys. */
    async scale() {
        const { page, asked, done } = await open('/editorial-policy/#scoring', { calm: true });
        await until(page, () => document.querySelector('.is-on .lunara-scale-strip'));
        await settled(page, () => document.querySelector('.lunara-scale-screen .is-on img'));
        await rest(page);
        let at = await scale(page);
        same([at.score, at.says, at.films, at.front, at.name, at.still, at.top, at.hash], ['5.0', '5.0 Essential Cinema', 25, 0, 'The Long Ferry 1988', 'still-3', 67, '#scoring'], 'The scale opens at 5 stars, below the header, with the newest film in front');
        yes(at.bottom < at.high, 'The posters are on the same screen', at);
        same(await page.locator('.lunara-scale-row:visible').count(), 1, 'One score at a time stands on the page');
        const control = await page.locator('.lunara-scale-control').boundingBox(), stars = part => [control.x + control.width * part, control.y + control.height / 2].map(Math.round);
        for (const [part, score] of [[.02, '0.5'], [.29, '1.5'], [.45, '2.5'], [.85, '4.5'], [.99, '5.0'], [.33, '2.0']]) {
            await page.mouse.move(...stars(part));
            at = await scale(page);
            same([at.score, at.value, at.hash], [score, Number(score), '#scoring'], `A mouse over the stars shows ${score}, and the address stays`);
        }
        same([at.count, at.films, at.name], ['1 film', 1, 'Glass Orchard 2001'], '2.0 has its film');
        await page.mouse.click(...stars(.29));
        await settled(page, () => /still-4/.test((document.querySelector('.lunara-scale-screen .is-on img') || {}).src));
        at = await scale(page);
        same([at.score, at.hash, at.films, at.front, at.still], ['1.5', '#score-1-5', 2, 0, 'still-4'], 'A click keeps the score in the address');
        await page.locator('.is-on .lunara-scale-strip li').nth(1).hover();
        await settled(page, () => !document.querySelector('.lunara-scale-screen .is-on img'));
        at = await scale(page);
        same([at.front, at.name, at.still], [1, 'Paper Tide', ''], 'A film without a still stands on the ground, with its name');

        // The row of the posters: the mouse on one, a pull, the arrows.
        await page.mouse.click(...stars(.97));
        for (let k = 0; k < 8; k++) {
            const was = (await scale(page)).still;
            await page.locator('.is-on .lunara-scale-strip li').nth(k).hover();
            await settled(page, before => !new RegExp(before + '\\b').test((document.querySelector('.lunara-scale-screen .is-on img') || {}).src), was || 'none');
        }
        at = await scale(page);
        yes(at.front === 7 && at.stills > 1 && at.stills <= 5, 'Stills that a reader has passed leave the page', at);
        await page.locator('.is-on .lunara-scale-strip li').nth(4).hover();
        await settled(page, () => /still-5/.test((document.querySelector('.lunara-scale-screen .is-on img') || {}).src));
        at = await scale(page);
        same([at.score, at.front, at.name, at.still], ['5.0', 4, 'Reel 4 1954', 'still-5'], 'A poster under the mouse brings its film to the front');
        const poster = await page.locator('.is-on .lunara-scale-strip li').nth(6).boundingBox(), hold = [poster.x + 30, poster.y + 60].map(Math.round);
        await page.mouse.move(...hold);
        await page.mouse.down();
        await page.mouse.move(hold[0] - 240, hold[1], { steps: 6 });
        await page.mouse.up();
        at = await scale(page);
        yes(Math.abs(at.left - 240) < 3 && new URL(page.url()).pathname === '/editorial-policy/', 'A mouse pulls the row, and that is not a click', at);
        const arrows = page.locator('.is-on .lunara-scale-step');
        same(await arrows.evaluateAll(all => all.map(one => [one.getAttribute('aria-label'), one.disabled])), [['Films before', false], ['More films', false]], 'In the middle of the row both arrows work');
        for (let n = 0; n < 3 && await arrows.nth(1).isEnabled(); n++) {
            const before = at.left;
            await arrows.nth(1).click();
            await settled(page, left => document.querySelector('.is-on .lunara-scale-strip').scrollLeft > left + 20, before);
            await go(page, at.y);
            at = await scale(page);
        }
        at = await scale(page);
        same([at.front, await arrows.nth(1).isDisabled(), await arrows.nth(0).isDisabled()], [24, true, false], 'The arrow goes to the end, and the last film is in front there');

        // The keys: the stars are one field, and each poster is a link.
        const field = page.locator('.lunara-scale-control input');
        await field.focus();
        for (const [key, score, says] of [['ArrowLeft', '4.5', '4.5 Remarkable'], ['ArrowLeft', '4.0', '4.0 Strong Recommendation'], ['Home', '0.0', null], ['End', '5.0', '5.0 Essential Cinema'], ['ArrowDown', '4.5', '4.5 Remarkable']]) {
            await page.keyboard.press(key);
            at = await scale(page);
            same([at.score, at.hash, says ? at.says : null], [score, '#score-' + score.replace('.', '-'), says], `The key ${key} shows ${score}`);
        }
        yes(await page.evaluate(() => getComputedStyle(document.querySelector('.lunara-scale-control')).outlineStyle) === 'solid', 'The stars show the focus');
        await page.keyboard.press('Home');
        await settled(page, () => !document.querySelector('.lunara-scale-screen .is-on img'));
        at = await scale(page);
        same([at.films, at.count, at.name, at.still], [0, 'No film yet', '', ''], 'A score without a film says so, and shows no still');
        await page.keyboard.press('End');
        await page.keyboard.press('Tab');
        for (let n = 0; n < 9 && !await page.evaluate(() => document.activeElement.closest('.lunara-scale-strip')); n++) await page.keyboard.press('Tab');
        for (const k of [1, 2, 3]) {
            await page.keyboard.press('Tab');
            at = await scale(page);
            same([at.front, await page.evaluate(() => [...document.querySelectorAll('.is-on .lunara-scale-strip a')].indexOf(document.activeElement))], [k, k], 'The poster with the focus has its film in front');
        }
        await page.keyboard.press('Enter');
        await page.waitForURL(/\/reviews\/review-23\/$/);
        checks++; // And it leads to the review.
        yes(asked.filter(one => one === 'list').length === 1, 'The page asks one time for the films', asked.filter(one => one === 'list').length);
        await done();
    },

    /* The scale under a finger, and the address of one score. */
    async finger() {
        const { page, done } = await open('/editorial-policy/#score-4-5', { width: 390, height: 664, calm: true });
        await until(page, () => document.querySelector('.is-on .lunara-scale-strip'));
        let at = await scale(page);
        same([at.score, Math.abs(at.top) < 2, at.films, at.name], ['4.5', true, 1, 'Harbor Light 2025'], 'An address opens its score, at the top of the screen');
        yes(at.bottom <= at.high, 'The stars and the posters are on one screen', at);
        const control = await page.locator('.lunara-scale-control').boundingBox(), y = Math.round(control.y + control.height / 2), x = part => Math.round(control.x + control.width * part);
        await page.touchscreen.tap(x(.99), y);
        same(await scale(page).then(now => [now.score, now.hash]), ['5.0', '#score-5-0'], 'A tap on the last star shows 5.0');
        if (engine.name() === 'chromium') { // Only here a test can move a finger.
            const hand = await page.context().newCDPSession(page), touch = (type, left, top) => hand.send('Input.dispatchTouchEvent', { type, touchPoints: type === 'touchEnd' ? [] : [{ x: left, y: top }] });
            const slide = async (from, to) => {
                await touch('touchStart', ...from);
                for (let n = 1; n <= 10; n++) {
                    await touch('touchMove', from[0] + (to[0] - from[0]) * n / 10, from[1] + (to[1] - from[1]) * n / 10);
                    await page.waitForTimeout(16);
                }
                await touch('touchEnd');
                await page.waitForTimeout(250);
            };
            await slide([x(.95), y], [x(.35), y]);
            at = await scale(page);
            same([at.score, at.hash, Math.abs(at.top) < 2], ['2.0', '#score-2-0', true], 'A finger slides to 2.0, and the page stays where it is');
            await slide([x(.9), y], [x(.9) + 8, y - 200]);
            const after = await scale(page);
            yes(after.score === '2.0' && after.y > at.y + 100, 'A finger that scrolls over the stars changes no score', [at, after]);
        }
        await page.evaluate(() => { location.hash = '#score-5-0'; });
        await settled(page, () => document.querySelector('.lunara-scale-row.is-on').dataset.score === '5.0');
        await go(page, await page.evaluate(() => scrollY));
        at = await scale(page);
        same([at.score, Math.abs(at.top) < 2, at.front], ['5.0', true, 0], 'A link on the page opens its score too');
        for (const [part, from, to] of [[1, 24, 24], [.5, 11, 13], [0, 0, 0]]) {
            await page.evaluate(share => { const row = document.querySelector('.is-on .lunara-scale-strip'); row.scrollLeft = (row.scrollWidth - row.clientWidth) * share; }, part);
            await go(page, at.y);
            const now = await scale(page);
            yes(now.front >= from && now.front <= to, `The row at ${100 * part}%: the film in front`, now.front);
        }

        // A reader opens a review and comes back: the same score, at the same place.
        await page.evaluate(() => { location.hash = '#score-1-5'; });
        await settled(page, () => document.querySelector('.lunara-scale-row.is-on').dataset.score === '1.5');
        await page.evaluate(() => document.fonts.ready);
        await rest(page);
        const place = at.y + 60;
        await go(page, place);
        await page.evaluate(() => document.querySelector('.is-on .lunara-scale-strip a').click());
        await page.waitForURL(/\/reviews\//);
        await page.goBack();
        await until(page, () => window.ready && document.querySelector('.is-on .lunara-scale-strip'));
        await settled(page, top => Math.abs(scrollY - top) < 3, place);
        at = await scale(page);
        same([at.score, at.films, Math.abs(at.y - place) < 3 || [at.y, place], await page.evaluate(() => window.brought)], ['1.5', 2, true, 0], 'The way back leads to the same score, at the same place, and only the browser moves the page');
        await done();
    },

    /* Only the stills that a reader can see soon are fetched, and a slow line shows no empty place. */
    async slow() {
        const phone = await open('/about/', { width: 390, height: 664, calm: true });
        await phone.page.waitForTimeout(200);
        const far = await phone.page.evaluate(() => { // The stills that no scene near the first ones has.
            const names = all => [...document.querySelectorAll(all)].map(image => image.src.match(/([^/]+)\?/)[1]), near = names('.lunara-scenes-picture.is-near img, .lunara-doors-still img');
            return names('.lunara-scenes-picture:not(.is-near) img').filter(one => !near.includes(one));
        });
        same([far.length > 2, phone.asked.filter(one => far.includes(one))], [true, []], 'A phone asks only for the first stills');
        await turn(phone.page, '.is-prose', 1);
        await scene(phone.page, '.is-prose');
        let free;
        phone.slow.gate = new Promise(done => { free = done; });
        await turn(phone.page, '.is-prose', 4);
        await phone.page.waitForTimeout(150);
        const on = () => phone.page.evaluate(() => { const stage = document.querySelector('.is-prose'); return [Number(stage.querySelector('.lunara-scenes-part.is-on').dataset.scene), [...stage.querySelector('.lunara-scenes-screen').children].findIndex(one => one.classList.contains('is-on'))]; });
        const [words, still] = await on();
        yes(words === 4 && still > 0 && still < 4, 'On a slow line the last still that is there stays until the next one comes', [words, still]);
        free();
        same(await scene(phone.page, '.is-prose'), 4, 'Then the still of these words comes');
        await phone.done();

        const desk = await open('/contact/', { calm: true });
        await until(desk.page, () => [...document.querySelector('.lunara-scenes-screen').children].every(still => still.classList.contains('is-near')));
        checks++; // A mouse can go to any address at once.
        await desk.done();

        const policy = await open('/editorial-policy/', { width: 390, height: 664, calm: true, looks: '.is-rules{padding-bottom:2000px!important}' }); // A longer text than the one of the test.
        await policy.page.waitForTimeout(200);
        const row = () => policy.page.evaluate(() => { const on = document.querySelector('.lunara-scale-row.is-on'); return [on.dataset.score, Boolean(on.querySelector('.lunara-scale-strip'))]; });
        same([await row(), policy.asked.includes('list')], [['5.0', false], false], 'The films of the scores come when a reader is near them');
        await policy.page.locator('.lunara-scale').scrollIntoViewIfNeeded();
        await until(policy.page, () => document.querySelector('.is-on .lunara-scale-strip'));
        yes(new Set(policy.asked.filter(one => /^poster/.test(one))).size < 12, 'And only the posters near the screen', policy.asked);
        await policy.done();

        for (const [address, lost, names] of [['/editorial-policy/#score-1-5', true, ['Glass Orchard', 'Paper Tide']], ['/early/#score-1-5', false, []]]) { // The file is gone, or it is not written yet.
            const { page, asked, done } = await open(address, { lost, calm: true });
            await page.locator('.lunara-scale').scrollIntoViewIfNeeded();
            await page.waitForTimeout(200);
            same([await page.locator('.lunara-scale-row.is-on .lunara-scale-names a').allTextContents(), asked.includes('list')], [names, lost], `${address}: without the file of the films their names stay`);
            const box = await page.locator('.lunara-scale-control').boundingBox();
            await page.mouse.click(Math.round(box.x + box.width * .85), Math.round(box.y + box.height / 2));
            same(await page.evaluate(() => [document.querySelector('.lunara-scale-row.is-on').dataset.score, location.hash]), ['4.5', '#score-4-5'], `${address}: the stars work`);
            await done();
        }
    },

    /* A page without the script, with less movement, on paper, and with the colors of the reader. */
    async still() {
        const dark = page => page.evaluate(() => [...document.querySelectorAll('.lunara-scenes-part:not(a)')].filter(part => getComputedStyle(part).color !== getComputedStyle(part.closest('.lunara-scenes-words')).color).length);
        for (const [width, height] of [[390, 664], [1440, 900]]) {
            for (const address of ['/about/', '/contact/']) {
                const { page, done } = await open(address, { width, height, javaScriptEnabled: false });
                same(await dark(page), 0, `${address} at ${width}px: without the script all words are bright`);
                same(await page.evaluate(() => [...document.querySelectorAll('.lunara-scenes-screen')].filter(screen => [...screen.children].filter(still => getComputedStyle(still).display !== 'none' && getComputedStyle(still).opacity === '1').length !== 1).length), 0, 'And each part of the page has its first still');
                await done();
            }
            const { page, done } = await open('/editorial-policy/', { width, height, javaScriptEnabled: false });
            same(await page.evaluate(() => [[...document.querySelectorAll('.lunara-scale-row')].filter(row => row.checkVisibility() && row.querySelector('h3').checkVisibility() && row.querySelector('.lunara-scale-stars').checkVisibility()).length, [...document.querySelectorAll('.lunara-scale-names a')].filter(link => link.checkVisibility() && link.getBoundingClientRect().height >= 44).length, document.documentElement.scrollWidth <= innerWidth]), [11, 10, true], `At ${width}px: without the script the 11 scores stand one under the other, with the names of their films`);
            await done();
        }
        const calm = await open('/about/', { calm: true });
        same(await calm.page.evaluate(() => [...document.querySelectorAll('.lunara-scenes *, .lunara-doors *')].filter(node => getComputedStyle(node).transitionDuration.split(',').some(time => parseFloat(time) > 0)).length), 0, 'A reader who wants no movement gets none');
        await calm.page.emulateMedia({ media: 'print' });
        same(await dark(calm.page), 0, 'On paper all words are bright');
        await calm.done();
        if (engine.name() === 'chromium') { // Playwright has these colors only there.
            const own = await open('/about/', { colors: 'active' });
            same(await dark(own.page), 0, 'With the colors of the reader all words are bright');
            await own.done();
        }
    },

    /* The bar of WordPress, a scroll bar, a phone that turns, and a window that gets narrow. */
    async frame() {
        for (const [width, height, top] of [[1440, 900, 99], [820, 1180, 32], [390, 664, 0]]) {
            const { page, done } = await open('/about/', { width, height, editor: true, calm: true });
            await turn(page, '.is-prose', 3);
            same(await page.evaluate(() => Math.round(document.querySelector('.is-prose .lunara-scenes-screen').getBoundingClientRect().top)), top, `At ${width}px the still stands under the bar of WordPress and the header`);
            await done();
            const scores = await open('/editorial-policy/#score-4-5', { width, height, editor: true, calm: true });
            await scores.page.evaluate(() => document.fonts.ready);
            await rest(scores.page);
            same(await scale(scores.page).then(now => Math.abs(now.top - top) < 2 || now.top), true, `At ${width}px the scale starts under them too`);
            await scores.done();
        }
        if (engine.name() === 'chromium') { // A scroll bar that takes a place of its own. A page must not move to the side beside it.
            const bars = await engine.launch({ headless: true, executablePath, ignoreDefaultArgs: ['--hide-scrollbars'] });
            try {
                for (const address of ['/about/', '/editorial-policy/', '/contact/']) {
                    const { page, done } = await open(address, { from: bars });
                    same(await page.evaluate(() => { scrollTo({ left: 60, behavior: 'instant' }); return [innerWidth > document.documentElement.clientWidth, scrollX]; }), [true, 0], `${address} beside a scroll bar`);
                    await done();
                }
            } finally { await bars.close(); }
        }
        for (const [from, to] of [[[390, 664], [844, 390]], [[1440, 900], [620, 900]]]) {
            const { page, done } = await open('/about/', { width: from[0], height: from[1], calm: true });
            await turn(page, '.is-prose', 2);
            await page.setViewportSize({ width: to[0], height: to[1] });
            await page.waitForTimeout(100);
            same(await follow(page, '.is-prose'), { say: [], turns: [0, 1, 2, 3, 4, 5, 6], count: 7, short: false }, `From ${from.join('x')} to ${to.join('x')}: each film has its turn again`);
            await done();
        }
    },

    /* The words stay clear on a still that is white. */
    async words() {
        await each(some([[390, 664], [844, 390], [1440, 900], [2560, 1270]]).flatMap(size => ['/about/', '/editorial-policy/', '/contact/'].map(address => [...size, address])), async (width, height, address) => {
            const { page, done } = await open(address, { width, height, calm: true, white: true });
            if (address === '/editorial-policy/') {
                await page.locator('.lunara-scale').scrollIntoViewIfNeeded();
                await until(page, () => document.querySelector('.lunara-scale-screen .is-on img'));
            }
            const stages = page.locator('.lunara-scenes, .lunara-doors, .lunara-scale'), weak = [];
            let count = 0;
            for (let n = 0; n < await stages.count(); n++) {
                await go(page, await stages.nth(n).evaluate(stage => scrollY + stage.getBoundingClientRect().top - (innerWidth > 1020 ? 67 : 0)));
                const lines = await stages.nth(n).evaluate(async stage => {
                    await Promise.all([...stage.querySelectorAll('.lunara-scenes-picture.is-on img, .lunara-doors-still img')].map(image => image.decode().catch(() => 0)));
                    const found = [], write = document.createTreeWalker(stage, NodeFilter.SHOW_TEXT), nodes = [];
                    while (write.nextNode()) {
                        const own = write.currentNode.parentElement, range = document.createRange(), looks = getComputedStyle(own), part = own.closest('.lunara-scenes-part');
                        if (!write.currentNode.data.trim() || !own.checkVisibility({ visibilityProperty: true }) || part && !part.matches('.is-on') || own.closest('.lunara-scale-strip')) continue;
                        range.selectNodeContents(write.currentNode);
                        for (const box of range.getClientRects()) if (box.width > 4 && box.top > (innerWidth > 1020 ? 67 : 0) && box.bottom < innerHeight) found.push({ text: write.currentNode.data.trim().slice(0, 30), color: looks.color.match(/[\d.]+/g).map(Number), large: parseFloat(looks.fontSize) >= 24, box: [box.left, box.top, box.width, box.height] });
                    }
                    stage.querySelectorAll('*').forEach(own => { for (const one of ['color', 'text-decoration-color']) own.style.setProperty(one, 'transparent', 'important'); });
                    return found;
                });
                count += lines.length;
                weak.push(...await pixels(page, (cut, all) => {
                    const share = value => (value /= 255) <= .03928 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4, light = (dots, n) => .2126 * share(dots[n]) + .7152 * share(dots[n + 1]) + .0722 * share(dots[n + 2]);
                    return all.map(line => {
                        const dots = cut(line.box), behind = [];
                        for (let n = 0; n < dots.length; n += 16) behind.push(light(dots, n));
                        const glare = behind.sort((a, b) => a - b)[Math.floor(behind.length * .95)], own = light(line.color, 0), contrast = (Math.max(own, glare) + .05) / (Math.min(own, glare) + .05);
                        return contrast < (line.large ? 3 : 4.5) ? `${line.text}: ${contrast.toFixed(1)}` : '';
                    }).filter(Boolean);
                }, lines));
            }
            yes(count > 3, `${address} at ${width}x${height} has its words`, count);
            same(weak, [], `${address} at ${width}x${height}: the words are clear on a white still`);
            await done();
        });
    },
};

(async () => {
    browser = await engine.launch(engine.name() === 'chromium' ? { headless: true, executablePath, args: ['--disable-background-networking', '--no-first-run', '--disable-features=OptimizationHints,MediaRouter'] } : { headless: true });
    try {
        const wanted = (process.env.LUNARA_PARTS || '').split(',').filter(Boolean), times = []; // For work on one part: LUNARA_PARTS=turns,scale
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
    console.log(`page-scenes-browser-runtime (${engine.name()}): ${checks} checks passed, ${faults.length} failed.`);
    if (faults.length) throw new Error(faults.join('\n'));
})().catch(error => { console.error(error); process.exitCode = 1; });
