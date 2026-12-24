'use strict';
/* "Live names" in a real browser: the card that follows the reading beside a
 * text, and the same card from below on a phone. The marks, the list and the
 * sentences come from the real build (tests/live-names-runtime.php --fixture);
 * the styles and the scripts are the shipped files. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
// LUNARA_BROWSER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const site = 'https://example.test';
const uploads = fs.mkdtempSync(path.join(os.tmpdir(), 'lunara-names-'));
const texts = JSON.parse(execFileSync('php', ['tests/live-names-runtime.php', '--fixture', uploads], { cwd: root, encoding: 'utf8' }));
const styles = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-granular-tokens.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-journal-single.css', 'assets/css/lunara-review-single.css', 'assets/css/lunara-editorial-cinema.css', 'assets/css/lunara-live-names.css'].map(read).join('\n');
const scripts = ['lunara-page-lifecycle', 'lunara-live-names'].map(name => `<script>${read(`assets/js/${name}.js`)}</script>`).join('');

/* One column for an article. A review has boxes beside the text, which follow the reader on their own. */
const layout = `
    :is(#main, #none) .test-text { width: min(100vw - 40px, max(640px, 26vw)) !important; max-width: none !important; margin: 0 auto !important; padding: 0 !important; }
    :is(#main, #none) .test-text figure { width: min(100vw - 40px, 1100px) !important; max-width: none !important; }
    @media (min-width: 1100px) {
        .test-review { display: grid !important; grid-template-columns: 640px 340px !important; gap: 60px !important; width: 1040px !important; max-width: none !important; margin: 0 auto !important; }
        :is(#main, #none) .test-review .test-text { width: auto !important; }
        .test-review .lunara-review-single-rail-sticky { position: sticky; top: 90px; }
    }
    .test-box { height: 190px; margin-bottom: 20px; }`;
const rail = '<aside class="lunara-review-single-rail"><div class="lunara-review-single-rail-sticky"><div class="test-box"></div><div class="test-box"></div></div></aside>';
const pages = Object.fromEntries(Object.entries(texts).map(([id, { type, url, text }]) => {
    const spoils = id === '108';
    // The rule that stands with the real notice.
    const body = spoils ? `${fs.readFileSync(path.join(__dirname, '../inc/review-rendering.php'), 'utf8').match(/<style id="lunara-spoiler-gate-css">.*?<\/style>/)[0]}<div class="lunara-spoiler-protected-content">${text}</div>` : text;
    return [url, {
        body: `single single-${type}${spoils ? ' has-lunara-spoiler-gate' : ''}`,
        main: `<article><div style="height:2400px"></div><div class="${type === 'review' ? 'test-review' : ''}"><div class="lunara-review-single-content test-text">${body}</div>${type === 'review' ? rail : ''}</div></article>`
    }];
}));
const [moon, winter, harbor, line] = [104, 108, 201, 206].map(id => texts[id].url);

let browser;
let checks = 0;
const same = (actual, expected, message) => { assert.deepEqual(actual, expected, message); checks++; };
const yes = (value, message) => { assert.ok(value, message); checks++; };

async function open(address, { width = 1440, height = 900, phone = false, calm = true, javaScriptEnabled = true, lost = false, thrifty = false } = {}) {
    const context = await browser.newContext({ viewport: { width, height }, hasTouch: phone, isMobile: phone && width < 1000, reducedMotion: calm ? 'reduce' : 'no-preference', javaScriptEnabled });
    const page = await context.newPage();
    page.setDefaultTimeout(8000);
    const errors = [], asked = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(save => {
        addEventListener('lunara:page:error', event => { throw event.detail.error; });
        if (save) Object.defineProperty(navigator, 'connection', { value: { saveData: true } });
        // A link that would open says so, and the page stays.
        document.addEventListener('click', event => { const link = event.target.closest('a'); if (link && !event.defaultPrevented) { event.preventDefault(); window.opened = link.getAttribute('href'); } });
    }, thrifty);
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.pathname.startsWith('/wp-content/uploads/lunara-names/')) {
            asked.push(url.pathname.includes('/lines-') ? 'sentences' : 'list');
            if (lost) return route.fulfill({ status: 404, body: '' });
            return route.fulfill({ contentType: 'application/json', body: fs.readFileSync(path.join(uploads, 'lunara-names', path.basename(url.pathname))) });
        }
        if (/\.jpg$/.test(url.pathname)) return route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="342" height="513"><rect width="342" height="513" fill="#875"/></svg>' });
        if (!pages[url.pathname]) return lost ? route.fulfill({ contentType: 'text/html', body: `<title>${url.pathname}</title><style>@view-transition{navigation:auto}</style>` }) : route.abort();
        const { body, main } = pages[url.pathname];
        // The header of the site stays on the screen of a desktop only.
        const header = `<header class="lunara-header" style="position:${width > 1020 ? 'fixed' : 'absolute'};inset:0 0 auto;height:67px;z-index:980;background:#050b12"></header>`;
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en" style="overflow-x:clip"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Text</title><style>${styles}${layout}</style></head><body class="${body} lunara-has-granular-tokens" style="background:#0a1520">${header}<main id="main">${main}</main><div style="height:1400px"></div>${scripts}</body></html>` });
    });
    await page.goto(site + address);
    return { page, asked, done: async () => { same(errors, [], `${address} has no script errors`); await context.close(); } };
}

const settle = page => page.evaluate(() => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done))));
const name = (page, words, n = 0) => page.locator('.lunara-name', { hasText: words }).nth(n);
const part = (page, kind) => page.locator(`.lunara-names-card:last-child .lunara-names-${kind}`);
const opened = page => page.evaluate(() => window.opened || '');
/** Put a mark of the text at a height of the screen. */
const scroll = (page, n, share = 0.4) => page.evaluate(([at, part]) => { const box = document.querySelectorAll('[data-lunara-name]')[at].getClientRects()[0]; scrollTo(0, box.top + box.height / 2 + scrollY - innerHeight * part); }, [n, share]);
/** The number of the first mark with these words. */
const mark = (page, words) => page.evaluate(text => [...document.querySelectorAll('[data-lunara-name]')].findIndex(node => node.textContent === text), words);
/** Wait until the card shows someone. */
const shows = async (page, title) => {
    const now = () => { const all = document.querySelectorAll('.lunara-names-title'); return all.length ? all[all.length - 1].textContent : 'no card'; };
    await page.waitForFunction(`(${now})() === ${JSON.stringify(title)}`, null, { timeout: 4000 }).catch(async () => { throw new Error(`The card shows ${await page.evaluate(now)}, not ${title}`); });
};
/** What the reader sees of the card: '' when it is not there, or where it stands. */
const beside = page => page.evaluate(() => {
    const aside = document.querySelector('.lunara-names-aside'), text = document.querySelector('.test-text').getBoundingClientRect();
    if (!aside || getComputedStyle(aside).opacity !== '1') return '';
    const box = aside.getBoundingClientRect();
    if (box.bottom < 67 || box.top > innerHeight) return '';
    const header = document.querySelector('.lunara-header').getBoundingClientRect().bottom;
    if (box.left < text.right + 20 || box.right > innerWidth) return 'on the text or past the screen';
    if (getComputedStyle(aside).position === 'fixed' && (box.top < header || box.bottom > innerHeight)) return 'cut by the screen';
    return box.top < text.top - 1 || box.bottom > text.bottom + 2 ? 'past the text' : 'beside the text';
});
/** Where a name stands, and the free part of the screen above the sheet. */
const above = (page, title) => page.evaluate(text => {
    const sheet = document.querySelector('.lunara-names-sheet').getBoundingClientRect(), live = [...document.querySelectorAll('.lunara-name.is-now')];
    const box = live[0].getClientRects()[0];
    return { name: live.map(node => node.textContent), free: box.top > 0 && box.bottom < sheet.top, foot: Math.round(sheet.bottom) === innerHeight, title: text };
}, title);
const focused = page => page.evaluate(() => document.activeElement.textContent);

const parts = {
    // Beside the text, the card follows the reading.
    async reading() {
        const { page, asked, done } = await open(harbor);
        await settle(page);
        same([asked, await beside(page)], [[], ''], 'Far from the first name nothing loads and no card stands there');
        const look = await page.evaluate(() => [...document.querySelectorAll('[data-lunara-name]')].map(node => {
            const style = getComputedStyle(node);
            return [node.textContent, node.className.split(' ')[0], style.color === getComputedStyle(node.parentElement).color, style.textDecorationLine];
        }));
        same(look.map(row => row.slice(1)), look.map(row => row[1] === 'lunara-name' ? ['lunara-name', true, 'underline'] : ['lunara-name-again', true, 'none']), 'A name has the colour of the text and a line under it; a later mention looks like the text');

        const seen = [], ruth = [];
        for (let n = 0; n < look.length; n++) {
            await scroll(page, n, look[n][0] === 'Zendaya' ? 0.436 : 0.4);
            await shows(page, look[n][0]);
            await page.waitForTimeout(40);
            if (look[n][0] === 'Ruth Calder') ruth.push(await part(page, 'quote').textContent());
            seen.push(await page.evaluate(at => {
                const marks = [...document.querySelectorAll('[data-lunara-name]')], now = document.querySelectorAll('.is-now[data-lunara-name]');
                const pin = document.querySelector('.lunara-names-pin').getBoundingClientRect(), line = marks[at].getClientRects()[0];
                return [marks.indexOf(now[0]) === at && now.length === 1, Math.abs(pin.top - line.top - line.height / 2) < 3];
            }, n).then(async row => [look[n][0], ...row, await beside(page)]));
        }
        const pair = await mark(page, 'Zendaya');
        await scroll(page, pair, 0.436);
        await shows(page, 'Zendaya');
        await page.evaluate(() => scrollBy(0, 24));
        await shows(page, 'Chris Hale');
        checks++; // Of two names on one line, the first one comes first.
        same(seen, look.map(row => [row[0], true, true, 'beside the text']), 'Each name that the reader comes to lights up, and the card, the tick and the text agree');
        same(ruth, ['Ruth Calder waits for it at the edge of every frame, and “never” blinks.', 'Ruth Calder plays the pilot as a woman who counts every wave before she speaks.'], 'Each time a name comes back, another review speaks about it');
        same(asked.sort(), ['list', 'sentences'], 'The list and the sentences load once');

        // Up again: the card goes back, too, and it never covers the wide picture or leaves the text.
        const faults = await page.evaluate(async () => {
            const found = [], text = document.querySelector('.test-text'), wide = text.querySelector('figure'), aside = document.querySelector('.lunara-names-aside');
            let gone = 0;
            for (let y = scrollY + 1400; y > 300; y -= 110) {
                scrollTo(0, y);
                await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
                const box = aside.getBoundingClientRect(), image = wide.getBoundingClientRect(), all = text.getBoundingClientRect();
                const on = aside.classList.contains('is-on') && box.bottom > 67 && box.top < innerHeight;
                if (!on && image.top < innerHeight && image.bottom > 0) gone++;
                if (on && box.top < image.bottom && box.bottom > image.top) found.push(`on the picture at ${y}`);
                if (on && (box.top < all.top - 1 || box.bottom > all.bottom + 2)) found.push(`past the text at ${y}`);
            }
            return [found, gone > 3];
        });
        same(faults, [[], true], 'The card makes room for a wide picture, and it comes and goes with the text');
        same(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true, 'The page does not move sideways');
        await done();
    },

    // What a mouse and a keyboard do there.
    async choosing() {
        const { page, done } = await open(harbor);
        const ruth = await mark(page, 'Ruth Calder');
        await scroll(page, ruth);
        await shows(page, 'Ruth Calder');
        const up = await page.evaluate(() => scrollY);

        await name(page, 'Ada Villiers').hover();
        await shows(page, 'Ada Villiers');
        await name(page, 'Night Harbor').click();
        await shows(page, 'Night Harbor');
        same([await opened(page), await page.locator('dialog[open]').count(), await page.evaluate(() => scrollY)], ['', 0, up], 'A rest on a name and a click on it show its card, and the page stays');

        await page.evaluate(() => { [...document.querySelectorAll('.lunara-name')].find(node => node.textContent === 'Ruth Calder').focus(); });
        await page.keyboard.press('Enter');
        await shows(page, 'Ruth Calder');
        same(await focused(page), 'Ruth Calder', 'The enter key leads to the card');
        await page.waitForTimeout(200);
        same([await focused(page), await page.evaluate(() => document.activeElement.className)], ['Ruth Calder', 'lunara-names-title'], 'And the focus stays on its title, also while the mouse still rests on another name');
        await page.keyboard.press('Escape');
        same(await page.evaluate(() => [document.activeElement.textContent, document.activeElement.classList.contains('lunara-name')]), ['Ruth Calder', true], 'The escape key leads back to the text');

        // The posters pick the review that speaks.
        const says = async () => [await part(page, 'quote').textContent(), await part(page, 'source').getAttribute('href'), await page.locator('.lunara-names-poster[aria-pressed="true"]').getAttribute('aria-label')];
        same(await says(), ['Ruth Calder waits for it at the edge of every frame, and “never” blinks.', moon, 'Copper Moon, 5 out of 5 stars'], 'The review with a sentence about this name and the best score speaks first');
        await page.getByRole('button', { name: 'Night Harbor, 4.5 out of 5 stars' }).click();
        same(await says(), ['Ruth Calder plays the pilot as a woman who counts every wave before she speaks.', '/reviews/film-101/', 'Night Harbor, 4.5 out of 5 stars'], 'A poster brings the sentence and the link of its review');

        // From one card to the next one, and back.
        await part(page, 'near').getByText('Ada Villiers').click();
        await shows(page, 'Ada Villiers');
        same(await page.locator('.lunara-names-back').textContent(), 'Back to Ruth Calder', 'A card that another one opened has a way back');
        await page.locator('.lunara-names-back').click();
        await shows(page, 'Ruth Calder');
        same(await page.locator('.lunara-names-back').isVisible(), false, 'And the first card has none');

        // The arrows go from name to name, and the text moves along.
        await page.getByRole('button', { name: 'Next name in the text: Ada Villiers' }).click();
        await shows(page, 'Ada Villiers');
        await page.waitForTimeout(60);
        same(await page.evaluate(() => { const box = document.querySelector('.is-now').getClientRects()[0]; return [document.querySelector('.is-now').textContent, Math.abs(box.top + box.height / 2 - innerHeight * 0.44) < 4]; }), ['Ada Villiers', true], 'The text brings the next name to the reader’s eye');
        same(await page.locator('.lunara-names-place').textContent(), '3 of 8', 'The card says which name of the text this is');

        // A click with a key held down is the browser's own.
        await name(page, 'Ada Villiers').click({ modifiers: ['Shift'] });
        same(await opened(page), '/director/ada-villiers/', 'A click with the shift key stays a link');

        // The card can go away, and the site remembers it.
        await page.getByRole('button', { name: 'Hide this card' }).click();
        await settle(page);
        same([await beside(page), await page.locator('.lunara-names-again').isVisible(), await page.locator('.is-now').count()], ['', true, 0], 'Hidden, the card leaves one small button');
        await name(page, 'Ada Villiers').click();
        await page.waitForSelector('dialog[open]');
        same(await part(page, 'title').textContent(), 'Ada Villiers', 'A click on a name then opens it from below');
        await page.keyboard.press('Escape');
        await page.waitForSelector('dialog[open]', { state: 'detached' });
        await page.reload();
        await scroll(page, ruth);
        await page.waitForSelector('.lunara-names-again.is-on');
        same(await beside(page), '', 'On the next page it is still hidden');
        await page.locator('.lunara-names-again').click();
        await shows(page, 'Ruth Calder');
        await settle(page);
        same([await beside(page), await page.locator('.lunara-names-again.is-on').count()], ['beside the text', 0], 'The button brings it back');
        await done();
    },

    // What each kind of card says.
    async cards() {
        const { page, done } = await open(harbor, { width: 390, height: 844, phone: true });
        const card = async words => {
            await name(page, words).click();
            await page.waitForSelector('dialog[open]');
            const said = await page.evaluate(() => {
                const all = kind => [...document.querySelectorAll(`.lunara-names-card:last-child .lunara-names-${kind}`)];
                return {
                    facts: [...document.querySelectorAll('.lunara-names-card:last-child .lunara-names-facts p')].map(node => node.textContent.replace(/\s+/g, ' ')),
                    quote: all('quote').map(node => node.textContent)[0] || '',
                    groups: all('group').map(node => [node.querySelector('.lunara-names-label').textContent, node.querySelectorAll('.lunara-names-poster').length]),
                    record: [...document.querySelectorAll('.lunara-names-card:last-child .lunara-names-record li')].map(node => [...node.children].map(one => one.textContent).join(' | ')),
                    stories: all('story').map(node => [node.textContent, node.getAttribute('href')].join(' ')),
                    more: all('more').map(node => [node.textContent, node.getAttribute('href')].join(' ')),
                    face: all('picture').length
                };
            });
            await page.keyboard.press('Escape');
            await page.waitForSelector('dialog[open]', { state: 'detached' });
            return said;
        };
        same(await card('Ruth Calder'), {
            facts: ['Named in 4 reviews · 1 Journal article', 'Won 1 Oscar, 2 nominations'],
            quote: 'Ruth Calder waits for it at the edge of every frame, and “never” blinks.',
            groups: [['Named in4', 4]],
            record: ['2010 | Supporting Actress, Night Harbor | Won', '2001 | Actress, Copper Moon'],
            stories: [`Jan 17, 2026One Line ${line}`],
            more: ['Full Oscar record /oscars/name/nm0000051/'],
            face: 1
        }, 'An actor');
        same(await card('Ada Villiers'), {
            facts: ['3 films reviewed · 3.8 ★ average', 'Won 1 Oscar, 3 nominations'],
            quote: 'Ada Villiers holds the shot until the harbor goes quiet, and then a little longer.',
            groups: [['Directed3', 3]],
            record: ['2010 | Directing, Night Harbor | Won', '2020 | Directing, The Long Field', '2010 | Best Picture, Night Harbor'],
            stories: [],
            more: ['All reviews of films by Ada Villiers /director/ada-villiers/', 'Full Oscar record /oscars/name/nm0000061/'],
            face: 1
        }, 'A director');
        same(await card('Night Harbor'), {
            facts: ['2010 · Directed by Ada Villiers', '★★★★½', 'Won 2 Oscars, 3 nominations'],
            quote: 'A Light',
            groups: [['Named in1', 1]],
            record: ['Supporting Actress | Won', 'Directing | Won'],
            stories: [],
            more: ['Full Oscar record /oscars/title/tt1000101/'],
            face: 1
        }, 'A film with a review');
        same(await card('Silent Ferry'), {
            facts: [],
            quote: '',
            groups: [],
            record: [],
            stories: ['Mar 20, 2026Winter Is a “Person” /journal/story-203/', 'Feb 10, 2026A Ferry Without a Captain /journal/story-202/'],
            more: [],
            face: 0
        }, 'A film that only the Journal knows is the story of its articles');
        await done();
    },

    // From below, on a phone.
    async phone() {
        const { page, done } = await open(harbor, { width: 390, height: 844, phone: true });
        await scroll(page, 1, 0.8);
        await name(page, 'Ruth Calder').tap();
        await page.waitForSelector('dialog[open]');
        await page.waitForTimeout(60);
        same([await beside(page), await opened(page), await above(page, 'Ruth Calder')], ['', '', { name: ['Ruth Calder'], free: true, foot: true, title: 'Ruth Calder' }], 'A tap opens the card from below, and the name stands free above it');
        for (const [to, words] of [['Next', 'Ada Villiers'], ['Next', 'Omar Reyes'], ['Next', 'Ada Winter'], ['Previous', 'Omar Reyes'], ['Previous', 'Ada Villiers']]) {
            await page.getByRole('button', { name: `${to} name in the text: ${words}` }).tap();
            await shows(page, words);
            await page.waitForTimeout(60);
            same(await above(page, words), { name: [words], free: true, foot: true, title: words }, `${to}: ${words} stands free above the card`);
        }
        await part(page, 'near').getByText('Ruth Calder').tap();
        await shows(page, 'Ruth Calder');
        same([await page.locator('.lunara-names-back').isVisible(), (await above(page, '')).name], [true, ['Ada Villiers']], 'From someone in the card to their own card, while the text waits');

        // Down again: with a finger on the bar, with the button, and with a tap on the text.
        const bar = await page.locator('.lunara-names-bar').boundingBox();
        const pull = async by => {
            await page.evaluate(async ([x, y, far]) => {
                const node = document.querySelector('.lunara-names-bar');
                node.setPointerCapture = () => {};
                const send = (type, clientY) => node.dispatchEvent(new PointerEvent(type, { bubbles: true, clientX: x, clientY, pointerId: 7, pointerType: 'touch', isPrimary: true }));
                send('pointerdown', y);
                for (let step = 1; step <= 6; step++) { send('pointermove', y + far * step / 6); await new Promise(done => setTimeout(done, 30)); }
                send('pointerup', y + far);
            }, [bar.x + bar.width / 2, bar.y + 12, by]);
            await page.waitForTimeout(80);
            return page.locator('dialog[open]').count();
        };
        same([await pull(20), await pull(140)], [1, 0], 'A short pull leaves the card there, a long one takes it down');
        same(await page.evaluate(() => [document.activeElement.textContent, document.querySelector('.lunara-names-sheet').style.transform]), ['Ada Villiers', ''], 'The focus goes back to the name in the text');
        for (const [what, close] of [['the button', () => page.getByRole('button', { name: 'Close' }).tap()], ['a tap on the text', () => page.touchscreen.tap(200, 60)]]) {
            await name(page, 'Ada Winter').tap();
            await page.waitForSelector('dialog[open]');
            await page.waitForTimeout(60);
            await close();
            await page.waitForTimeout(80);
            same(await page.locator('dialog[open]').count(), 0, `The card goes down with ${what}`);
        }

        // Without a card, the name that the reader comes to lights up.
        await scroll(page, 2);
        await settle(page);
        same(await page.locator('.is-now').allTextContents(), ['Ada Villiers'], 'The name at the reader’s eye lights up');
        await done();
    },

    // Every size of screen: the card fits, a finger finds its buttons, and all words can be read.
    async sizes() {
        for (const [width, height, phone] of [[320, 568, true], [390, 844, true], [844, 390, true], [820, 1180, true], [1180, 820, true], [1280, 720, false], [1920, 940, false], [3840, 1990, false]]) {
            const what = `${width}x${height}`;
            const { page, done } = await open(harbor, { width, height, phone });
            const ruth = await mark(page, 'Ruth Calder');
            await scroll(page, ruth);
            const wide = width >= 1280;
            if (wide) await shows(page, 'Ruth Calder');
            else {
                await name(page, 'Ruth Calder').tap();
                await page.waitForSelector('dialog[open]');
            }
            await page.waitForTimeout(80);
            const faults = await page.evaluate(sheet => {
                const found = [], inner = document.querySelector('.lunara-names-inner'), edge = (inner.closest('dialog') || inner).getBoundingClientRect();
                const label = node => `${node.className || node.tagName} "${(node.textContent || node.getAttribute('aria-label') || '').trim().slice(0, 30)}"`;
                if (document.documentElement.scrollWidth > innerWidth) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                if (edge.bottom > innerHeight + 1 || edge.top < 0) found.push(`the card stands at ${Math.round(edge.top)} to ${Math.round(edge.bottom)}`);
                inner.querySelectorAll('button, a').forEach(node => {
                    const box = node.getBoundingClientRect(), least = sheet && !node.closest('.lunara-names-near') ? 43.5 : 23.5;
                    if (box.height && box.height < least) found.push(`${label(node)} is ${Math.round(box.width)}x${Math.round(box.height)}px`);
                    if (box.height && !node.closest('.lunara-names-strip') && (box.right > edge.right + 1 || box.left < edge.left - 1)) found.push(`${label(node)} runs out of the card`);
                });
                inner.querySelectorAll('p, a, button, li, span:not(.lunara-names-stars), .lunara-names-title').forEach(node => {
                    if (node.textContent.trim() && node.getClientRects().length && !node.querySelector('.lunara-names-stars') && parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`${label(node)} is set in ${getComputedStyle(node).fontSize}`);
                    if (node.matches('p, li, .lunara-names-title') && node.clientWidth && node.scrollWidth > node.clientWidth + 1) found.push(`${label(node)} is cut`);
                });
                const title = inner.querySelector('.lunara-names-title').getBoundingClientRect(), shut = inner.querySelector('.lunara-names-shut').getBoundingClientRect();
                const words = document.createRange();
                words.selectNodeContents(inner.querySelector('.lunara-names-title'));
                if ([...words.getClientRects()].some(box => box.right > shut.left && box.top < shut.bottom && box.bottom > shut.top)) found.push('the title runs under the way out');
                if (title.top < edge.top) found.push('the title is cut');
                return found;
            }, !wide);
            same(faults, [], `The card at ${what}`);
            if (wide) same(await beside(page), 'beside the text', `The card stands beside the text at ${what}`);
            else yes((await above(page, '')).free, `The name stands above the card at ${what}`);
            const roll = await page.evaluate(() => { const node = document.querySelector('.lunara-names-roll.is-on'); return node ? [node.getBoundingClientRect().right < document.querySelector('.test-text').getBoundingClientRect().left, node.querySelector('.is-now').textContent, node.getAttribute('aria-hidden')] : []; });
            same(roll, width > 1900 ? [true, 'Ruth Calder', 'true'] : [], `The names roll along on the other side only where there is room (${what})`);
            await done();
        }
    },

    // A review: the boxes beside the text stay at the top, and the card stands under them.
    async review() {
        const { page, done } = await open(moon);
        await scroll(page, await mark(page, 'Tom Birch'), 0.1);
        await page.waitForSelector('.lunara-review-single-rail-sticky.is-settled');
        const stands = other => other.evaluate(() => {
            const box = document.querySelector('.lunara-names-aside.is-on')?.getBoundingClientRect(), last = [...document.querySelectorAll('.test-box')].pop().getBoundingClientRect();
            return [Boolean(box), !box || box.top >= last.bottom - 1];
        });
        for (const words of ['Ruth Calder', 'Chris Hale', 'Peter O’Dell']) {
            await scroll(page, await mark(page, words));
            await shows(page, words);
            await settle(page);
            same(await stands(page), [true, true], `${words}: the card stands under the boxes`);
        }
        same(await page.evaluate(() => document.querySelector('.test-box').getBoundingClientRect().top < 0), true, 'The boxes no longer follow the reader');
        same(await page.locator('.lunara-names-place').textContent(), '4 of 4', 'The film of the review is not one of its names');
        await done();

        // The text of a review with spoilers is not there before the reader asks for it.
        const other = await open(winter);
        await other.page.evaluate(() => scrollTo(0, 1100));
        await other.page.waitForTimeout(300);
        same([await beside(other.page), other.asked], ['', []], 'Behind the gate no card stands, and nothing loads');
        await other.page.evaluate(() => document.body.classList.replace('has-lunara-spoiler-gate', 'is-past-lunara-spoiler-gate'));
        await scroll(other.page, 0);
        await shows(other.page, 'Ruth Calder');
        await settle(other.page);
        same([await beside(other.page), await stands(other.page)], ['beside the text', [true, true]], 'Behind an open gate the names are live');
        await other.done();

        // A text of one line has no room for a card beside it.
        const short = await open(line);
        await scroll(short.page, 0);
        await short.page.waitForTimeout(400);
        same(await beside(short.page), '', 'A short text keeps its place to itself');
        await name(short.page, 'Ruth Calder').click();
        await short.page.waitForSelector('dialog[open]');
        same(await part(short.page, 'title').textContent(), 'Ruth Calder', 'A click opens the card from below');
        await short.done();
    },

    // Without the list, without JavaScript, and with little data to spend.
    async without() {
        const { page, done } = await open(harbor, { lost: true });
        await scroll(page, 1);
        await page.waitForTimeout(500);
        same(await beside(page), '', 'Without the list no card comes');
        await name(page, 'Ada Winter').click();
        await page.waitForTimeout(200);
        same([await page.locator('dialog[open]').count(), await page.locator('.is-now').count()], [0, 0], 'A name without a page does nothing');
        await name(page, 'Omar Reyes').click();
        await page.waitForFunction(() => document.title === '/director/omar-reyes/');
        checks++;
        await done();

        const plain = await open(harbor, { javaScriptEnabled: false });
        const look = await plain.page.locator('.lunara-name').evaluateAll(all => all.map(node => [node.tagName, getComputedStyle(node).textDecorationLine, getComputedStyle(node).cursor === 'pointer']));
        same([...new Set(look.map(String))].sort(), ['A,underline,true', 'SPAN,none,false'], 'Without JavaScript a name with a page is a link, and one without is only text');
        await plain.done();

        const thrifty = await open(harbor, { width: 390, height: 844, phone: true, thrifty: true });
        await scroll(thrifty.page, 1);
        await thrifty.page.waitForTimeout(500);
        same(thrifty.asked, [], 'A reader who saves data loads nothing');
        await name(thrifty.page, 'Ruth Calder').tap();
        await thrifty.page.waitForSelector('dialog[open]');
        same(await part(thrifty.page, 'title').textContent(), 'Ruth Calder', 'Before a tap asks for it');
        await thrifty.done();
    },

    // With motion, and from one page to the next.
    async moving() {
        const { page, done } = await open(harbor, { width: 390, height: 844, phone: true, calm: false });
        await scroll(page, 1, 0.8);
        await name(page, 'Ruth Calder').tap();
        await page.waitForSelector('dialog[open]');
        await page.waitForTimeout(900);
        same(await above(page, ''), { name: ['Ruth Calder'], free: true, foot: true, title: '' }, 'The text moves until the name stands above the card');
        for (const words of ['Ada Villiers', 'Omar Reyes', 'Ada Winter']) await page.getByRole('button', { name: `Next name in the text: ${words}` }).tap();
        await page.waitForTimeout(1100);
        same([await page.locator('.lunara-names-card').count(), await part(page, 'title').textContent(), (await above(page, '')).name, (await above(page, '')).free], [1, 'Ada Winter', ['Ada Winter'], true], 'After quick taps the last card stands alone, and the text has caught up');
        await page.getByRole('button', { name: 'Close' }).tap();
        await page.waitForSelector('dialog[open]', { state: 'detached', timeout: 2000 });
        await done();

        const other = await open(harbor, { calm: false });
        await scroll(other.page, 1);
        await shows(other.page, 'Ruth Calder');
        await other.page.evaluate(() => window.LunaraApp.destroy('navigation'));
        same(await other.page.evaluate(() => document.querySelectorAll('.lunara-names-aside, .lunara-names-spine, .lunara-names-roll, .lunara-names-sheet, .lunara-names-again').length), 0, 'A page that leaves takes its card along');
        await other.page.evaluate(() => window.LunaraApp.mount(document.querySelector('#main')));
        await scroll(other.page, 2);
        await shows(other.page, 'Ada Villiers');
        same(await other.page.locator('.lunara-names-aside').count(), 1, 'The next page brings its own');
        await other.done();
    }
};

(async () => {
    const chrome = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { executablePath: chrome } : {}) });
    try {
        for (const part of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts)) await parts[part]();
        console.log(`Live names in ${engine.name()}: ${checks} checks passed.`);
    } finally {
        await browser.close();
        fs.rmSync(uploads, { recursive: true, force: true });
    }
})().catch(error => { console.error(error); process.exit(1); });
