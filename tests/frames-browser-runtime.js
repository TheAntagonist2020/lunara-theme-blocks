'use strict';
/* The pages that show films as stills, in a real browser: the city and the wall of a critic, the large view of a film,
 * the years, a category, the deck of the Oscar facts, the fact of the day, and the search. The pages and their data files
 * come from the real code in a made-up site (tests/frames-fixture.php); the styles and the scripts are the shipped files,
 * in the order of the live pages. Each still has one color, and a magenta disc at the point that has to stay in view. */
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { isDeepStrictEqual } = require('node:util');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || undefined;

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const folder = fs.mkdtempSync(path.join(os.tmpdir(), 'lunara-frames-'));
process.on('exit', () => fs.rmSync(folder, { recursive: true, force: true }));
const made = JSON.parse(execFileSync('php', ['tests/frames-fixture.php', '--pages', folder], { cwd: root, encoding: 'utf8', maxBuffer: 2e7 }));
const data = kind => JSON.parse(fs.readFileSync(path.join(folder, 'lunara-frames', fs.readdirSync(path.join(folder, 'lunara-frames')).find(name => name.startsWith(kind + '-'))), 'utf8')).list;
const films = data('films').filter(film => film.still), facts = data('facts'), mine = films.filter(film => film.who === 1);
const film = (key, value) => films.find(one => one[key] === value);

const css = (...files) => files.map(file => read(`assets/css/${file}.css`)).join('\n');
// The small files that each type of page loads on the live site (inc/css-delivery.php), in their order.
const styles = Object.fromEntries(['frames', 'pages', 'oscars'].map(type => [type, css(`generated/page-${type}-core`, 'lunara-granular-tokens', `generated/page-${type}-shell`, ...(type === 'oscars' ? ['lunara-oscars-portal'] : []), `generated/page-${type}-late`)]));
// The settings of the live site, and its header: on a computer it stays, on a phone it goes with the page.
// A bar at the side takes no room on a phone.
const phone = '::-webkit-scrollbar{display:none}';
const around = ':root{--lf-header-height:66px;--lf-headline-size:50px;--lf-headline-lh:1;--lf-headline-ls:0em;--lf-body-lh:1.55;--lf-ui-size:15px}.lunara-header{position:absolute;z-index:99;inset:0 0 auto;height:67px;background:#07111d}@media(min-width:1024px){.lunara-header{position:fixed}}body{margin:0}.around{padding:40px 5vw}';
const title = address => (/year\/(\d+)/.exec(address) ? `Films from ${RegExp.$1}` : /facts\/entry-(\d+)/.exec(address) ? facts.find(fact => fact.id === Number(RegExp.$1)).title : 'A page') + ' – Lunara Film';

let browser;
let checks = 0;
const faults = []; // One run tells every fault: the engine of Safari runs on GitHub only.
const yes = (value, message) => { if (value) checks++; else faults.push(message); };
const same = (actual, expected, message) => yes(isDeepStrictEqual(actual, expected), `${message}: ${JSON.stringify(actual)}, not ${JSON.stringify(expected)}`);

/** The copy of a still that the image server sends: in the width that the page asks for. */
function still(name, asked) {
    const [color, x, y] = made.stills[name] || ['#3a5a6a', .5, .5], [width, height] = { 'wide-108.jpg': [2400, 800], 'own-fact.jpg': [1800, 1000] }[name] || (/-poster\.jpg$/.test(name) ? [780, 1170] : [1600, 900]), wide = Math.min(width, Number(asked) || width);
    if (width < height) return `<svg xmlns="http://www.w3.org/2000/svg" width="${wide}" height="${wide * 1.5}" viewBox="0 0 780 1170"><path d="M0 0h780v1170H0z" fill="${color}"/><path d="M0 0h78v78H0zM702 0h78v78h-78zM0 1092h78v78H0zM702 1092h78v78h-78z" fill="#f0f"/></svg>`; // A poster has a mark in each corner.
    return `<svg xmlns="http://www.w3.org/2000/svg" width="${wide}" height="${Math.round(wide * height / width)}" viewBox="0 0 ${width} ${height}"><rect width="${width}" height="${height}" fill="${color}"/><circle cx="${x * width}" cy="${y * height}" r="${height * .05}" fill="#f0f"/></svg>`;
}

/** The color of a still, and the hue of a color: 0 to 360, or -1 for a gray. */
const paint = one => made.stills[path.basename(one.still.split('?')[0])][0].match(/\w\w/g).map(part => parseInt(part, 16));
const hue = ([red, green, blue]) => { const high = Math.max(red, green, blue), wide = high - Math.min(red, green, blue); return wide < 20 ? -1 : 60 * (high === red ? ((green - blue) / wide + 6) % 6 : high === green ? (blue - red) / wide + 2 : (red - green) / wide + 4); };

/** @param {{calm: boolean, letters: number, lost: RegExp, early: boolean, time: number}} options Less motion, the size of the letters, what the server does not have, the first moment (no script is there, and each still is a picture with nothing in it), and the clock of the reader. */
async function open(address, { width = 1440, height = 900, touch = width < 900, calm = true, javaScriptEnabled = true, letters = 100, lost = /^$/, early = false, time = 0 } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, hasTouch: touch, isMobile: touch, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled });
    const page = await context.newPage(), errors = [];
    page.setDefaultTimeout(8000);
    page.on('pageerror', error => errors.push(error.message));
    if (time) await page.clock.install({ time });
    await page.addInitScript(() => {
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        window.pressed = [];
        addEventListener('click', event => { if (event.target.closest('dialog')) window.pressed.push(event.target.className); }, true);
    });
    await page.route('**/*', route => {
        const url = new URL(route.request().url()), name = path.basename(url.pathname), headers = { 'access-control-allow-origin': '*' };
        if (lost.test(url.pathname)) return route.fulfill({ status: 404, headers, body: '' });
        if (/\.jpg$/.test(name)) return route.fulfill({ contentType: 'image/svg+xml', headers, body: early ? '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="9"/>' : still(name, url.searchParams.get('w')) });
        if (/\.css$/.test(name)) return route.fulfill({ contentType: 'text/css', body: read(url.pathname.replace('/theme/', '')) });
        if (/\.(json|webp)$/.test(name)) return route.fulfill({ contentType: /json$/.test(name) ? 'application/json' : 'image/webp', headers, body: fs.readFileSync(path.join(folder, 'lunara-frames', name)) });
        const { class: kind, head, html, scripts } = made.pages[url.pathname + url.search] || { class: 'wp-singular', head: '', html: '<h1>Another page</h1>', scripts: [] }, oscars = kind.includes('lunara-oscars');
        return route.fulfill({
            contentType: 'text/html; charset=utf-8',
            body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${title(url.pathname)}</title><style>${around}${styles[oscars ? 'oscars' : /search/.test(kind) ? 'pages' : 'frames']}html{font-size:${letters}%}${touch ? phone : ''}</style>${head}</head>
                <body class="${kind} lunara-header-takeover lunara-has-granular-tokens"><header class="lunara-header"></header><div id="main-container"><main id="main" class="site-main${oscars ? ' lunara-oscars-portal' : ''}">${oscars ? '<section class="around" style="height:500px"></section>' : ''}${html}${oscars ? '<section class="around" id="after">More</section>' : ''}</main></div><footer class="lunara-site-footer around">Lunara Film</footer>
                ${scripts.length && !early ? ['page-lifecycle', ...scripts].map(script => `<script>${read(`assets/js/lunara-${script}.js`)}</script>`).join('') : ''}</body></html>`
        });
    });
    await page.goto('https://example.test' + address);
    if (javaScriptEnabled && !lost.test('.json')) await ready(page);
    return { page, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

/** Wait until the script of the page has done its first work, and until its pictures are here. */
const READY = { byline: '.lunara-frames-byline.is-ready', years: '.lunara-frames-strips.is-ready', archive: '.lunara-frames-strips.is-ready', facts: '.lunara-frames-cells', day: '.lunara-frames-day button:not([hidden])', search: '.is-ready > *' };
async function ready(page) {
    const kind = await page.evaluate(() => { const part = document.querySelector('[data-lunara-frames]'); return part && document.querySelector('script:not([src])') ? part.dataset.lunaraFrames : ''; });
    if (READY[kind]) await page.waitForSelector(READY[kind], { state: 'attached' });
    await rest(page);
}
/** Wait until nothing moves and every picture on the screen is here. */
const rest = page => page.evaluate(async () => {
    const draw = () => new Promise(done => { setTimeout(done, 150); requestAnimationFrame(() => requestAnimationFrame(() => requestAnimationFrame(done))); });
    const comes = image => !image.complete && image.getBoundingClientRect().top < innerHeight && image.getBoundingClientRect().bottom > 0;
    for (let tries = 0, still = 0; tries < 160 && still < 3; tries++) {
        await draw();
        still = document.getAnimations().some(move => move.playState === 'running' && !/drift/.test(move.animationName)) || [...document.images].some(comes) ? 0 : still + 1;
    }
});
const until = (page, test, ...with_) => page.waitForFunction(test, ...with_);
/** Go to a place of the page, and wait until its observers know what is on the screen. The clock of the page can stand still. */
const go = (page, y) => page.evaluate(top => new Promise(done => {
    const watch = () => new Promise(next => { new IntersectionObserver((all, own) => { own.disconnect(); next(); }).observe(document.body); });
    scrollTo({ top, behavior: 'instant' });
    watch().then(watch).then(done);
}), y);
/** Holds the clock of the page. From then on it goes on only with `runFor`. */
const hold = async page => page.clock.pauseAt(await page.evaluate(() => Date.now()) + 100);
/** Runs the clock of the page until a value changes. The answer: the new value, and after how many seconds it came. */
async function change(page, value, most = 30) {
    const old = await value();
    for (let tenths = 1; tenths <= most * 10; tenths++) {
        await page.clock.runFor(100);
        const now = await value();
        if (!isDeepStrictEqual(now, old)) return [now, tenths / 10];
    }
    return [old, most];
}
/** A finger or the mouse on a part of the page. */
async function press(page, part, touch) {
    await go(page, await part.evaluate(node => node.getBoundingClientRect().top + scrollY - 120));
    const { x, y, width } = await part.boundingBox();
    await (touch ? page.touchscreen.tap(x + width / 2, y + 40) : page.mouse.click(x + width / 2, y + 40));
}
const at = page => new URL(page.url()).pathname;
const text = (page, name) => page.locator('.lunara-frames-' + name).first().textContent(); // Not innerText: Safari leaves out the space at the end of a line.
const box = (page, name) => page.locator(name).first().boundingBox();

const SCREENS = [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 768], [1366, 650], [1440, 900], [1920, 940], [2560, 1270], [3840, 1990]];
/** The engine of Safari is slow on GitHub, and its time there is short. It gets the screens of phones and of one computer. */
const some = sizes => engine.name() === 'webkit' ? sizes.filter(([width]) => [320, 390, 844, 1440].includes(width)) : sizes;
/** Do some work for each member of a list, 3 at a time. */
async function each(list, act) {
    const left = [...list];
    await Promise.all([1, 2, 3].map(async () => { while (left.length) { const one = left.shift(); await act(...one).catch(error => faults.push(`${one.filter(part => typeof part !== 'object').join(' ')}: ${error.message.split('\n')[0]} It comes from ${(error.stack.match(/runtime\.js:\d+/g) || []).join(', ')}`)); } }));
}

/** A picture of the screen, for a function that runs in the page: `read(x, y)` is the color of a point. */
async function pixels(page, act, ...with_) {
    const shot = (await page.screenshot({ scale: 'css' })).toString('base64');
    return page.evaluate(async ([png, code, more]) => {
        const image = new Image(), pen = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
        image.src = 'data:image/png;base64,' + png;
        await image.decode();
        pen.canvas.width = image.width;
        pen.canvas.height = image.height;
        pen.drawImage(image, 0, 0);
        const { data: dots, width } = pen.getImageData(0, 0, image.width, image.height);
        return (0, eval)(`(${code})`)((x, y) => [...dots.slice((Math.round(y) * width + Math.round(x)) * 4, (Math.round(y) * width + Math.round(x)) * 4 + 3)], ...more);
    }, [shot, String(act), with_]);
}
/** How many points of the disc are in each of these places. */
const discs = (page, places) => pixels(page, (read, all) => all.map(({ x, y, width, height }) => {
    let count = 0;
    for (let top = Math.max(0, y); top < Math.min(innerHeight, y + height) - 1; top += 2) for (let left = Math.max(0, x); left < Math.min(innerWidth, x + width) - 1; left += 2) { const [red, green, blue] = read(left, top); if (red > 90 && blue > 90 && green < red * .5) count++; }
    return count;
}), places);
/** The poster of a film without a scene stands in the place of a still, and nothing of it is cut off: how much of the mark in each of its corners is on the screen. */
const corners = async (page, name) => {
    const places = await page.evaluate(part => [...document.querySelectorAll(part + ' .is-whole .lunara-frames-cam')].flatMap(node => {
        const { x, y, width, height } = node.getBoundingClientRect(), high = Math.min(height, width * 1.5), wide = high / 1.5, left = x + (width - wide) / 2, top = y + (height - high) / 2, side = wide / 10;
        return [[left, top], [left + wide - side, top], [left, top + high - side], [left + wide - side, top + high - side]].map(([a, b]) => ({ x: a, y: b, width: side, height: side }));
    }), name);
    return (await discs(page, places)).map((count, n) => Math.min(1, Math.round(count / Math.max(1, (places[n].width / 2 - 1) ** 2) * 10) / 10));
};
/** A poster is complete, and the place behind it has its color. */
const poster = async (page, name, where) => {
    const marks = await corners(page, name);
    yes(marks.length === 4 && marks.every(share => share > .7), `${where}: the poster is complete: ${marks}`);
    yes(await page.evaluate(part => { const node = document.querySelector(part + ' .is-whole'); return getComputedStyle(node.closest('.lunara-frames-scene')).backgroundColor === getComputedStyle(node).backgroundColor; }, name), `${where}: no line beside the poster`);
};
/** The place of the window with the light, from a point in it: all that is inside its line of gold. */
const light = (page, ...at) => pixels(page, (read, x, y) => {
    const way = (right, down) => { let n = 0; while (!read(x + right * n, y + down * n).every((part, k) => Math.abs(part - [224, 196, 129][k]) < 3)) n++; return n; };
    const [left, right, up, down] = [way(-1, 0), way(1, 0), way(0, -1), way(0, 1)];
    return [x - left + 1, y - up + 1, left + right - 1, up + down - 1];
}, ...at.map(Math.round));
/** The place of each part of a still in the page. */
const cuts = (page, name) => page.evaluate(part => [...document.querySelectorAll(part + ' .lunara-frames-cut')].map(node => { const { x, y, width, height } = node.getBoundingClientRect(); return { x, y, width, height }; }), name);
/** The fact that a page shows: the one of its address, and the front page of the facts has the one of today. */
const told = address => { const fact = /facts\/(?:entry-(\d+))?/.exec(address); return fact && facts.find(one => one.id === Number(fact[1] || made.day)); };
/** The place of the strip that is open. */
const strip = page => page.evaluate(() => {
    const paper = document.querySelector('.lunara-frames-strips canvas'), { x, y, width: wide, height } = paper.getBoundingClientRect(), count = Number(paper.ariaValueMax || paper.getAttribute('aria-valuemax')), n = paper.getAttribute('aria-valuenow') - 1;
    const width = count < 2 ? wide : Math.min(wide * (count < 3 ? .72 : wide < 700 ? .76 : .7), height * 16 / 9);
    return { x: x + (count < 2 ? 0 : n * (wide - width) / (count - 1)), y, width, height };
});

/** The film that the city shows: its name and its address. */
const lit = page => page.evaluate(() => { const sight = document.querySelector('.lunara-frames-sight'); return [sight.querySelector('b').textContent, sight.getAttribute('href')]; });

/** The light goes to the highest window, and stays there. Its window is large and covers others, but none in the lowest row. */
const high = page => page.evaluate(() => {
    const paper = document.querySelector('.lunara-frames-city-paper'), film = () => document.querySelector('.lunara-frames-sight').getAttribute('href');
    for (let old; old !== film();) {
        old = film();
        paper.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowUp', bubbles: true }));
    }
});
/** Wait until nothing moves in the city: 3 frames later it is the same picture. */
const stands = page => page.evaluate(async () => {
    const paper = document.querySelector('.lunara-frames-city-paper');
    for (let old = '', now = paper.toDataURL(); old !== now; now = paper.toDataURL()) {
        old = now;
        for (let frames = 0; frames < 3; frames++) await new Promise(requestAnimationFrame);
    }
});
/** How much of the lowest row of the city has windows. */
const street = page => page.evaluate(() => {
    const paper = document.querySelector('.lunara-frames-city-paper'), { data, width } = paper.getContext('2d').getImageData(0, paper.height - Math.round(12 * paper.height / paper.clientHeight), paper.width, 1);
    let count = 0;
    for (let n = 3; n < data.length; n += 4) if (data[n]) count++;
    return count / width;
});

/** What clicks reached in the view of a film since the last question. The tap that opens the view must not press a part of it. */
const pressed = page => page.evaluate(() => window.pressed.splice(0));

/** A finger goes over a part of the page, from one place to another. Places are shares of its width and height. */
const slide = (page, name, from, to, { steps = 8, end = 'pointerup' } = {}) => page.evaluate(async ([part, [x1, y1], [x2, y2], count, last]) => {
    const area = document.querySelector(part).getBoundingClientRect(), place = t => [area.left + area.width * (x1 + (x2 - x1) * t), area.top + area.height * (y1 + (y2 - y1) * t)], node = document.elementFromPoint(...place(0));
    const send = (type, [clientX, clientY]) => node.dispatchEvent(new PointerEvent(type, { bubbles: true, cancelable: true, clientX, clientY, pointerId: 7, isPrimary: true, pointerType: 'touch' }));
    send('pointerdown', place(0));
    for (let n = 1; n <= count; n++) { await new Promise(done => requestAnimationFrame(done)); send('pointermove', place(n / count)); }
    send(last, place(1));
}, [name, from, to, steps, end]);

/** What is wrong with the words and the targets of a page: too small, cut, at the edge, on other words, hard to hit. */
const look = page => page.evaluate(() => {
    const say = new Set(), wide = document.documentElement.clientWidth, open = document.querySelector('.lunara-frames-view[open]'), lines = [];
    const seen = node => node.checkVisibility({ opacityProperty: true, visibilityProperty: true, checkOpacity: true, checkVisibilityCSS: true });
    const what = node => `"${(node.getAttribute('aria-label') || node.textContent || node.placeholder || node.className).trim().slice(0, 32)}"`;
    if (document.documentElement.scrollWidth > wide) say.add(`the page is ${document.documentElement.scrollWidth}px wide`);
    (open ? [open] : [...document.querySelectorAll('.lunara-frames')]).forEach(part => {
        const write = document.createTreeWalker(part, NodeFilter.SHOW_TEXT);
        while (write.nextNode()) {
            const words = write.currentNode, node = words.parentElement;
            if (!words.data.trim() || !seen(node) || node.closest('.lunara-frames-unseen, .lunara-frames-digits, .lunara-frames-ribbon, .lunara-frames-tile:not(.is-near, :hover) .lunara-frames-tile-words') || (!open && node.closest('dialog'))) continue;
            const range = document.createRange(), size = parseFloat(getComputedStyle(node).fontSize);
            range.selectNodeContents(words);
            if (size < 13) say.add(`${what(node)} is small`);
            const row = node.closest('.lunara-frames-year-line'); // Without the script a finger moves this row of links.
            [...range.getClientRects()].filter(area => area.width > 1).forEach(area => {
                if (!(row && row.scrollWidth > row.clientWidth) && (area.left < 5 || area.right > wide - 5)) say.add(`${what(node)} comes to the edge of the screen`);
                for (let out = node; out !== document.body; out = out.parentElement) {
                    const { overflowX, overflowY } = getComputedStyle(out), edge = out.getBoundingClientRect(), rolls = value => /auto|scroll/.test(value);
                    if ((overflowX !== 'visible' && !rolls(overflowX) && (area.left < edge.left - 1 || area.right > edge.right + 1)) || (overflowY !== 'visible' && !rolls(overflowY) && (area.top + size * .3 < edge.top || area.bottom - size * .3 > edge.bottom))) { say.add(`${what(node)} is cut`); break; }
                    if (rolls(overflowY) || rolls(overflowX)) break; // A reader can move what is in it.
                }
                lines.push([node, area.left + 1, area.top + size * .28, area.right - 1, area.bottom - size * .28]);
            });
        }
        part.querySelectorAll('*').forEach(node => { // Chrome can leave the old color of such a box on the screen.
            const { overflowX, overflowY, transitionProperty } = getComputedStyle(node);
            if (/auto|scroll/.test(overflowX + overflowY) && /background/.test(transitionProperty)) say.add(`${node.className} scrolls, and its ground has a transition`);
        });
        const rule = part.appendChild(document.createElement('i'));
        rule.style.cssText = 'position:absolute;width:var(--side)';
        const side = rule.offsetWidth;
        rule.remove();
        part.querySelectorAll('.lunara-frames-item-words, .lunara-frames-door-words, .lunara-frames-year-door span').forEach(words => {
            if (!seen(words)) return;
            const { left, right } = words.getBoundingClientRect(), { paddingLeft, paddingRight } = getComputedStyle(words);
            if (left < 1 && Math.abs(parseFloat(paddingLeft) - side) > 1) say.add(`${what(words)} starts at ${paddingLeft}, and the headings at ${side}px`);
            if (right > wide - 1 && parseFloat(paddingRight) < side - 1) say.add(`${what(words)} can come to ${paddingRight} from the edge of the screen`);
        });
        part.querySelectorAll('a, button, input, [role="slider"], canvas[tabindex]').forEach(node => {
            if (!seen(node) || (!open && node.closest('dialog')) || node.matches('.lunara-frames-ribbon')) return;
            const area = node.getBoundingClientRect();
            if (area.height < (wide > 999 && node.closest('.lunara-frames-year-line') ? 24 : 43.5) || area.width < 30) say.add(`${what(node)} is hard to hit: ${Math.round(area.width)}x${Math.round(area.height)}px`);
            if (node.placeholder && !node.value) {
                const ink = getComputedStyle(node, '::placeholder'), pen = document.createElement('canvas').getContext('2d');
                pen.font = `${ink.fontWeight} ${ink.fontSize} ${ink.fontFamily}`;
                if (ink.fontSize !== getComputedStyle(node).fontSize && pen.measureText(node.placeholder).width > node.clientWidth) say.add(`${what(node)} is cut`); // Safari does not tell the size of these words.
            }
        });
    });
    lines.forEach(([node, left, top, right, bottom], n) => lines.slice(n + 1).forEach(([other, left2, top2, right2, bottom2]) => {
        if (node !== other && Math.min(right, right2) - Math.max(left, left2) > 1 && Math.min(bottom, bottom2) - Math.max(top, top2) > 1) say.add(`${what(node)} lies on ${what(other)}`);
    }));
    return [...say];
});

/** The words that stand where a phone on its side has its camera. Only Chrome can say that a screen has one. */
async function behind(page) {
    const wide = 62, link = await page.context().newCDPSession(page);
    await link.send('Emulation.setSafeAreaInsetsOverride', { insets: { left: wide, leftMax: wide, right: wide, rightMax: wide } });
    await page.reload();
    await ready(page);
    return page.evaluate(edge => {
        const say = new Set(), range = document.createRange();
        document.querySelectorAll('.lunara-frames').forEach(part => {
            const write = document.createTreeWalker(part, NodeFilter.SHOW_TEXT);
            while (write.nextNode()) {
                const words = write.currentNode, node = words.parentElement;
                if (!words.data.trim() || node.closest('dialog, .lunara-frames-unseen')) continue;
                range.selectNodeContents(words);
                if ([...range.getClientRects()].some(area => area.width > 1 && (area.left < edge - 4 || area.right > innerWidth - edge + 4))) say.add(words.data.trim().slice(0, 32));
            }
        });
        return [...say];
    }, wide);
}

const parts = {
    /* Every page on every screen: complete words, targets for a finger, and the main point of each still in view. */
    async layout() {
        const pages = ['/author/dana/', '/review-year/2025/', '/review-year/2004/', '/review-year/2021/', '/category/reviews/', '/tag/two/', '/oscar-facts/', '/oscar-facts/entry-31310/', '/oscar-facts/entry-31338/', '/oscar-facts/entry-31356/', '/oscar-facts/entry-40003/', '/oscars/', '/search/?q=', '/search/?q=ambr%20harbour', '/search/?q=zzxqw', '/search/?q=coal', '/search/?q=violet'];
        await each(some(SCREENS).flatMap(([width, height]) => pages.map(address => [width, height, address])), async (width, height, address) => {
            const { page, done } = await open(address, { width, height }), where = `${address} at ${width}x${height}`;
            same(await look(page), [], where);
            if (address !== '/oscars/') same(await page.evaluate(() => { const { left, right } = document.querySelector('.lunara-frames').getBoundingClientRect(); return [left, right - document.documentElement.clientWidth]; }), [0, 0], `${where} goes from edge to edge`);
            const places = () => /^.(review-year|category|search.*coal)/.test(address) ? strip(page).then(one => [one]) : cuts(page, address === '/author/dana/' ? '.lunara-frames-sky' : '.lunara-frames-scene'), [first] = await places();
            if (/tag/.test(address) || told(address)?.cuts.every(cut => cut.whole)) same(first, undefined, `${where} has no large still`);
            else {
                if (height < 500 && /fact|year|category|search/.test(address)) yes(height - first.y > first.height * .5, `${where}: a phone on its side shows only ${Math.round(height - first.y)} of ${Math.round(first.height)}px of the still beside its words`);
                await go(page, first.y - Math.max(0, (height - first.height) / 2));
                await rest(page);
                const seen = await discs(page, await places());
                yes(seen.every(count => count > 25), `${where}: a main point is not in view, ${seen}`);
            }
            if (height < 500 && engine.name() === 'chromium') same(await behind(page), [], `${where}, behind the camera`);
            await done();
        });
    },

    /* The city: each window is a film, in 4 orders. What a mouse, a finger and the keys find there, and the light that goes on by itself. */
    async city() {
        const TOWERS = { // The name of each tower, and its films.
            score: [['5★', 5], ['4½★', 4.5], ['4★', 4], ['3½★', 3.5], ['3★', 3], ['2½★', 2.5], ['2★', 2], ['1★', 1]].map(([name, score]) => [name, mine.filter(one => one.score === score)]),
            year: [1958, 1984, 1997, 2004, 2016, 2021, 2024, 2025, 2026].map(year => [String(year), mine.filter(one => one.year === year)]),
            director: ['Ada Coal', 'Iris Vale'].map(by => [by.split(' ')[1], mine.filter(one => one.by === by)]),
            color: []
        };
        for (const [width, height] of some([[390, 844], [844, 390], [1440, 900], [1920, 940]])) {
            const { page, done } = await open('/author/dana/', { width, height }), touch = width < 900, paper = await box(page, '.lunara-frames-city-paper'), where = `The city at ${width}x${height}`;
            same(await page.locator('.lunara-frames-city-paper').getAttribute('aria-label'), `${mine.length} films. Move with the arrow keys, open with Enter.`, `${where} says what it is`);
            same(await lit(page), ['The Amber Harbor', '/reviews/entry-101/'], `${where} starts with the film that the server printed`);
            for (const [kind, towers] of Object.entries(TOWERS)) {
                await page.locator(`.lunara-frames-ways button[value="${kind}"]`).click();
                await rest(page);
                same(await page.locator('.lunara-frames-ways [aria-pressed="true"]').allInnerTexts(), [kind[0].toUpperCase() + kind.slice(1)], `${where}: one order is on`);
                const signs = await page.locator('.lunara-frames-sign').evaluateAll(all => all.map(sign => { const area = sign.getBoundingClientRect(); return [sign.querySelector('b').textContent.split(' ').pop(), sign.getAttribute('aria-label'), area.left + area.width / 2]; })); // A large screen has room for the complete name of a director.
                if (kind !== 'year' || width > 800) same(signs.map(([name]) => name), towers.map(([name]) => name), `${where}: the towers by ${kind}`);
                else yes(signs.length > 5 && signs.at(-1)[0] === '2026', `${where}: as many years as have room, and the last one`);
                signs.forEach(([name, label]) => yes(label.endsWith(`, ${towers.find(one => one[0] === name)[1].length} film${towers.find(one => one[0] === name)[1].length > 1 ? 's' : ''}`), `${where}: ${label}`));
                // A window in the lowest row of each tower, beside the middle, and in the order of the colors some windows of that row.
                const spots = (signs.length ? signs.map(([name, , x]) => [name, x + 5]) : [.11, .31, .52, .71, .9].map(x => ['', width * x])).map(([name, x]) => [name, x, paper.y + paper.height - (touch ? 3 : 6)]);
                await go(page, 0);
                await high(page);
                await rest(page);
                const drawn = await pixels(page, (read, all) => all.map(([, x, y]) => y < innerHeight ? [0, 4, 8, 12].map(up => read(x, y - up)) : []), spots), found = new Set();
                for (const [n, [name, x, y]] of spots.entries()) {
                    if (y > height) continue;
                    if (touch) await high(page);
                    await (touch ? page.touchscreen.tap(x, y) : page.mouse.move(x, y));
                    const [now, url] = await lit(page), one = film('url', url);
                    found.add(now);
                    if (name && x > 24 && x < width - 24) yes(towers.find(([sign]) => sign === name)[1].some(other => other.url === url), `${where}: ${now} does not belong to ${name}`);
                    const must = hue(paint(one)), near = color => Math.min(Math.abs(hue(color) - must), 360 - Math.abs(hue(color) - must)) < 14;
                    if (must >= 0 && one.id !== 119) yes(drawn[n].some(near), `${where}, by ${kind}: the window of ${now} has the colors ${drawn[n].join(' ')}, not ${paint(one)}`); // Black bars belong to 119.
                }
                yes(found.size > (kind === 'director' ? 0 : 3) || height < 500, `${where}, by ${kind}: the windows are ${[...found]}`);
            }
            if (touch) { // One tap on a window gives it the light and makes it large. The next one opens its film, also at the edge of the large window.
                const base = Math.min(paper.y + paper.height, height) - 4, open = () => page.locator('.lunara-frames-view[open]').count();
                await high(page);
                await page.touchscreen.tap(width * .5, base);
                await rest(page);
                const [name] = await lit(page), [x, y, wide, tall] = await light(page, width * .5, base);
                same(await open(), 0, `${where}: the first tap opens nothing`);
                yes(wide > 60 && tall > 32, `${where}: the window with the light is ${wide}x${tall}px`);
                await page.touchscreen.tap(x + 6, y + 6);
                await rest(page);
                same([await open(), await open() && await text(page, 'view[open] h2'), await pressed(page)], [1, name, []], `${where}: a tap on the window with the light opens its film, and does nothing else`);
            }
            await done();
        }
    },

    /* The light goes from film to film by itself, until a reader stops it or has the mouse on the city. */
    async tour() {
        const { page, done } = await open('/author/dana/', { calm: false, time: new Date('2026-12-27T18:00:00Z') }), button = page.locator('.lunara-frames-tour'), paper = await box(page, '.lunara-frames-city-paper');
        const names = [101, 102, 103, 104].map(id => film('id', id).film), now = async () => (await lit(page))[0], wait = ms => page.clock.runFor(ms);
        await hold(page);
        const first = await now();
        same([names.includes(first), await button.getAttribute('aria-label')], [true, 'Stop the tour'], 'The tour starts by itself');
        const [second] = await change(page, now), [third, time] = await change(page, now), fourth = names[(names.indexOf(third) + 1) % names.length];
        same([second, third], [1, 2].map(step => names[(names.indexOf(first) + step) % names.length]), 'One film after the other has the light');
        yes(time > 4 && time < 6, `Each one has it for ${time} seconds`);
        yes(await page.locator('.lunara-frames-city-hint').count(), 'A line says what the windows are');
        await button.click();
        await wait(15000);
        same([await now(), await button.getAttribute('aria-label'), await button.getAttribute('aria-pressed')], [third, 'Start the tour', 'false'], 'The button stops it');
        await button.click();
        await wait(500);
        same(await now(), fourth, 'And starts it again');
        await page.mouse.move(paper.x + paper.width * .075, paper.y + paper.height - 20);
        const held = await now();
        yes(held !== fourth, 'The window under the mouse has the light');
        await page.locator('.lunara-frames-city-hint').waitFor({ state: 'detached' });
        await wait(20000);
        same(await now(), held, 'It stays while the mouse is there');
        await page.mouse.move(paper.x + 300, paper.y - 60);
        await wait(3400);
        yes(await now() !== held, 'The tour goes on when the mouse leaves');
        await go(page, 1500);
        const away = await now();
        await wait(12000);
        same(await now(), away, 'It waits while the city is not on the screen');
        await page.locator('.lunara-frames-ways button[value="director"]').click();
        same(await now(), film('id', 106).film, 'Another order has another tour');
        await done();

        const calm = await open('/author/dana/', { time: new Date('2026-12-27T18:00:00Z') });
        await calm.page.clock.runFor(30000);
        same([(await lit(calm.page))[0], await calm.page.locator('.lunara-frames-tour').getAttribute('aria-pressed')], [names[0], 'false'], 'With less motion nothing moves by itself, and the film of the server has the light');
        await calm.done();
    },

    /* The wall below the city: each film one time, no gap, no film on another one, a name for each part, and the line at the side. */
    async wall() {
        const NAMES = { score: ['5 of 5 stars', '4.5 of 5 stars', '4 of 5 stars', '3.5 of 5 stars', '3 of 5 stars', '2.5 of 5 stars', '2 of 5 stars', '1 of 5 stars', 'No score'], year: ['2026', '2025', '2024', '2021', '2016', '2004', '1997', '1984', '1958', 'No year'], director: ['Ada Coal', 'Iris Vale', 'Everyone else'], color: [] };
        await each(some([[320, 568], [390, 844], [768, 1024], [1024, 768], [1440, 900], [1920, 940], [2560, 1270]]).flatMap(([width, height]) => Object.keys(NAMES).map(kind => [width, height, kind])), async (width, height, kind) => {
            const { page, done } = await open('/author/dana/', { width, height }), where = `The wall by ${kind} at ${width}px`;
            await page.locator(`.lunara-frames-ways button[value="${kind}"]`).click();
            const wall = await page.evaluate(async () => {
                const box = document.querySelector('.lunara-frames-wall.is-built'), all = new Map(), top = box.getBoundingClientRect().top + scrollY, order = [];
                for (let y = top - 200; y < top + box.clientHeight; y += innerHeight * .8) {
                    scrollTo({ top: y, behavior: 'instant' });
                    await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(() => requestAnimationFrame(done))));
                    const from = box.getBoundingClientRect();
                    box.querySelectorAll('.lunara-frames-sheet:not(.is-out) > *').forEach(part => {
                        const area = part.getBoundingClientRect(), star = part.querySelector('[role="img"]'), title = part.querySelector('.lunara-frames-tile-words b');
                        if (title) title.textContent = 'Star Wars: The Mandalorian and Grogu'; // One of the longest titles
                        all.set(part.style.transform, { film: part.getAttribute('href'), name: part.matches('.lunara-frames-chapter') ? star ? star.getAttribute('aria-label') : part.querySelector('h2').textContent : '', x: area.left - from.left, y: area.top - from.top, w: area.width, h: area.height, words: title ? title.parentElement.offsetHeight / area.height : 0 });
                    });
                }
                return { wide: box.clientWidth, tall: box.clientHeight, parts: [...all.values()].sort((a, b) => a.y - b.y || a.x - b.x) };
            });
            const tiles = wall.parts.filter(part => part.film), lies = [];
            same(tiles.map(tile => tile.film).sort(), mine.map(one => one.url).sort(), `${where} has each film one time`);
            same(wall.parts.filter(part => part.name).map(part => part.name), NAMES[kind], `${where} has its names in their order`);
            wall.parts.forEach((one, n) => wall.parts.slice(n + 1).forEach(other => { if (Math.min(one.x + one.w, other.x + other.w) - Math.max(one.x, other.x) > .5 && Math.min(one.y + one.h, other.y + other.h) - Math.max(one.y, other.y) > .5) lies.push(`${one.film || one.name} on ${other.film || other.name}`); }));
            same(lies, [], `${where}: no still lies on another one`);
            const full = wall.parts.reduce((sum, { w, h }) => sum + w * h, 0) / (wall.wide * wall.tall);
            yes(Math.abs(full - 1) < .0005, `${where} is ${(full * 100).toFixed(2)}% full`);
            same(tiles.filter(({ w, h }) => Math.abs(w / h - 16 / 9) > .06).map(tile => tile.film), [], `${where}: each still is 16:9`);
            if (width > 999) same(tiles.filter(({ words }) => words > .72).map(({ w, words }) => `${Math.round(words * 100)}% of ${Math.round(w)}px`), [], `${where}: a long title leaves room for its still under the mouse`);
            if (kind === 'score') yes(tiles.find(tile => film('url', tile.film).score === 5).w > tiles.find(tile => film('url', tile.film).score === 1).w * (width < 700 ? 1 : 1.5), `${where}: a better film has a larger still`);
            await done();
        });

        for (const [width, height] of some([[390, 844], [1440, 900]])) {
            const { page, done } = await open('/author/dana/', { width, height, calm: false }), line = page.locator('.lunara-frames-ribbon'), where = `The line at the side at ${width}px`;
            const top = await page.evaluate(() => document.querySelector('.lunara-frames-wall').getBoundingClientRect().top + scrollY - 67), tall = await page.evaluate(() => document.querySelector('.lunara-frames-wall').clientHeight);
            yes(!await line.isVisible(), `${where} is not there above the wall`);
            await go(page, top);
            await until(page, () => document.querySelector('.lunara-frames-ribbon.is-on'));
            same(await line.getAttribute('aria-valuenow'), '0', `${where} starts with 0`);
            await line.focus();
            await page.keyboard.press('End');
            await until(page, () => document.querySelector('.lunara-frames-ribbon').getAttribute('aria-valuenow') === '100');
            yes(Math.abs(await page.evaluate(() => scrollY + innerHeight) - top - 67 - tall) < 3, `${where}: the end is the end of the wall`);
            same(await line.getAttribute('aria-valuetext'), 'No score', `${where} says where a reader is`);
            await until(page, () => [...document.querySelectorAll('.lunara-frames-tile')].filter(tile => { const { top, bottom } = tile.getBoundingClientRect(); return bottom > 0 && top < innerHeight; }).every(tile => tile.querySelector('img')));
            const area = await line.boundingBox();
            await page.mouse.move(area.x + area.width / 2, area.y + 2);
            await page.mouse.down();
            await page.mouse.move(area.x + area.width / 2, area.y + area.height / 2, { steps: 4 });
            await until(page, () => Math.abs(document.querySelector('.lunara-frames-ribbon').getAttribute('aria-valuenow') - 50) < 3);
            yes(await page.locator('.lunara-frames-ribbon-name').evaluate(name => { const { left, right, top, bottom } = name.getBoundingClientRect(); return left > 0 && right < innerWidth && top > 0 && bottom < innerHeight && name.checkVisibility(); }), `${where} says its place beside the finger`);
            await page.mouse.up();
            same(await page.evaluate(() => scrollX), 0, `${where}: the page does not move sideways`);
            await go(page, 0);
            const sign = page.locator('.lunara-frames-sign').nth(2);
            await sign.click();
            await until(page, () => { const name = [...document.querySelectorAll('.lunara-frames-chapter')].find(one => one.querySelector('[aria-label="4 of 5 stars"]')); return name && Math.abs(name.getBoundingClientRect().top - 67) < 2; });
            checks++;
            await done();
        }
    },

    /* One film over the page: from a tap, to the next ones, and back to the place on the page. */
    async view() {
        const shown = page => page.evaluate(() => { const box = document.querySelector('.lunara-frames-view[open]'); return box ? [box.querySelector('h2').textContent, box.querySelector('.lunara-frames-view-count').textContent, box.querySelector('.lunara-frames-button').getAttribute('href')] : null; });
        const gone = page => until(page, () => !document.querySelector('.lunara-frames-view[open]'));
        /** Press the line of colors at each place, until this film is there. */
        const pick = (page, url) => page.evaluate(want => {
            const line = document.querySelector('.lunara-frames-view .lunara-frames-cells'), { left, top, width } = line.getBoundingClientRect(), count = Number(line.getAttribute('aria-valuemax'));
            for (let n = 0; n < count && document.querySelector('.lunara-frames-view .lunara-frames-button').getAttribute('href') !== want; n++) ['pointerdown', 'pointerup'].forEach(type => line.dispatchEvent(new PointerEvent(type, { bubbles: true, clientX: left + width * (n + .5) / count, clientY: top + 8 })));
        }, url);
        /** From now on, notes where the still of a view starts its movement. */
        const starts = page => page.evaluate(() => {
            const animate = Element.prototype.animate;
            Element.prototype.animate = function (...how) {
                const move = animate.apply(this, how);
                if (this.matches('.lunara-frames-view > .lunara-frames-scene')) {
                    move.pause();
                    move.currentTime = 0;
                    const { x, y, width, height } = this.getBoundingClientRect();
                    window.start = [x, y, width, height];
                    move.play();
                }
                return move;
            };
        });
        const grows = async (page, place, message) => { const start = await page.evaluate(() => window.start); yes(start && start.every((part, n) => Math.abs(part - place[n]) < 2.5), `${message}: it starts at ${start && start.map(Math.round)}, not at ${place.map(Math.round)}`); };
        // The special films on every screen: a very long title, a long text, a main point at each side of the still, a still from an upload, a white one.
        await each(some(SCREENS), async (width, height) => {
            const { page, done } = await open('/author/dana/', { width, height }), where = `at ${width}x${height}`;
            await page.locator('.lunara-frames-sight').click();
            for (const id of [142, 113, 121, 124, 127, 130, 108, 118]) {
                const one = film('id', id);
                await pick(page, one.url);
                await rest(page);
                same((await shown(page) || []).filter((part, n) => n !== 1), [one.film, one.url], `The line leads to film ${id} ${where}`);
                same(await look(page), [], `The words of film ${id} ${where}`);
                const [seen] = await discs(page, await cuts(page, '.lunara-frames-view'));
                yes(seen > 25, `The main point of film ${id} is not in view ${where}: ${seen}`);
                if (width > 320) yes(await page.locator('.lunara-frames-view .lunara-frames-button').evaluate(link => link.getBoundingClientRect().bottom < Math.min(innerHeight, link.parentElement.getBoundingClientRect().bottom)), `The way to the review of film ${id} is on the screen ${where}`);
            }
            await page.getByRole('button', { name: 'Close' }).click();
            await gone(page);
            same(at(page), '/author/dana/', `Closed ${where}, the page is still there`);
            await done();
        });

        for (const [width, height] of some([[390, 844], [1440, 900]])) {
            const { page, done } = await open('/author/dana/', { width, height, calm: false }), phone = width < 900, where = `at ${width}px`;
            const tile = page.locator('.lunara-frames-tile').nth(1);
            await tile.scrollIntoViewIfNeeded();
            await rest(page);
            const from = await page.evaluate(() => scrollY), url = await tile.getAttribute('href'), place = await tile.boundingBox();
            await starts(page);
            await (phone ? tile.tap() : tile.click());
            await rest(page);
            const [name, count, link] = await shown(page);
            same([link, count, name], [url, `2 of ${mine.length}`, film('url', url).film], `A tap on a still opens its film ${where}`);
            await grows(page, [place.x, place.y, place.width, place.height], `The film comes out of its still ${where}`);
            const steps = {
                button: async () => page.getByRole('button', { name: 'The next film' }).click(),
                key: async () => page.keyboard.press('ArrowRight'),
                finger: async () => slide(page, '.lunara-frames-view', [.8, .3], [.2, .3])
            };
            let n = 2;
            for (const [how, step] of Object.entries(steps)) {
                await step();
                n++;
                await until(page, text => document.querySelector('.lunara-frames-view-count').textContent === text, `${n} of ${mine.length}`);
                await rest(page);
                const [now, , to] = await shown(page);
                same(film('url', to).film, now, `The ${how} brings the next film ${where}`);
                same(await page.locator('.lunara-frames-view .lunara-frames-face').count(), 1, `One picture stays after the ${how} ${where}`);
                same(await look(page), [], `Its words after the ${how} ${where}`);
            }
            await slide(page, '.lunara-frames-view', [.5, .3], [.5 - 20 / width, .3], { steps: 2 });
            await rest(page);
            same((await shown(page))[1], `5 of ${mine.length}`, `A finger that moves only a little changes nothing ${where}`);
            await page.getByRole('button', { name: 'The film before' }).click();
            await page.keyboard.press('ArrowLeft');
            await until(page, text => document.querySelector('.lunara-frames-view-count').textContent === text, `3 of ${mine.length}`);
            const line = page.locator('.lunara-frames-view .lunara-frames-cells'), area = await line.boundingBox();
            await page.mouse.click(area.x + area.width - 2, area.y + 8);
            await until(page, text => document.querySelector('.lunara-frames-view-count').textContent === text, `${mine.length} of ${mine.length}`);
            await page.getByRole('button', { name: 'The next film' }).click();
            await until(page, text => document.querySelector('.lunara-frames-view-count').textContent === text, `1 of ${mine.length}`);
            await rest(page);

            // To the review, and back to the film. Then the way back closes it, at the same place of the page.
            await page.waitForTimeout(500);
            const last = await shown(page);
            await page.locator('.lunara-frames-view .lunara-frames-button').click();
            await page.waitForURL('**' + last[2]);
            await page.goBack();
            await page.waitForSelector('.lunara-frames-view[open]');
            await page.evaluate(() => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done))));
            const windows = await street(page);
            await ready(page);
            same((await shown(page) || [])[0], last[0], `The way back from the review ends at the film ${where}`);
            await stands(page);
            const complete = await street(page);
            yes(complete > .4 && windows > complete - .1, `The city stands there at once after the way back ${where}: ${windows}, then ${complete}`);
            const sheet = await page.locator('.lunara-frames-sheet').elementHandle();
            await page.goBack();
            await gone(page);
            same(at(page), '/author/dana/', `The next way back closes it ${where}`);
            yes(Math.abs(await page.evaluate(() => scrollY) - from) < 3, `The page is where the reader left it ${where}: ${await page.evaluate(() => scrollY)}, not ${from}`);
            await rest(page);
            yes(await sheet.evaluate(node => node.isConnected), `The wall below the film is the same one after it closes ${where}`);
            const again = page.locator('.lunara-frames-tile').nth(1);
            await again.focus();
            await page.keyboard.press('Enter');
            await rest(page);
            yes(await shown(page), `Enter opens a film ${where}`);
            await page.keyboard.press('Escape');
            await gone(page);
            same(await page.evaluate(() => document.activeElement.classList[0]), 'lunara-frames-tile', `Escape closes it, and the keys go on from its still ${where}`);

            // From the city it comes out of the window with the light.
            await go(page, 0);
            await high(page);
            await stands(page);
            await starts(page);
            const paper = await box(page, '.lunara-frames-city-paper'), sign = await page.locator('.lunara-frames-sign').nth(2).boundingBox(), spot = [sign.x + sign.width / 2 + 5, Math.min(paper.y + paper.height, height) - 8];
            await (phone ? page.touchscreen.tap(...spot) : page.mouse.move(...spot));
            await stands(page);
            const large = await light(page, ...spot);
            await (phone ? page.touchscreen.tap(...spot) : page.mouse.click(...spot));
            await rest(page);
            await grows(page, large, `The film comes out of its window ${where}`);
            await done();
        }
    },

    /* The screen turns in the middle of the wall. The film there stays there, also when it covers the page at that time, and its still keeps the focus. */
    async turn() {
        const middle = page => page.evaluate(() => {
            const away = tile => { const { top, bottom } = tile.getBoundingClientRect(); return Math.abs((top + bottom - innerHeight) / 2); };
            return [...document.querySelectorAll('.lunara-frames-sheet:not(.is-out) .lunara-frames-tile')].sort((a, b) => away(a) - away(b))[0].getAttribute('href');
        });
        await each(some([[390, 844], [768, 1024], [844, 390], [1440, 900]]).flatMap(size => [[...size, ''], [...size, ', with an open film']]), async (width, height, covered) => {
            const { page, done } = await open('/author/dana/', { width, height, calm: false }), where = `from ${width}x${height}${covered}`;
            await go(page, await page.evaluate(() => { const { top, height } = document.querySelector('.lunara-frames-wall').getBoundingClientRect(); return top + scrollY + height * .4; }));
            await rest(page);
            const url = await middle(page), film = page.locator(`.lunara-frames-tile[href="${url}"]`);
            await film.evaluate(tile => tile.focus({ preventScroll: true }));
            if (covered) await film.click();
            for (const [when, size] of [['after a turn', { width: height, height: width }], ['after the turn back', { width, height }]]) {
                await rest(page);
                await page.setViewportSize(size);
                if (covered && when === 'after a turn') {
                    await rest(page);
                    await page.getByRole('button', { name: 'Close' }).click();
                }
                await until(page, () => {
                    const right = document.querySelector('.lunara-frames-wall').getBoundingClientRect().right, paper = document.querySelector('.lunara-frames-city-paper');
                    return !document.querySelector('.lunara-frames-view[open]') && Math.abs(paper.width / paper.clientWidth - paper.height / paper.clientHeight) < .02 && Math.abs(Math.max(...[...document.querySelectorAll('.lunara-frames-tile')].map(tile => tile.getBoundingClientRect().right)) - right) < 1;
                });
                yes(await film.evaluate(tile => { const { top, bottom } = tile.getBoundingClientRect(); return Math.abs((top + bottom - innerHeight) / 2) < 3; }), `The film stays in the middle ${when} ${where}`);
                same(await page.evaluate(() => document.activeElement.getAttribute('href')), url, `The keys go on from the same still ${when} ${where}`);
            }
            await done();
        });
    },

    /* The page of a year: its strips, the buttons, the line of all years, and what follows them: the address, the title, the wall and the doors. */
    async years() {
        const all = year => films.filter(one => one.year === year).sort((a, b) => a.o - b.o), say = n => n + (n === 1 ? ' film' : ' films');
        const cap = page => page.locator('.lunara-frames-cap').getAttribute('href');
        const state = page => page.evaluate(() => {
            const at = name => document.querySelector('.lunara-frames-' + name), digits = [...document.querySelectorAll('.lunara-frames-roll')].map(roll => -/-?\d+/.exec(roll.style.transform)[0] / 10).join('');
            return [digits, at('year-line').getAttribute('aria-valuenow'), at('strips canvas').getAttribute('aria-valuemax'), at('year-count').textContent, document.title, location.pathname];
        });
        const is = async (page, year, where) => {
            await until(page, now => location.pathname === `/review-year/${now}/`, year);
            await rest(page);
            const own = all(year);
            same(await state(page), [String(year), String(year), String(own.length), say(own.length), `Films from ${year} – Lunara Film`, `/review-year/${year}/`], `${where}: the year ${year}`);
            same(film('url', await cap(page)).year, year, `${where}: a film of ${year} is open`);
            same(await page.locator('.lunara-frames-wall').isVisible(), own.length > 5, `${where}: ${year} has a wall when it has 6 films or more`);
            same(await page.locator('.lunara-frames-year-door').evaluateAll(doors => doors.map(door => door.textContent)), [2026, 2025, 2024, 2021, 2016, 2004, 1997, 1984, 1958].reverse().filter((other, n, list) => Math.abs(n - list.indexOf(year)) === 1).map(String), `${where}: the doors beside ${year}`);
        };
        for (const [width, height] of some([[390, 844], [844, 390], [1440, 900]])) {
            const { page, done } = await open('/review-year/2025/', { width, height }), touch = width < 900, where = `The years at ${width}x${height}`, line = page.locator('.lunara-frames-year-line'), paper = page.locator('.lunara-frames-strips canvas');
            const before = page.getByRole('button', { name: 'The year before' }), next = page.getByRole('button', { name: 'The next year' });
            same(await state(page), ['2025', '2025', '12', '12 films', 'Films from 2025 – Lunara Film', '/review-year/2025/'], `${where} start with the year of the page`);
            same(await cap(page), /lunara-frames-cap" href="([^"]+)/.exec(made.pages['/review-year/2025/'].html)[1], `${where}: the film that the server printed stays open`);

            // The strips: the open one, another one, the keys, and the film over the page.
            const own = all(2025), seen = async () => await paper.getAttribute('aria-valuenow') - 1;
            await paper.scrollIntoViewIfNeeded();
            const area = await paper.boundingBox(), spot = [area.x + area.width * .06, area.y + area.height / 2];
            await (touch ? page.touchscreen.tap(...spot) : page.mouse.move(...spot));
            const first = await seen();
            yes(first < 4, `${where}: the strip under the ${touch ? 'finger' : 'mouse'} opens, it is ${first}`);
            same(await cap(page), own[first].url, `${where}: the words belong to the open strip`);
            const must = made.stills[path.basename(own[first].still)][0].match(/\w\w/g).map(part => parseInt(part, 16));
            let colors = [];
            for (let tries = 0; tries < 20 && (!tries || colors.flat().some((value, n) => Math.abs(value - must[n % 3]) > 5)); tries++) colors = await pixels(page, (read, { x, y, width: wide, height: high }) => [.15, .85].map(part => read(x + wide * part, y + high * .85)), await strip(page)); // Its picture comes when it is ready.
            yes(colors.flat().every((value, n) => Math.abs(value - must[n % 3]) < 6), `${where}: the open strip shows ${own[first].film} in ${colors.join(' and ')}, not in ${must}`);
            await paper.focus();
            await page.keyboard.press('ArrowRight');
            same(await cap(page), own[first + 1].url, `${where}: a key opens the next strip`);
            await page.keyboard.press('Enter');
            await rest(page);
            same([await text(page, 'view[open] h2'), await text(page, 'view-count')], [own[first + 1].film, `${first + 2} of 12`], `${where}: Enter opens the film`);
            await page.keyboard.press('Escape');
            await until(page, () => !document.querySelector('.lunara-frames-view[open]'));
            if (touch) {
                await slide(page, '.lunara-frames-strips canvas', [.1, .5], [.95, .5]);
                same(await cap(page), own[11].url, `${where}: a finger opens one strip after the other`);
                const wide = await strip(page);
                await page.touchscreen.tap(wide.x + wide.width / 2, wide.y + wide.height / 2);
                await rest(page);
                same([await text(page, 'view-count'), await pressed(page)], ['12 of 12', []], `${where}: a tap on the open strip opens the film, and does nothing else`);
                await page.getByRole('button', { name: 'Close' }).click();
                await until(page, () => !document.querySelector('.lunara-frames-view[open]'));
            }

            // The years beside it, and the line.
            await next.click();
            await is(page, 2026, where);
            same([await before.isDisabled(), await next.isDisabled()], [false, true], `${where}: no year comes after the last one`);
            await before.click();
            await before.click();
            await is(page, 2024, where);
            await line.focus();
            for (const [key, year] of [['Home', 1958], ['ArrowRight', 1984], ['PageUp', 2024], ['End', 2026], ['ArrowLeft', 2025]]) {
                await page.keyboard.press(key);
                await is(page, year, `${where}, ${key}`);
            }
            await line.scrollIntoViewIfNeeded();
            const { x, y, width: wide } = await line.boundingBox();
            await page.mouse.move(x + wide - 3, y + 20);
            await page.mouse.down();
            await page.mouse.move(x + wide * .5, y + 20, { steps: 5 });
            await page.waitForTimeout(400);
            const middle = Number((await state(page))[0]);
            yes(middle > 1984 && middle < 2025, `${where}: the finger on the line brings the year ${middle}`);
            same(at(page), '/review-year/2025/', `${where}: the address waits for the finger`);
            await page.mouse.up();
            await is(page, middle, where);
            await done();
        }

        // By itself the next strip opens, until a reader stops it.
        const { page, done } = await open('/review-year/2025/', { calm: false, time: new Date('2026-12-27T18:00:00Z') }), now = () => page.locator('.lunara-frames-strips canvas').getAttribute('aria-valuenow').then(Number), button = page.locator('.lunara-frames-tour');
        await hold(page);
        const start = await now(), [second] = await change(page, now), [third, time] = await change(page, now);
        same([second, third], [start % 12 + 1, (start + 1) % 12 + 1], 'One strip after the other opens by itself');
        yes(time > 2 && time < 3.2, `Each one stays open for ${time} seconds`);
        await button.click();
        const stopped = await now();
        await page.clock.runFor(12000);
        same([await now(), await button.getAttribute('aria-label')], [stopped, 'Start the movement'], 'The button stops it');
        await done();
    },

    /* A category: the strips of the entries on this page. A tap goes to the entry. */
    async archive() {
        for (const [width, height] of some([[390, 844], [1440, 900]])) {
            const { page, done } = await open('/category/reviews/', { width, height }), where = `A category at ${width}px`, paper = page.locator('.lunara-frames-strips canvas');
            const items = await page.locator('.lunara-frames-item[data-still]').evaluateAll(all => all.filter(item => item.dataset.still).map(item => [item.querySelector('a').getAttribute('href'), item.querySelector('b').textContent]));
            same(await paper.getAttribute('aria-valuemax'), String(items.length), `${where} has a strip for each entry with a still`);
            await paper.focus();
            await page.keyboard.press('ArrowLeft');
            const n = await paper.getAttribute('aria-valuenow') - 1;
            same(await page.locator('.lunara-frames-cap').evaluate(cap => [new URL(cap.href).pathname, cap.querySelector('b').textContent]), items[n], `${where}: the words belong to the open strip`);
            await rest(page);
            const wide = await strip(page);
            await (width < 900 ? page.touchscreen : page.mouse)[width < 900 ? 'tap' : 'click'](wide.x + wide.width / 2, wide.y + wide.height / 2);
            await page.waitForURL('**' + (width < 900 ? items[n][0] : '/entry-*/'));
            checks++;
            await done();
        }
        const { page, done } = await open('/tag/two/');
        same([await page.locator('.lunara-frames-item').count(), await page.locator('.lunara-frames-strips').count(), await page.evaluate(() => Boolean(window.LunaraFrames))], [2, 0, false], 'A tag with 2 entries has 2 tiles, and needs no script');
        await done();
    },

    /* The deck of the Oscar facts: a link, a key, a finger, the line of colors and a picture below it bring another fact. */
    async facts() {
        const count = facts.length, plain = html => html.replace(/\s+/g, ' ').trim();
        const state = page => page.evaluate(() => {
            const at = name => document.querySelector('.lunara-frames-fact-' + name), say = node => node.textContent.replace(/\s+/g, ' ').trim();
            return { text: say(at('text')), mark: say(at('text').querySelector('em') || at('text')), more: at('more').hidden ? [] : [...at('more').children].map(say), count: say(at('count')), before: at('foot').querySelector('[rel="prev"]').getAttribute('href'), next: at('foot').querySelector('[rel="next"]').getAttribute('href'), cuts: document.querySelectorAll('.lunara-frames-fact-stage .lunara-frames-cut').length };
        });
        const whole = fact => fact.cuts.some(cut => cut.whole);
        yes(facts.filter(whole).length === 1, 'One of the facts shows a poster');
        const must = n => { const fact = facts[(n + count) % count]; return { text: fact.text, mark: fact.mark || fact.text, more: fact.more, count: `${(n + count) % count + 1} of ${count}`, before: facts[(n - 1 + count) % count].url, next: facts[(n + 1) % count].url, cuts: fact.cuts.length }; };
        await each(some([[390, 844], [844, 390], [1440, 900]]), async (width, height) => {
            const { page, done } = await open('/oscar-facts/', { width, height, calm: false }), where = `The facts at ${width}x${height}`;
            const is = async (n, how) => {
                await until(page, words => document.querySelector('.lunara-frames-fact-count').textContent === words, must(n).count);
                await rest(page);
                same(await state(page), must(n), `${where}, ${how}`);
                same(await look(page), [], `${where}, ${how}`);
                if (whole(facts[(n + count) % count])) await poster(page, '.lunara-frames-fact-stage', `${where}, ${how}`);
            };
            const url = facts.findIndex(fact => fact.url === new URL(page.url()).pathname), start = Number((await text(page, 'fact-count')).split(' ')[0]) - 1;
            same(url, -1, `${where} start at the address of the list`);
            await is(start, 'the start');
            await page.locator('.lunara-frames-fact-foot [rel="next"]').click();
            await is(start + 1, 'the link');
            await page.keyboard.press('ArrowRight');
            await is(start + 2, 'a key');
            await until(page, ([to, title]) => location.pathname === to && document.title === title, [facts[(start + 2) % count].url, `${facts[(start + 2) % count].title} – Lunara Film`]);
            checks++;
            await slide(page, '.lunara-frames-fact-stage', [.8, .2], [.25, .2]);
            await is(start + 3, 'a finger to the left');
            await slide(page, '.lunara-frames-fact-stage', [.25, .2], [.8, .2]);
            await is(start + 2, 'a finger to the right');
            await page.locator('.lunara-frames-fact-foot [rel="prev"]').click();
            await page.keyboard.press('ArrowLeft');
            await page.keyboard.press('ArrowLeft');
            await is(start - 1, 'backwards, from the first to the last');
            const line = await box(page, '.lunara-frames-cells');
            await page.mouse.click(line.x + line.width * .5, line.y + 6);
            await is(Math.floor(count / 2), 'the line');
            for (const [n, fact] of facts.entries()) {
                const card = page.locator(`[data-fact="${fact.id}"]`).last();
                if (n % 3 || !await card.count()) continue;
                await press(page, card, width < 900);
                await is(n, `the picture of ${fact.id}`);
                await until(page, () => scrollY < 2).catch(async () => faults.push(`${where}: after a tap on the picture of ${fact.id} the page stands at ${await page.evaluate(() => `${scrollY} of ${document.documentElement.scrollHeight}`)}`));
            }
            await page.reload();
            await ready(page);
            same((await state(page)).count, must(facts.length - 1 - (facts.length - 1) % 3).count, `${where}: a new start stays at the fact`);
            await done();
        });
        // On a computer every fact fits on the screen, and its links stay under the mouse.
        await each(some([[1024, 768], [1366, 650], [1440, 900]]), async (width, height) => {
            const { page, done } = await open('/oscar-facts/', { width, height }), places = new Set();
            for (let n = 0; n < count; n++) {
                await page.locator('.lunara-frames-fact-foot [rel="next"]').click();
                await rest(page);
                if (await page.locator('.lunara-frames-fact-stage .is-whole').count()) await poster(page, '.lunara-frames-fact-stage', `The poster of a fact at ${width}x${height}`);
                places.add(await page.evaluate(() => { const words = document.querySelector('.lunara-frames-fact-words'); return `${Math.round(document.querySelector('.lunara-frames-fact-foot').getBoundingClientRect().top)}px, ${Math.max(0, words.scrollHeight - words.clientHeight - 1)}px too long`; }));
            }
            yes(places.size === 1 && / 0px/.test([...places][0]), `The links of the facts stay in their place at ${width}x${height}: ${[...places]}`);
            await done();
        });
        // On a phone on its side many words make the stage higher than the screen. The poster stays in the first view.
        const { page: side, done: end } = await open(facts.find(whole).url, { width: 844, height: 390 });
        await side.locator('.lunara-frames-fact-more').evaluate(node => { node.hidden = false; node.innerHTML = `<p>${'Many words. '.repeat(90)}</p>`; });
        await rest(side);
        yes(await side.locator('.lunara-frames-fact-stage').evaluate(node => node.offsetHeight > innerHeight + 100), 'Many words make the stage high');
        await poster(side, '.lunara-frames-fact-stage', 'A poster beside many words');
        await end();
        // Every fact has a page of its own, and a link that opens in a new window stays a link.
        await each(facts.map((fact, n) => [fact, n]), async (fact, n) => {
            const { page, done } = await open(fact.url, { width: 390, height: 844 });
            same(await state(page), must(n), `The page of fact ${fact.id}`);
            if (whole(fact)) await poster(page, '.lunara-frames-fact-stage', `The page of fact ${fact.id}`);
            const links = await page.locator('.lunara-frames-fact-links a').evaluateAll(all => all.map(link => link.pathname));
            same(links, [...new Set(fact.cuts.filter(cut => cut.film && /^tt\d+$/.test(cut.tt)).map(cut => `/oscars/title/${cut.tt}/`))], `The films of fact ${fact.id}`);
            await page.locator('.lunara-frames-fact-foot [rel="next"]').evaluate(link => { link.addEventListener('click', event => { window.held = event.defaultPrevented; event.preventDefault(); }); link.parentElement.addEventListener('click', event => { window.kept = !event.defaultPrevented; }, true); link.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, ctrlKey: true })); });
            same((await state(page)).count, must(n).count, `A tap with the control key does not turn fact ${fact.id}`);
            await done();
        });
    },

    /* The fact of the day: the clock of the reader decides, also on a copy of yesterday, and a button brings another one. */
    async day() {
        const noon = new Date('2026-12-27T18:00:00Z').getTime(), seen = [], texts = facts.map(fact => fact.text).sort();
        const now = page => page.evaluate(() => document.querySelector('.lunara-frames-day-text').textContent.replace(/\s+/g, ' ').trim());
        const at = async (time, keep) => { const { page, done } = await open('/oscars/', { width: 390, height: 844, time: new Date(time) }); keep(await now(page)); await done(); };
        await each(facts.map((fact, n) => [n]), n => at(noon + n * 24 * 36e5, text => { seen[n] = text; }));
        same([...seen].sort(), texts, `Each day another fact, and in ${facts.length} days each of them`);
        await at('2026-12-28T05:30:00Z', text => same(text, seen[0], 'The day of the site ends at its own midnight, not at the one of London'));
        await each(some([[320, 568], [390, 844], [1440, 900], [2560, 1270]]), async (width, height) => {
            const { page, done } = await open('/oscars/', { width, height, calm: width !== 1440 }), where = `The fact of the day at ${width}px`, order = [await now(page)], places = new Set();
            await page.locator('.lunara-frames-day').scrollIntoViewIfNeeded();
            while (order.length < facts.length) {
                await page.getByRole('button', { name: 'Another fact' }).click();
                await until(page, last => document.querySelector('.lunara-frames-day-text').textContent.replace(/\s+/g, ' ').trim() !== last, order.at(-1));
                await rest(page);
                order.push(await now(page));
                places.add(await page.evaluate(() => ['.lunara-frames-day button', '#after'].map(name => Math.round(document.querySelector(name).getBoundingClientRect().top + scrollY)).join()));
                same(await look(page), [], `${where}: ${order.at(-1).slice(0, 40)}`);
                if (await page.locator('.lunara-frames-day .is-whole').count()) {
                    await go(page, (await page.locator('.lunara-frames-day .is-whole').evaluate(node => node.getBoundingClientRect().top + scrollY)) - 80);
                    await poster(page, '.lunara-frames-day', where);
                }
            }
            same(places.size, 1, `${where}: the button stays under the finger, and the page below it does not move`);
            same([...order].sort(), texts, `${where}: the button goes through all facts`);
            await done();
        });
    },

    /* A search that finds nothing: what each word brings, and what the field does. */
    async search() {
        const best = films.filter(one => one.score === 5).map(one => one.film), all = `${films.length} reviews`;
        const state = page => page.evaluate(() => {
            const say = name => { const node = document.querySelector('.lunara-frames-ask-' + name); return node && node.checkVisibility() ? node.textContent.replace(/\s+/g, ' ').trim() : ''; }, one = document.querySelector('.lunara-frames-ask-one').checkVisibility();
            return { say: say('say'), mean: say('mean'), film: one ? say('words h2') : '', note: say('note'), to: one ? document.querySelector('.lunara-frames-ask-words a').getAttribute('href') : '', name: say('name'), strips: one ? 0 : Number(document.querySelector('.lunara-frames-ask-many canvas').getAttribute('aria-valuemax')), also: say('also') };
        });
        const none = { mean: '', film: '', note: '', to: '', name: '', strips: 0, also: '' };
        const CASES = {
            'ambr harbour': { say: 'Nothing for “ambr harbour”.', mean: 'Did you mean', film: 'The Amber Harbor', to: '/reviews/entry-101/', also: 'More by Ada Coal' },
            'visitor at non': { say: 'No review for “visitor at non”.', mean: 'Did you mean', film: 'The Visitor at Noon', to: '/reviews/entry-134/', also: 'In the same colors' },
            adda: { say: 'No review for “adda”.' },
            'adda coral': { say: 'No review for “adda coral”.', name: 'Did you mean Ada Coal?', strips: 6 },
            'ada coal': { say: '6 reviews for “ada coal”', name: 'Ada Coal', strips: 6 },
            holm: { say: '2 reviews for “holm”', name: 'Ben and Cora Holm', strips: 2 },
            marigold: { say: '2 reviews for “marigold”', strips: 2 },
            sonny: { say: '1 review for “sonny”', film: 'Sonny', to: '/reviews/entry-103/', also: 'More by Ada Coal' },
            'harbor of kings': { say: 'No review for “harbor of kings”.', film: 'Harbor of Kings', note: 'No review yet. 11 Oscar nominations, 7 wins.', to: '/oscars/title/tt9900001/', also: 'In the same colors' },
            rosa: { say: 'No review for “rosa”.', film: 'A Bell for "Rosa"', note: 'No review yet. 5 Oscar nominations.', to: '/oscars/title/tt9900002/', also: 'In the same colors' },
            'without a scene': { say: 'No review for “without a scene”.', film: 'A Film Without a Scene', note: 'No review yet. 4 Oscar nominations, 2 wins.', to: '/oscars/title/tt9900003/', also: 'In the same colors' },
            2025: { say: '12 reviews for “2025”', name: '2025', strips: 12 },
            2023: { say: 'No review for “2023”.', name: 'The nearest year is 2024', strips: films.filter(one => one.year === 2024).length },
            '<b id="x">zz</b>': { say: 'No review for “<b id="x">zz</b>”.' },
            zzxqw: { say: 'No review for “zzxqw”.' },
            '': { say: all }
        };
        await each(some([[320, 568], [390, 844], [844, 390], [1366, 650], [1440, 900], [2560, 1270]]), async (width, height) => {
            const { page, done } = await open('/search/?q=ambr%20harbour', { width, height }), field = page.locator('#lunara-frames-field'), clear = page.locator('.lunara-frames-ask-clear'), touch = width < 900;
            for (const [words, must] of Object.entries(CASES)) {
                const where = `“${words}” at ${width}x${height}`;
                await field.fill(words);
                await until(page, text => document.querySelector('.lunara-frames-ask-say').textContent === text, must.say);
                await rest(page);
                const is = await state(page), luck = Object.keys(must).length === 1;
                if (luck) yes(best.includes(is.film) && is.mean === (words ? 'A five-star film instead' : 'A five-star film'), `${where} brings a five-star film: ${JSON.stringify(is)}`);
                else same(is, { ...none, ...must }, where);
                same(await look(page), [], where);
                if (is.note) same(await page.locator('.lunara-frames-ask-note span').evaluate(node => { const words = document.createRange(); words.selectNodeContents(node); return words.getClientRects().length; }), 1, `${where}: the nominations and the wins stay on one line`);
                same([await field.evaluate(node => node.defaultValue), await clear.isVisible(), await page.locator('#x').count()], [words, words !== '', 0], `${where}: the field keeps the words, and has a button to empty it`);
                if (!is.strips) yes((await discs(page, await cuts(page, '.lunara-frames-ask-one'))).every(count => count > 25) || (await box(page, '.lunara-frames-ask-one .lunara-frames-scene')).y + 60 > height, `${where}: the main point is in view`);
                if (await page.locator('.lunara-frames-ask-one .is-whole').isVisible()) {
                    await go(page, (await page.locator('.lunara-frames-ask-one .is-whole').evaluate(node => node.getBoundingClientRect().top + scrollY)) - 80);
                    yes(must.film === 'A Film Without a Scene', `${where}: a film without a scene`);
                    await poster(page, '.lunara-frames-ask-one', where);
                    await go(page, 0);
                }
            }
            const luck = new Set([(await state(page)).film]);
            for (let n = 1; n < best.length; n++) { await page.getByRole('button', { name: 'Another film' }).click(); await rest(page); luck.add((await state(page)).film); }
            same([...luck].sort(), [...best].sort(), `Another film, until all with five stars had their turn at ${width}px`);
            if (touch) {
                await go(page, 300);
                await page.locator('h2').first().evaluate(() => document.activeElement.blur());
                await field.focus();
                same(Math.round((await page.locator('.lunara-frames-ask').boundingBox()).y), height < 500 ? 66 : 71, `The field comes below the header when the keys of the phone open at ${width}px`);
            }
            await field.fill('ada coal');
            await until(page, () => document.querySelector('.lunara-frames-ask-name').textContent === 'Ada Coal');
            await rest(page);
            await page.locator('.lunara-frames-ask-many canvas').focus();
            await page.keyboard.press('Enter');
            await rest(page);
            same(await text(page, 'view-count'), `${await page.locator('.lunara-frames-ask-many canvas').getAttribute('aria-valuenow')} of 6`, `A strip opens its film at ${width}px`);
            await page.keyboard.press('Escape');
            await until(page, () => !document.querySelector('.lunara-frames-view[open]'));
            await clear.click();
            await until(page, words => document.querySelector('.lunara-frames-ask-say').textContent === words, all);
            same([await field.inputValue(), await page.evaluate(() => document.activeElement.id)], ['', 'lunara-frames-field'], `The button empties the field at ${width}px, and a reader can write at once`);
            await field.fill('ada & co');
            await page.keyboard.press('Enter');
            await page.waitForURL('**/search/?q=ada*');
            same(new URL(page.url()).searchParams.get('q'), 'ada & co', `Enter asks the site at ${width}px`);
            await done();
        });
        for (const [address, must] of [['/search/?q=ambr%20harbour', 'The Amber Harbor'], ['/search/?q=', ''], ['/search/?q=zzxqw', '']]) {
            const { page, done } = await open(address, { calm: false }), { film: name } = await state(page);
            yes(must ? name === must : best.includes(name), `${address} starts with ${name}`);
            await done();
        }
    },

    /* A search with results: its stills as strips, or one large still. The page keeps its answer until the reader writes other words. */
    async found() {
        await each(some([[390, 844], [844, 390], [1440, 900]]), async (width, height) => {
            const { page, done } = await open('/search/?q=coal', { width, height, calm: false }), where = `A search with results at ${width}x${height}`, field = page.locator('#lunara-frames-field'), paper = page.locator('.lunara-frames-ask-found canvas');
            const lists = () => page.evaluate(() => performance.getEntriesByType('resource').filter(one => /\.json$/.test(one.name)).length);
            const state = () => page.evaluate(() => {
                const seen = [...document.querySelectorAll('.lunara-frames-search :is(h2, .lunara-frames-ask-say)')].filter(node => node.checkVisibility() && !node.closest('.lunara-frames-wall'));
                return { say: seen[0].textContent, heads: seen.slice(1).map(node => node.textContent.trim()), doors: document.querySelector('.lunara-frames-doors').checkVisibility() };
            });
            const write = async (words, say) => { await field.fill(words); await until(page, must => document.querySelector('.lunara-frames-ask-say').textContent === must, say); await rest(page); };
            const answer = { say: 'The first 12 of 140 results for “coal”.', heads: ['Reviews', 'Journal', 'Films and people', 'Site Pages', 'Elsewhere on Lunara Film'], doors: true };
            same([await state(), await lists()], [answer, 0], `${where} is complete without the list of all films`);
            const items = await page.locator('.lunara-frames-item').evaluateAll(all => all.filter(item => item.dataset.still).map(item => [item.querySelector('a').pathname, item.querySelector('b').textContent]));
            same([await paper.getAttribute('aria-valuemax'), await paper.getAttribute('aria-valuenow'), await page.locator('.lunara-frames-cap').evaluate(cap => [cap.pathname, cap.querySelector('b').textContent])], [String(items.length), '1', items[0]], `${where} has one strip for each still, and the best result is open`);
            yes(!(await page.locator('.lunara-frames-item:visible b').allTextContents()).includes(items[0][1]), `${where}: the open film does not come again as the first tile`);
            await page.waitForTimeout(1500);
            same([await paper.getAttribute('aria-valuenow'), await page.locator('.lunara-frames-tour').count()], ['1', 0], `${where}: no strip opens by itself`);
            same(await page.locator('.lunara-frames-name').evaluateAll(all => all.filter(name => { const area = name.getBoundingClientRect(), hit = document.elementFromPoint(area.right - 8, area.top + 8); return area.top < innerHeight && area.bottom > 0 && hit && !name.contains(hit); }).length), 0, `${where}: the whole field of a name leads to its page`);
            await field.focus();
            await until(page, () => performance.getEntriesByType('resource').filter(one => /\.json$/.test(one.name)).length === 2);
            await page.waitForTimeout(200);
            same(await state(), answer, `${where} stays when a reader goes into the field`);
            await write('sonny', '1 review for “sonny”');
            same(await state(), { say: '1 review for “sonny”', heads: ['Sonny', 'More by Ada Coal'], doors: true }, `${where}: other words bring their film in its place`);
            same(await look(page), [], `${where}, with other words`);
            await write('emma', 'No review for “emma”.'); // The site has not answered these words yet.
            await write(' Coal', answer.say);
            same(await state(), answer, `${where} comes back with its own words`);
            same(await look(page), [], `${where}, with its own words again`);
            await page.locator('.lunara-frames-ask-clear').click();
            await until(page, must => document.querySelector('.lunara-frames-ask-say').textContent === must, `${films.length} reviews`);
            await write('coal', answer.say);
            await go(page, 0);
            await rest(page);
            const wide = await strip(page);
            await page[width < 900 ? 'touchscreen' : 'mouse'][width < 900 ? 'tap' : 'click'](wide.x + wide.width / 2, wide.y + Math.min(wide.height, height - wide.y) / 2);
            await page.waitForURL('**' + items[0][0]);
            checks++;
            await done();
        });
        const { page, done } = await open('/search/?q=violet', { calm: false }), large = page.locator('.lunara-frames-ask-one h2:visible');
        same([await large.textContent(), await page.locator('.lunara-frames-strips:visible').count(), await page.locator('.lunara-frames-ask-one a:visible').evaluate(link => link.pathname)], ['Violet Hour', 0, '/reviews/entry-116/'], 'One result is one large still');
        await page.locator('#lunara-frames-field').evaluate(field => { field.value = 'marigold'; dispatchEvent(new PageTransitionEvent('pageshow')); });
        await until(page, () => document.querySelector('.lunara-frames-ask-say').textContent === '2 reviews for “marigold”');
        await page.locator('#lunara-frames-field').fill('violet');
        await until(page, () => document.querySelector('.lunara-frames-ask-say').textContent === '3 results for “violet”.');
        same(await large.allTextContents(), ['Violet Hour'], 'Words that the browser put into the field bring their films, and the words of the page bring its answer');
        await done();
    },

    /* Without the scripts, with letters 2 times as large, and when the pictures or the data do not come: the words and the links stay. */
    async plain() {
        const pages = ['/author/dana/', '/review-year/2025/', '/category/reviews/', '/tag/two/', '/oscar-facts/', '/oscar-facts/entry-31311/', '/oscar-facts/entry-31356/', '/oscar-facts/entry-40003/', '/oscars/', '/search/?q=ambr%20harbour', '/search/?q=coal'];
        const buttons = page => page.evaluate(() => [...document.querySelectorAll('.lunara-frames button')].filter(button => button.checkVisibility({ visibilityProperty: true, checkVisibilityCSS: true })).map(button => button.textContent.trim() || button.getAttribute('aria-label')));
        await each(some([[320, 568], [390, 844], [844, 390], [1366, 650], [1440, 900], [2560, 1270]]).flatMap(([width, height]) => pages.map(address => [width, height, address])), async (width, height, address) => {
            const where = `${address} at ${width}x${height}`, bare = await open(address, { width, height, javaScriptEnabled: false }), { page } = bare;
            same(await look(page), [], `${where} without the scripts`);
            same(await buttons(page), /search/.test(address) ? ['Search'] : [], `${where} has no button that needs a script`);
            const links = await page.locator('.lunara-frames a').evaluateAll(all => new Set(all.filter(link => link.checkVisibility()).map(link => link.pathname)).size);
            if (/31311/.test(address)) same(await page.locator('.lunara-frames-fact-stage .is-whole img').evaluate(image => { const one = image.getBoundingClientRect(), two = image.closest('.is-whole').getBoundingClientRect(); return [getComputedStyle(image).objectFit, Math.round(one.width - two.width), Math.round(one.height - two.height), two.height > 100]; }), ['contain', 0, 0, true], `${where} without the scripts: the poster is complete`);
            yes(links >= { '/author/dana/': 19, '/review-year/2025/': 21, '/category/reviews/': 11, '/tag/two/': 2, '/oscars/': 1, '/search/?q=ambr%20harbour': 2, '/search/?q=coal': 17 }[address] || (/facts/.test(address) && links > 8), `${where} has ${links} links without the scripts`);
            await bare.done();
            if (![390, 1440].includes(width)) return;
            const large = await open(address, { width, height, letters: 200 });
            same(await look(large.page), [], `${where} with large letters`);
            await large.done();
            const dark = await open(address, { width, height, lost: /\.(jpg|webp)$/ });
            same(await look(dark.page), [], `${where} without its pictures`);
            await dark.done();
            // The first moment on a slow line: the scene is there before its picture, out of focus.
            const first = await open(address, { width, height, early: true }), scenes = await first.page.locator('.lunara-frames img[style*="background"]').evaluateAll(all => all.map(image => {
                const [own, cut] = [image, image.closest('.lunara-frames-cut') || image].map(part => part.getBoundingClientRect()), left = Math.max(own.left, cut.left, 0), top = Math.max(own.top, cut.top);
                return { still: image.src, x: left, y: top, wide: Math.min(own.right, cut.right, innerWidth) - left, high: Math.min(own.bottom, cut.bottom) - top };
            }));
            for (const scene of scenes) {
                const must = paint(scene), seen = await pixels(first.page, (read, { x, y, wide, high }) => [.2, .5, .8].flatMap(left => [.12, .25].map(top => read(x + wide * left, y + high * top))), scene);
                yes(seen.filter(color => Math.min(Math.abs(hue(color) - hue(must)), 360 - Math.abs(hue(color) - hue(must))) < 14 && Math.max(...color) > Math.max(...must) * .5).length > 2, `${where}: the first scene has the colors ${seen.join(' ')} before its picture, not ${must}`);
            }
            const fact = told(address);
            same(scenes.length, fact ? fact.cuts.filter(cut => !cut.whole).length : /oscars|ambr/.test(address) ? 0 : 1, `${where}: the first scenes`); // A poster, a page of words alone and a page that a script fills have none.
            await first.done();
            if (/tag/.test(address)) return;
            const empty = await open(address, { width, height, lost: /\.json$/ }); // The script says that its data is lost. The page of the server stays.
            await empty.page.waitForTimeout(300);
            if (/coal/.test(address)) await empty.page.locator('#lunara-frames-field').fill('sonny');
            same(await look(empty.page), [], `${where} without its data`);
            if (/coal/.test(address)) same([await empty.page.locator('.lunara-frames-ask-found').isVisible(), await empty.page.locator('.lunara-frames-ask-stage').isVisible()], [true, false], `${where} without its data keeps its answer`);
            same((await buttons(empty.page)).filter(button => !/Search|Empty|the movement/.test(button)), [], `${where} without its data has no button that does nothing`);
            yes(await empty.page.locator('.lunara-frames a:visible').count() > 0, `${where} without its data has its links`);
            await empty.page.context().close();
        });
    }
};

(async () => {
    browser = await engine.launch(engine.name() === 'chromium' ? { headless: true, executablePath, args: ['--disable-background-networking', '--no-first-run', '--disable-features=OptimizationHints,MediaRouter'] } : { headless: true });
    try {
        const wanted = (process.env.LUNARA_PARTS || '').split(',').filter(Boolean), times = []; // For work on one part: LUNARA_PARTS=city,view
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
    console.log(`frames-browser-runtime (${engine.name()}): ${checks} checks passed, ${faults.length} failed.`);
    if (faults.length) throw new Error(faults.join('\n'));
})().catch(error => { console.error(error); process.exitCode = 1; });
