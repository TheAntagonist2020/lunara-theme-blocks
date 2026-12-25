'use strict';
/* The pages of the Oscar predictions in a real browser: the wall without a gap on
 * every screen, a picture that never loses its face, the page of a call from a small
 * phone to a 4K screen, the arrow keys, a finger, the change from a tile to its page,
 * a slow connection, a quick reader, paper, and an older browser. The markup comes from the real code (tests/oscar-calls-runtime.php
 * --fixture); the styles and the scripts are the shipped files. Each picture has a
 * magenta disc at the point that must stay in view. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const made = JSON.parse(execFileSync('php', ['tests/oscar-calls-runtime.php', '--fixture'], { cwd: root, encoding: 'utf8', maxBuffer: 1e7 }));
const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css', 'assets/css/lunara-calls.css'].map(read).join('\n');
// The header as on the live pages: over the content, and on a computer it stays.
const header = ':root{--lf-header-height:66px}.lunara-header{position:absolute;z-index:9;inset:0 0 auto;height:67px}@media(min-width:1021px){.lunara-header{position:fixed}}';
const scripts = ['lunara-page-lifecycle', 'lunara-calls'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');
const sizes = Object.fromEntries(made.uploads.map(([file, width, height]) => [file, [width, height]]));

let browser;
let checks = 0;
let white = false; // Pictures as white as a dress or a sky.
const same = (actual, expected, message) => { assert.deepEqual(actual, expected, message); checks++; };
const yes = (value, message) => { assert.ok(value, message); checks++; };

/** The copy of a picture that the image server sends: in the width that the page asks for. */
function picture(url) {
    const file = path.basename(url.pathname), [width, height] = sizes[file] || (/poster|own/.test(file) ? [1000, 1500] : [3840, 2160]), [x, y] = made.points[file] || [.5, .3];
    const wide = Math.min(width, Number(url.searchParams.get('w')) || width);
    return `<svg xmlns="http://www.w3.org/2000/svg" width="${wide}" height="${Math.round(wide * height / width)}" viewBox="0 0 ${width} ${height}"><rect width="${width}" height="${height}" fill="${white ? '#fff' : '#3a5a6a'}"/>${white ? '' : `<circle cx="${x * width}" cy="${y * height}" r="${height * .05}" fill="#f0f"/>`}</svg>`;
}

async function open(address, { width = 1440, height = 900, dense = 1, phone = width < 900, calm = false, javaScriptEnabled = true, old = false, iphone = false, slow = null } = {}) {
    const looks = iphone ? styles.replaceAll('(-webkit-touch-callout: none)', '(display: grid)') : styles; // Only an iPhone knows this property.
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dense, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled });
    const page = await context.newPage();
    page.setDefaultTimeout(8000);
    const errors = [];
    // A busy browser can leave out the movement of a page change, and says so. The page is there all the same.
    page.on('pageerror', error => { if (!/^Transition was (aborted|skipped)/.test(error.message)) errors.push(error.message); });
    await page.addInitScript(() => {
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        addEventListener('lunara:page:mount', () => { window.ready = true; });
    });
    await page.route('**/*', route => {
        const url = new URL(route.request().url()), one = made.pages[url.pathname];
        if (/\.jpg$/.test(url.pathname)) return (slow ? slow(url) : Promise.resolve()).then(() => route.fulfill({ contentType: 'image/svg+xml', body: picture(url) })).catch(() => 0);
        if (url.pathname === '/reviews/') return route.fulfill({ contentType: 'text/html; charset=utf-8', body: '<!doctype html><title>Reviews</title><style>@view-transition{navigation:auto}</style><h1>Reviews</h1>' });
        if (!one) return route.abort();
        // Many rules of the theme look at the class of the body, as on the live pages.
        const kind = /^\/oscar-picks\/\d+\/$/.test(url.pathname) ? 'wp-singular single single-lunara_oscar_pick' : 'archive post-type-archive post-type-archive-lunara_oscar_pick';
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Calls</title><style>${old ? looks.replace(/\b1svh\b|\b100svh\b/g, '1xvh').replace(/([\d.])cq([wh])/g, '$1xq$2') : looks}${header}</style>${one.head}</head><body class="${kind} lunara-header-takeover lunara-has-granular-tokens"><header class="lunara-header"><input aria-label="Search" style="width:90px"></header><main id="main" class="site-main">${one.main}</main><footer class="lunara-footer"><p>Lunara Film</p></footer>${scripts}</body></html>` });
    });
    await page.goto('https://example.test' + address);
    return { page, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

const SCREENS = [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 768], [1440, 900], [1920, 1080], [2560, 1440], [3840, 2160]];
const at = page => new URL(page.url()).pathname;
/** Do some work for each member of a list, 3 at a time. */
async function each(list, act) {
    const rest = [...list];
    await Promise.all([1, 2, 3].map(async () => { while (rest.length) await act(...rest.shift()); }));
}
/** Do something that brings another page, and wait until that page can answer. */
async function turn(page, act) {
    const before = page.url();
    await act();
    await page.waitForURL(url => url.href !== before);
    await page.waitForFunction(() => window.ready);
    return at(page);
}
/** Do something that brings no other page. */
async function stay(page, act) {
    await act();
    await page.waitForTimeout(200);
    return at(page);
}

/** Move a finger, or a pen, over the page of a call. */
const slide = (page, from, moves, up = true, kind = 'touch') => page.evaluate(([begin, all, end, pointerType]) => {
    const stage = document.querySelector('.lunara-call-front'), send = (type, [x, y]) => stage.dispatchEvent(new PointerEvent(type, { pointerId: 5, pointerType, isPrimary: true, bubbles: true, cancelable: true, clientX: x, clientY: y }));
    send('pointerdown', begin);
    all.forEach(point => send('pointermove', point));
    if (end) send('pointerup', all[all.length - 1]);
}, [from, moves, up, kind]);

/** Wait for each picture, also for the ones that a reader has not come to. */
async function load(page) {
    await page.evaluate(() => Promise.all([...document.images].filter(image => image.checkVisibility()).map(image => {
        image.loading = 'eager';
        return image.decode().catch(() => 0);
    })));
}

/** How many pixels of the disc are in each of some boxes of the page. */
async function discs(page, boxes) {
    const shot = (await page.screenshot({ fullPage: true, scale: 'css' })).toString('base64');
    return page.evaluate(async ([data, all]) => {
        const image = new Image();
        image.src = 'data:image/png;base64,' + data;
        await image.decode();
        const canvas = document.createElement('canvas');
        canvas.width = image.width;
        canvas.height = image.height;
        const pen = canvas.getContext('2d', { willReadFrequently: true });
        pen.drawImage(image, 0, 0);
        return all.map(([x, y, width, height]) => {
            const { data: dots } = pen.getImageData(x, y, Math.max(1, width), Math.max(1, height));
            let count = 0;
            for (let i = 0; i < dots.length; i += 4) if (dots[i] > 70 && dots[i + 2] > 70 && dots[i + 1] < dots[i] * .45) count++;
            return count;
        });
    }, [shot, boxes]);
}

/** The dots of a screenshot, or of a box in it: red, green and blue, one after the other. */
const dots = async (page, shot, box = []) => page.evaluate(async ([data, [x = 0, y = 0, width, height]]) => {
    const image = new Image(), pen = document.createElement('canvas').getContext('2d');
    image.src = 'data:image/png;base64,' + data;
    await image.decode();
    pen.canvas.width = image.width;
    pen.canvas.height = image.height;
    pen.drawImage(image, 0, 0);
    return [...pen.getImageData(x, y, width || image.width, height || image.height).data].filter((dot, n) => n % 4 < 3);
}, [(await shot).toString('base64'), box]);

const parts = {
    /* The wall on every screen. */
    async wall(screens = SCREENS, old = false) {
        await each(screens, async (width, height) => {
            for (const address of !old && (width === 1440 || width === 390) ? ['/oscar-picks/', '/oscar-picks/category/best-picture/', '/oscar-picks/category/best-sound/'] : ['/oscar-picks/']) {
                const { page, done } = await open(address, { width, height, calm: true, old }), where = `${address} at ${width}x${height}${old ? ' in an old browser' : ''}`;
                await load(page);
                const found = await page.evaluate(() => {
                    const say = [], box = node => node.getBoundingClientRect(), wide = document.documentElement.clientWidth;
                    if (document.documentElement.scrollWidth > wide) say.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                    const tiles = [...document.querySelectorAll('.lunara-calls-tile')];
                    document.querySelectorAll('.lunara-calls-wall').forEach(wall => {
                        const all = box(wall), sum = [...wall.children].reduce((total, tile) => total + box(tile).width * box(tile).height, 0);
                        if (Math.abs(all.width - wide) > 1) say.push('a wall is not as wide as the screen');
                        if (Math.abs(sum / (all.width * all.height) - 1) > .01) say.push(`the tiles fill ${Math.round(100 * sum / (all.width * all.height))}% of a wall`);
                    });
                    tiles.forEach(tile => {
                        const own = box(tile), image = tile.querySelector('img'), name = tile.querySelector('.lunara-calls-name'), words = box(tile.querySelector('.lunara-calls-words'));
                        const what = name.textContent;
                        if (image && (box(image).left > own.left + .5 || box(image).top > own.top + .5 || box(image).right < own.right - .5 || box(image).bottom < own.bottom - .5)) say.push(`the picture of ${what} does not fill its tile`);
                        if (words.top < own.top || words.right > own.right + 1 || name.scrollWidth > name.clientWidth + 1) say.push(`${what} does not fit in its tile`);
                    });
                    document.querySelectorAll('.lunara-calls *').forEach(node => {
                        if ([...node.childNodes].some(child => child.nodeType === 3 && child.data.trim()) && parseFloat(getComputedStyle(node).fontSize) < 13) say.push(`"${node.textContent.trim().slice(0, 20)}" is small`);
                    });
                    document.querySelectorAll('.lunara-calls-head a').forEach(node => { if (box(node).height < 43.5 || box(node).width < 43.5) say.push(`"${node.textContent}" is hard to hit`); });
                    return { say, tiles: tiles.filter(tile => tile.querySelector('img')).map(tile => { const b = box(tile); return [tile.querySelector('b').textContent, tile.dataset.call, [b.left, b.top + scrollY, b.width, b.height].map(Math.round)]; }) };
                });
                same(found.say, [], where);
                const dots = await discs(page, found.tiles.map(tile => tile[2]));
                same(found.tiles.filter((tile, n) => dots[n] < 60).map(tile => `${tile[0]} (${tile[1]})`), [], `${where}: the face is in each picture`);
                await done();
            }
        });
    },

    /* The page of a call on every screen: a small picture, a large one, a long text, a tall picture, no picture, a long name. */
    async call(screens = SCREENS, calls = [13, 12, 21, 22, 19, 61], old = false) {
        await each(screens, async (width, height) => {
            for (const id of calls) {
                const { page, done } = await open(`/oscar-picks/${id}/`, { width, height, calm: true, old }), where = `call ${id} at ${width}x${height}${old ? ' in an old browser' : ''}`;
                await load(page);
                const found = await page.evaluate(() => {
                    const say = [], box = node => { const b = node.getBoundingClientRect(); return { left: b.left, top: b.top + scrollY, right: b.right, bottom: b.bottom + scrollY, width: b.width, height: b.height }; }, wide = document.documentElement.clientWidth, header = document.querySelector('.lunara-header').getBoundingClientRect().bottom + scrollY;
                    if (document.documentElement.scrollWidth > wide) say.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                    const names = ['all', 'race', 'name', 'under', 'poster', 'note', 'links', 'photo', 'turns'], seen = {};
                    names.forEach(name => { const node = document.querySelector('.lunara-call-' + name); if (node && node.checkVisibility() && node.getBoundingClientRect().height) seen[name] = box(node); });
                    if (seen.under) seen.under.left += 1.1 * parseFloat(getComputedStyle(document.querySelector('.lunara-call-under')).fontSize); // The strip that is cut away.
                    for (const one of names) for (const other of names) {
                        const a = seen[one], b = seen[other];
                        if (one < other && a && b && Math.min(a.right, b.right) - Math.max(a.left, b.left) > 1.5 && Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 6) say.push(`${one} lies on ${other}`);
                        if (one === other && a && (a.left < 0 || a.right > wide + .5)) say.push(`${one} leaves the screen`);
                    }
                    const large = document.querySelector('.lunara-call-name');
                    if (large.scrollWidth > large.clientWidth + 1) say.push('the name does not fit');
                    const front = box(document.querySelector('.lunara-call-front'));
                    if ((wide >= 1024 || innerHeight > 800) && front.bottom > innerHeight + 1 && innerHeight > 700) say.push(`the first screen ends ${Math.round(front.bottom - innerHeight)}px too low`);
                    const poster = document.querySelector('.lunara-call-poster');
                    if (poster && Math.abs(box(poster).width / box(poster).height - 2 / 3) > .01) say.push('the poster is cut');
                    document.querySelectorAll('.lunara-call-all, .lunara-call-links a, .lunara-call-turns a').forEach(node => { if (box(node).height < 43.5) say.push(`"${node.textContent.trim().slice(0, 20)}" is hard to hit`); });
                    const image = document.querySelector('.lunara-call-picture'), screen = box(document.querySelector('.lunara-call-screen')), photo = document.querySelector('.lunara-call-photo');
                    if (Math.abs(screen.width - wide) > 1 || Math.abs(screen.top - header) > 2) say.push(`the picture begins at ${Math.round(screen.top)}px, and the header ends at ${Math.round(header)}px`);
                    if (photo && photo.checkVisibility() && box(photo).width > Number(photo.getAttribute('width')) + 1) say.push('the small picture is larger than it is');
                    const at = image && box(image);
                    if (at && (at.left > .5 || at.right < wide - .5 || at.top > screen.top + .5)) say.push('the picture is not as wide as the screen');
                    if (at && wide >= 900 && at.bottom < screen.bottom - .5) say.push('the picture does not fill the screen');
                    return { say, src: image ? new URL(image.currentSrc).pathname.split('/').pop() : '', photo: Boolean(seen.photo), free: at ? [0, screen.top, wide, Math.max(60, (wide < 900 ? seen.race.top : at.bottom) - screen.top)].map(Math.round) : null };
                });
                same(found.say, [], where);
                const own = { 13: 'lena-small.jpg', 21: 'producers.jpg', 22: 'rosa-tall.jpg', 61: 'lena-small.jpg' }[id], film = { 13: 'orchard-still.jpg', 12: 'harbor-wide.jpg', 21: 'old-still.jpg', 22: 'old-still.jpg', 19: '', 61: 'orchard-still.jpg' }[id];
                same([found.src, found.photo], width < 900 ? [own || film, false] : [film, Boolean(own)], `${where}: a phone shows the picture of the call at the top, and a wider screen has it beside the words`);
                if (found.free) yes((await discs(page, [found.free]))[0] > 60, `${where}: the face is in view, over the words`);
                await done();
            }
        });
    },

    /* The words on a white picture. */
    async words() {
        white = true;
        await each([[1440, 900, '/oscar-picks/13/'], [1920, 1080, '/oscar-picks/61/'], [390, 844, '/oscar-picks/12/'], [390, 844, '/oscar-picks/21/'], [768, 1024, '/oscar-picks/22/'], [1440, 900, '/oscar-picks/'], [390, 844, '/oscar-picks/']], async (width, height, address) => {
            const { page, done } = await open(address, { width, height, calm: true });
            await load(page);
            const lines = await page.evaluate(() => {
                const found = [], write = document.createTreeWalker(document.querySelector('.lunara-calls'), NodeFilter.SHOW_TEXT);
                while (write.nextNode()) {
                    const text = write.currentNode, node = text.parentElement, range = document.createRange(), style = getComputedStyle(node);
                    if (!text.data.trim() || !node.checkVisibility() || node.closest('.lunara-calls-note')) continue;
                    range.selectNodeContents(text);
                    for (const box of range.getClientRects()) if (box.width > 4) found.push({ text: text.data.trim(), color: style.color.match(/[\d.]+/g).map(Number), large: parseFloat(style.fontSize) >= 24 || (parseFloat(style.fontSize) >= 18.6 && Number(style.fontWeight) >= 600), box: [box.left, box.top + scrollY, box.width, box.height].map(Math.round) });
                }
                const hide = document.createElement('style');
                hide.textContent = '.lunara-calls *{color:transparent!important;text-decoration-color:transparent!important}.lunara-calls a:not(#a):not(#b){text-decoration:none!important}';
                document.head.append(hide);
                return found;
            });
            const shot = (await page.screenshot({ fullPage: true, scale: 'css' })).toString('base64');
            const weak = await page.evaluate(async ([data, all]) => {
                const image = new Image();
                image.src = 'data:image/png;base64,' + data;
                await image.decode();
                const canvas = document.createElement('canvas');
                canvas.width = image.width;
                canvas.height = image.height;
                const pen = canvas.getContext('2d', { willReadFrequently: true });
                pen.drawImage(image, 0, 0);
                const part = value => (value /= 255) <= .03928 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4;
                const light = (dots, at) => .2126 * part(dots[at]) + .7152 * part(dots[at + 1]) + .0722 * part(dots[at + 2]);
                return all.map(line => {
                    const { data: dots } = pen.getImageData(...line.box), behind = [];
                    for (let at = 0; at < dots.length; at += 16) behind.push(light(dots, at));
                    const bright = behind.sort((a, b) => a - b)[Math.floor(behind.length * .9)], own = light(line.color, 0);
                    const contrast = (Math.max(own, bright) + .05) / (Math.min(own, bright) + .05);
                    return contrast < (line.large ? 3 : 4.5) ? `${line.text}: ${contrast.toFixed(1)}` : '';
                }).filter(Boolean);
            }, [shot, lines]);
            yes(lines.length > 6, `${address} at ${width}px has its words`);
            same(weak, [], `${address} at ${width}px: the words are clear on a white picture`);
            await done();
        });
        white = false;
    },

    /* The line under each link of a call. Safari paints the shadow of a text over it. */
    async lines() {
        for (const [width, height] of [[1440, 900], [390, 844]]) {
            const { page, done } = await open('/oscar-picks/12/', { width, height, calm: true });
            await load(page);
            const link = page.locator('.lunara-call-links a:not(:has(.lunara-stars))').first(), has = await dots(page, link.screenshot());
            await page.addStyleTag({ content: '.lunara-calls a:not(#a):not(#b) { text-decoration-color: transparent !important; transition: none !important; }' });
            const none = await dots(page, link.screenshot()), line = Math.max(...has.map((dot, n) => Math.abs(dot - none[n])));
            yes(line > 60, `At ${width}px the line under a link is clear: ${line}`);
            await done();
        }
    },

    /* A sharp picture on a dense screen, and no more than the original. */
    async sharp() {
        for (const [address, width, height, dense] of [['/oscar-picks/', 390, 844, 3], ['/oscar-picks/', 1440, 900, 2], ['/oscar-picks/12/', 390, 844, 3], ['/oscar-picks/12/', 1440, 900, 2]]) {
            const { page, done } = await open(address, { width, height, dense });
            await load(page);
            same(await page.evaluate(limit => [...document.querySelectorAll('.lunara-calls-tile img, .lunara-call-picture')].map(image => {
                const ratio = Number(getComputedStyle(image).getPropertyValue('--r')), need = devicePixelRatio * Math.max(image.offsetWidth, image.offsetHeight * ratio), url = new URL(image.currentSrc), has = Number(url.searchParams.get('w')) || 9999;
                const full = limit[url.pathname.split('/').pop()], most = Math.min(full ? full[0] : 9999, image.matches('.lunara-call-picture') ? 3200 : 2400);
                return has >= Math.min(need, most) * .8 ? '' : `${url.pathname.split('/').pop()} is ${has}px, and needs ${Math.round(need)}px`;
            }).filter(Boolean), sizes), [], `Sharp: ${address} at ${width}px, ${dense} dots`);
            await done();
        }
    },

    /* The arrow keys. */
    async keys() {
        const { page, done } = await open('/oscar-picks/13/');
        const press = key => turn(page, () => page.keyboard.press(key));
        await page.waitForFunction(() => window.ready);
        same(await stay(page, () => page.keyboard.press('Shift+ArrowRight')), '/oscar-picks/13/', 'A key with another one belongs to the browser');
        await page.locator('header input').focus();
        same(await stay(page, () => page.keyboard.press('ArrowRight')), '/oscar-picks/13/', 'In a field the arrow moves in the words');
        await page.locator('header input').blur();
        same([await press('ArrowRight'), await press('ArrowRight'), await press('ArrowLeft'), await press('ArrowLeft'), await press('ArrowLeft')], ['/oscar-picks/15/', '/oscar-picks/14/', '/oscar-picks/15/', '/oscar-picks/13/', '/oscar-picks/19/'], 'The arrows go through the calls in the order of the wall');
        await done();
    },

    /* A finger. */
    async finger() {
        const { page, done } = await open('/oscar-picks/13/', { width: 390, height: 844, dense: 3 });
        const drag = (...way) => slide(page, ...way);
        await page.waitForFunction(() => window.ready);
        const moved = () => page.evaluate(() => [Math.round(parseFloat(getComputedStyle(document.querySelector('.lunara-call-front')).translate)) || 0, Number(getComputedStyle(document.querySelector('.lunara-call-picture')).opacity) < .95, document.querySelector('.lunara-call').classList.contains('is-held')]);
        same(await stay(page, () => drag([300, 400], [[298, 380], [290, 250]])), '/oscar-picks/13/', 'Up and down is for the page');
        same(await stay(page, () => drag([10, 400], [[80, 400], [250, 400]])), '/oscar-picks/13/', 'A finger from the edge belongs to the phone');
        await stay(page, () => drag([300, 400], [[280, 400], [260, 402]], false));
        same(await moved(), [-20, true, true], 'The words go along with the finger, and the picture loses light');
        same(await stay(page, () => drag([300, 400], [[280, 400], [262, 400]])), '/oscar-picks/13/', 'A short way brings nothing');
        await page.waitForFunction(() => getComputedStyle(document.querySelector('.lunara-call-picture')).opacity === '1' && Math.abs(parseFloat(getComputedStyle(document.querySelector('.lunara-call-front')).translate) || 0) < .1);
        same(await moved(), [0, false, false], 'And the words and the light come back');
        same(await turn(page, () => drag([300, 400], [[260, 400], [180, 404]])), '/oscar-picks/15/', 'To the left comes the next call');
        same(await turn(page, () => drag([100, 400], [[140, 400], [220, 396]])), '/oscar-picks/13/', 'To the right comes the call before');
        yes(/pan-y/.test(await page.locator('.lunara-call-front').evaluate(front => getComputedStyle(front).touchAction)), 'The page still scrolls under a finger');
        await done();

        // The words move on a white picture. Their shade is as wide as the screen, and has no edge in it.
        white = true;
        const bright = await open('/oscar-picks/13/', { width: 390, height: 844 });
        await bright.page.waitForFunction(() => window.ready);
        await load(bright.page);
        await slide(bright.page, [300, 400], [[280, 400], [180, 402]], false);
        const y = await bright.page.locator('.lunara-call-race').evaluate(race => Math.round(race.getBoundingClientRect().top));
        const row = await dots(bright.page, bright.page.screenshot(), [320, y, 60, 1]); // Without the last dots: there WebKit shows a scroll bar.
        const step = Math.max(...row.slice(3).map((dot, n) => Math.abs(dot - row[n])));
        yes(row[0] < 200 && step < 5, `No edge of the shade comes into the picture: ${step} in ${row}`);
        await bright.done();
        white = false;
    },

    /* From the wall to a call and back. Safari before 26.2 does not say where a reader comes from. */
    async change() {
        const { page, done } = await open('/oscar-picks/');
        const watch = () => {
            Object.defineProperty(window, 'navigation', { value: undefined });
            addEventListener('pagehide', () => { window.moved = undefined; }); // A browser can bring a page back as it was.
            addEventListener('pagereveal', event => {
                const change = event.viewTransition;
                const say = () => {
                    const all = document.getAnimations().filter(one => one.effect.pseudoElement);
                    window.moved = [...new Set(all.map(one => one.effect.pseudoElement))].concat([...(change.types || [])]);
                    window.goes = Math.max(...all.filter(one => /old\(/.test(one.effect.pseudoElement)).map(one => one.effect.getComputedTiming().endTime));
                    window.layers = ['call', 'call-shade', 'call-front', 'calls-header'].map(name => Number(getComputedStyle(document.documentElement, `::view-transition-group(lunara-${name})`).zIndex) || 0);
                };
                if (change) change.ready.then(say, () => { window.moved = []; });
                else window.moved = [];
            });
        };
        await page.addInitScript(watch);
        const plays = await page.evaluate(() => 'onpagereveal' in window && 'onpageswap' in window);
        const PARTS = ['::view-transition-new(root)', '::view-transition-old(lunara-call)', '::view-transition-new(lunara-call)', '::view-transition-new(lunara-call-front)', '::view-transition-group(lunara-calls-header)', 'lunara-next', 'lunara-prev', 'lunara-alone'];
        /** Go from one page to the next, and see what moves: the page as one picture (0), and what goes alone. A busy browser can leave a movement out, so it has 5 tries. */
        const move = async (from, act, to, parts, message, on = page) => {
            let seen = [];
            for (let tries = 0; tries < 5 && !seen.length; tries++) {
                if (at(on) !== from) { // A page that is not drawn yet goes without a movement.
                    await on.goto('https://example.test' + from);
                    await on.evaluate(() => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done))));
                    await on.waitForTimeout(200 * tries);
                }
                same(await turn(on, act), to, `${message}: from ${from} to ${to}`);
                if (!plays) return;
                seen = await (await on.waitForFunction(() => window.moved)).jsonValue();
            }
            same(PARTS.filter(part => seen.includes(part)), parts.map(part => PARTS[part]), message);
        };
        const tile = page.locator('.lunara-calls-tile[data-call="13"]');
        await move('/oscar-picks/', () => tile.click(), '/oscar-picks/13/', [0, 1, 2, 3, 4], 'The picture of a tile grows into the page');
        const layers = await page.evaluate(() => window.layers);
        if (layers) yes(layers.every((layer, n) => !n || layer > layers[n - 1]), `The picture is behind, then come its shade, the words and the header: ${layers}`);
        same(await page.evaluate(() => {
            const picture = document.querySelector('.lunara-call-picture'), [near] = picture.getAnimations();
            near.pause();
            near.currentTime = 0;
            return Math.round(picture.getBoundingClientRect().top - picture.closest('.lunara-call-screen').getBoundingClientRect().top);
        }), 0, 'The picture comes nearer, and never over its top');
        await move('/oscar-picks/13/', () => page.locator('.lunara-call-turns .is-next').click(), '/oscar-picks/15/', [0, 1, 2, 3, 4, 5], 'The next call comes from the right');
        await move('/oscar-picks/15/', () => page.keyboard.press('ArrowLeft'), '/oscar-picks/13/', [0, 1, 2, 3, 4, 6], 'The call before comes from the left');
        await move('/oscar-picks/18/', () => page.locator('.lunara-call-all').click(), '/oscar-picks/', [0, 1, 4, 7], 'A call goes to a wall that does not show its tile');
        if (plays) yes(await page.evaluate(() => window.goes) < 300, 'Then its picture goes at once');
        same(page.url(), 'https://example.test/oscar-picks/#oscars-2027', 'The way back leads to its show');
        await move('/oscar-picks/', () => page.evaluate(() => { history.back(); }), '/oscar-picks/18/', [0], 'From there the call comes back as one picture');
        await move('/reviews/', () => page.evaluate(() => { location.href = '/oscar-picks/13/'; }), '/oscar-picks/13/', [0], 'And from another part of the site');
        await done();

        const strict = await open('/oscar-picks/');
        await strict.page.addInitScript(watch);
        await strict.page.addInitScript(() => Object.defineProperty(window, 'sessionStorage', { get() { throw new DOMException('Not here', 'SecurityError'); } }));
        await strict.page.reload();
        await move('/oscar-picks/', () => strict.page.locator('.lunara-calls-tile[data-call="13"]').click(), '/oscar-picks/13/', [0], 'A browser that keeps nothing changes the page as one picture', strict.page);
        await strict.done();
    },

    /* A reader who does not wait for the end of a change. */
    async quick() {
        if (engine.name() !== 'chromium') return; // Only there a test can touch the glass.
        const { page, done } = await open('/oscar-picks/', { width: 390, height: 844 });
        const glass = await page.context().newCDPSession(page), touch = (type, ...at) => glass.send('Input.dispatchTouchEvent', { type, touchPoints: at.length ? [{ x: at[0], y: at[1] }] : [] });
        await page.addInitScript(() => addEventListener('pagereveal', event => {
            const change = event.viewTransition, say = plays => () => { window.plays = plays; };
            if (change) { change.ready.then(say(true), say(false)); change.finished.then(say(false), say(false)); }
        }));
        const begins = () => page.waitForFunction(() => window.ready && window.plays !== undefined);
        const tile = await page.locator('.lunara-calls-tile[data-call="13"]').boundingBox();
        await turn(page, async () => { await touch('touchStart', tile.x + 60, tile.y + 60); await touch('touchEnd'); });
        await begins();
        const next = await page.locator('.lunara-call-turns .is-next').boundingBox();
        same(await turn(page, async () => {
            await touch('touchStart', next.x + 90, next.y + 30);
            await touch('touchEnd');
        }), '/oscar-picks/15/', 'A tap during a change opens the next call');
        const seen = [];
        for (let turns = 0; turns < 3; turns++) {
            await begins();
            seen.push(await turn(page, async () => {
                await touch('touchStart', 300, 420);
                for (const x of [280, 240, 190, 130]) await touch('touchMove', x, 424);
                await touch('touchEnd');
            }));
        }
        same(seen, ['/oscar-picks/14/', '/oscar-picks/16/', '/oscar-picks/17/'], 'Each quick movement of a finger brings the next call');
        await done();

        const desk = await open('/oscar-picks/13/');
        await desk.page.addInitScript(() => addEventListener('pagereveal', event => { if (event.viewTransition) event.viewTransition.ready.then(() => { window.plays = true; }); }));
        same(await turn(desk.page, () => desk.page.keyboard.press('ArrowRight')), '/oscar-picks/15/', 'An arrow key brings the next call');
        await desk.page.waitForFunction(() => window.ready && window.plays);
        const link = await desk.page.locator('.lunara-call-turns .is-next').boundingBox();
        same(await turn(desk.page, () => desk.page.mouse.click(link.x + 90, link.y + 30)), '/oscar-picks/14/', 'And a click during a change the one after it');
        await desk.done();
    },

    /* A slow connection: the large picture comes after its page. */
    async late() {
        let free = () => 0, gate = Promise.resolve();
        const close = () => { gate = new Promise(end => { free = end; }); };
        const { page, done } = await open('/oscar-picks/', { slow: url => Number(url.searchParams.get('w')) > 1500 ? gate : Promise.resolve() });
        if (!await page.evaluate(() => 'onpagereveal' in window && 'onpageswap' in window)) return done();
        const go = async (act, to) => { await act(); await page.waitForURL('**' + to, { waitUntil: 'commit' }); await page.waitForSelector('.lunara-call-turns'); };
        const state = () => page.evaluate(() => { const image = document.querySelector('.lunara-call-picture'), style = getComputedStyle(image); return [image.complete, /harbor-wide/.test(style.backgroundImage), Number(style.opacity) > .9]; });
        await load(page);
        close();
        await go(() => page.locator('.lunara-calls-tile[data-call="12"]').click(), '/oscar-picks/12/');
        await page.waitForTimeout(1200);
        same(await state(), [false, true, true], 'The picture of the tile stays until the large one is there');
        if (engine.name() === 'chromium') yes((await discs(page, [[0, 67, 1440, 500]]))[0] > 60, 'With its face at the same place'); // WebKit makes no screenshot before the last picture is there.
        free();
        await page.waitForFunction(() => document.querySelector('.lunara-call-picture').complete);
        close();
        const to = await page.locator('.lunara-call-turns .is-next').evaluate(link => new URL(link.href).pathname);
        await go(() => page.keyboard.press('ArrowRight'), to);
        await page.waitForFunction(() => getComputedStyle(document.querySelector('.lunara-call-picture')).opacity === '0');
        free();
        await page.waitForFunction(() => getComputedStyle(document.querySelector('.lunara-call-picture')).opacity === '1');
        same(await state(), [true, false, true], 'From one call to the next, a late picture comes up softly');
        close();
        await page.addInitScript(() => addEventListener('pagereveal', event => { window.plays = !!event.viewTransition; }));
        for (let tries = 0, plays = false; tries < 5 && !plays; tries++) { // A busy browser can leave a change out.
            await page.goto('https://example.test/reviews/');
            await page.waitForTimeout(200);
            await go(() => page.evaluate(() => { location.href = '/oscar-picks/16/'; }), '/oscar-picks/16/');
            await page.waitForFunction(() => window.plays !== undefined);
            plays = await page.evaluate(() => window.plays);
        }
        await page.waitForFunction(() => getComputedStyle(document.querySelector('.lunara-call-picture')).opacity === '0');
        free();
        await page.waitForFunction(() => getComputedStyle(document.querySelector('.lunara-call-picture')).opacity === '1');
        same(await state(), [true, false, true], 'And from another part of the site');
        await done();
    },

    /* What belongs to the reader, and not to the calls. */
    async others() {
        const { page, done } = await open('/oscar-picks/13/', { width: 390, height: 844 }), here = '/oscar-picks/13/';
        const key = () => page.keyboard.press('ArrowRight'), finger = kind => () => slide(page, [300, 400], [[260, 400], [180, 404]], true, kind);
        const body = (act, name) => page.evaluate(([act, name]) => document.body.classList[act](name), [act, name]);
        const zoom = scale => page.evaluate(value => { Object.defineProperty(visualViewport, 'scale', { value, configurable: true }); visualViewport.dispatchEvent(new Event('resize')); return getComputedStyle(document.querySelector('.lunara-call-front')).touchAction; }, scale);
        await page.waitForFunction(() => window.ready);
        for (const name of ['lunara-search-open', 'lunara-nav-open']) {
            await body('add', name);
            same(await stay(page, key), here, `The arrow keys belong to what is open: ${name}`);
            await body('remove', name);
        }
        same(await stay(page, () => page.evaluate(() => document.body.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', repeat: true, bubbles: true, cancelable: true })))), here, 'A key that is held down does not run through the calls');
        same(await stay(page, finger('pen')), here, 'A pen marks words');
        same(await zoom(2), 'auto', 'A finger moves a page that a reader made larger');
        same([await stay(page, key), await stay(page, finger('touch'))], [here, here], 'And it brings no other call');
        yes(/pan-y/.test(await zoom(1)), 'In its own size the page turns again');
        same(await turn(page, finger('touch')), '/oscar-picks/15/', 'With a finger');
        await done();
    },

    /* To another part of the site, and with less movement: the page changes, and nothing flies. */
    async leave() {
        for (const [calm, from, act, to] of [
            [false, '/oscar-picks/13/', page => page.evaluate(() => { location.href = '/reviews/'; }), '/reviews/'],
            [true, '/oscar-picks/', page => page.locator('.lunara-calls-tile[data-call="13"]').click(), '/oscar-picks/13/']
        ]) {
            const { page, done } = await open(from, { calm });
            await page.addInitScript(() => addEventListener('pagereveal', event => {
                const change = event.viewTransition, say = () => { window.moved = document.getAnimations().map(one => one.effect.pseudoElement || '').filter(name => /lunara-call/.test(name)); };
                if (change) change.ready.then(say, () => { window.moved = []; });
                else window.moved = [];
            }));
            await act(page);
            await page.waitForURL('**' + to);
            if (await page.evaluate(() => 'onpagereveal' in window)) same(await (await page.waitForFunction(() => window.moved)).jsonValue(), [], `From ${from} to ${to} no part of a call flies over the page${calm ? ', with less movement' : ''}`);
            await done();
        }
    },

    /* On paper there is no shade: dark words, and none of them on a picture. */
    async paper() {
        for (const address of ['/oscar-picks/', '/oscar-picks/12/', '/oscar-picks/21/']) {
            const { page, done } = await open(address, { width: 760, height: 1000, phone: false, calm: true });
            await page.emulateMedia({ media: 'print' });
            await load(page);
            const found = await page.evaluate(() => {
                const say = [], pictures = [...document.querySelectorAll('.lunara-calls img')].filter(image => image.checkVisibility() && !image.matches('.lunara-call-photo')).map(image => (image.closest('.lunara-call-screen') || image).getBoundingClientRect());
                const write = document.createTreeWalker(document.querySelector('.lunara-calls'), NodeFilter.SHOW_TEXT);
                let words = 0;
                while (write.nextNode()) {
                    const text = write.currentNode, node = text.parentElement, range = document.createRange();
                    if (!text.data.trim() || !node.checkVisibility() || node.closest('.lunara-calls-note')) continue;
                    range.selectNodeContents(text);
                    const box = range.getBoundingClientRect();
                    words++;
                    if (Math.max(...getComputedStyle(node).color.match(/[\d.]+/g).slice(0, 3).map(Number)) > 140) say.push(`"${text.data.trim().slice(0, 20)}" is light`);
                    if (pictures.some(one => Math.min(one.right, box.right) - Math.max(one.left, box.left) > 2 && Math.min(one.bottom, box.bottom) - Math.max(one.top, box.top) > 4)) say.push(`"${text.data.trim().slice(0, 20)}" is on a picture`);
                }
                return [words > 4, say];
            });
            same(found, [true, []], `${address} on paper`);
            await done();
        }
    },

    /* Safari 15: no unit for the size of a tile, and none for the free part of a phone's screen. */
    async old() {
        const screens = [[390, 844], [1440, 900]];
        await parts.wall(screens, true);
        await parts.call(screens, [13, 12, 21], true);
    },

    /* A long text comes over the picture, which stays. */
    async text() {
        for (const [width, height, top] of [[1440, 900, 67], [390, 844, 0]]) {
            const { page, done } = await open('/oscar-picks/21/', { width, height });
            const tops = () => page.evaluate(() => ['.lunara-call-screen', '.lunara-call-text'].map(name => Math.round(document.querySelector(name).getBoundingClientRect().top)));
            const before = await tops();
            await page.evaluate(() => scrollTo({ top: 420, behavior: 'instant' }));
            await page.waitForTimeout(100);
            const after = await tops();
            same([after[0], before[1] - after[1]], [top, 420], `At ${width}px the text moves and the picture stays`);
            yes(before[1] >= height - 2, 'The text begins under the first screen');
            await done();
        }
        const { page, done } = await open('/oscar-picks/12/', { width: 320, height: 568 });
        same(await page.evaluate(() => {
            const box = name => document.querySelector(name).getBoundingClientRect(), before = box('.lunara-call-screen').top, more = Math.floor(box('.lunara-call-front').bottom - box('.lunara-call-screen').bottom);
            scrollTo({ top: more, behavior: 'instant' });
            return [more > 20, Math.round(before - box('.lunara-call-screen').top - more)];
        }), [true, 0], 'On a phone, a picture without a long text moves with its page');
        await done();
        const glass = await open('/oscar-picks/12/', { width: 402, height: 714, iphone: true });
        const next = await glass.page.locator('.lunara-calls-year-head').evaluate(head => Math.min(...[...head.children].map(one => one.getBoundingClientRect().top)));
        yes(next >= 714 + 98, `On an iPhone, the lower bar of Safari has nothing behind it at first: ${next}`);
        await glass.done();
    },

    /* A pointer on the wall, less movement, and no script. */
    async quiet() {
        const { page, done } = await open('/oscar-picks/');
        const tile = page.locator('.lunara-calls-tile[data-call="13"]'), other = page.locator('.lunara-calls-tile[data-call="12"] img');
        const note = () => tile.locator('.lunara-calls-note').evaluate(node => node.getBoundingClientRect().height);
        await tile.scrollIntoViewIfNeeded();
        yes(await note() < 2, 'The sentence of a call waits');
        await tile.hover();
        await page.waitForFunction(() => document.querySelector('.lunara-calls-tile[data-call="13"] .lunara-calls-note').getBoundingClientRect().height > 30);
        await page.waitForFunction(() => Number(getComputedStyle(document.querySelector('.lunara-calls-tile[data-call="12"] img')).opacity) < .5);
        yes(await other.isVisible(), 'A pointer brings it, and the other pictures step back');
        await done();

        const calm = await open('/oscar-picks/13/', { calm: true });
        same(await calm.page.evaluate(() => [document.getAnimations().length, getComputedStyle(document.querySelector('.lunara-call-picture')).viewTransitionName || 'none']), [0, 'none'], 'With less movement, nothing moves');
        await calm.done();

        const plain = await open('/oscar-picks/13/', { javaScriptEnabled: false });
        for (const part of ['picture', 'poster', 'name', 'note', 'photo', 'turns']) yes(await plain.page.locator('.lunara-call-' + part).isVisible(), `Without a script the page has its ${part}`);
        await plain.page.locator('.lunara-call-turns .is-next').click();
        await plain.page.waitForURL('**/oscar-picks/15/');
        await plain.done();
    }
};

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        for (const name of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts)) await parts[name]();
        console.log(`The Oscar predictions in ${engine.name()}: ${checks} checks passed.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
