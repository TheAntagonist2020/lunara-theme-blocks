'use strict';
/* A scene of the film in the text of a review, in a real browser: as wide as the still at the top, on a phone up
 * to both edges, never higher than the screen, and the column of the text beside it stays as it is. The markup
 * comes from inc/review-scenes.php in the real template (tests/article-layout-runtime.php). */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const review = scenes => JSON.parse(execFileSync('php', ['tests/article-layout-runtime.php'], { cwd: root, encoding: 'utf8', maxBuffer: 1e7, env: { ...process.env, LUNARA_TEST_SCENES: scenes } }))['review-with-rail'];
const pages = { with: review('landscape,poster'), without: review('') };
const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-review-components.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-review-single.css'].map(file => fs.readFileSync(path.join(root, file), 'utf8')).join('\n');

let browser;
let checks = 0;
const wrong = []; // A run names everything that is wrong, because a run in the engine of Safari needs GitHub.
const same = (actual, expected, message) => {
    checks++;
    try { assert.deepEqual(actual, expected); } catch { wrong.push(`${message}\n  is      ${JSON.stringify(actual)}\n  must be ${JSON.stringify(expected)}`); }
};
const yes = (value, message, seen) => { checks++; if (!value) wrong.push(`${message}${seen === undefined ? '' : `\n  is      ${JSON.stringify(seen)}`}`); };
const near = (one, other, by = 1.5) => Math.abs(one - other) <= by;

async function open(name, width, height, calm = true) {
    const phone = width < 900;
    const context = await browser.newContext({ viewport: { width, height }, hasTouch: phone, isMobile: phone, reducedMotion: calm ? 'reduce' : 'no-preference' });
    const page = await context.newPage();
    page.setDefaultTimeout(8000);
    await page.route('**/*', route => {
        const { pathname } = new URL(route.request().url()), tall = pathname === '/poster.svg';
        if (pathname.endsWith('.svg')) return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="${tall ? 1000 : 1920}" height="${tall ? 1500 : 1080}"><rect width="1920" height="1500" fill="#47a"/></svg>` });
        if (pathname !== '/') return route.abort();
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>A review</title><style>*,*::before,*::after{box-sizing:border-box}body{margin:0}</style><style>${styles}</style>${pages[name].authority}</head><body class="wp-singular review-template-default single single-review"><main>${pages[name].html}</main></body></html>` });
    });
    await page.goto('https://example.test/');
    return { page, close: () => context.close() };
}

/** What a reader sees: the places of the text, of the top still and of the scenes. */
const look = page => page.evaluate(() => {
    const box = node => { const { left, right, width, height } = node.getBoundingClientRect(); return { left, right, width, height }; };
    return {
        page: document.documentElement.scrollWidth, wide: document.documentElement.clientWidth, high: innerHeight,
        text: [...document.querySelectorAll('.lunara-review-single-content > p')].map(node => [box(node).left, box(node).width].map(Math.round)),
        top: box(document.querySelector('.lunara-review-single-cinematic-hero .lunara-review-visual-frame')),
        scenes: [...document.querySelectorAll('.lunara-review-scene')].map(node => {
            const line = node.querySelector('figcaption');
            return { frame: box(node.querySelector('.lunara-review-scene-frame')), image: box(node.querySelector('img')), line: box(line), cut: line.scrollWidth > line.clientWidth + 1, letters: parseFloat(getComputedStyle(line).fontSize), large: getComputedStyle(line, '::first-letter').textTransform, rings: ['borderTopWidth', 'boxShadow', 'borderTopLeftRadius'].map(one => getComputedStyle(node.querySelector('img'))[one]) };
        }),
        moves: document.getAnimations().filter(one => one.effect.target.closest('.lunara-review-scene')).length,
    };
});

async function sizes() {
    for (const [width, height] of [[320, 568], [390, 760], [760, 1024], [820, 1180], [1024, 768], [1440, 900], [1920, 1000]]) {
        const plain = await open('without', width, height), before = await look(plain.page);
        await plain.close();
        const { page, close } = await open('with', width, height), at = await look(page), where = `at ${width} by ${height}`;
        await close();
        const [wide, tall] = at.scenes;
        same([before.scenes.length, at.scenes.length], [0, 2], `${where}: both scenes stand in the text`);
        yes(at.page <= at.wide + 1, `${where}: the page does not slide to the side`, [at.page, at.wide]);
        same(at.text, before.text, `${where}: the column of the text keeps its place and its width`);
        if (width <= 760) yes(near(wide.frame.left, 0) && near(wide.frame.right, width), `${where}: the scene goes to both edges of the phone`, wide.frame);
        else yes(near(wide.frame.width, Math.min(width - 48, 980)) && wide.frame.width >= at.top.width - 1.5 && near(wide.frame.left + wide.frame.right, at.wide, 2), `${where}: the scene is as wide as the still at the top, in the middle`, [wide.frame, at.top]);
        yes(near(wide.frame.width / wide.frame.height, 16 / 9, .02) && near(tall.frame.width / tall.frame.height, 2 / 3, .02), `${where}: nothing of a picture is cut`, [wide.frame, tall.frame]);
        yes(tall.frame.height <= at.high * .92 + 1 && near(tall.frame.left + tall.frame.right, at.wide, 2), `${where}: an upright picture is lower than the screen`, [tall.frame, at.high]);
        for (const { frame, image, line, cut, letters, large, rings } of at.scenes) {
            same(large, 'uppercase', `${where}: a line from the middle of a sentence starts with a large letter`);
            const out = [frame.left - image.left, image.right - frame.right, (image.height - frame.height) / 2]; // A dark line at the edge of a still is up to 1.5 percent of it.
            yes(out.every(part => part >= Math.min(frame.width, frame.height) * .01) && image.width <= frame.width * 1.04, `${where}: the picture covers its frame, and only its very edge lies outside`, [frame, image]);
            same(rings, ['0px', 'none', '0px'], `${where}: the picture has no line, no shadow and no round corners`);
            yes(!cut && letters >= 24 && line.left >= 0 && line.right <= at.wide + .5, `${where}: the line below it is large and complete`, [line, letters]);
        }
        same(at.moves, 0, `${where}: a reader who asked for less movement sees none`);
    }
}

async function movement() {
    const { page, close } = await open('with', 390, 760, false);
    if (await page.evaluate(() => CSS.supports('animation-timeline: view()'))) {
        const at = await page.evaluate(async () => {
            const scene = document.querySelector('.lunara-review-scene'), frame = scene.firstElementChild, seen = [];
            const go = async share => { // The top of the frame stands at this share of the screen.
                scrollTo({ top: scrollY + frame.getBoundingClientRect().top - innerHeight * share, behavior: 'instant' });
                await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
                seen.push(Number(getComputedStyle(frame).opacity));
            };
            await go(.95);
            await go(.75);
            await go(.3);
            const parts = [...new Set(document.getAnimations().filter(one => one.effect.target.closest('.lunara-review-scene')).flatMap(one => one.effect.getKeyframes().flatMap(Object.keys)))];
            return { seen, still: getComputedStyle(frame).scale, parts: parts.filter(part => !['offset', 'computedOffset', 'easing', 'composite', 'opacity', 'scale', 'transform', 'translate', 'rotate'].includes(part)) };
        });
        yes(at.seen[0] < .4 && at.seen[1] > at.seen[0] && at.seen[2] === 1, 'a scene comes up out of the dark, and then it stands in the light', at.seen);
        yes(['none', '1'].includes(at.still), 'it stands in its full size', at.still);
        same(at.parts, [], 'only its place, its size and its light change, so the page stays fast');
    }
    await close();

    const large = await open('with', 1440, 900, false);
    if (await large.page.evaluate(() => CSS.supports('animation-timeline: view()'))) {
        const moves = await large.page.evaluate(async () => {
            const found = [];
            for (const image of document.querySelectorAll('.lunara-review-single-cinematic-hero img, .lunara-review-scene img')) {
                const places = [];
                for (const share of [.3, -.2]) {
                    scrollTo({ top: scrollY + image.parentElement.getBoundingClientRect().top - innerHeight * share, behavior: 'instant' });
                    await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
                    places.push(new DOMMatrix(getComputedStyle(image).transform).m42);
                }
                found.push(places[1] - places[0]);
            }
            return found;
        });
        yes(moves.length === 3 && moves.every(move => move > 1), 'the still at the top and each scene move slowly in their frames', moves);
    }
    await large.close();
}

(async () => {
    browser = await engine.launch(engine.name() === 'chromium' ? { headless: true, executablePath: process.env.LUNARA_BROWSER_EXECUTABLE || undefined } : { headless: true });
    try { await Promise.all([sizes(), movement()]); } finally { await browser.close(); }
    if (wrong.length) throw new Error(`${wrong.length} of ${checks} checks are wrong:\n- ${wrong.join('\n- ')}`);
    console.log(`The scenes in a review: ${checks} checks passed.`);
})().catch(error => { console.error(error.stack); process.exit(1); });
