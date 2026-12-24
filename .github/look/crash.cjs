'use strict';
/* Temporary: which rule of the Debrief stage stops the engine of Safari. It leaves the branch again. */
const fs = require('node:fs'), path = require('node:path'), { execFileSync } = require('node:child_process');
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'webkit'];
const root = process.cwd(), read = file => fs.readFileSync(path.join(root, file), 'utf8');
const made = JSON.parse(execFileSync('php', ['tests/debrief-stage-runtime.php', '--fixture'], { cwd: root, encoding: 'utf8', maxBuffer: 1e7 }));
const shared = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css'].map(read).join('\n');
const stage = read('assets/css/lunara-debrief-stage.css'), reviews = read('assets/css/lunara-review-single.css');
const text = '<div style="height:900px"><p>The review.</p></div>';
const review = html => `<div id="primary" class="site-main lunara-archive-page lunara-review-single-page"><article class="lunara-journal-single lunara-review-single"><section class="lunara-debrief-stage-section">${html}</section></article></div>${text}`;
const photo = fs.readFileSync(path.join(__dirname, 'photo.jpg'));
const P = '.lunara-debrief-stage-picture', S = '.lunara-debrief-stage';
const kinds = {
    'as it is': {},
    'a photo and not a drawing': { photo: true },
    'no mask': { css: `${P}{mask-image:none!important;-webkit-mask-image:none!important}` },
    'no clip-path': { css: `${S}{clip-path:none!important}` },
    'no clip-path and no shadow': { css: `${S}{clip-path:none!important;box-shadow:none!important}` },
    'no sticky': { css: `${S}-screen{position:relative!important}` },
    'no transform on the image': { css: `${P} img{transform:none!important}` },
    'no transform on the picture': { css: `${P}{transform:none!important}` },
    'no filter': { css: `${S} img{filter:none!important}` },
    'no opacity on the first picture': { css: `.is-own ${P}{opacity:1!important}` },
    'no text shadow': { css: `${S}-words{text-shadow:none!important}` },
    'no ground on the pictures': { css: `${S}-parts::after{display:none!important}` },
    'no strip': { css: `${S}-strip{display:none!important}` },
    'no container': { css: `${S}{container:none!important}` },
    'no words': { css: `${S}-words{visibility:hidden!important}${S}-words *{visibility:hidden!important}` },
    'no pictures': { css: `${P}{display:none!important}` },
    'no stars': { css: `${S}-stars{display:none!important}` },
    'no movement of the words': { css: `${S}-words > *{transform:none!important}` },
    'no opacity of the words': { css: `${S}-words > *{opacity:1!important}` },
    'no thread': { css: `${S}-thread{display:none!important}` },
    'the screen cuts nothing': { css: `${S}-screen{overflow:visible!important}` },
    'the pictures cut nothing': { css: `${P}{overflow:visible!important}` },
    'no transition': { css: `${S} *{transition:none!important}` },
    'the pictures decode later': { js: code => code.replace("film.image.decoding = 'sync';", '') },
    'no visibility': { js: code => code.replace(/film\.picture\.style\.visibility = k &&[^;]+;/, '') },
    'the clock of the browser': { free: true }
};
const { execSync } = require('node:child_process');
const memory = () => { try { return Math.round(Math.max(...execSync("ps -eo rss,args | grep -i '[W]ebKitWebProcess\\|[W]PEWebProcess' | awk '{print $1}'", { encoding: 'utf8' }).trim().split('\n').map(Number)) / 1024); } catch { return 0; } };
async function run(browser, kind, more, [width, height]) {
    const began = Date.now(), steps = [];
    const phone = width < 900;
    let context, at = 'the start', crashed = false;
    try {
        context = await browser.newContext({ viewport: { width, height }, hasTouch: phone, isMobile: phone });
        const page = await context.newPage(), errors = [];
        page.setDefaultTimeout(8000);
        page.on('crash', () => { crashed = true; });
        page.on('pageerror', error => errors.push(error.message));
        await context.addInitScript(() => { window.frame = window.requestAnimationFrame.bind(window); });
        if (!more.free) { await page.clock.install({ time: new Date('2026-12-24T18:00:00Z') }); await page.clock.pauseAt(new Date('2026-12-24T18:00:01Z')); }
        await page.addInitScript(() => { const scroll = window.scrollTo.bind(window); window.scrollTo = (...to) => scroll(to.length > 1 ? { left: to[0], top: to[1], behavior: 'instant' } : { ...to[0], behavior: 'instant' }); });
        await page.route('**/*', route => {
            const url = new URL(route.request().url());
            if (/\.jpg$/.test(url.pathname)) {
                if (more.photo) return route.fulfill({ contentType: 'image/jpeg', body: photo });
                const [wide, high] = /wide\.jpg$/.test(url.pathname) ? [1280, 720] : [500, 750];
                return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="${wide}" height="${high}"><rect width="${wide}" height="${high}" fill="#47a"/><rect width="${wide / 2}" height="${high / 2}" fill="#c63"/></svg>` });
            }
            if (url.pathname !== '/review/') return route.abort();
            const code = ['lunara-page-lifecycle', 'lunara-debrief-stage'].map(name => read(`assets/js/${name}.js`)).join('\n;\n');
            return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Debrief</title><style>${shared}${reviews}${stage}${more.css || ''}</style></head><body class="single single-review"><header class="lunara-header" style="height:67px"></header><main id="main">${review(made.review)}</main><script>${more.js ? more.js(code) : code}</script></body></html>` });
        });
        await page.goto('https://example.test/review/');
        at = 'the top';
        const live = await page.evaluate(() => [document.querySelector('.lunara-debrief-stage').matches('.is-live'), document.documentElement.clientWidth, document.documentElement.scrollWidth]);
        for (const film of [0, 1, 2, 3, 1]) {
            at = `film ${film}`;
            await page.evaluate(async film => {
                const stage = document.querySelector('.lunara-debrief-stage'), top = parseFloat(getComputedStyle(stage).getPropertyValue('--stage-top')) || 0;
                const place = Math.round(scrollY + stage.getBoundingClientRect().top - top + (stage.offsetHeight - stage.firstElementChild.offsetHeight) * film / 3.4);
                if (Math.abs(scrollY - place) < 1) return;
                await new Promise(done => { addEventListener('scroll', done, { once: true }); setTimeout(done, 1000); scrollTo(0, place); });
            }, film);
            for (let turn = 0; turn < 3; turn++) {
                const from = Date.now();
                await page.evaluate(() => new Promise(done => frame(() => frame(done))));
                const drawn = Date.now();
                await (more.free ? page.waitForTimeout(700) : page.clock.runFor(700));
                steps.push(`${film}:${drawn - from}+${Date.now() - drawn}ms/${memory()}MB`);
                if (Date.now() - began > 25000) throw new Error('too slow');
            }
        }
        return `ok      ${JSON.stringify(live)} ${errors.join(' | ').slice(0, 200)} ${steps.join(' ')}`;
    } catch (error) {
        return `STOPPED at ${at} after ${Date.now() - began}ms${crashed ? ' (crash)' : ''}: ${error.message.split('\n')[0].slice(0, 160)} ${steps.join(' ')}`;
    } finally { await context?.close().catch(() => {}); }
}
(async () => {
    const [part, parts] = (process.env.PART || '0/1').split('/').map(Number), names = Object.keys(kinds).filter((_, n) => n % parts === part);
    for (const kind of names) for (const size of [[390, 844], [1440, 900]]) {
        const browser = await engine.launch({ headless: true });
        console.log(`>> ${kind.padEnd(34)} ${size.join('x').padEnd(9)} ${await run(browser, kind, kinds[kind], size)}`);
        await browser.close().catch(() => {});
    }
})();
