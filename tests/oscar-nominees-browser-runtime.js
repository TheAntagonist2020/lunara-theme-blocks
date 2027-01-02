'use strict';
/* The part "Nominees" of the Oscar Desk in a real browser: the editor pastes the list, answers the open names,
 * and publishes with one button. The frame comes from the real PHP of the desk. The Oscars plugin is made up
 * here, because its own tests check what it reads and writes. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const engine = require('playwright-core')[process.env.LUNARA_BROWSER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const php = (args, input) => execFileSync('php', ['tests/oscar-desk-runtime.php', ...args], { cwd: root, encoding: 'utf8', input });
const site = JSON.parse(php(['--fixture']));

let browser;
let checks = 0;
const same = (seen, wanted, message) => { checks++; assert.deepEqual(seen, wanted, message); };

const person = (film, name, options = []) => ({ what_is: 'person', film, name, options });
const answer = (what, film, name, id) => ({ what_is: what, film, name, id });
const row = (film, title, line, open = [], poster = '/w185/p.jpg', known = []) => ({ film, title, line, poster, open, known });
/** The list as the plugin knows it after the look-up: 1 film and 1 person to choose, and 1 person that nobody knows. */
const found = () => ({
    live: false, changed: true, left: 0, missing: [],
    races: [
        { slug: 'best-picture', name: 'Best Picture', count: 2, rows: [row('Amber Harbor', 'Amber Harbor', 'Jo Lane', [], '/w185/p.jpg', [answer('film', 'Amber Harbor', 'Amber Harbor', 'tt1000001'), answer('person', 'Amber Harbor', 'Jo Lane', 'nm0000077')]), row('Lost', 'Lost', 'Max Lane', [{ what_is: 'film', film: 'Lost', name: 'Lost', options: [{ id: 'tt1', name: 'Lost', known: '2026', picture: '/w185/l.jpg' }, { id: 'tt2', name: 'Lost', known: '1999', picture: '' }] }], '')] },
        { slug: 'best-sound', name: 'Best Sound', count: 2, rows: [row('Amber Harbor', 'Amber Harbor', 'Kim Lund and Ida Holm', [person('Amber Harbor', 'Kim Lund', [{ id: 'nm1', name: 'Kim Lund', known: 'Sound, Glass Orchard', picture: '' }]), person('Amber Harbor', 'Ida Holm')])] },
    ],
});

/** The desk with its second part open. `plugin` is what the site keeps. */
async function open(width, plugin = {}) {
    plugin = { list: null, live: false, left: 0, no: [], ...plugin };
    const state = () => ({ list: plugin.list && { ...plugin.list, left: plugin.left, live: plugin.live }, live: plugin.live, ceremony: 99, import: `key ${page.asked.length}` });
    const room = await browser.newContext({ viewport: { width, height: 800 }, hasTouch: width < 700 });
    const page = await room.newPage();
    page.setDefaultTimeout(10000);
    page.faults = [];
    page.asked = [];
    page.on('pageerror', error => page.faults.push(String(error)));
    await room.route('**/*', async route => {
        const request = route.request(), url = new URL(request.url());
        const say = (body, status = 200) => route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(body) });
        if (url.pathname === '/desk/') {
            const [[html, data]] = JSON.parse(php(['--request'], JSON.stringify(['screen', [], { ...site, nominees: state(), can: [...site.can, 'manage_options'], address: { part: 'nominees' } }])));
            return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Oscar Desk</title>
                <style>body{margin:0;font:13px/1.4 sans-serif}#wpcontent{margin-left:160px;padding-left:20px}.wrap{margin:10px 20px 0 2px}p{margin:1em 0;font-size:13px}@media(max-width:782px){#wpcontent{margin-left:0;padding-left:10px}}</style>
                <style>${read('assets/css/lunara-oscar-desk.css')}</style></head><body><div id="wpcontent">${html}</div>
                <script>window.wp={apiFetch:async({path,method,data})=>{const answer=await fetch('/wp-json'+path,{method:method||'GET',body:data?JSON.stringify(data):undefined}),body=await answer.json();if(!answer.ok)throw body;return body;}};${data}</script>
                <script>${read('assets/js/lunara-oscar-nominees.js')}</script></body></html>` });
        }
        const step = url.pathname.split('/wp-json/lunara-ledger/v1/nominees')[1];
        if (step !== undefined) {
            const sent = request.postData() ? JSON.parse(request.postData()) : {};
            page.asked.push(step === '/fix' ? `/fix ${sent.what_is} ${sent.name} ${sent.id}` : step || 'state');
            if (plugin.no.includes(step)) {
                plugin.no.splice(plugin.no.indexOf(step), 1);
                return say({ message: 'This is not the list of the Academy.' }, 400);
            }
            if (step === '/read') [plugin.list, plugin.left] = [found(), 3];
            if (step === '/look' && !plugin.silent) plugin.left = Math.max(0, plugin.left - 2);
            if (step === '/drop') plugin.list = null;
            if (step === '/publish' || step === '/withdraw') plugin.next = step;
            if (step === '/fix') {
                plugin.list.changed = true;
                plugin.list.races.forEach(race => race.rows.forEach(one => {
                    one.open = one.open.filter(doubt => doubt.name !== sent.name);
                    one.known.filter(known => known.name === sent.name).forEach(known => { known.id = (sent.id.match(/(?:tt|nm)\d+/) || [''])[0]; });
                }));
            }
            return say(state());
        }
        if (url.pathname === '/wp-admin/admin-ajax.php') {
            const field = name => (request.postData().match(new RegExp(`name="${name}"\\s+([^\\r\\n]*)`)) || [])[1], from = Number(field('offset'));
            page.asked.push(`import ${from}`);
            page.form = [field('action'), field('nonce')];
            if (plugin.no.includes('import')) {
                plugin.no.splice(plugin.no.indexOf('import'), 1);
                return route.abort();
            }
            if (plugin.refuses) return say({ success: false, data: { message: 'The list has a race that the database does not know.' } });
            if (from === 500) await page.hold;
            if (from >= 1000) plugin.live = plugin.next === '/publish';
            if (from >= 1000 && plugin.list) plugin.list.changed = !plugin.live;
            return say({ success: true, data: { offset: from + 500, total_rows: 1200, done: from >= 1000 } });
        }
        return route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="185" height="278"><rect width="100%" height="100%" fill="#47a"/></svg>' });
    });
    await page.goto('https://example.test/desk/');
    return Object.assign(page, { plugin, close: () => room.close() });
}
const words = async place => (await place.innerText()).replace(/\s+/g, ' ').trim();
const title = (page, text) => page.locator('.lunara-desk-nominees h2', { hasText: text }).waitFor();
const tap = (page, text) => page.getByRole('button', { name: text }).first().click();
const form = page => page.evaluate(() => ({
    wide: document.documentElement.scrollWidth - innerWidth,
    small: Array.from(document.querySelectorAll('.lunara-oscar-desk :is(button,a,input,textarea,summary)')).filter(one => one.getClientRects().length).map(one => [one.textContent.slice(0, 30), Math.round(one.getBoundingClientRect().height)]).filter(one => one[1] < 40),
}));

async function oneList(width) {
    const page = await open(width);
    await title(page, 'Paste the list one time');
    same(await form(page), { wide: 0, small: [] }, 'Nothing is wider than the screen, and each target has room for a finger');
    await tap(page, 'Read the list');
    same(page.asked, [], 'An empty field sends nothing');
    await page.locator('textarea').fill('Best motion picture of the year\n"Amber Harbor"');
    await tap(page, 'Read the list');
    await title(page, 'Check the list');
    await page.getByText('2 names need your eye').waitFor();
    same(page.asked, ['/read', '/look', '/look'], 'The screen looks up the names until none is left');
    same(await page.locator('.lunara-desk-nominees > .lunara-desk-doubts > li > p:first-child').allInnerTexts(), ['Lost Which film is this? Best Picture', 'Kim Lund Who is this? Best Sound, Amber Harbor'], 'It asks only about a film, and about a person with more than one answer');
    same(await page.locator('.lunara-desk-lists details[open] summary').allInnerTexts().then(all => all.map(one => one.replace(/\s+/g, ' '))), ['Best Sound 1 of 2'], 'A race that is not full stands open');
    same(await words(page.locator('.lunara-desk-plain summary')), 'Names without a page of their own 1', 'A person that nobody knows is no question');
    same(await form(page), { wide: 0, small: [] }, 'The list fits too');

    await page.locator('.lunara-desk-doubts button', { hasText: '2026' }).click();
    await page.getByText('1 name needs your eye').waitFor();
    await tap(page, 'None of these');
    await page.getByText('No name needs your eye').waitFor();
    await page.locator('.lunara-desk-plain summary').click();
    await page.getByLabel('IMDb address of Ida Holm').fill(' https://www.imdb.com/name/nm0000009/ ');
    await page.locator('.lunara-desk-plain').getByText('Use this address').click();
    await page.locator('.lunara-desk-plain').waitFor({ state: 'detached' });
    same(page.asked.splice(0).slice(3), ['/fix film Lost tt1', '/fix person Kim Lund ', '/fix person Ida Holm https://www.imdb.com/name/nm0000009/'], 'Each answer goes to the site at once');

    let release;
    page.plugin.no.push('import');
    page.hold = new Promise(done => { release = done; });
    await tap(page, 'Publish the nominees');
    await page.locator('.lunara-desk-word').getByText('41%').waitFor();
    same(await page.locator('.lunara-desk-nominees button:enabled').count(), 0, 'While it writes, no button can disturb it');
    release();
    await title(page, 'The nominees are live');
    same([page.asked, page.form], [['/publish', 'import 0', 'import 0', 'import 500', 'import 1000', 'state'], ['aat_import_bundled_data', 'key 1']], 'One button writes the whole list, part after part, and a part that did not arrive goes again');
    same(await page.getByText('See which of your picks are nominated').getAttribute('href'), 'https://example.test/wp-admin/edit.php?post_type=lunara_oscar_pick&page=lunara-oscar-desk', 'The next step is the picks');
    same([await page.locator('.lunara-desk-word').count(), page.faults], [0, []], 'No script fails');
    await page.close();
}

async function faults() {
    const page = await open(390, { no: ['/read'] });
    await page.locator('textarea').fill('Something else');
    await tap(page, 'Read the list');
    await page.locator('.lunara-desk-word.is-fault').waitFor();
    same([await words(page.locator('.lunara-desk-word')), await page.locator('textarea').inputValue()], ['This is not the list of the Academy. Try again', 'Something else'], 'A wrong text is named, and it stays in the field');
    page.plugin.silent = true;
    await tap(page, 'Read the list');
    await page.getByText('The film database gave no answer').waitFor();
    same([page.asked, await page.getByText('Publish the nominees').count()], [['/read', '/read', '/look'], 0], 'Without an answer it stops, and a list that is not looked up cannot go live');
    await page.close();

    // The editor closed the page in the middle of it.
    const later = await open(1280, { list: found(), left: 4 });
    await later.getByText('2 names need your eye').waitFor();
    same(later.asked, ['/look', '/look'], 'The look-up goes on where it stopped');
    later.plugin.refuses = true;
    await tap(later, 'Publish the nominees');
    await later.locator('.lunara-desk-word.is-fault').waitFor();
    same([await words(later.locator('.lunara-desk-word')), later.asked.slice(2)], ['The list has a race that the database does not know. Your readers still see the old pages. Try again', ['/publish', 'import 0']], 'A list that the database refuses changes nothing, and the screen says so');
    later.plugin.refuses = false;
    await later.locator('.lunara-desk-word').getByText('Try again').click();
    await title(later, 'The nominees are live');
    await later.locator('.lunara-desk-doubts button', { hasText: '2026' }).click();
    await title(later, 'Publish your corrections');
    await tap(later, 'Publish the corrections');
    await title(later, 'The nominees are live');

    // An answer that was wrong.
    await later.locator('.lunara-desk-lists summary', { hasText: 'Best Picture' }).click();
    await later.locator('.lunara-desk-change summary').click();
    same(await later.locator('.lunara-desk-change a').evaluateAll(all => all.map(one => one.getAttribute('href'))), ['https://www.imdb.com/title/tt1000001/', 'https://www.imdb.com/name/nm0000077/'], 'Each nomination shows who and what it is');
    same(await form(later), { wide: 0, small: [] }, 'This fits too');
    await later.getByLabel('IMDb address of Jo Lane').fill('https://www.imdb.com/name/nm0000078/');
    await later.locator('.lunara-desk-change > div', { hasText: 'Jo Lane' }).getByText('Use this address').click();
    await title(later, 'Publish your corrections');
    same([await later.locator('.lunara-desk-change a').last().getAttribute('href'), await later.locator('.lunara-desk-change').getAttribute('open')], ['https://www.imdb.com/name/nm0000078/', ''], 'The answer is another one, and the place stays open');

    // The way back.
    later.asked.length = 0;
    await tap(later, 'Take the nominees off the site');
    await tap(later, 'Keep them');
    await tap(later, 'Take the nominees off the site');
    same(later.asked, [], 'It asks before it changes anything');
    await tap(later, 'Yes, take them off');
    await title(later, 'Check the list');
    same([later.asked, later.plugin.live, await later.getByText('Take the nominees off the site').count()], [['/withdraw', 'import 0', 'import 500', 'import 1000', 'state'], false, 0], 'The nominees are off the site, and the list is still here');
    await tap(later, 'Publish the nominees');
    await title(later, 'The nominees are live');
    await tap(later, 'Paste another list');
    await title(later, 'Paste the list one time');
    same([await later.getByText('The list from before stays live').count(), page.faults, later.faults], [1, [], []], 'A new list can come, and the old one stays until then');
    await later.close();
}

(async () => {
    browser = await engine.launch(engine.name() === 'chromium' ? { headless: true, executablePath: process.env.LUNARA_BROWSER_EXECUTABLE || undefined } : { headless: true });
    try {
        await Promise.all([oneList(390), oneList(1280), faults()]);
    } finally {
        await browser.close();
    }
    console.log(`The nominees on the Oscar Desk in a browser: ${checks} checks passed.`);
})().catch(error => { console.error(error); process.exit(1); });
