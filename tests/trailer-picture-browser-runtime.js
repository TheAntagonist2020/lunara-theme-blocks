'use strict';
/* The trailer box in a real browser: it starts with the small picture that every video has,
 * takes the large one when the reader comes near, and keeps the small one when the video has
 * no large one. The box comes from inc/trailers.php (tests/trailer-url-fallback-runtime.php --fixture). */
const assert = require('node:assert/strict');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const box = execFileSync('php', ['tests/trailer-url-fallback-runtime.php', '--fixture'], { cwd: root, encoding: 'utf8' });
const picture = (width, height) => `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><rect width="100%" height="100%" fill="#47a"/></svg>`;

let browser;
let checks = 0;
const yes = (value, message, seen) => { checks++; assert.ok(value, `${message}${seen === undefined ? '' : `: ${JSON.stringify(seen)}`}`); };

async function open(large) {
    const context = await browser.newContext({ viewport: { width: 1280, height: 720 } });
    const page = await context.newPage();
    const asked = [];
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.hostname === 'img.youtube.com') {
            asked.push(path.basename(url.pathname));
            if (url.pathname.endsWith('/maxresdefault.jpg')) return route.fulfill({ status: large ? 200 : 404, contentType: 'image/svg+xml', body: large ? picture(1280, 720) : picture(120, 90) });
            return route.fulfill({ contentType: 'image/svg+xml', body: picture(480, 360) });
        }
        if (url.pathname !== '/') return route.fulfill({ contentType: 'text/html', body: '<!doctype html><title>The video</title>' });
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><title>A review</title></head><body><div style="height:3000px"></div>${box}<div style="height:2000px"></div></body></html>` });
    });
    await page.goto('https://example.test/');
    return { page, asked, shown: () => page.evaluate(() => /([^/]+)\.jpg/.exec(getComputedStyle(document.querySelector('.lunara-trailer-facade')).backgroundImage)[1]), close: () => context.close() };
}

(async () => {
    browser = await engine.launch(engine.name() === 'chromium' ? { headless: true, executablePath: process.env.LUNARA_BROWSER_EXECUTABLE || undefined } : { headless: true });
    try {
        const sharp = await open(true);
        yes(!sharp.asked.includes('maxresdefault.jpg') && await sharp.shown() === 'hqdefault', 'far from the reader the box asks for no large picture', sharp.asked);
        await sharp.page.locator('.lunara-trailer-facade').scrollIntoViewIfNeeded();
        await sharp.page.waitForFunction(() => getComputedStyle(document.querySelector('.lunara-trailer-facade')).backgroundImage.includes('/maxresdefault.jpg'), null, { timeout: 5000 });
        yes(sharp.asked.filter(name => name === 'maxresdefault.jpg').length >= 1, 'near the reader the box shows the large picture', sharp.asked);
        await sharp.page.locator('.lunara-trailer-facade').click();
        const video = await sharp.page.evaluate(() => ({ src: document.querySelector('.lunara-trailer-embed iframe')?.src, button: !!document.querySelector('.lunara-trailer-facade') }));
        yes(/\/embed\/EDITOR0001\?.*autoplay=1/.test(video.src) && !video.button, 'a click puts the video in place of the picture', video);
        await sharp.close();

        const small = await open(false);
        const answer = small.page.waitForResponse(response => response.url().endsWith('/maxresdefault.jpg'), { timeout: 5000 });
        await small.page.locator('.lunara-trailer-facade').scrollIntoViewIfNeeded();
        const url = (await answer).url();
        await small.page.evaluate(url => new Promise(done => { const again = new Image(); again.onload = again.onerror = () => requestAnimationFrame(done); again.src = url; }), url); // Now the box has seen its answer, too.
        yes(small.asked.includes('maxresdefault.jpg') && await small.shown() === 'hqdefault', 'a video without a large picture keeps the small one', small.asked);
        await small.close();
        console.log(`The picture of a trailer in ${engine.name()}: ${checks} checks passed.`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
