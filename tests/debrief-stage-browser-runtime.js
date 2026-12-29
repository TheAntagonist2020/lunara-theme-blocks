'use strict';
/* The Debrief on its stage in a real browser: what a reader sees while they
 * scroll, tap, swipe or use a keyboard, what stands there without all that, and
 * the score that a reader gives. The markup comes from the real code
 * (tests/debrief-stage-runtime.php --fixture); the styles and the scripts are the
 * shipped files. The clock of the page stands still, and each check moves it as
 * far as it needs. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const site = 'https://example.test/';
const made = JSON.parse(execFileSync('php', ['tests/debrief-stage-runtime.php', '--fixture'], { cwd: root, encoding: 'utf8', maxBuffer: 1e7 }));

const shared = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css'].map(read).join('\n');
const stage = read('assets/css/lunara-debrief-stage.css'), reviews = read('assets/css/lunara-review-single.css');
const scripts = ['lunara-page-lifecycle', 'lunara-debrief-stage'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');
const text = '<div style="height:900px"><p>The review.</p></div>';
/** A review: the text, the stage, and what comes after it. */
const review = html => `<div id="primary" class="site-main lunara-archive-page lunara-review-single-page"><article class="lunara-journal-single lunara-review-single"><section class="lunara-review-single-body"><div class="lunara-review-single-body-grid"><div class="lunara-review-single-content">${text}</div><aside class="lunara-review-single-rail"><p style="height:300px">Oscars</p></aside></div></section><section class="lunara-debrief-stage-section">${html}<div class="lunara-debrief-stage-after">${made.end}</div></section></article></div>${text}`;
const pages = {
    '/review/': () => review(made.review),
    '/long/': () => review(made.long),
    '/two/': () => review(made.two),
    '/asks/': () => review(made.asks),
    '/method/': () => `<div id="primary" class="site-main">${text}<section class="lunara-debrief-moves has-stage">${made.method}</section>${text}</div>`,
    '/block/': () => `<div id="primary" class="site-main lunara-front-page">${text}${made.block}${text}</div>`,
    '/reviews/': () => `<div id="primary" class="site-main">${text}${made.reviews}${text}</div>`,
    '/column/': () => `<div id="primary" class="site-main">${text}<div class="wp-block-group" style="max-width:560px;margin:0 auto">${made.block}</div>${text}</div>`,
    '/hidden/': () => review(made.review).replace('class="lunara-debrief-stage-section"', 'class="lunara-debrief-stage-section" hidden style="display:none"')
};
// Many rules of the theme look at the class of the body, as on the live pages.
const bodies = { '/method/': 'page', '/block/': 'home page', '/reviews/': 'post-type-archive post-type-archive-review', '/column/': 'page' };
const STEPS = 3.4; // The way through a stage of four films: a step for each one after the first, and a rest.

let browser;
let checks = 0;
const wrong = []; // A run names everything that is wrong, because a run in the engine of Safari needs GitHub.
const same = (actual, expected, message) => {
    checks++;
    try { assert.deepEqual(actual, expected); } catch { wrong.push(`${message}\n  is      ${JSON.stringify(actual)}\n  must be ${JSON.stringify(expected)}`); }
};
const yes = (value, message) => same(Boolean(value), true, message);

/** `slow` names pictures that come when the test calls `come`, `kept` is what this browser holds from an earlier visit. */
async function open(address, { width = 1440, height = 900, phone = width < 900, calm = false, javaScriptEnabled = true, slow = /^$/, missing = /^$/, kept, plain = '' } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled });
    const page = await context.newPage(), errors = [], late = [];
    let waits = true;
    page.setDefaultTimeout(8000);
    page.on('pageerror', error => errors.push(error.message));
    await context.addInitScript(() => { window.frame = window.requestAnimationFrame.bind(window); }); // The frames of the browser itself, before the clock takes them.
    if (javaScriptEnabled) {
        await page.clock.install({ time: new Date('2026-12-24T18:00:00Z') });
        await page.clock.pauseAt(new Date('2026-12-24T18:00:01Z'));
    }
    await page.addInitScript(value => {
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        const scroll = window.scrollTo.bind(window); // The way of the browser to a place takes its own time.
        window.scrollTo = (...to) => scroll(to.length > 1 ? { left: to[0], top: to[1], behavior: 'instant' } : { ...to[0], behavior: 'instant' });
        if (value === false) Object.defineProperty(window, 'localStorage', { get() { throw new Error('This window keeps nothing'); } });
        else if (value && !localStorage.getItem('lunara-scores')) localStorage.setItem('lunara-scores', JSON.stringify(value));
    }, kept);
    await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (missing.test(url.pathname)) return route.fulfill({ status: 404, body: '' });
        if (/\.jpg$/.test(url.pathname)) {
            if (waits && slow.test(url.pathname)) await new Promise(come => late.push(come));
            const asked = Number((url.pathname.match(/\/w(\d+)\//) || [])[1]) || 500; // TMDB sends a poster in exactly the width that the address names.
            const [wide, high] = /wide\.jpg$/.test(url.pathname) ? [1280, 720] : [asked, asked * 1.5];
            return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="${wide}" height="${high}"><rect width="${wide}" height="${high}" fill="${plain || '#47a'}"/><rect width="${wide / 2}" height="${high / 2}" fill="${plain || '#c63'}"/></svg>` }).catch(() => {});
        }
        if (!pages[url.pathname]) return route.abort();
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Debrief</title><style>${shared}${/review|long|two|asks|hidden/.test(url.pathname) && url.pathname !== '/reviews/' ? reviews : ''}${stage}</style></head><body class="${bodies[url.pathname] || 'single single-review'}"><header class="lunara-header" style="height:67px"></header><main id="main">${pages[url.pathname]()}</main>${scripts}</body></html>` });
    });
    // A picture that waits for the test can hold back the `load` of the page.
    await page.goto(site + address.replace(/^\//, ''), { waitUntil: slow.source === '^$' ? 'load' : 'domcontentloaded' });
    return { page, come: () => { waits = false; late.splice(0).forEach(one => one()); }, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

/** The stage gets to its end state: all pictures are there, and nothing moves. A scroll and a new size reach the script with the next frame of the browser. */
async function settle(page, all = true) {
    if (all) await page.waitForFunction(() => [...document.querySelectorAll('.is-live .lunara-debrief-stage-picture img')].every(image => image.complete && image.naturalWidth));
    for (let turn = 0, last = ''; turn < 12; turn++) {
        await page.evaluate(() => new Promise(done => frame(() => frame(done))));
        await page.clock.runFor(700);
        const now = await page.evaluate(() => [...document.querySelectorAll('.lunara-debrief-stage, .lunara-debrief-stage-part, .lunara-debrief-stage-picture, .lunara-debrief-stage-thread')].map(node => node.getAttribute('style')).join());
        if (now === last) return;
        last = now;
    }
}
/** Parts that stand one below the other bring each picture when the reader comes near. */
const fetched = page => page.evaluate(() => Promise.all([...document.querySelectorAll('.lunara-debrief-stage img')].map(image => { image.loading = 'eager'; return image.decode().catch(() => {}); })));
/** Bring the page to a place on the stage, as a reader who scrolls: 0 is the first film, and 1.5 stands between two films. */
async function to(page, film, all = true) {
    await page.evaluate(async ([film, steps]) => {
        const stage = document.querySelector('.lunara-debrief-stage'), top = parseFloat(getComputedStyle(stage).getPropertyValue('--stage-top')) || 0;
        const place = Math.round(scrollY + stage.getBoundingClientRect().top - top + (stage.offsetHeight - stage.firstElementChild.offsetHeight) * film / steps);
        if (Math.abs(scrollY - place) < 1) return;
        await new Promise(done => { addEventListener('scroll', done, { once: true }); scrollTo(0, place); });
    }, [film, STEPS]);
    await settle(page, all);
}
/** The film on the stage, and all films whose words a reader can see. */
const on = page => page.evaluate(() => {
    const name = part => part.querySelector('.lunara-debrief-stage-film').firstChild.textContent.trim();
    const parts = [...document.querySelectorAll('.lunara-debrief-stage-part')];
    return [parts.filter(part => part.matches('.is-on')).map(name).join(), parts.filter(part => getComputedStyle(part.querySelector('.lunara-debrief-stage-words').firstElementChild).opacity > .02).map(name).join()];
});
const FILMS = ['Low Candle', 'The Long Echo', 'Bright Room', 'First Match'];
/** The strip says which film is on. */
const pressed = page => page.locator('.lunara-debrief-stage-strip button').evaluateAll(all => all.map(one => one.getAttribute('aria-pressed') === 'true' ? 1 : 0).join(''));
/** A finger on the pictures: from one place to another. No engine has the same way to make one, so the test makes the events. */
const finger = (page, dx, dy = 0, on = '.is-on .lunara-debrief-stage-words') => page.evaluate(([dx, dy, on]) => {
    const node = document.querySelector(on), send = (type, x, y) => { const event = new Event(type, { bubbles: true }), touch = { clientX: x, clientY: y }; Object.assign(event, { touches: type === 'touchend' ? [] : [touch], changedTouches: [touch] }); node.dispatchEvent(event); };
    send('touchstart', 200, 300);
    send('touchend', 200 + dx, 300 + dy);
}, [dx, dy, on]);

/** What is wrong with the film on the stage, or with the plain parts one below the other. */
const look = () => {
    const found = [], stage = document.querySelector('.lunara-debrief-stage'), live = stage.matches('.is-live'), wide = document.documentElement.clientWidth, high = innerHeight;
    // A scroll bar that takes room is part of 100vw, so the stage goes under it. Every page of the site cuts what is wider than the screen.
    const bar = (innerWidth - wide) / 2;
    const box = node => node.getBoundingClientRect(), say = node => `"${node.textContent.trim().replace(/\s+/g, ' ').slice(0, 24)}"`;
    const there = node => node.checkVisibility({ checkVisibilityCSS: true }) && box(node).width > 1 && box(node).height > 1;
    const lines = node => { const range = document.createRange(); range.selectNodeContents(node); return [...range.getClientRects()].filter(at => at.width > 1); };
    const over = (one, other, much) => Math.min(one.right, other.right) - Math.max(one.left, other.left) > much && Math.min(one.bottom, other.bottom) - Math.max(one.top, other.top) > much;
    if (document.documentElement.scrollWidth > Math.ceil(wide + bar)) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
    const screen = box(stage.firstElementChild), strip = stage.querySelector('.lunara-debrief-stage-strip'), head = box(document.querySelector('.lunara-header')), top = Math.max(0, head.bottom > 0 && getComputedStyle(document.querySelector('.lunara-header')).position === 'fixed' ? head.bottom : 0);
    if (Math.abs(screen.left + bar) > 1 || Math.abs(screen.right - wide - bar) > 1) found.push('it ends before the screen does');
    const parts = [...stage.querySelectorAll('.lunara-debrief-stage-part')], shown = live ? parts.filter(part => part.matches('.is-on')) : parts;
    if (live && shown.length !== 1) found.push(`${shown.length} films are on`);
    if (live && (Math.abs(screen.top - top) > 1.5 || Math.abs(screen.bottom - high) > 1.5)) found.push(`the stage goes from ${Math.round(screen.top)} to ${Math.round(screen.bottom)}px`);
    shown.forEach(part => {
        const words = part.querySelector('.lunara-debrief-stage-words'), picture = part.querySelector('.lunara-debrief-stage-picture');
        const texts = [...words.querySelectorAll('*')].filter(node => there(node) && [...node.childNodes].some(one => one.nodeType === 3 && one.data.trim()));
        if (!texts.length) found.push('it has no words');
        texts.forEach(node => {
            if (parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`${say(node)} is set in ${getComputedStyle(node).fontSize}`);
            const low = live ? box(strip).top : Infinity;
            if (lines(node).some(at => at.left < 15 || at.right > wide - 11 || (live && (at.top < top + 4 || at.bottom > low + 1)))) found.push(`${say(node)} leaves its place`);
        });
        texts.forEach((node, n) => texts.slice(n + 1).forEach(other => { if (!node.contains(other) && !other.contains(node) && lines(node).some(at => lines(other).some(one => over(at, one, 3)))) found.push(`${say(node)} lies on ${say(other)}`); }));
        words.querySelectorAll('a').forEach(link => { if (there(link) && !link.closest('.lunara-where-source') && box(link).height < 43.5) found.push(`${say(link)} is ${Math.round(box(link).height)}px high`); });
        const images = [...picture.querySelectorAll('img')], image = images[images.length - 1], at = box(picture);
        if (images.some(one => !one.naturalWidth)) found.push('its picture did not come');
        if (live && getComputedStyle(picture).visibility !== 'visible') found.push('its picture is hidden');
        // The subject of 2 stills stands near one side. A narrow place cuts the sides of a still away, and the subject must stay.
        const subject = image && { low: .16, echo: .84 }[(image.currentSrc.match(/(\w+)-wide/) || [])[1]];
        if (subject) {
            const shown = box(image), all = image.naturalWidth * Math.max(shown.width / image.naturalWidth, shown.height / image.naturalHeight);
            const from = Math.max(...getComputedStyle(image).objectPosition.match(/[\d.]+(?=%)/g).slice(0, -1).map(Number)) / 100;
            const place = (shown.left + (shown.width - all) * from + subject * all - at.left) / at.width;
            if (place < .1 || place > .92) found.push(`the subject of its picture stands at ${Math.round(place * 100)}% of its place`);
        }
        // A poster stands there whole, in full light, away from the words. Only a very low place on a phone has no room for it, and then its light stays alone.
        const poster = picture.querySelector('.lunara-debrief-stage-poster');
        if (poster) {
            const own = box(poster), light = box(images[0]), above = live && wide < 760, room = above ? box(words).top - at.top : at.height, size = `${Math.round(own.width)}x${Math.round(own.height)}px`;
            if (own.width < 1 ? !above || room > 180 : own.height < (above ? 100 : room * .4)) found.push(`its poster is ${size} in a place of ${Math.round(room)}px`);
            if (own.width > 1 && Math.abs(own.height / own.width * poster.naturalWidth / poster.naturalHeight - 1) > .02) found.push(`its poster is not whole: ${size}`);
            if (own.width > 1 && (own.left < Math.max(0, at.left) - 1 || own.right > Math.min(wide, at.right) + 1 || own.top < at.top - 1 || own.bottom > at.bottom + 1)) found.push('its poster leaves its place');
            if (own.width > 1 && texts.some(node => lines(node).some(one => over(own, one, 1)))) found.push('words lie on its poster');
            if (above && own.width > 1 && own.bottom > box(words).top - 24) found.push('the ground of the words covers its poster');
            if (getComputedStyle(poster).opacity !== '1') found.push('its poster is not in full light');
            if (light.top > at.top + 1 || light.bottom < at.bottom - 1 || light.right < Math.min(wide, at.right) - 1 || light.left > own.left) found.push('its light does not fill its place');
        }
        // On a phone the picture stands above the words. On a wide screen the words lie on its left side, or stand beside it.
        const free = wide < 760 ? box(words).top - at.top : live ? wide - Math.max(...texts.flatMap(node => lines(node).map(one => one.right))) : box(words).left - at.left;
        if (free < (wide < 760 ? 110 : wide * .42)) found.push(`only ${Math.round(free)}px of its picture is free`);
    });
    if (live) {
        const row = box(strip), posters = [...strip.querySelectorAll('button')];
        if (row.bottom > high + 1) found.push('the strip leaves the screen');
        posters.forEach(button => {
            const at = box(button);
            if (at.left < 0 || at.right > wide || at.top < row.top - 9 || at.bottom > high + 1) found.push(`the poster of ${say(button)} leaves the screen`);
            if (at.height < 43.5 || at.width < 43.5) found.push(`the poster of ${say(button)} is ${Math.round(at.width)}x${Math.round(at.height)}px`);
            [...button.querySelectorAll('b, i')].filter(there).forEach(node => { if (lines(node).some(one => one.right > at.right + 1 || one.bottom > high)) found.push(`${say(node)} leaves its poster`); });
        });
        if (posters.some((button, n) => n && box(posters[n - 1]).right > box(button).left)) found.push('the posters lie on each other');
    }
    return found;
};

/** The lines of the film on the stage that are too weak on their ground. `reader` is a page whose clock runs. */
const weak = async (page, reader) => {
    const lines = await page.evaluate(() => {
        const words = document.querySelector('.is-on .lunara-debrief-stage-words'), walk = document.createTreeWalker(words, NodeFilter.SHOW_TEXT), found = [];
        for (let node; (node = walk.nextNode());) {
            const look = getComputedStyle(node.parentElement), range = document.createRange();
            if (!node.data.trim() || !node.parentElement.checkVisibility({ checkVisibilityCSS: true })) continue;
            range.selectNodeContents(node);
            for (const at of range.getClientRects()) if (at.width > 1) found.push({ text: node.data.trim().slice(0, 24), color: look.color, least: parseFloat(look.fontSize) < 24 ? 4.5 : 3, box: [at.left, at.top, at.width, at.height].map(Math.round) });
        }
        words.querySelectorAll('*').forEach(node => { node.style.transition = 'none'; node.style.setProperty('color', 'transparent', 'important'); }); // Their shadow stays: it is a part of the ground.
        return found;
    });
    const shot = (await page.screenshot({ scale: 'css' })).toString('base64');
    await page.evaluate(() => document.querySelectorAll('.is-on .lunara-debrief-stage-words *').forEach(node => { node.style.removeProperty('color'); node.style.removeProperty('transition'); }));
    return reader.evaluate(async ([lines, png]) => {
        const image = await createImageBitmap(await (await fetch('data:image/png;base64,' + png)).blob());
        const brush = Object.assign(document.createElement('canvas'), { width: image.width, height: image.height }).getContext('2d');
        const light = data => [...data].slice(0, 3).map(v => (v /= 255) <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4).reduce((sum, v, k) => sum + v * [.2126, .7152, .0722][k], 0);
        const own = lines.map(line => { brush.fillStyle = line.color; brush.fillRect(0, 0, 1, 1); return light(brush.getImageData(0, 0, 1, 1).data); });
        brush.drawImage(image, 0, 0);
        return lines.flatMap(({ text, least, box }, k) => {
            const data = brush.getImageData(...box).data, behind = [];
            for (let i = 0; i < data.length; i += 4) behind.push(light(data.subarray(i, i + 3)));
            const ratio = (own[k] + .05) / (behind.sort((a, b) => a - b)[Math.floor(behind.length * .95)] + .05);
            return ratio < least ? [`"${text}" ${ratio.toFixed(1)}`] : [];
        });
    }, [lines, shot]);
};

/* The parts of the test. `node tests/debrief-stage-browser-runtime.js sizes score` runs only those. */
const parts = {
    async sizes() {
        const screens = [[320, 568], [360, 640], [390, 844], [430, 932], [768, 1024], [820, 1180], [1024, 768], [1280, 600], [1280, 720], [1440, 900], [1920, 940], [2560, 1270], [3840, 1990]];
        const reviews = screens.flatMap(size => ['/review/', '/long/'].map(address => async () => {
            const [width, height] = size, { page, done } = await open(address, { width, height });
            const live = await page.locator('.lunara-debrief-stage.is-live').count();
            // The letters of another machine can be wider: from this height on, every one has room.
            if (address === '/review/' && height > 640) yes(live, `The Debrief stands on one screen at ${width}x${height}`);
            for (const film of live ? [0, 1, 2, 3] : [0]) {
                await (live ? to(page, film) : fetched(page));
                same(await page.evaluate(look), [], `${address} ${FILMS[film]} at ${width}x${height}${live ? '' : ', one below the other'}`);
            }
            // The copy that a small poster loads follows from the width that it promises. A sharp phone took one of 342 pixels for a place of 44.
            if (live) same(await page.evaluate(() => {
                const paper = Object.assign(document.createElement('canvas'), { width: 1000, height: 1 }).toDataURL();
                return Promise.all([...document.querySelectorAll('.lunara-debrief-stage-strip img[srcset]')].map(async image => {
                    const ruler = Object.assign(new Image(), { sizes: image.sizes, srcset: `${paper} 1000w` });
                    await ruler.decode();
                    return ruler.naturalWidth >= image.clientWidth * .95 && ruler.naturalWidth <= image.clientWidth * 1.3 || [ruler.naturalWidth, image.clientWidth];
                })).then(all => [all.length > 0, all.filter(one => one !== true)]);
            }), [true, []], `The small posters promise their width at ${width}x${height}`);
            await done();
        }));
        // The other pages: the heading above the stage begins where the words of the stage do.
        const others = [[390, 844], [1440, 900], [2560, 1270]].flatMap(([width, height]) => ['/method/', '/block/', '/reviews/'].map(address => async () => {
            const { page, done } = await open(address, { width, height });
            await to(page, 0);
            same(await page.evaluate(look), [], `${address} at ${width}x${height}`);
            if (address !== '/method/') same(await page.evaluate(() => { const left = name => document.querySelector(name).getBoundingClientRect().left + parseFloat(getComputedStyle(document.querySelector(name)).paddingLeft); return Math.abs(left('.lunara-debrief-desk-head, .lunara-pairing-desk-head') - left('.lunara-debrief-stage-words')) < 1.5; }), true, `The heading of ${address} at ${width}x${height}`);
            await done();
        }));
        // These pages wait for frames most of the time, so 4 of them wait together.
        const rest = [...reviews, ...others];
        await Promise.all([0, 1, 2, 3].map(async () => { while (rest.length) await rest.shift()(); }));
    },

    async scroll() {
        for (const [width, height] of [[390, 844], [1440, 900]]) {
            const { page, done } = await open('/review/', { width, height });
            const size = `at ${width}x${height}`;
            for (const film of [0, 1, 2, 3, 3.3, 2, 0]) {
                await to(page, film);
                same([...await on(page), await pressed(page)], [FILMS[Math.floor(film)], FILMS[Math.floor(film)], '0000'.split('').map((_, k) => k === Math.floor(film) ? 1 : 0).join('')], `Place ${film} shows ${FILMS[Math.floor(film)]} ${size}`);
            }
            // A reader who stops between two films gets the nearer one, whole.
            await to(page, 1.4);
            same(await on(page), [FILMS[1], FILMS[1]], `Between two films, nearer to the first ${size}`);
            await to(page, 1.6);
            same(await on(page), [FILMS[2], FILMS[2]], `Between two films, nearer to the second ${size}`);
            // One long movement of the finger goes over all films, and ends on the last one.
            await to(page, 0);
            await to(page, 3);
            same(await on(page), [FILMS[3], FILMS[3]], `From the first film to the last ${size}`);
            // The films stay in the frame: each one dissolves into the others.
            const seen = () => page.locator('.lunara-debrief-stage-picture').evaluateAll(all => all.map(one => getComputedStyle(one).visibility === 'visible' ? 1 : 0).join(''));
            same(await seen(), width < 760 ? '1001' : '1111', `The films that the last one shares its frame with ${size}`);
            // A poster gives its place to the next film. A piece of it beside the next poster would be a third picture.
            same(await page.locator('.lunara-debrief-stage-poster').evaluateAll(all => all.map(one => getComputedStyle(one).opacity)), ['0', '1'], `Only the last poster is there ${size}`);
            await to(page, 1);
            same(await seen(), '1100', `The films that did not come yet ${size}`);
            // The page goes on after the last film, and the stage gives way.
            await page.evaluate(() => { const stage = document.querySelector('.lunara-debrief-stage'); scrollTo(0, scrollY + stage.getBoundingClientRect().bottom - innerHeight / 2); });
            await settle(page);
            same(await page.evaluate(() => { const stage = document.querySelector('.lunara-debrief-stage'), end = document.querySelector('.lunara-debrief-stage-after').getBoundingClientRect(); return [Math.abs(stage.firstElementChild.getBoundingClientRect().bottom - stage.getBoundingClientRect().bottom) < 1.5, end.top < innerHeight, end.height > 40]; }), [true, true, true], `What comes after the stage ${size}`);
            await done();
        }
        // A page that opens on the stage shows the film of that place, and a tap on a poster brings its film.
        const { page, done } = await open('/review/', { width: 390, height: 844 });
        await to(page, 2);
        await page.locator('.lunara-debrief-stage-strip button').nth(3).tap();
        await settle(page);
        same([...await on(page), await pressed(page)], [FILMS[3], FILMS[3], '0001'], 'A tap on a poster');
        await page.setViewportSize({ width: 844, height: 390 });
        await settle(page, false);
        same(await page.evaluate(() => [document.querySelector('.lunara-debrief-stage').matches('.is-live'), [...document.querySelectorAll('.lunara-debrief-stage-words > *, .lunara-debrief-stage-picture')].every(one => getComputedStyle(one).visibility === 'visible' && getComputedStyle(one).opacity === '1'), document.documentElement.scrollWidth <= innerWidth]), [false, true, true], 'A phone on its side has no room for the stage: its parts stand one below the other');
        await fetched(page);
        same(await page.evaluate(look), [], 'The parts on a phone on its side');
        await page.setViewportSize({ width: 390, height: 844 });
        await settle(page, false);
        await page.waitForSelector('.lunara-debrief-stage.is-live');
        await settle(page);
        await to(page, 1);
        same([...await on(page), await page.evaluate(look)], [FILMS[1], FILMS[1], []], 'Upright again, the stage is back');
        await done();

        // One of these companions has no picture. Its words must not stand on the picture of another film, so the stage stays a plain list.
        const two = await open('/two/', { width: 1440, height: 900 });
        same([await two.page.locator('.lunara-debrief-stage.is-live').count(), await two.page.locator('.lunara-debrief-stage-strip').isVisible()], [0, false], 'A film without a picture starts no stage');
        const parts = await two.page.locator('.lunara-debrief-stage-part').evaluateAll(parts => parts.map(part => {
            const words = part.querySelector('.lunara-debrief-stage-words').getBoundingClientRect(), box = part.getBoundingClientRect();
            return [!!part.querySelector('.lunara-debrief-stage-picture'), words.height > 0 && words.left >= box.left - 1 && words.right <= box.right + 1];
        }));
        same(parts, [[true, true], [true, true], [false, true]], 'Nothing takes the place of its picture, and all words stay');
        await two.done();
    },

    // Long notes on light scenes: the ground of the words reaches as high as they do.
    async words() {
        const reader = await (await browser.newContext()).newPage();
        for (const [width, height] of [[390, 844], [820, 1180], [1024, 768], [1440, 900], [1920, 940]]) {
            const { page, done } = await open('/long/', { width, height, plain: '#ccc' });
            for (const film of await page.locator('.lunara-debrief-stage.is-live').count() ? [0, 1, 2, 3] : []) {
                await to(page, film);
                same(await weak(page, reader), [], `The words of ${FILMS[film]} on a light scene at ${width}x${height}`);
            }
            await done();
        }
        await reader.context().close();
    },

    async score() {
        const words = page => page.locator('.lunara-debrief-stage-say').textContent();
        const kept = page => page.evaluate(() => JSON.parse(localStorage.getItem('lunara-scores')));
        const star = async (page, value) => { const at = await page.locator('.lunara-debrief-stage-slide').boundingBox(); return [at.x + at.width * (value / 5 - .05), at.y + at.height / 2]; };
        const phone = await open('/review/', { width: 390, height: 844 });
        await to(phone.page, 0);
        const first = await words(phone.page);
        for (const [value, said] of [[4, 'Half a star higher than Lunara Film.'], [2.5, '1 star lower than Lunara Film.'], [1, '2½ stars lower than Lunara Film.'], [3.5, 'The same as Lunara Film.']]) {
            await phone.page.touchscreen.tap(...await star(phone.page, value));
            same([await words(phone.page), await kept(phone.page)], [said, { tt1000001: value }], `A finger gives ${value} stars`);
        }
        await phone.page.reload();
        same(await words(phone.page), 'The same as Lunara Film.', 'The score is there again on the next visit');
        await phone.done();

        const { page, done } = await open('/review/', { kept: { tt7: 2 } });
        await to(page, 0);
        same(await words(page), first, 'Without a score it says what to do');
        await page.mouse.move(...await star(page, 1));
        await page.mouse.down();
        await page.mouse.move(...await star(page, 3));
        await page.mouse.move(...await star(page, 5));
        await page.mouse.up();
        same([await words(page), await kept(page)], ['1½ stars higher than Lunara Film.', { tt7: 2, tt1000001: 5 }], 'The mouse slides a score, and the scores of other films stay');
        await page.locator('.lunara-debrief-stage-slide input').focus();
        await page.keyboard.press('ArrowLeft');
        same([await words(page), await page.locator('.lunara-debrief-stage-slide input').getAttribute('aria-valuetext')], ['1 star higher than Lunara Film.', null], 'An arrow key takes half a star');
        await page.keyboard.press('Home');
        same([await words(page), await kept(page)], [first, { tt7: 2 }], 'Zero takes the score away');
        await done();

        const secret = await open('/review/', { kept: false });
        await to(secret.page, 0);
        await secret.page.mouse.click(...await star(secret.page, 2));
        same(await words(secret.page), '1½ stars lower than Lunara Film.', 'A window that keeps nothing takes a score too');
        await secret.done();
    },

    async tap() {
        for (const [address, width, height] of [['/block/', 1440, 900], ['/reviews/', 390, 844]]) {
            const { page, done } = await open(address, { width, height }), before = await page.evaluate(() => document.documentElement.scrollHeight);
            await to(page, 0);
            same([await on(page), await page.locator('.lunara-debrief-stage.is-pinned').count(), await page.evaluate(() => { const stage = document.querySelector('.lunara-debrief-stage'); return Math.abs(stage.offsetHeight - stage.firstElementChild.offsetHeight) < 2; })], [[FILMS[0], FILMS[0]], 0, true], `${address} is one screen high`);
            const place = await page.evaluate(() => scrollY);
            for (const film of [2, 3, 1]) {
                const poster = page.locator('.lunara-debrief-stage-strip button').nth(film);
                await (width < 900 ? poster.tap() : poster.click());
                await settle(page);
                same([...await on(page), await pressed(page), await page.evaluate(look)], [FILMS[film], FILMS[film], [0, 1, 2, 3].map(k => k === film ? 1 : 0).join(''), []], `${address}: a tap on the poster of ${FILMS[film]}`);
            }
            same([await page.evaluate(() => scrollY), await page.evaluate(() => document.documentElement.scrollHeight)], [place, before], `${address}: the page stands still`);
            await finger(page, -90);
            await settle(page);
            same(await on(page), [FILMS[2], FILMS[2]], `${address}: a finger to the left brings the next film`);
            await finger(page, 90, 20);
            await settle(page);
            same(await on(page), [FILMS[1], FILMS[1]], `${address}: a finger to the right brings the one before`);
            await finger(page, 60, 80);
            await finger(page, 30);
            await settle(page);
            same(await on(page), [FILMS[1], FILMS[1]], `${address}: a finger that scrolls, and a short one, turn nothing`);
            await done();
        }
    },

    async keyboard() {
        for (const address of ['/review/', '/block/']) {
            const { page, done } = await open(address);
            await to(page, 0);
            // The words of all films are there, so the focus on a link brings its film.
            await page.keyboard.press('Shift');
            for (const film of [1, 2, 3, 0]) {
                await page.locator('.lunara-debrief-stage-part').nth(film).locator('a').first().focus();
                await settle(page);
                same(await on(page), [FILMS[film], FILMS[film]], `${address}: the focus on a link of ${FILMS[film]}`);
            }
            await page.locator('.lunara-debrief-stage-strip button').nth(2).focus();
            await page.keyboard.press('Enter');
            await settle(page);
            same([...await on(page), await pressed(page)], [FILMS[2], FILMS[2], '0010'], `${address}: Enter on a poster`);
            await done();
        }
        if (engine.name() !== 'chromium') return; // In Safari the Tab key goes only to fields.
        // From the text of the review, Tab goes through the films in their order, and then through the posters.
        const { page, done } = await open('/review/'), way = [], hidden = [];
        await page.locator('.lunara-review-single-content p').click();
        for (let n = 0; n < 40; n++) {
            await page.keyboard.press('Tab');
            await settle(page, false);
            const [name, seen] = await page.evaluate(() => {
                const node = document.activeElement, part = node.closest('.lunara-debrief-stage-part'), at = node.getBoundingClientRect();
                return [part ? ['own', 'theme', 'counter', 'career'].find(role => part.matches(`.is-${role}`)) : node.closest('.lunara-debrief-stage-strip') ? 'poster' : 'end', !part || (part.matches('.is-on') && Number(getComputedStyle(part.querySelector('.lunara-debrief-stage-film')).opacity) > .98 && at.top >= 67 && at.bottom <= innerHeight)];
            });
            if (name === 'end') break;
            if (!seen) hidden.push(name);
            if (way[way.length - 1] !== name) way.push(name);
        }
        same([way, hidden], [['own', 'theme', 'counter', 'career', 'poster'], []], 'The way of the Tab key, always on what a reader sees');
        await done();
    },

    async plain() {
        for (const [name, options] of Object.entries({ 'less motion': { calm: true }, 'no script': { javaScriptEnabled: false } })) {
            for (const [width, height] of [[320, 568], [390, 844], [1440, 900]]) {
                const { page, done } = await open('/long/', { width, height, ...options });
                const size = `with ${name} at ${width}x${height}`;
                await fetched(page);
                same(await page.evaluate(look), [], `The parts one below the other ${size}`);
                same(await page.evaluate(() => {
                    const boxes = [...document.querySelectorAll('.lunara-debrief-stage-part')].map(part => part.getBoundingClientRect());
                    return [document.querySelector('.lunara-debrief-stage').matches('.is-live'), boxes.every((box, n) => box.height > 150 && (!n || box.top >= boxes[n - 1].bottom - 1)), document.querySelector('.lunara-debrief-stage-strip').checkVisibility(), document.querySelector('.lunara-debrief-stage-own').checkVisibility()];
                }), [false, true, false, Boolean(options.calm)], `All films, without the strip ${size}`);
                await done();
            }
        }
    },

    async late() {
        // The words of a film do not wait for its picture.
        const { page, come, done } = await open('/review/', { slow: /echo-wide/ });
        await to(page, 1, false);
        const picture = () => page.locator('.is-theme .lunara-debrief-stage-picture').evaluate(one => getComputedStyle(one).visibility);
        same([...await on(page), await picture()], [FILMS[1], FILMS[1], 'hidden'], 'The words stand on the picture before it');
        come();
        await settle(page);
        same([await picture(), await page.evaluate(look)], ['visible', []], 'Then its picture comes in');
        await done();

        const lost = await open('/review/', { missing: /echo-wide|low-wide/ });
        await to(lost.page, 0, false);
        same(await on(lost.page), [FILMS[0], FILMS[0]], 'A picture that never comes takes no words away');
        await lost.done();
    },

    async places() {
        // Beside other blocks the stage keeps to its own place.
        for (const width of [390, 1440]) {
            const { page, done } = await open('/column/', { width });
            await to(page, 0);
            await page.locator('.lunara-debrief-stage-strip button').nth(1).click();
            await settle(page);
            same(await page.evaluate(() => {
                const place = document.querySelector('.wp-block-group').getBoundingClientRect(), screen = document.querySelector('.lunara-debrief-stage-screen').getBoundingClientRect(), found = [];
                if (Math.abs(place.left - screen.left) > 1 || Math.abs(place.right - screen.right) > 1) found.push(`the stage goes from ${screen.left} to ${screen.right}px`);
                document.querySelectorAll('.is-on .lunara-debrief-stage-words *, .lunara-debrief-desk-head *, .lunara-debrief-stage-strip button').forEach(node => { const at = node.getBoundingClientRect(); if (at.width > 1 && node.checkVisibility() && (at.left < place.left - 1 || at.right > place.right + 1)) found.push(node.className || node.tagName); });
                return found;
            }), [], `In a group at ${width}px`);
            same(await on(page), [FILMS[1], FILMS[1]], `It turns there too at ${width}px`);
            await done();
        }
        // Where nobody knows yet where a film plays, a link looks it up. Its words have the letters of the lines that say it.
        for (const [width, height] of [[390, 844], [1440, 900]]) {
            const { page, done } = await open('/asks/', { width, height });
            await to(page, 0, false);
            same(await page.evaluate(() => [...document.querySelectorAll('.is-own .lunara-debrief-stage-links:not(.lunara-debrief-stage-records) > *, .lunara-debrief-stage-say')].map(node => getComputedStyle(node).fontFamily.split(',')[0])).then(all => [all.length, new Set(all).size]), [4, 1], `One kind of letters at ${width}px`);
            await done();
        }
        // The stage of a review with spoilers stands behind a gate, and finds its sizes when the gate opens.
        const { page, done } = await open('/hidden/', { width: 390, height: 844 });
        await page.evaluate(() => { const gate = document.querySelector('.lunara-debrief-stage-section'); gate.hidden = false; gate.style.display = ''; });
        await settle(page, false);
        await page.waitForSelector('.lunara-debrief-stage.is-live');
        await to(page, 2);
        same([...await on(page), await page.evaluate(look)], [FILMS[2], FILMS[2], []], 'Behind a gate');
        await done();
    }
};

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        for (const name of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts)) await parts[name]().catch(error => wrong.push(`${name} stopped: ${error.stack}`));
        if (wrong.length) throw new Error(`${wrong.length} of ${checks} checks in ${engine.name()} found something wrong:\n${wrong.join('\n')}`);
        console.log(`The Debrief stage in ${engine.name()}: ${checks} checks passed.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
