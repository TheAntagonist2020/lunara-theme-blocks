'use strict';
// Opens public pages in the real Safari of a simulated iPhone, uses the live Oscars pages with a
// finger, and keeps pictures and a report. Read only. Needs a Mac with Xcode (docs/CI.md).
const { execFileSync, spawn } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

const site = process.env.LUNARA_WATCH_ORIGIN || 'https://lunarafilm.com';
const out = path.resolve(process.env.LUNARA_WATCH_OUT || 'test-results/iphone');
const paths = (process.env.LUNARA_PATHS || '/oscars/ /oscars/wall/ /oscars/connect/ /oscars/race/ /oscars/play/').split(/\s+/).filter(Boolean);
const wait = ms => new Promise(done => setTimeout(done, ms));
const mac = (command, ...args) => execFileSync(command, args, { encoding: 'utf8', maxBuffer: 1 << 26, timeout: 300000, stdio: ['ignore', 'pipe', 'pipe'] });
const simctl = (...args) => mac('xcrun', 'simctl', ...args);

/** A simulated iPhone that has just started is slow, so its first steps get some tries. */
async function patient(what, job) {
    for (let turn = 1; ; turn++) {
        try { return await job(); } catch (error) {
            console.log(`${what}, try ${turn}: ${String(error.stderr || error.message).trim().split('\n').pop().slice(0, 200)}`);
            if (turn === 6) throw error;
            await wait(12000);
        }
    }
}

/** The newest iPhone on this Mac, or the newest one with the given name. */
function findPhone(name) {
    const version = runtime => (runtime.match(/iOS-(\d+)-(\d+)/) || [0, 0, 0]).slice(1).reduce((sum, part) => sum * 100 + Number(part), 0);
    const phones = Object.entries(JSON.parse(simctl('list', 'devices', 'available', '-j')).devices)
        .filter(([runtime]) => /iOS/.test(runtime))
        .sort((a, b) => version(b[0]) - version(a[0]))
        .flatMap(([runtime, devices]) => devices.map(device => ({ ...device, runtime: runtime.split('.').pop() })))
        .filter(device => /^iPhone/.test(device.name));
    return phones.find(device => device.name === name) || phones[0];
}

/** One Safari on the phone, driven through WebDriver. */
async function openSafari(udid) {
    const driver = spawn('safaridriver', ['-p', '4445'], { stdio: 'inherit' });
    const call = async (method, where, body) => {
        const response = await fetch('http://localhost:4445' + where, { method, headers: { 'content-type': 'application/json' }, body: body && JSON.stringify(body), signal: AbortSignal.timeout(where === '/session' ? 150000 : 40000) });
        const { value } = await response.json();
        if (!response.ok) throw new Error(`${where.split('/').pop()}: ${value.error} ${value.message}`);
        return value;
    };
    await patient('Start the driver', () => call('GET', '/status'));
    const { sessionId } = await patient('Take over Safari', () => call('POST', '/session', { capabilities: { alwaysMatch: { browserName: 'Safari', platformName: 'iOS', 'safari:useSimulator': true, 'safari:deviceUDID': udid } } }));
    const session = (method, where, body) => call(method, `/session/${sessionId}${where}`, body);
    return {
        ...hand({
            run: (script, ...args) => session('POST', '/execute/sync', { script, args }),
            finger: steps => session('POST', '/actions', { actions: [{ type: 'pointer', id: 'finger', parameters: { pointerType: 'touch' }, actions: steps }] }),
            // The finger stays on the glass until this call: a "pointerUp" in the list above is not enough.
            letGo: () => session('DELETE', '/actions')
        }),
        go: url => session('POST', '/url', { url }),
        close: async () => { await session('DELETE', '').catch(() => {}); driver.kill(); }
    };
}

/** What a finger can do on the page. `run`, `finger` and `letGo` are the ways to reach the browser. */
function hand({ run, finger, letGo }) {
    const until = async (what, script, ...args) => {
        for (let turn = 0; turn < 40; turn++) { const value = await run(script, ...args); if (value) return value; await wait(250); }
        throw new Error('It did not come: ' + what);
    };
    const find = css => until(css, 'return document.querySelector(arguments[0])', css);
    const middle = 'const box = arguments[0].getBoundingClientRect(); return { x: Math.round(box.left + box.width / 2), y: Math.round(box.top + box.height / 2) }';
    /**
     * Brings an element to the middle of the screen, and waits until the page stands still. The driver
     * of iOS 26 aims too high on a scrolled page, so the page moves up with a margin and does not scroll.
     */
    const rest = async element => {
        await run(`scrollTo({ top: 0, behavior: 'instant' });
            document.body.style.removeProperty('margin-top');
            const box = arguments[0].getBoundingClientRect();
            document.body.style.setProperty('margin-top', Math.min(0, Math.round(innerHeight / 2 - box.top - box.height / 2)) + 'px', 'important');`, element);
        for (let turn = 0, last = ''; turn < 12; turn++) {
            await wait(300);
            const now = JSON.stringify(await run(middle, element));
            if (now === last) return;
            last = now;
        }
    };
    const watch = `window.lunaraTouch = null;
        addEventListener('pointerdown', event => { window.lunaraTouch = { y: Math.round(event.clientY), hit: arguments[0].contains(event.target) }; }, { capture: true, once: true });
        addEventListener('click', () => { if (window.lunaraTouch) window.lunaraTouch.click = true; }, { capture: true, once: true });`;
    /** Puts the finger on an element. `quick` takes it off again at once, as a tap does. */
    const touch = async (element, by = { x: 0, y: 0 }, quick = false) => {
        const spot = await run(middle, element);
        await run(watch, element);
        await finger([{ type: 'pointerMove', duration: 0, origin: 'viewport', x: spot.x + by.x, y: spot.y + by.y }, { type: 'pointerDown', button: 0 }]);
        if (quick) await letGo();
        const landed = await until('a finger on the page', 'return window.lunaraTouch');
        if (!landed.hit) throw new Error(`The finger missed: it aimed at ${spot.y + by.y} and landed at ${landed.y}`);
        return spot;
    };
    const tap = async target => {
        const element = typeof target === 'string' ? await find(target) : target;
        await rest(element);
        await touch(element, undefined, true);
        for (let turn = 0; turn < 8; turn++) { if (await run('return window.lunaraTouch.click')) return; await wait(250); }
        throw new Error('Safari gave up the tap: the finger came, the click did not. Did a link come into view at that moment?');
    };
    return { run, finger, letGo, until, find, rest, touch, tap };
}

/** What a visitor does on each live page. Every step ends with something the page must show. */
const words = 'const node = document.querySelector(arguments[0]); const text = node ? node.innerText.replace(/\\s+/g, " ").trim() : ""; return new RegExp(arguments[1]).test(text) ? text.slice(0, 160) : "";';
const choose = async (phone, field, typed, name) => {
    await phone.tap(field);
    await phone.until('the focus in the field', 'return document.activeElement === document.querySelector(arguments[0])', field);
    // The simulated iPhone has no keyboard while a program drives it, so the test sets the letters.
    await phone.run('const field = document.querySelector(arguments[0]); field.value = arguments[1]; field.dispatchEvent(new Event("input", { bubbles: true }))', field, typed);
    await phone.tap(await phone.until(`the match "${name}"`, 'return Array.from(document.querySelectorAll("[role=option]")).find(node => node.checkVisibility() && node.innerText.includes(arguments[0])) || ""', name));
    await phone.until('a closed list of matches', 'return !Array.from(document.querySelectorAll("[role=option]")).some(node => node.checkVisibility())');
    await wait(300);
    if (await phone.run('return document.activeElement.tagName === "INPUT"')) throw new Error('The field keeps the focus, so the keyboard stays over the answer.');
    return `${name}: a tap takes the match, and the field lets go of the keyboard`;
};
const wall = (typed, name) => async (phone, picture) => {
    await phone.until('the Wall', 'const canvas = document.querySelector(".llv-wall__canvas"); return canvas && canvas.clientHeight > 100');
    const seen = [await choose(phone, '#llv-wall-find', typed, name), await phone.until(name, words, '.llv-story', name)];
    await wait(1200);
    await picture('chosen');
    const canvas = await phone.find('.llv-wall__canvas');
    await phone.rest(canvas);
    const from = await phone.touch(canvas, { x: -110, y: 40 });
    await phone.finger([{ type: 'pointerMove', duration: 700, origin: 'viewport', x: from.x + 60, y: from.y + 44 }]);
    seen.push('under the finger: ' + await phone.until('the words of a square', words, '.llv-tip', '\\d{4}'));
    await picture('finger');
    await phone.letGo();
    return seen;
};
const tours = {
    '/oscars/': async (phone, picture) => {
        const seen = await wall('meryl streep', 'Meryl Streep')(phone, picture);
        const closed = 'return document.querySelectorAll(".lunara-oscars-folds details:not([open])").length';
        const before = await phone.run(closed);
        await phone.tap('.lunara-oscars-folds details:not([open]) > summary');
        await wait(700);
        const after = await phone.run(closed);
        if (after !== before - 1) throw new Error(`A tap did not open a section (${before} closed before, ${after} after)`);
        await picture('section');
        return seen.concat('a tap opens a section');
    },
    '/oscars/wall/': wall('parasite', 'Parasite'),
    '/oscars/connect/': async (phone, picture) => {
        const seen = [];
        for (const [field, typed, name] of [['from', 'sidney poitier', 'Sidney Poitier'], ['to', 'emma stone', 'Emma Stone']]) {
            await phone.run('document.getElementById("llv-connect-" + arguments[0]).value = ""', field);
            seen.push(await choose(phone, '#llv-connect-' + field, typed, name));
        }
        seen.push(await phone.until('the chain', words, '.llv-result', 'connect.*Sidney Poitier and Emma Stone'));
        await phone.run('document.querySelector(".llv-result").scrollIntoView({ block: "start", behavior: "instant" })');
        await wait(2500);
        await picture('chain');
        return seen;
    },
    '/oscars/race/': async (phone, picture) => {
        const year = 'return document.querySelector("[data-llv-year]").innerText.trim()';
        const word = 'return document.querySelector("[data-llv-play]").innerText.trim()';
        const first = await phone.until('a year', year);
        await wait(2500);
        const second = await phone.run(year);
        if (first === second) throw new Error('The years do not play: ' + first);
        // Films at 4x bring a new row in every third step. Each tap on Pause has to work all the same.
        await phone.tap('[data-llv-who="films"]');
        await phone.tap('[data-llv-speed]');
        await phone.tap('[data-llv-speed]');
        let taps = 0;
        for (let turn = 1; turn <= 16 && taps < 8; turn++) {
            if (await phone.run(word) !== 'Pause') await phone.tap('[data-llv-play]');
            await wait(300 + 70 * turn);
            if (await phone.run(word) !== 'Pause') continue; // The race came to its end.
            taps++;
            await phone.tap('[data-llv-play]').catch(error => { throw new Error(`tap ${taps} on Pause: ${error.message}`); });
            if (await phone.run(word) === 'Pause') throw new Error(`tap ${taps} on Pause did not stop the race`);
        }
        await phone.run('const slider = document.querySelector("[data-llv-range]"); slider.value = 49; slider.dispatchEvent(new Event("input"))');
        const slider = await phone.find('[data-llv-range]');
        const from = await phone.run(year);
        await phone.rest(slider);
        const spot = await phone.touch(slider);
        await phone.finger([{ type: 'pointerMove', duration: 500, origin: 'viewport', x: spot.x + 60, y: spot.y }]);
        await phone.letGo();
        await wait(700);
        const to = await phone.run(year);
        if (from === to) throw new Error('A finger does not move the slider: ' + from);
        await picture('slider');
        return [`the years play: ${first}, ${second}`, `${taps} taps on Pause at 4x all stop it`, `a finger moves the slider: ${from}, ${to}`];
    },
    '/oscars/play/': async (phone, picture) => {
        await phone.until('the nominees', 'return document.querySelectorAll(".llv-nominee").length > 1');
        await phone.tap('.llv-nominee');
        const verdict = await phone.until('the answer', words, '.llv-verdict', 'Right|won|shared');
        await wait(900);
        await picture('answer');
        return [verdict];
    }
};

const layout = `const root = document.documentElement;
return {
    title: document.title,
    screen: innerWidth + ' by ' + innerHeight,
    pixels: devicePixelRatio,
    sideways: root.scrollWidth - root.clientWidth,
    height: root.scrollHeight,
    brokenPictures: Array.from(document.images).filter(image => image.complete && !image.naturalWidth && image.currentSrc).map(image => image.currentSrc.slice(0, 120)),
    fieldsThatZoom: Array.from(document.querySelectorAll('main input, main select, main textarea')).filter(field => field.checkVisibility() && field.type !== 'range' && parseFloat(getComputedStyle(field).fontSize) < 16).map(field => field.id || field.className)
};`;

async function main() {
    fs.mkdirSync(out, { recursive: true });
    const device = findPhone(process.env.LUNARA_IPHONE);
    if (!device) throw new Error('This Mac has no simulated iPhone.');
    console.log(`${device.name}, ${device.runtime}`);
    if (device.state !== 'Booted') simctl('boot', device.udid);
    simctl('bootstatus', device.udid, '-b');
    const report = { phone: device.name, system: device.runtime, site, pages: [] };
    const picture = (route, name) => {
        const file = path.join(out, `${route.replace(/^\/|\/$/g, '').replace(/[^a-z0-9]+/gi, '-') || 'home'}-${name}`);
        simctl('io', device.udid, 'screenshot', file + '.png');
        mac('sips', '--resampleWidth', '804', '-s', 'format', 'jpeg', '-s', 'formatOptions', '78', file + '.png', '--out', file + '.jpg');
        fs.unlinkSync(file + '.png');
        // A program that cannot download the artifact can still read the picture in the log.
        if (process.env.LUNARA_PRINT === 'true') console.log(`::group::${path.basename(file)}.jpg as text\n${fs.readFileSync(file + '.jpg').toString('base64')}\n::endgroup::`);
    };
    const show = route => patient('Open ' + route, async () => simctl('openurl', device.udid, new URL(route, site).href));

    // Safari as a visitor has it: with its own address bar, and without automation.
    // Its first start shows a tip, so the first page opens twice.
    await show(paths[0]);
    await wait(25000);
    for (const route of paths.slice(1).concat(paths[0])) { await show(route); await wait(9000); picture(route, 'open'); }

    const phone = await openSafari(device.udid);
    try {
        for (const route of paths) {
            const page = { route };
            report.pages.push(page);
            try {
                await phone.go(new URL(route, site).href);
                await phone.run('window.lunaraErrors = []; addEventListener("error", event => window.lunaraErrors.push(event.message));');
                await wait(2500);
                Object.assign(page, await phone.run(layout));
                if (/Checking your browser/.test(page.title)) throw new Error('The site asks this browser to confirm that a person is there.');
                if (tours[route]) page.seen = await tours[route](phone, name => picture(route, name));
                page.errors = await phone.run('return window.lunaraErrors');
                page.passed = !page.sideways && !page.brokenPictures.length && !page.fieldsThatZoom.length && !page.errors.length;
            } catch (error) {
                Object.assign(page, { stopped: error.message, passed: false });
                await phone.letGo().catch(() => {});
                picture(route, 'stopped');
            }
            console.log(JSON.stringify(page, null, 2));
        }
    } finally {
        await phone.close();
        fs.writeFileSync(path.join(out, 'report.json'), JSON.stringify(report, null, 2));
    }
    if (report.pages.some(page => !page.passed)) process.exitCode = 1;
}

module.exports = { findPhone, hand, layout, patient, simctl, tours };
if (require.main === module) main().catch(error => { console.error(error); process.exitCode = 1; });
