'use strict';
// Opens public pages in the real Safari of a simulated iPhone, uses the live Oscars pages with a
// finger, and keeps pictures and a film. Read only. Needs a Mac with Xcode (docs/CI.md).
const { execFileSync, spawn } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

const site = process.env.LUNARA_WATCH_ORIGIN || 'https://lunarafilm.com';
const out = path.resolve(process.env.LUNARA_WATCH_OUT || 'test-results/iphone');
const paths = (process.env.LUNARA_PATHS || '/oscars/ /oscars/wall/ /oscars/connect/ /oscars/race/ /oscars/play/').split(/\s+/).filter(Boolean);
const wait = ms => new Promise(done => setTimeout(done, ms));
const simctl = (...args) => execFileSync('xcrun', ['simctl', ...args], { encoding: 'utf8', maxBuffer: 1 << 26 });

/** The newest iPhone on this Mac, or the one with the given name. */
function findPhone(name) {
    const version = runtime => (runtime.match(/iOS-(\d+)-(\d+)/) || [0, 0, 0]).slice(1).reduce((sum, part) => sum * 100 + Number(part), 0);
    const all = Object.entries(JSON.parse(simctl('list', 'devices', 'available', '-j')).devices)
        .filter(([runtime]) => /iOS/.test(runtime))
        .sort((a, b) => version(b[0]) - version(a[0]))
        .flatMap(([runtime, devices]) => devices.map(device => ({ ...device, runtime: runtime.split('.').pop() })))
        .filter(device => /^iPhone/.test(device.name));
    return all.find(device => device.name === name) || all[0];
}

/** One Safari on the phone, driven through WebDriver. */
async function openSafari(udid) {
    const driver = spawn('safaridriver', ['-p', '4445'], { stdio: 'inherit' });
    const call = async (method, where, body) => {
        const response = await fetch('http://localhost:4445' + where, { method, headers: { 'content-type': 'application/json' }, body: body && JSON.stringify(body) });
        const { value } = await response.json();
        if (!response.ok) throw new Error(`${where.split('/').pop()}: ${value.error} ${value.message}`);
        return value;
    };
    for (let i = 0; i < 20 && !(await call('GET', '/status').catch(() => null)); i++) await wait(500);
    const { sessionId } = await call('POST', '/session', { capabilities: { alwaysMatch: { browserName: 'Safari', platformName: 'iOS', 'safari:useSimulator': true, 'safari:deviceUDID': udid } } });
    const session = (method, where, body) => call(method, `/session/${sessionId}${where}`, body);
    const run = (script, ...args) => session('POST', '/execute/sync', { script, args });
    const find = css => session('POST', '/element', { using: 'css selector', value: css });
    const finger = steps => session('POST', '/actions', { actions: [{ type: 'pointer', id: 'finger', parameters: { pointerType: 'touch' }, actions: steps }] });
    const until = async (what, script, ...args) => {
        for (let i = 0; i < 40; i++) { const value = await run(script, ...args); if (value) return value; await wait(250); }
        throw new Error('It did not come: ' + what);
    };
    return {
        run, find, finger, until,
        go: url => session('POST', '/url', { url }),
        tap: async target => {
            const element = typeof target === 'string' ? await find(target) : target;
            await run('arguments[0].scrollIntoView({ block: "center", behavior: "instant" })', element);
            await wait(300);
            await finger([{ type: 'pointerMove', duration: 0, origin: element, x: 0, y: 0 }, { type: 'pointerDown', button: 0 }, { type: 'pause', duration: 70 }, { type: 'pointerUp', button: 0 }]);
        },
        type: async (css, words) => {
            const element = await find(css);
            const id = Object.values(element)[0];
            await session('POST', `/element/${id}/clear`, {});
            for (const letter of words) { await session('POST', `/element/${id}/value`, { text: letter }); await wait(60); }
        },
        close: async () => { await session('DELETE', '').catch(() => {}); driver.kill(); }
    };
}

/** What a visitor does on each live page. Every step ends with something the page must show. */
const words = 'const node = document.querySelector(arguments[0]); return node && node.innerText.replace(/\\s+/g, " ").trim().match(new RegExp(arguments[1])) ? node.innerText.replace(/\\s+/g, " ").trim().slice(0, 160) : "";';
const choose = async (phone, field, typed, name) => {
    await phone.tap(field);
    await phone.type(field, typed);
    await phone.tap(await phone.until(`the match "${name}"`, 'return Array.from(document.querySelectorAll("[role=option]")).find(node => node.checkVisibility() && node.innerText.includes(arguments[0])) || ""', name));
};
const keyboardGone = async phone => {
    await wait(400);
    if (await phone.run('return document.activeElement.tagName === "INPUT"')) throw new Error('The field keeps the focus, so the keyboard stays over the answer.');
    return 'the keyboard goes away after the choice';
};
const wall = (typed, name) => async (phone, picture) => {
    await phone.until('the Wall', 'const canvas = document.querySelector(".llv-wall__canvas"); return canvas && canvas.clientHeight > 100');
    await choose(phone, '#llv-wall-find', typed, name);
    const seen = [await phone.until(name, words, '.llv-story', name)];
    seen.push(await keyboardGone(phone));
    await wait(900);
    await picture('chosen');
    const canvas = await phone.find('.llv-wall__canvas');
    await phone.run('arguments[0].scrollIntoView({ block: "end", behavior: "instant" })', canvas);
    await wait(400);
    await phone.finger([{ type: 'pointerMove', duration: 0, origin: canvas, x: -110, y: 40 }, { type: 'pointerDown', button: 0 }, { type: 'pointerMove', duration: 900, origin: canvas, x: 70, y: 44 }]);
    seen.push('under the finger: ' + await phone.until('the words of a square', words, '.llv-tip', '\\d{4}'));
    await picture('finger');
    await phone.finger([{ type: 'pointerUp', button: 0 }]);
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
        await choose(phone, '#llv-connect-from', 'sidney poitier', 'Sidney Poitier');
        await choose(phone, '#llv-connect-to', 'emma stone', 'Emma Stone');
        const answer = await phone.until('the chain', words, '.llv-result', 'connect.*Sidney Poitier and Emma Stone');
        await wait(2500);
        await picture('chain');
        return [answer, await keyboardGone(phone)];
    },
    '/oscars/race/': async (phone, picture) => {
        const year = 'return document.querySelector("[data-llv-year]").innerText.trim()';
        const first = await phone.until('a year', year);
        await wait(2500);
        const second = await phone.run(year);
        if (first === second) throw new Error('The years do not play: ' + first);
        await phone.tap('[data-llv-range]');
        await wait(900);
        await picture('slider');
        return [`the years play: ${first}, ${second}`, 'a tap in the middle of the slider: ' + await phone.run(year)];
    },
    '/oscars/play/': async (phone, picture) => {
        await phone.until('the nominees', 'return document.querySelectorAll(".llv-nominee").length > 1');
        await phone.tap('.llv-nominee');
        const verdict = await phone.until('the answer', words, '.llv-verdict', '\\w');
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
    finger: matchMedia('(pointer: coarse)').matches,
    sideways: root.scrollWidth - root.clientWidth,
    height: root.scrollHeight,
    brokenPictures: Array.from(document.images).filter(image => image.complete && !image.naturalWidth && image.currentSrc).map(image => image.currentSrc.slice(0, 120)),
    fieldsThatZoom: Array.from(document.querySelectorAll('main input, main select, main textarea')).filter(field => field.checkVisibility() && field.type !== 'range' && parseFloat(getComputedStyle(field).fontSize) < 16).map(field => field.id || field.className),
    human: /Checking your browser/.test(document.title)
};`;

async function main() {
    fs.mkdirSync(out, { recursive: true });
    const device = findPhone(process.env.LUNARA_IPHONE);
    if (!device) throw new Error('This Mac has no simulated iPhone.');
    console.log(`${device.name}, ${device.runtime}`);
    if (device.state !== 'Booted') simctl('boot', device.udid);
    simctl('bootstatus', device.udid, '-b');
    const report = { phone: device.name, system: device.runtime, site, pages: [] };
    const file = (route, name) => path.join(out, `${route.replace(/^\/|\/$/g, '').replace(/[^a-z0-9]+/gi, '-') || 'home'}-${name}.png`);

    // Safari as a visitor has it: with its own address bar, and without automation.
    for (const route of paths) {
        simctl('openurl', device.udid, new URL(route, site).href);
        await wait(route === paths[0] ? 20000 : 9000);
        simctl('io', device.udid, 'screenshot', file(route, 'open'));
    }

    const phone = await openSafari(device.udid);
    const film = spawn('xcrun', ['simctl', 'io', device.udid, 'recordVideo', '--codec', 'h264', '--force', path.join(out, 'film.mov')], { stdio: 'ignore' });
    try {
        for (const route of paths) {
            const page = { route };
            report.pages.push(page);
            try {
                await phone.go(new URL(route, site).href);
                await phone.run('window.lunaraErrors = []; addEventListener("error", event => window.lunaraErrors.push(event.message));');
                await wait(2500);
                Object.assign(page, await phone.run(layout));
                if (page.human) throw new Error('The site asks this browser for a person. The check stops here.');
                if (tours[route]) page.seen = await tours[route](phone, name => simctl('io', device.udid, 'screenshot', file(route, name)));
                page.errors = await phone.run('return window.lunaraErrors');
            } catch (error) {
                page.stopped = error.message;
                simctl('io', device.udid, 'screenshot', file(route, 'stopped'));
            }
            page.passed = !page.stopped && !page.sideways && !page.brokenPictures.length && !page.fieldsThatZoom.length && !page.errors.length;
            console.log(JSON.stringify(page, null, 2));
        }
    } finally {
        film.kill('SIGINT');
        await new Promise(done => { film.on('exit', done); setTimeout(done, 15000); });
        await phone.close();
        fs.writeFileSync(path.join(out, 'report.json'), JSON.stringify(report, null, 2));
    }
    if (report.pages.some(page => !page.passed)) process.exitCode = 1;
}

main().catch(error => { console.error(error); process.exitCode = 1; });
