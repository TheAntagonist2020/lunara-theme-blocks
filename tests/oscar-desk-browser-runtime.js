'use strict';
/* The Oscar Desk in a real browser, on a phone and on a computer: a finger changes picks, finds a new name,
 * and saves. Each request of the screen goes to the real PHP of the desk (tests/oscar-desk-runtime.php), which
 * keeps a made-up site, so the test also sees what the site holds afterwards. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const php = (args, input) => execFileSync('php', ['tests/oscar-desk-runtime.php', ...args], { cwd: root, encoding: 'utf8', input });
const fresh = php(['--fixture']);

let browser;
let checks = 0;
const same = (seen, wanted, message) => { checks++; assert.deepEqual(seen, wanted, message); };
const yes = (value, message) => { checks++; assert.ok(value, message); };

/** A site of its own with the desk open. `ask` sends a question to its PHP. */
async function open(width, facts = {}) {
    let site = { ...JSON.parse(fresh), ...facts };
    const ask = (...question) => { const [answer, after] = JSON.parse(php(['--request'], JSON.stringify([question[0], question.slice(1), site]))); site = after; return answer; };
    const room = await browser.newContext({ viewport: { width, height: width < 700 ? 780 : 900 }, hasTouch: width < 700 });
    const page = await room.newPage();
    page.faults = [];
    page.asked = [];
    page.on('pageerror', error => page.faults.push(String(error)));
    await room.route('**/*', async route => {
        const request = route.request(), url = new URL(request.url());
        if (url.pathname === '/desk/') {
            const [html, data] = ask('screen');
            // The frame and the rules of the WordPress admin that meet the desk.
            return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Oscar Desk</title>
                <style>body{margin:0;font:13px/1.4 sans-serif}#wpcontent{margin-left:160px;padding-left:20px}#wpbody-content{padding-bottom:65px}.wrap{margin:10px 20px 0 2px}.wrap h1{margin:0;padding:9px 0 4px;font-size:23px}p{margin:1em 0;font-size:13px}input,textarea{font-size:14px}@media(max-width:782px){#wpcontent{margin-left:0;padding-left:10px}}</style>
                <style>${read('assets/css/lunara-oscar-desk.css')}</style></head><body><div id="wpcontent"><div id="wpbody-content">${html}</div></div>
                <script>window.wp={apiFetch:async({path,method,data})=>{const answer=await fetch('/wp-json'+path,{method:method||'GET',body:data?JSON.stringify(data):undefined}),body=await answer.json();if(!answer.ok)throw body;return body;}};${data}</script>
                <script>${read('assets/js/lunara-oscar-desk.js')}</script></body></html>` });
        }
        const rest = url.pathname.split('/wp-json/lunara/v1/oscar-desk')[1];
        if (rest !== undefined) {
            page.asked.push(rest || 'save');
            await (page.wait || {})[rest || 'save'];
            const answer = ask('rest', rest, request.postData() ? JSON.parse(request.postData()) : Object.fromEntries(url.searchParams));
            if (page.lose) { page.lose = false; return route.abort(); } // The site did the work, and its answer never comes.
            return route.fulfill({ status: answer.status, contentType: 'application/json', body: JSON.stringify(answer.body) });
        }
        return route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="342" height="513"><rect width="100%" height="100%" fill="#47a"/></svg>' });
    });
    await page.goto('https://example.test/desk/');
    return Object.assign(page, { ask, close: () => room.close(), site: () => site, change: more => { site = { ...site, ...more }; } });
}
const race = (page, slug) => page.locator(`[data-race="${slug}"]`);
const name = (page, words) => page.locator('.lunara-desk-names button', { hasText: words });
const bar = page => page.locator('.lunara-desk-bar');
const words = async place => (await place.innerText()).replace(/\s+/g, ' ').trim();
const form = page => page.evaluate(() => ({
    wide: document.documentElement.scrollWidth - innerWidth,
    small: Array.from(document.querySelectorAll('.lunara-oscar-desk :is(button,a,input,textarea)')).filter(one => one.getClientRects().length && one.type !== 'radio').map(one => [one.textContent.slice(0, 30), Math.round(one.getBoundingClientRect().height)]).filter(one => one[1] < 40),
}));

async function onePick(width) {
    const page = await open(width);
    same([await page.locator('.lunara-desk-race').count(), await words(page.locator('.lunara-desk-count'))], [24, '2 of 24 races have a pick.'], 'All races are there');
    same(await bar(page).isVisible(), false, 'Without a change there is nothing to save');
    await race(page, 'best-picture').click();
    same(await words(name(page, 'Glass Orchard')), 'Your pick Glass Orchard', 'The pick has its mark');
    same(await form(page), { wide: 0, small: [] }, 'Nothing is wider than the screen, and each target has room for a finger');
    const panel = await page.locator('.lunara-desk-panel').boundingBox();
    yes(width > 700 ? panel.x > 400 : panel.width >= width - 1, 'A computer shows the race beside the list, a phone over the whole screen');

    await name(page, 'Amber Harbor').click();
    same([await words(name(page, 'Amber Harbor')), await words(name(page, 'Glass Orchard'))], ['Your pick Amber Harbor', 'Contender Glass Orchard'], 'A tap on a contender trades places');
    same(await page.evaluate(() => document.activeElement.textContent), 'Your pickAmber Harbor', 'The focus stays on the name');
    same(await words(bar(page).locator('p')), '1 race changed Picture', 'The screen says what changed');
    same(page.asked, [], 'Nothing left the screen yet');
    await page.getByText('Add a contender').scrollIntoViewIfNeeded();
    await page.locator('.lunara-desk-panel').evaluate(one => one.scrollTo(0, one.scrollHeight));
    yes(await page.evaluate(() => { const last = Array.from(document.querySelectorAll('.lunara-desk-more > button')).pop().getBoundingClientRect(); return last.bottom <= document.querySelector('.lunara-desk-bar').getBoundingClientRect().top || getComputedStyle(document.querySelector('.lunara-desk-panel')).position === 'static'; }), 'The bar covers no button at the end of a race');
    await bar(page).getByText('Undo').click();
    same([await words(name(page, 'Glass Orchard')), await bar(page).isVisible()], ['Your pick Glass Orchard', false], 'Undo brings all back');

    await name(page, 'Lantern Story').click();
    same(await words(page.locator('.lunara-desk-off p, .lunara-desk-off').first()), 'Glass Orchard comes off your wall. The text is kept. Keep as a contender', 'A new winner takes the place of the old one');
    await page.locator('.lunara-desk-picture img').first().waitFor();
    await page.locator('.lunara-desk-off button').click();
    await page.fill('#lunara-desk-why', 'Nobody saw it coming.');
    await page.getByText('Watchlist').click();
    await bar(page).getByText('Save').click();
    await page.locator('.lunara-desk-bar a').waitFor();
    same(await words(bar(page).locator('p')), '1 race is saved. Your readers see it in about 1 minute.', 'It is saved');
    const calls = page.ask('state')['best-picture'].calls;
    same(calls.map(call => [call.film, call.sure, call.text]), [['Lantern Story', 'watchlist', 'Nobody saw it coming.'], ['Amber Harbor', 'contender', 'Amber Harbor isn\'t a guess.'], ['Glass Orchard', 'contender', 'Glass Orchard isn\'t a guess.']], 'The site has the 3 picks in this order');
    yes(calls[0].picture.id > 0, 'The new pick has a picture of its film');
    await page.keyboard.press('Escape');
    same([await page.locator('.lunara-desk-panel').isVisible(), await page.evaluate(() => document.activeElement.dataset.race)], [false, 'best-picture'], 'Escape goes back to the race in the list');
    same(page.faults, [], 'No script fails');
    await page.close();
}

async function newName() {
    const page = await open(390);
    await race(page, 'best-actor').click();
    same(await words(page.locator('.lunara-desk-why')), 'Why? One or two sentences. This pick has a long text. Open the full editor', 'A text with a link opens in the full editor');
    await page.fill('#lunara-desk-find', 'ivo stern');
    await page.locator('.lunara-desk-found button').first().click();
    await page.locator('.lunara-desk-picture img').first().waitFor();
    same(await words(race(page, 'best-actor')), 'Best Actor Ivo Stern Quiet Pier Changed', 'A person of TMDB comes with the film');
    await page.locator('.lunara-desk-done').click();

    await race(page, 'best-director').click();
    await page.fill('#lunara-desk-find', 'orchard');
    await page.locator('.lunara-desk-found button').first().click();
    await page.waitForFunction(() => /Lena Holm/.test(document.querySelector('[data-race="best-director"]').textContent));
    await page.locator('.lunara-desk-done').click();

    await race(page, 'best-supporting-actor').click();
    await page.fill('#lunara-desk-find', 'orchard');
    await page.locator('.lunara-desk-found button').first().click();
    await page.getByText('Tom Frost').waitFor();
    same(await words(page.locator('.lunara-desk-who h3')), 'Who, for Glass Orchard?', 'A film with more than one actor asks who it is');
    await page.getByText('Tom Frost').click();
    await page.locator('.lunara-desk-picture img').first().waitFor();
    await bar(page).getByText('Save').click();
    await page.locator('.lunara-desk-bar a').waitFor();
    same(await words(bar(page).locator('p')), '3 races are saved. Your readers see it in about 1 minute.', 'One button saves all');
    const state = page.ask('state');
    same(['best-actor', 'best-director', 'best-supporting-actor'].map(slug => state[slug].calls.map(call => [call.person, call.film, call.tt, call.nm])), [[['Ivo Stern', 'Quiet Pier', 'tt2000001', 'nm2000081']], [['Lena Holm', 'Glass Orchard', 'tt1000002', '']], [['Tom Frost', 'Glass Orchard', 'tt1000002', 'nm1000072']]], 'Each one has its person, its film and their numbers');

    await race(page, 'best-actor').evaluate(one => one.scrollIntoView());
    await page.locator('.lunara-desk-done').click();
    await race(page, 'best-picture').click();
    await page.fill('#lunara-desk-find', 'nothing like it');
    await page.getByText('No film or person has this name. Check the spelling.').waitFor();
    page.change({ tmdb: 'off' });
    await page.fill('#lunara-desk-find', 'pier');
    await page.getByText('The film database does not answer now. Try again in a minute.').waitFor();
    same(page.faults, [], 'No script fails');
    await page.close();
}

async function faults() {
    const page = await open(1280);
    await race(page, 'best-picture').click();
    await name(page, 'Amber Harbor').click();
    await race(page, 'best-actor').click();
    await name(page, 'Paul North').click();
    await race(page, 'best-original-song').click();
    await name(page, 'The Tide').click();
    page.change({ posts: { ...page.site().posts, 13: { ...page.site().posts[13], changed: 9 } } }); // Somebody changes the actor in another place.
    await bar(page).getByText('Save').click();
    await page.locator('.lunara-desk-bar.is-fault').waitFor();
    same(await words(bar(page).locator('p')), '2 races are saved. Your readers see it in about 1 minute. Best Actor changed in another place. Load this page again, and make your change one more time. Actor', 'The screen says which race did not go through');
    same([await words(race(page, 'best-picture')), await words(race(page, 'best-actor')), page.ask('state')['best-original-song'].calls.length], ['Best Picture Amber Harbor + 1 contender', 'Best Actor Paul North Amber Harbor Changed', 1], 'The races before and after it are saved, and its own change is still there');
    same(page.ask('state')['best-actor'].calls.map(call => call.person), ['Björn Ek'], 'The site keeps the newer pick');
    await page.close();

    const site = JSON.parse(fresh);
    const named = await open(390, { file: { ...site.file, nominees: true, races: { ...site.file.races, 'best-actor': [['harbor', 'Paul North'], ['lantern', 'Otto Vale and Jo Lane'], ['orchard', 'Tom Frost']] } } });
    same([await words(named.locator('.lunara-desk-count')), await words(race(named, 'best-actor'))], ['2 of 24 races have a pick, and 1 pick is not nominated.', 'Best Actor Björn Ek Amber Harbor Not nominated. Pick again.'], 'After the nominations the screen shows which pick is out');
    await race(named, 'best-actor').click();
    same([await named.locator('#lunara-desk-find').count(), await words(named.locator('.lunara-desk-hint'))], [0, 'These are the nominees. Tap your winner.'], 'Then only a nominee can be chosen');
    await name(named, 'Otto Vale').click();
    same(await words(race(named, 'best-actor')), 'Best Actor Otto Vale Lantern Story Changed', 'A nominee that came off the wall before comes back with its page');
    same(await named.locator('.lunara-desk-names button').allInnerTexts().then(all => all.map(one => one.replace(/\s+/g, ' ').trim())), ['Paul North Amber Harbor', 'Your pick Otto Vale and Jo Lane Lantern Story', 'Tom Frost Glass Orchard'], 'The Academy names one more person for the same film: it is still the same pick');
    same([...page.faults, ...named.faults], [], 'No script fails');
    await named.close();
}

/** A slow site, and a phone that loses an answer. */
async function slow() {
    const page = await open(390);
    const wait = what => { let go; page.wait = { [what]: new Promise(done => { go = done; }) }; return go; };
    let go = wait('/film');
    await race(page, 'best-picture').click();
    await name(page, 'Lantern Story').click();
    await page.locator('#lunara-desk-why').pressSequentially('Nobody saw');
    go();
    await page.locator('.lunara-desk-picture > img').waitFor();
    await page.keyboard.type(' it coming.');
    same(await page.locator('#lunara-desk-why').inputValue(), 'Nobody saw it coming.', 'A picture that comes in the middle of a sentence does not stop it');

    await page.locator('.lunara-desk-done').click();
    await race(page, 'best-actor').click();
    await name(page, 'Paul North').click();
    go = wait('save');
    page.lose = true;
    await bar(page).getByText('Save').click();
    await bar(page).getByText('Saving 1 of 2').waitFor();
    same(await page.locator('.lunara-desk-body').evaluate(one => one.inert), true, 'While the site saves, nobody can write words that its answer would wipe away');
    go();
    await page.locator('.lunara-desk-bar.is-fault').waitFor();
    same([await words(bar(page).locator('p')), page.asked.filter(one => one === 'save').length, await page.locator('.lunara-desk-body').evaluate(one => one.inert)], ['The site did not answer. Try again. Picture, Actor', 1, false], 'Without an answer it stops, and all changes are still there');
    const posts = Object.keys(page.site().posts).length;
    await bar(page).getByText('Save').click();
    await page.locator('.lunara-desk-bar a').waitFor();
    same([await words(bar(page).locator('p')), Object.keys(page.site().posts).length - posts, page.ask('state')['best-picture'].calls.map(call => call.text)], ['2 races are saved. Your readers see it in about 1 minute.', 1, ['Nobody saw it coming.', 'Amber Harbor isn\'t a guess.']], 'The next try saves both, and the pick that the site had already comes only once');
    same(page.faults, [], 'No script fails');
    await page.close();

    // A pick that has only its film, made in the full editor.
    const site = JSON.parse(fresh);
    site.posts[13].meta._lunara_pick_person = '';
    const half = await open(1280, site);
    await race(half, 'best-actor').click();
    same(await half.locator('.lunara-desk-names button').evaluateAll(all => all.filter(one => one.getAttribute('aria-pressed') === 'true').length), 1, 'It is one name on the screen');
    await name(half, 'Björn Ek').click();
    same(await words(name(half, 'Björn Ek')), 'Your pick Björn Ek Amber Harbor', 'A tap on the person gives it its person');
    await bar(half).getByText('Save').click();
    await half.locator('.lunara-desk-bar a').waitFor();
    same(half.ask('state')['best-actor'].calls.map(call => [call.id, call.person]), [[13, 'Björn Ek']], 'The site has it then');
    await half.close();
}

(async () => {
    browser = await engine.launch(engine.name() === 'chromium' ? { headless: true, executablePath: process.env.LUNARA_BROWSER_EXECUTABLE || undefined } : { headless: true });
    try {
        await Promise.all([onePick(390), onePick(1280), newName(), faults(), slow()]);
    } finally {
        await browser.close();
    }
    console.log(`Oscar Desk in a browser: ${checks} checks passed.`);
})().catch(error => { console.error(error); process.exit(1); });
