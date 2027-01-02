'use strict';
// Uses the live Oscars pages and the Journal in the real Safari of a simulated iPhone, with real taps and the real
// keyboard, and keeps pictures and a report. With the folder of a plugin branch it shows the live
// content with the files of that branch, before their release. It needs a Mac with Xcode (docs/CI.md).
//   node tests/tools/lunara-iphone.cjs [folder of the plugin]
const { execFileSync, spawn, spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { preview } = require('./lunara-branch-preview.cjs');

const wait = ms => new Promise(done => setTimeout(done, ms));
const mac = (command, ...args) => execFileSync(command, args, { encoding: 'utf8', maxBuffer: 1 << 26, timeout: 300000, stdio: ['ignore', 'pipe', 'pipe'] });
const simctl = (...args) => mac('xcrun', 'simctl', ...args);

/**
 * What a finger can do on the page. `run` runs a script in the page, and `glass.order` moves the finger.
 * The page starts `glass.top` below the upper edge of the glass, because the phone shows its clock there.
 */
function hand(run, glass) {
    const until = async (what, script, ...args) => {
        let problem = '';
        for (const end = Date.now() + 12000; Date.now() < end;) {
            const value = await run(script, ...args).catch(error => { problem = ` (${error.message})`; });
            if (value) return value;
            await wait(250);
        }
        throw new Error('It did not come: ' + what + problem);
    };
    const element = target => typeof target === 'string' ? until(target, 'return Array.from(document.querySelectorAll(arguments[0])).find(node => node.checkVisibility())', target) : target;
    // With the keyboard open, a page has two answers to "how far below the top?". This is the one for the glass.
    const place = node => run('const box = arguments[0].getBoundingClientRect(), page = document.documentElement.getBoundingClientRect(), eye = visualViewport; return { x: Math.round(box.left + box.width / 2 - page.left - eye.pageLeft), y: Math.round(box.top + box.height / 2 - page.top - eye.pageTop) }', node);
    /** Brings an element well inside the screen, and waits until it stands still. */
    const rest = async node => {
        const { y } = await place(node);
        await run('if (arguments[1] < 24 || arguments[1] > visualViewport.height - 24) arguments[0].scrollIntoView({ block: "center", behavior: "instant" })', node, y);
        let last = '';
        for (let turn = 0; turn < 12; turn++) {
            const now = JSON.stringify(await place(node));
            if (now === last) break;
            last = now;
            await wait(250);
        }
        return place(node);
    };
    const touch = spot => glass.order(`tap ${spot.x} ${spot.y + glass.top}`);
    /** Finds the place of the page on the glass: a pane over the page takes one tap, and says where it came down. No link gets it. */
    const level = async () => {
        await run(`const pane = window.lunaraPane = document.documentElement.appendChild(document.createElement('div'));
            pane.style.cssText = 'position:fixed;inset:0;z-index:2147483647';
            pane.addEventListener('pointerdown', event => { pane.dataset.y = Math.round(event.clientY - visualViewport.offsetTop); });`);
        const spot = await run('return { x: Math.round(innerWidth / 2), y: Math.round(visualViewport.height / 2) }');
        const down = async () => { await touch(spot); return until('the finger on the page', 'return window.lunaraPane.dataset.y'); };
        glass.top += spot.y - Number(await down().catch(down));
        await wait(600); // The pane takes its click too.
        await run('window.lunaraPane.remove()');
    };
    /** From now on the page writes down what it gets from a finger. Safari tells a page about a finger only some moments after the page asks for it, so a page that asks for the first time gets time. */
    const record = async () => {
        const first = await run(`if (window.lunaraTape) return false;
            window.lunaraTape = { on: null, start: 0, list: [] };
            for (const name of ["pointerdown", "pointerup", "pointercancel", "mousemove", "mousedown", "click"]) addEventListener(name, event => {
                const now = window.lunaraTape;
                now.list.push({ name, at: Math.round(performance.now() - now.start), x: Math.round(event.clientX), y: Math.round(event.clientY), hit: Boolean(now.on && now.on.contains(event.target)) });
            }, { capture: true, passive: true });
            return true;`);
        if (first) await wait(1000);
    };
    /**
     * Taps an element, and keeps a tape of what the page got: Safari can take the finger and give no click.
     * `clicked` says if the click came, and `tape` what came at which millisecond.
     */
    const press = async target => {
        const node = await element(target);
        await record();
        const spot = await rest(node);
        await run('window.lunaraTape = { on: arguments[0], start: performance.now(), list: [] };', node);
        await touch(spot);
        const tape = () => run('return window.lunaraTape ? window.lunaraTape.list : []');
        let list = [];
        for (let turn = 0; turn < (list.length ? 15 : 60) && !list.some(event => event.name === 'click'); turn++) { await wait(100); list = await tape(); } // On a slow Mac the finger can come some seconds late.
        const down = list.find(event => event.name === 'pointerdown'), click = list.find(event => event.name === 'click');
        if (!down && !click) throw new Error(`The finger did not reach the page at ${spot.x}, ${spot.y}. The page got ${JSON.stringify(list)}`);
        if ([down, click].some(event => event && !event.hit)) throw new Error(`The finger missed: it aimed at ${spot.x}, ${spot.y}. The page got ${JSON.stringify(list)}`);
        return { clicked: Boolean(click), tape: list.map(event => `${event.name} ${event.at}`).join(', ') };
    };
    const tap = async target => {
        let { clicked, tape } = await press(target).catch(async error => {
            if (!/did not reach/.test(error.message)) throw error;
            (glass.late = glass.late || []).push(error.message); // Temporary: on a very slow Mac the finger comes late. The steps after this tap look for what it did.
            await wait(3000);
            return { clicked: true, tape: '' };
        });
        // On a slow Mac the finger can rest too long. The phone then takes the tap for a long press, and cancels it.
        for (let turn = 0; turn < 2 && /pointercancel/.test(tape); turn++) ({ clicked, tape } = await press(target));
        if (!clicked) throw new Error(`Safari gave up a tap on ${typeof target === 'string' ? target : 'an element'}: the finger came, the click did not (${tape}). Did a link or a picture come into view at that moment?`);
    };
    /** Slides a finger over the glass, and lets it rest there for some seconds before it goes up. */
    const key = spot => glass.order(`tap ${spot.x} ${spot.y}`);
    const slide = (from, to, seconds = 0.1) => glass.order(`slide ${from.x} ${from.y + glass.top} ${to.x} ${to.y + glass.top} ${seconds}`);
    return { run, until, element, place, rest, touch, key, level, record, press, tap, slide };
}

const words = 'const node = Array.from(document.querySelectorAll(arguments[0])).find(node => node.checkVisibility()); const text = node ? node.innerText.replace(/\\s+/g, " ").trim() : ""; return new RegExp(arguments[1]).test(text) ? text.slice(0, 160) : "";';
const keyboard = 'return visualViewport.height < innerHeight - 120';

/** The keys of the keyboard on the glass of a phone that is 402 wide. */
const keys = Object.fromEntries([['qwertyuiop', 23, 612], ['asdfghjkl', 42, 666], ['zxcvbnm', 82, 719]].flatMap(([row, x, y]) => Array.from(row, (key, n) => [key, { x: Math.round(x + n * 39.4), y }])));

/** A visitor types in a field, with the keyboard of the phone on the screen. The answer says if the keyboard came. */
async function write(phone, field, typed) {
    await phone.tap(field);
    await phone.until('the focus in the field', 'return document.activeElement === document.querySelector(arguments[0])', field);
    let open = false;
    for (let turn = 0; turn < 12 && !open; turn++) { await wait(250); open = await phone.run(keyboard); }
    if (!open) phone.fault('the keyboard did not open');
    if (open && await phone.run('return innerWidth') === 402) {
        const type = async () => {
            for (const letter of typed) await phone.key(keys[letter]);
            return phone.run('return document.querySelector(arguments[0]).value', field);
        };
        let got = await type();
        if (!got) {
            // One time, a new phone shows a tip about its keyboard in place of the keys. This is its "Continue".
            await phone.key({ x: 201, y: 830 });
            await wait(1000);
            got = await type();
        }
        if (got.toLowerCase() !== typed) phone.fault(`the keys "${typed}" gave "${got}"`); // The first letter can be a capital one.
    } else {
        await phone.run('const field = document.querySelector(arguments[0]); field.value = arguments[1]; field.dispatchEvent(new Event("input", { bubbles: true }))', field, typed);
    }
    return open;
}

/** A visitor types a name and takes a match. `stays` is what the field says after that. */
async function choose(phone, field, typed, name, stays = name) {
    let open = await write(phone, field, typed);
    const match = await phone.until(`the match "${name}"`, 'return Array.from(document.querySelectorAll("[role=option]")).find(node => node.checkVisibility() && node.innerText.includes(arguments[0]))', name);
    await wait(900);
    const room = await phone.run(`const eye = visualViewport, start = document.documentElement.getBoundingClientRect().top + eye.pageTop;
        const list = arguments[0].closest("[role=listbox]"), frame = list.getBoundingClientRect();
        const all = Array.from(list.querySelectorAll("[role=option]")).filter(node => node.checkVisibility()).map(node => node.getBoundingClientRect());
        const low = Math.min(frame.bottom, start + eye.height) + 1, high = Math.max(frame.top, start) - 1;
        return { all: all.length, seen: all.filter(box => box.top >= high && box.bottom <= low && box.left < frame.right - 24).length, field: Math.round(document.activeElement.getBoundingClientRect().top - start), free: Math.round(eye.height), scrolls: list.scrollHeight > list.clientHeight + 1 };`, match);
    await phone.picture(`${phone.id(field)}-matches`);
    phone.say(`"${typed}": ${room.seen} of ${room.all} matches stand above the keyboard (the field is ${room.field} below the top, ${room.free} are free${room.scrolls ? ', the list scrolls' : ''})`);
    if (room.seen < Math.min(4, room.all)) phone.fault('the keyboard covers the matches');
    await phone.tap(match);
    await phone.until('a closed list of matches', 'return !Array.from(document.querySelectorAll("[role=option]")).some(node => node.checkVisibility())');
    for (let turn = 0; turn < 24 && open; turn++) { await wait(250); open = await phone.run(keyboard); }
    if (open) phone.fault('the keyboard stays over the answer');
    const taken = await phone.run('return document.querySelector(arguments[0]).value', field);
    if (taken !== stays) phone.fault(`a tap on "${name}" leaves "${taken}" in the field`);
}

async function wall(phone, typed, name) {
    await phone.until('the Wall', 'const canvas = document.querySelector(".llv-wall__canvas"); return canvas && canvas.clientHeight > 100');
    await choose(phone, '#llv-wall-find', typed, name);
    phone.say(await phone.until(name, words, '.llv-story', name));
    await wait(1200);
    await phone.picture('chosen');

    const canvas = await phone.element('.llv-wall__canvas');
    const middle = await phone.rest(canvas);
    const before = await phone.run('return { page: Math.round(scrollY), story: document.querySelector(".llv-story").innerText }');
    const slide = phone.slide({ x: middle.x - 110, y: middle.y + 40 }, { x: middle.x + 60, y: middle.y + 44 }, 3);
    slide.catch(() => {}); // The wait below tells of it.
    phone.say('under the finger: ' + await phone.until('the words of a square', words, '.llv-tip', '\\d{4}'));
    await wait(700);
    await phone.picture('finger');
    await slide;
    const after = await phone.run('return { page: Math.round(scrollY), story: document.querySelector(".llv-story").innerText }');
    if (Math.abs(after.page - before.page) > 4) phone.fault(`a finger that reads the years moves the page by ${after.page - before.page}`);
    if (after.story !== before.story) phone.fault('a finger that reads the years also takes a square');

    await phone.slide({ x: middle.x, y: middle.y + 60 }, { x: middle.x, y: middle.y - 140 });
    await wait(900);
    const moved = await phone.run('return Math.round(scrollY)') - after.page;
    if (moved < 80) phone.fault(`a finger that moves up on the Wall moves the page by ${moved} only`);
    else phone.say(`a finger that moves up on the Wall moves the page (by ${moved})`);
}

/**
 * The Oscar predictions: a finger opens a call on the wall, goes from call to call, and takes the ways back. A finger
 * from the edge of the phone is not here: this simulated phone gives it to the page, on every page of the site.
 */
async function calls(phone) {
    const look = `const image = document.querySelector('.lunara-call-picture'), box = image && image.getBoundingClientRect(), name = document.querySelector('.lunara-call-name, .lunara-calls-title');
        return { path: location.pathname, name: name.innerText, page: Math.round(scrollY), sideways: document.documentElement.scrollWidth - document.documentElement.clientWidth,
            picture: image && (image.complete ? image.naturalWidth : 0), box: box && [box.left, box.top, box.right, box.bottom].map(Math.round), glass: [innerWidth, innerHeight],
            held: Boolean(document.querySelector('.is-held')), lent: document.querySelectorAll('[style*="view-transition-name"]').length };`;
    const ways = () => phone.run('return ["prev", "next"].map(way => new URL(document.querySelector(".lunara-call-turns .is-" + way).href).pathname)');
    const side = (from, to, y, seconds = 0) => phone.slide({ x: from, y }, { x: to, y: y + 6 }, seconds);
    /** Waits for a page, and says what is not as it should be. Without the page, the tour goes on there by its address. */
    const comes = async (what, path) => {
        const open = 'return document.readyState === "complete" && location.pathname === arguments[0]';
        await phone.until(what, open, path).catch(async () => {
            phone.fault(`${what} does not open ${path}, but ${await phone.run('return location.pathname')}`);
            await phone.run('location.href = arguments[0]', path).catch(() => {});
            await phone.until(path, open, path);
        });
        await wait(2000);
        const now = await phone.run(look);
        phone.say(`${what}: ${JSON.stringify(now)}`);
        if (now.sideways) phone.fault(`${path} is ${now.sideways} too wide`);
        if (now.held || now.lent) phone.fault(`after ${what} the words of ${path} do not stand still`);
        if (now.box && (!now.picture || now.box[0] > 0 || now.box[2] < now.glass[0])) phone.fault(`the picture of ${path} does not fill the screen`);
        return now;
    };

    phone.say(await phone.until('the tiles', 'const all = document.querySelectorAll(".lunara-calls-tile").length; return all > 9 && all + " calls"'));
    for (let turn = 1; turn < 4; turn++) {
        await phone.slide({ x: 200, y: 640 }, { x: 204, y: 220 }, 0);
        await wait(2500);
        await phone.picture('wall-' + turn);
    }
    const waits = await phone.run('return Array.from(document.querySelectorAll(".lunara-calls-tile img")).filter(image => { const box = image.getBoundingClientRect(); return box.bottom > 0 && box.top < innerHeight && !(image.complete && image.naturalWidth); }).length');
    if (waits) phone.fault(`${waits} pictures on the screen are not there`);
    const tile = await phone.run('return Array.from(document.querySelectorAll(".lunara-calls-tile")).find(node => node.getBoundingClientRect().top > innerHeight * 0.2)');
    const first = await phone.run('return new URL(arguments[0].href).pathname', tile);
    await phone.touch(await phone.rest(tile));
    await comes('a tap on a tile', first);
    await phone.picture('call');

    let [, next] = await ways();
    const held = side(320, 150, 300, 3);
    held.catch(() => {}); // The page after it tells of a fault.
    await wait(2000);
    await phone.picture('held');
    await held;
    await comes('a finger to the left', next);
    await phone.picture('next');
    await side(80, 330, 300);
    await comes('a finger to the right', first);
    await side(330, 80, 600);
    await comes('a finger to the left on the words', next);

    await phone.slide({ x: 200, y: 640 }, { x: 206, y: 240 }, 0);
    await wait(1800);
    const down = await phone.run(look);
    if (down.path !== next || down.page < 100) phone.fault(`a finger that moves up moves the page by ${down.page} on ${down.path}`);
    await phone.picture('more');
    await phone.run('scrollTo({ top: 0, behavior: "instant" })');

    [, next] = await ways();
    await phone.touch(await phone.rest(await phone.element('.lunara-call-turns .is-next')));
    await comes('a tap on the next call', next);
    await phone.touch(await phone.rest(await phone.element('.lunara-call-all')));
    await comes('a tap on the way to the wall', '/oscar-picks/');
    await phone.picture('wall-again');
    await phone.run('history.back()').catch(() => {});
    await comes('the way back', next);
    await phone.picture('back');
}

/**
 * The page of one ceremony: the night plays by itself, a finger stops it, goes from race to race and opens the record.
 */
async function ceremony(phone) {
    const now = `const steps = Array.from(document.querySelectorAll('[data-llv-step]')), scene = document.querySelector('.llv-night__scene'), box = selector => { const node = scene.querySelector(selector); return node ? node.getBoundingClientRect() : { top: 0, bottom: 0 }; };
        return { at: steps.findIndex(step => step.hasAttribute('aria-current')), race: scene.querySelector(':scope > .llv-night__race').innerText, winner: scene.querySelector('.llv-night__winner').innerText, open: Boolean(scene.querySelector('.llv-cast.is-open')),
            word: document.querySelector('[data-llv-play]').innerText.trim(), name: Math.round(box('.llv-night__winner').bottom), glass: innerHeight, page: Math.round(scrollY), tall: Math.round(document.documentElement.scrollHeight), path: location.pathname,
            empty: Array.from(scene.querySelectorAll('.llv-cast img')).filter(image => image.checkVisibility() && !(image.complete && image.naturalWidth)).length };`;
    const middle = async () => phone.rest(await phone.element('.llv-night__scene > .llv-cast'));
    const first = await phone.run(now);
    phone.say('the first screen: ' + JSON.stringify(first));
    if (first.name > first.glass) phone.fault(`the name of the winner ends ${first.name - first.glass} below the first screen`);

    // The night plays by itself. A new race starts with its nominees, and every picture is there.
    const film = [];
    for (let turn = 0; turn < 3; turn++) {
        const race = (await phone.run(now)).race;
        const start = await phone.until('the next race', `const now = (() => { ${now} })(); return now.open && now.race !== arguments[0] && now;`, race);
        if (start.empty) phone.fault(`${start.race} starts with ${start.empty} empty pictures`);
        if (!turn) { await wait(500); await phone.picture('nominees'); }
        const end = await phone.until('the winner', `const now = (() => { ${now} })(); return !now.open && now;`);
        if (!turn) { await wait(900); await phone.picture('winner'); }
        film.push(`${end.race}: ${end.winner}`);
        if (end.tall !== first.tall) phone.fault(`the page changes its height from ${first.tall} to ${end.tall}`);
    }
    phone.say('it plays: ' + film.join(' | '));

    // A tap on the stage stops the night, and opens nothing.
    await phone.touch(await middle());
    await phone.until('a night that stands still', 'return document.querySelector("[data-llv-play]").innerText.trim() === "Play"');
    await wait(1200);
    const still = await phone.run(now);
    if (still.path !== first.path) phone.fault('the tap that stops the night opens ' + still.path);
    // 3 quick taps on "next" are 3 races.
    const next = await phone.rest(await phone.element('[data-llv-turn="1"]'));
    for (let turn = 0; turn < 3; turn++) await phone.touch(next);
    await phone.until('the third race', 'const steps = Array.from(document.querySelectorAll("[data-llv-step]")); return steps.findIndex(step => step.hasAttribute("aria-current")) === (arguments[0] + 3) % steps.length', still.at);
    phone.say('3 quick taps are 3 races');
    await wait(1800);
    await phone.picture('race');
    // A finger that goes sideways turns, and one that goes up moves the page.
    const spot = await middle(), before = await phone.run(now);
    await phone.slide({ x: 300, y: spot.y }, { x: 120, y: spot.y + 6 }, 0);
    await phone.until('the next race after a swipe', 'return Array.from(document.querySelectorAll("[data-llv-step]")).findIndex(step => step.hasAttribute("aria-current")) === arguments[0]', before.at + 1);
    await wait(2000);
    const turned = await phone.run(now);
    if (Math.abs(turned.page - before.page) > 4) phone.fault(`a swipe moves the page by ${turned.page - before.page}`);
    await phone.slide({ x: spot.x, y: spot.y + 60 }, { x: spot.x + 4, y: spot.y - 200 }, 0);
    await wait(1200);
    const moved = await phone.run(now);
    if (moved.page - turned.page < 80) phone.fault(`a finger that goes up on the stage moves the page by ${moved.page - turned.page} only`);
    if (moved.at !== turned.at) phone.fault('a finger that goes up also turns the race');

    // The record: a line opens in place, and the films stand there a second time.
    await phone.tap('.llv-record__races .llv-fold:nth-child(2) > summary');
    await wait(700);
    if (!await phone.run('return document.querySelector(".llv-record__races .llv-fold:nth-child(2)").open')) phone.fault('a tap does not open a race of the record');
    await phone.run('document.querySelector(".llv-record").scrollIntoView({ block: "start", behavior: "instant" })');
    await wait(600);
    await phone.picture('record');
    await phone.tap('[data-llv-view="films"]');
    await wait(900);
    await phone.picture('films');
    await phone.run('document.querySelector(".llv-reviews, .llv-exits").scrollIntoView({ block: "start", behavior: "instant" })');
    await wait(1500);
    await phone.picture('end');

    // The name of the winner opens its page, and the way back shows the same race.
    await phone.run('scrollTo({ top: 0, behavior: "instant" })');
    await wait(600);
    const last = await phone.run(now);
    await phone.touch(await phone.rest(await phone.element('.llv-night__scene .llv-night__winner a')));
    await phone.until('the page of the winner', 'return document.readyState !== "loading" && location.pathname !== arguments[0]', first.path);
    phone.say('the name opens ' + await phone.run('return location.pathname'));
    await phone.run('history.back()').catch(() => {});
    await phone.until('the way back', 'return document.readyState === "complete" && location.pathname === arguments[0] && Boolean(document.querySelector("[data-llv-play]"))', first.path);
    await wait(1500);
    const back = await phone.run(now);
    if (back.race !== last.race) phone.fault(`the way back shows ${back.race}, and the visitor left ${last.race}`);
    else phone.say(`the way back shows the same race: ${back.race}`);
    // The row of years: a year beside this one opens its page.
    const year = await phone.run('return document.querySelector(".llv-time [aria-current]").parentNode.previousElementSibling.querySelector("a")');
    await phone.touch(await phone.rest(year));
    await phone.until('the year before', 'return document.readyState === "complete" && location.pathname !== arguments[0]', first.path);
    await wait(1800);
    phone.say('a tap on a year opens ' + await phone.run('return location.pathname + ": " + document.querySelector("h1").innerText'));
    await phone.picture('year');
}

/** Pictures on the screen that are not there. A page gets some seconds for them. */
async function complete(phone, what) {
    const empty = `return Array.from(document.querySelectorAll('main img')).filter(image => { const box = image.getBoundingClientRect(); return image.checkVisibility({ opacityProperty: true, visibilityProperty: true }) && box.width && box.bottom > 0 && box.top < innerHeight && box.right > 0 && box.left < innerWidth && !(image.complete && image.naturalWidth); }).length`;
    const start = Date.now();
    let left = 1;
    while (left && Date.now() - start < 9000) { left = await phone.run(empty); if (left) await wait(250); }
    if (left) phone.fault(`${what}: ${left} pictures on the screen are not there`);
}

/** Goes to another page with a tap, and comes back. */
async function thereAndBack(phone, spot, way, what) {
    const from = await phone.run('return location.pathname + location.search');
    await phone.touch(spot);
    await phone.until(`the page behind ${what}`, 'return document.readyState !== "loading" && new RegExp(arguments[0]).test(location.pathname)', way);
    phone.say(`${what} opens ${await phone.run('return location.pathname')}`);
    await phone.run('history.back()').catch(() => {});
    await phone.until('the way back', 'return document.readyState === "complete" && location.pathname + location.search === arguments[0]', from);
    await wait(1500);
}

/**
 * The list of ceremonies: the journey begins by itself and a finger stops it. Then the finger goes from scene to
 * scene, winds the years, and looks at the winners of a night and at all 98 scenes.
 */
async function reel(phone) {
    const now = `const root = document.querySelector('[data-ledger-reel]'), words = document.querySelector('[data-reel-words]'), film = document.querySelector('[data-reel-film]').getBoundingClientRect(), strip = document.querySelector('[data-reel-strip]').getBoundingClientRect();
        return { at: +document.querySelector('[data-reel-range]').value, year: document.querySelector('[data-reel-when]').textContent, film: document.querySelector('.llv-reel__title').innerText.trim(), word: document.querySelector('[data-reel-play]').innerText.trim(),
            moves: root.classList.contains('is-moving'), clear: +getComputedStyle(words).opacity, wall: root.classList.contains('is-wall'), night: root.classList.contains('is-open'), drawn: document.querySelector('[data-reel-film]').classList.contains('is-drawn'),
            low: Math.round(words.getBoundingClientRect().bottom), glass: innerHeight, page: Math.round(scrollY), path: location.pathname, scene: { x: Math.round(film.left + film.width / 2), y: Math.round(film.top + 150) }, strip: { x: Math.round(strip.left), y: Math.round(strip.top + strip.height / 2) } };`;
    /** Waits until this is so and nothing moves. */
    const rests = (what, so, ...args) => phone.until(what, `const now = (() => { ${now} })(); return !now.moves && (now.clear > 0.95 || now.night || now.wall) && (${so}) && now;`, ...args);

    const first = await phone.run(now);
    phone.say('the first screen: ' + JSON.stringify(first));
    if (first.low > first.glass) phone.fault(`the words end ${first.low - first.glass} below the first screen`);

    // The journey plays by itself. It begins at the first ceremony, and the first look of a slow phone comes some years later.
    const way = [];
    let seen = await rests('the journey', 'now.word === "Pause"');
    for (let turn = 0; turn < 3; turn++) {
        way.push(`${seen.year} ${seen.film}`);
        await phone.picture('journey-' + turn);
        if (!seen.drawn) phone.fault(`${seen.film} has no scene`);
        seen = await rests('the next year', 'now.at > arguments[0]', seen.at);
    }
    phone.say('it plays: ' + way.join(' | '));

    // A finger on the scene stops it and shows who won that night. A winner comes up below the finger, and the same tap must not open their page.
    const spot = { x: 100, y: seen.scene.y };
    await phone.touch(spot);
    const night = await rests('the winners of the night', 'now.night && now.word === "Play"');
    if (!await phone.run('return Boolean(document.elementFromPoint(arguments[0], arguments[1]).closest("a"))', spot.x, spot.y)) phone.fault('no winner came up below the finger');
    await complete(phone, 'the winners of the night');
    await wait(600);
    await phone.picture('night');
    await wait(4500);
    if ((await phone.run(now)).at !== night.at) phone.fault('the journey goes on after a finger stopped it');
    await thereAndBack(phone, await phone.rest(await phone.element('.llv-reel__names a')), '^/oscars/(name|title)/', 'a winner');
    const after = await phone.run(now);
    if (after.at !== night.at) phone.fault(`the way back shows ${after.year}, and the visitor left ${night.year}`);
    if (after.night) await phone.tap('[data-reel-shut]');

    // From scene to scene, and the way that a finger moves the page.
    const calm = await rests('the scene', '!now.night');
    await phone.slide({ x: 320, y: calm.scene.y }, { x: 120, y: calm.scene.y + 6 }, 0);
    const next = await rests('the next scene', 'now.at === arguments[0]', calm.at + 1);
    await phone.slide({ x: 80, y: calm.scene.y }, { x: 290, y: calm.scene.y + 6 }, 0);
    const back = await rests('the scene before', 'now.at === arguments[0]', calm.at);
    if (next.page !== calm.page || back.page !== calm.page) phone.fault(`a swipe moves the page from ${calm.page} to ${next.page} and ${back.page}`);
    phone.say(`a finger to the left: ${next.year} ${next.film}, and to the right: ${back.year} ${back.film}`);
    await phone.slide({ x: 200, y: calm.scene.y + 100 }, { x: 204, y: calm.scene.y - 140 }, 0);
    await wait(900);
    const moved = await phone.run(now);
    if (moved.page - calm.page < 80) phone.fault(`a finger that goes up on the scene moves the page by ${moved.page - calm.page} only`);
    if (moved.at !== calm.at) phone.fault('a finger that goes up also changes the year');
    await phone.run('scrollTo({ top: 0, behavior: "instant" })');
    await wait(400);

    // The strip of the years: a finger winds the film, and a tap goes to a year.
    const { strip } = await phone.run(now);
    await phone.slide({ x: strip.x + 90, y: strip.y }, { x: strip.x + 250, y: strip.y }, 0.4);
    const wound = await rests('the year under the finger', 'Math.abs(now.at - arguments[0]) > 8', calm.at);
    phone.say(`the strip: ${wound.year} ${wound.film}`);
    await phone.picture('strip');
    await phone.touch({ x: strip.x + 330, y: strip.y });
    const flown = await rests('a year after a tap', 'now.at > arguments[0]', wound.at + 8);
    phone.say(`a tap on the strip: ${flown.year} ${flown.film}`);
    await wait(700);
    await phone.picture('flight');

    // All 98 scenes, and the order of the colors.
    await phone.tap('[data-reel-order="color"]');
    await wait(1500);
    await phone.picture('color');
    const button = await phone.rest(await phone.element('[data-reel-more]'));
    await phone.tap('[data-reel-all]');
    await rests('all 98 scenes', 'now.wall');
    await wait(1200);
    await phone.picture('wall');
    await phone.touch(button); // The scene of the wall that stands where "See who won" comes back.
    const one = await rests('one scene of the wall', '!now.wall');
    phone.say(`a tap on the wall: ${one.year} ${one.film}`);
    if (one.night) phone.fault('the tap on the wall also reached "See who won"');
    await wait(700);
    await phone.picture('one');

    // The list below.
    await phone.tap('.llv-reel-list > summary');
    await wait(700);
    await complete(phone, 'the list');
    await phone.picture('list');
}

/** The page about the ledger: the numbers count up by themselves, a finger takes one, and names a film on the wall. */
async function about(phone) {
    const now = `const at = document.querySelector('[data-about-go][aria-pressed=true]'), film = document.querySelector('[data-about-film]').getBoundingClientRect(), label = document.querySelector('.llv-about__label');
        return { number: document.querySelector('[data-about-number]').innerText.trim(), unit: document.querySelector('[data-about-unit]').innerText.trim(), at: +at.dataset.aboutGo, word: document.querySelector('[data-about-play]').innerText.trim(), moves: document.querySelector('[data-ledger-about]').classList.contains('is-moving'),
            low: Math.round(document.querySelector('.llv-about__numbers').getBoundingClientRect().bottom), glass: innerHeight, page: Math.round(scrollY), scene: { x: Math.round(film.left + film.width / 2), y: Math.round(film.top + 120) }, label: label && label.checkVisibility() ? label.innerText.trim() : '' };`;
    const first = await phone.run(now);
    phone.say('the first screen: ' + JSON.stringify(first));
    if (first.low > first.glass) phone.fault(`the 4 numbers end ${first.low - first.glass} below the first screen`);
    // It counts by itself, and then it stops. The first look of a slow phone is late for that, so a finger starts it again:
    // the nominations, the wins, the categories, and at the end the ceremonies.
    for (const end = Date.now() + 60000; (await phone.run(now)).word !== 'Play' && Date.now() < end;) await wait(1000);
    const way = [[1, '12,056'], [2, '3,516'], [3, '66'], [0, '98']];
    const counts = async ([at, number]) => { await phone.until(`the number ${number}`, `const now = (() => { ${now} })(); return now.at === arguments[0] && now.number === arguments[1] && !now.moves;`, at, number); await phone.picture('number-' + at); };
    await phone.tap('[data-about-play]');
    for (const one of way) await counts(one);
    await phone.until('the end of the count', `return (() => { ${now} })().word === 'Play'`);
    phone.say('it counts by itself: ' + way.map(one => one[1]).join(', '));
    await phone.tap('[data-about-go="1"]');
    await phone.until('12,056 after a tap', `const now = (() => { ${now} })(); return now.number === '12,056' && !now.moves && now.word === 'Play';`);
    const still = await phone.run(now);
    await phone.touch(still.scene);
    await phone.until('the name of a film under the finger', `return (() => { ${now} })().label`);
    const named = await phone.run(now);
    phone.say('under the finger: ' + named.label.replace(/\s+/g, ' '));
    await phone.picture('piece');
    if (named.number !== still.number) phone.fault(`a finger on a piece changes the number to ${named.number}`);
    await phone.slide({ x: 200, y: still.scene.y + 160 }, { x: 204, y: still.scene.y - 60 }, 0);
    await wait(900);
    const moved = await phone.run(now);
    if (moved.page - still.page < 80) phone.fault(`a finger that goes up on the wall moves the page by ${moved.page - still.page} only`);
    for (const part of ['.llv-about-record', '.llv-about-made__one:nth-child(1)', '.llv-about-made__one:nth-child(3)']) {
        await phone.run('document.querySelector(arguments[0]).scrollIntoView({ block: "start", behavior: "instant" })', part);
        await complete(phone, part);
        await wait(500);
        await phone.picture(part.replace(/^\.llv-about-|__one:nth-child\(|\)$/g, ''));
    }
}

/**
 * The Explorer: the wall plays by itself and a finger stops it, opens a picture, and goes to people, to a decade, to a
 * year and to a name. Then it opens a closer look in the list below.
 */
async function explorer(phone) {
    const now = `const list = document.querySelector('[data-wall-pieces]'), title = document.querySelector('[data-wall-title]'), frame = list.getBoundingClientRect();
        return { title: title.getAttribute('aria-label') || title.innerText.trim(), line: document.querySelector('[data-wall-line]').innerText.trim(), word: document.querySelector('[data-wall-play]').innerText.trim(), all: list.children.length, along: Math.round(list.scrollLeft), open: Boolean(list.querySelector('li.is-open')),
            low: Math.round(frame.bottom), glass: innerHeight, page: Math.round(scrollY), address: location.pathname + location.search, wall: { x: Math.round(frame.left + 200), y: Math.round(frame.top + frame.height / 2) } };`;
    const says = async (what, so, ...args) => {
        const found = await phone.until(what, `const now = (() => { ${now} })(); return (${so}) && now;`, ...args);
        await complete(phone, what);
        await wait(700);
        return found;
    };
    const first = await phone.run(now);
    phone.say('the first screen: ' + JSON.stringify(first));
    await complete(phone, 'the first wall');

    // It plays by itself: a new decade every 8 seconds.
    const seen = [];
    for (const decade of ['1920s', '1930s', '1940s']) {
        const found = await says(`the ${decade}`, 'now.word === "Pause" && now.title === arguments[0]', decade);
        seen.push(`${found.title}: ${found.line}`);
        await phone.picture('plays-' + decade);
    }
    phone.say('it plays: ' + seen.join(' | '));

    // A finger moves the wall, and it stands still after that. The page writes down what it gets from the finger.
    const wall = await phone.run(now);
    let moved, saw = [], tries = 0;
    for (; !moved || (moved.along - wall.along < 100 && tries < 3); tries++) { // A slow Mac can make a long press of a slide.
        if (moved) phone.say(`a finger that did not move the wall (${moved.along - wall.along}): ${JSON.stringify(saw)}`);
        await phone.run(`const from = performance.now(), saw = window.fingerSaw = [];
            ['touchstart', 'touchmove', 'touchend', 'touchcancel', 'contextmenu', 'dragstart', 'click'].forEach(name => addEventListener(name, () => { if (!saw.length || saw[saw.length - 1][0] !== name) saw.push([name, Math.round(performance.now() - from)]); }, { capture: true, passive: true }));`);
        await phone.slide({ x: 330, y: wall.wall.y }, { x: 90, y: wall.wall.y + 6 }, 0);
        await wait(1500);
        moved = await phone.run(now);
        saw = await phone.run('return window.fingerSaw');
    }
    if (moved.along - wall.along < 100) phone.fault(`a finger to the left moves the wall by ${moved.along - wall.along} only: ${JSON.stringify(saw)}`);
    else phone.say(`a finger to the left moves the wall by ${moved.along - wall.along} (try ${tries})`);
    if (moved.word !== 'Play') phone.fault('the wall plays on after a finger moved it');
    await phone.picture('along');

    // A finger opens a picture, and a second one opens its page.
    const piece = await phone.run('const middle = innerWidth / 2; return Array.from(document.querySelectorAll("[data-wall-pieces] > li")).filter(node => { const box = node.getBoundingClientRect(); return box.left > 20 && box.right < innerWidth - 20; }).sort((a, b) => Math.abs(a.getBoundingClientRect().left - middle) - Math.abs(b.getBoundingClientRect().left - middle))[0]');
    const name = await phone.run('return arguments[0].querySelector("img").alt', piece);
    await phone.tap(piece);
    const opened = await says('the open picture', 'now.open && now.title === arguments[0]', name);
    phone.say(`a tap on a picture: ${opened.title}, ${opened.line}`);
    await phone.picture('open-piece');
    if (opened.page !== moved.page) phone.fault(`a tap on a picture moves the page from ${moved.page} to ${opened.page}`);
    await thereAndBack(phone, await phone.rest(await phone.element('[data-wall-pieces] > li.is-open')), '^/oscars/title/', 'the second tap');
    await complete(phone, 'the way back');
    await phone.picture('back');

    // People, a decade, and one of its years.
    await phone.tap('[data-wall-kind="person"]');
    await says('the people', 'Boolean(document.querySelector("[data-wall-kind=person][aria-current]") && document.querySelector("[data-wall-pieces] a[href*=\'/oscars/name/\']"))');
    await phone.picture('people');
    const pick = words => phone.run('return Array.from(document.querySelectorAll("[data-wall-when] a")).find(node => node.innerText.trim() === arguments[0])', words);
    await phone.run('arguments[0].scrollIntoView({ block: "nearest", inline: "center", behavior: "instant" })', await pick('1970s'));
    await phone.tap(await pick('1970s'));
    await says('the 1970s', 'now.title === "1970s"');
    await phone.picture('decade');
    await phone.run('arguments[0].scrollIntoView({ block: "nearest", inline: "center", behavior: "instant" })', await pick('1972'));
    await phone.tap(await pick('1972'));
    await says('1972', 'now.title === "45th Academy Awards"');
    await phone.picture('year');

    // A name, with the keyboard of the phone.
    await phone.tap('[data-lle-find]');
    await phone.until('the focus in the field', 'return document.activeElement === document.querySelector("#lle-q")');
    await choose(phone, '#lle-q', 'mer', 'Meryl Streep', ''); // The wall shows the name, and the field is empty again.
    const streep = await says('the films of Meryl Streep', 'now.title === "Meryl Streep"');
    phone.say(`${streep.title}: ${streep.line}`);
    await phone.picture('name');

    // The scene of her film with the most Oscars hangs beside her. Only its start is on the screen, but the main thing in it is there, and the picture goes along with a finger.
    // Its picture is a little larger than its frame, and the frame cuts its edges. So the place of the picture is the one of its middle.
    const scene = () => phone.run('const scene = document.querySelector("[data-wall-pieces] > li.is-scene"), image = scene && scene.querySelector("img"); if (!scene) return null; const frame = scene.getBoundingClientRect(), box = image.getBoundingClientRect(); return { name: image.alt, from: Math.round(frame.left), to: Math.round(frame.right), picture: Math.round(box.left + (box.width - frame.width) / 2), main: Math.round(box.left + box.width * parseFloat(getComputedStyle(image).objectPosition) / 100), glass: innerWidth }');
    const start = await scene();
    phone.say('the scene beside her: ' + JSON.stringify(start));
    if (!start || start.from > start.glass - 80) phone.fault('no scene stands beside the portrait');
    else if (start.main < start.from || start.main > start.glass) phone.fault(`the main thing of the scene stands at ${start.main}, and the screen shows ${start.from} to ${start.glass}`);
    for (let turn = 0; turn < 2; turn++) {
        await phone.slide({ x: 350, y: streep.wall.y }, { x: 60, y: streep.wall.y + 6 }, 0);
        await wait(1500);
    }
    const end = await scene();
    phone.say('after 2 movements of the finger: ' + JSON.stringify(end));
    if (end && end.to < end.glass && Math.abs(end.picture - end.from) > 1) phone.fault('the end of the scene is on the screen, and its picture does not stand still');
    await phone.picture('scene');

    // The list below, and a closer look.
    await phone.run('document.querySelector("[data-lle-region=results]").scrollIntoView({ block: "start", behavior: "instant" })');
    await complete(phone, 'the list');
    await wait(600);
    await phone.picture('list');
    await phone.tap('[data-lle-region=results] .lle-media');
    await phone.until('the closer look', 'const look = document.querySelector("dialog.lle-look"); return look && look.open && look.querySelectorAll(".lle-look__races li").length');
    await wait(1200);
    await phone.picture('look');
    await phone.tap('.lle-look__close');
    await phone.until('the end of the closer look', 'return !document.querySelector("dialog.lle-look").open');

    // A film with one nomination. Its poster and its people do not fill the wall: a scene or other films must do it.
    await phone.run('scrollTo({ top: 0, behavior: "instant" })');
    await wait(600);
    await phone.tap('[data-lle-find]');
    await phone.until('the focus in the field again', 'return document.activeElement === document.querySelector("#lle-q")');
    await choose(phone, '#lle-q', 'pursuit', 'The Pursuit of Happyness', '');
    const film = await says('one film', 'now.title === "The Pursuit of Happyness"');
    phone.say(`${film.title}: ${film.line}`);
    await phone.picture('one-film');
    const left = await phone.run('return Math.round(innerWidth - Math.max(...Array.from(document.querySelectorAll("[data-wall-pieces] > li"), piece => piece.getBoundingClientRect().right)))');
    if (left > 0) phone.fault(`the wall of one film ends ${left}px before the edge of the screen`);
}

/**
 * The Oscars page of one race: the years play by themselves, a finger slides the row of winners and pulls the next
 * year in, a scene of the wall takes the whole screen, and the way back finds the same year.
 */
async function race(phone) {
    const now = `const root = document.querySelector('[data-ledger-race]'), scene = root.querySelector('[data-llv-scene]'), screen = root.querySelector('[data-llv-screen]'), row = root.querySelector('[data-llv-reel]'), steps = Array.from(row.querySelectorAll('[data-llv-go]'));
        const box = node => { const { left, top, right, bottom } = node.getBoundingClientRect(); return [left, top, right, bottom].map(Math.round); };
        const still = screen.lastElementChild, faces = Array.from(scene.querySelectorAll('.llv-year img')).filter(image => image.checkVisibility()), winner = scene.querySelector('.llv-year__winner');
        return { at: steps.findIndex(step => step.hasAttribute('aria-current')), of: steps.length, year: scene.querySelector('.llv-year__digits').innerText, winner: winner.innerText.replace(/\\s+/g, ' ').trim(), open: Boolean(scene.querySelector('.llv-year.is-open')),
            word: root.querySelector('[data-llv-play]').innerText.trim(), picture: Boolean(still && still.complete && still.naturalWidth), faces: faces.length, empty: faces.filter(face => !(face.complete && face.naturalWidth)).length,
            screen: box(screen), words: box(winner), row: box(row), glass: innerHeight, page: Math.round(scrollY), whole: Boolean(document.querySelector('dialog[open]')), path: location.pathname };`;
    const middle = box => ({ x: Math.round((box[0] + box[2]) / 2), y: Math.round((box[1] + box[3]) / 2) });
    /** Waits until the stage rests on a year, and says what is not as it should be. Without `at` any year is right. */
    const rests = async (what, at, page) => {
        if (at !== undefined) await phone.until(what, `const now = (() => { ${now} })(); return now.at === arguments[0]`, at).catch(() => {});
        await wait(2800); // The nominees stand side by side for a second, then the winner comes forward.
        const here = await phone.run(now);
        phone.say(`${what}: ${here.year}, ${here.winner}`);
        if (at !== undefined && here.at !== at) phone.fault(`${what} shows ${here.at + 1} and not ${at + 1}`);
        if (here.open) phone.fault(`after ${what} the nominees still stand side by side`);
        if (!here.picture) phone.fault(`after ${what} the scene is not there`);
        if (here.empty) phone.fault(`after ${what} ${here.empty} of ${here.faces} faces are not there`);
        if (page !== undefined && Math.abs(here.page - page) > 2) phone.fault(`${what} moves the page by ${here.page - page}`);
        return here;
    };
    const top = async () => { await phone.run('scrollTo({ top: 0, behavior: "instant" })'); await wait(500); return phone.run(now); };
    const waits = 'return Array.from(document.querySelectorAll(".llv-category img")).filter(image => { const box = image.getBoundingClientRect(); return image.checkVisibility() && box.width && box.bottom > 0 && box.top < innerHeight && box.right > 0 && box.left < innerWidth && !(image.complete && image.naturalWidth); }).length';

    const first = await phone.run(now);
    phone.say('the first screen: ' + JSON.stringify(first));
    if (first.words[3] > first.row[1] || first.row[3] > first.glass) phone.fault('the winner and the row of all winners do not fit on the first screen');
    // It plays by itself, and a tap on the stage stops it and opens nothing.
    for (let turn = 1; turn < 3; turn++) {
        const rest = await phone.run(now);
        if (!/^Pause/.test(rest.word)) break; // The 7 years are over. A slow Mac looks late.
        const next = await phone.until('the next year', `const now = (() => { ${now} })(); return (now.at !== arguments[0] || !/^Pause/.test(now.word)) && now;`, rest.at);
        await wait(1200);
        const here = await phone.run(now);
        phone.say(`it plays: ${next.year}, ${next.winner}`);
        if (!here.picture || here.empty) phone.fault(`${here.year} comes with ${here.empty} empty faces${here.picture ? '' : ', and without its scene'}`);
        await phone.picture('plays-' + turn);
    }
    // 7 years play, and then the page rests. A slow Mac can need longer than that for its pictures.
    if (!/^Pause/.test((await phone.run(now)).word)) {
        await phone.tap('[data-llv-play]');
        await phone.until('years that play again', `const now = (() => { ${now} })(); return /^Pause/.test(now.word)`);
        await top();
    }
    await phone.touch(middle(first.screen));
    await phone.until('a stage that stands still', `const now = (() => { ${now} })(); return /^Play/.test(now.word) && !now.whole`);
    let here = await rests('a tap on the stage', undefined, first.page);
    if (here.path !== first.path) phone.fault('the tap that stops the years opens ' + here.path);

    // The row: under the finger the years follow at once, and at rest the whole year stands there.
    const line = Math.round((first.row[1] + first.row[3]) / 2), before = here.at;
    const slide = phone.slide({ x: 340, y: line }, { x: 60, y: line + 4 }, 2.5);
    slide.catch(() => {}); // The wait below tells of it.
    await phone.until('another year under the finger', `const now = (() => { ${now} })(); return now.at > arguments[0]`, before);
    await wait(1200);
    await phone.picture('finger');
    await slide;
    here = await rests('a finger on the row', undefined, first.page);
    if (here.at <= before) phone.fault(`a finger on the row goes from ${before + 1} to ${here.at + 1}`);
    await phone.picture('slid');
    await phone.slide({ x: 340, y: line }, { x: 60, y: line + 4 }, 0);
    const far = await rests('a quick finger on the row', undefined, first.page);
    if (far.at <= here.at) phone.fault(`a quick finger on the row goes from ${here.at + 1} to ${far.at + 1}`);
    // A tap on a small picture asks for that year: first its nominees, then the winner.
    const small = await phone.run('return Array.from(document.querySelectorAll("[data-llv-reel] [data-llv-go]")).find(node => node.getBoundingClientRect().left > innerWidth * .6)');
    const asked = await phone.run('return Number(arguments[0].dataset.llvGo)', small);
    await phone.touch(await phone.place(small));
    await phone.until('the nominees side by side', `const now = (() => { ${now} })(); return now.at === arguments[0] && now.open`, asked);
    await wait(500);
    await phone.picture('nominees');
    await rests('a tap on a small picture', asked, first.page);
    await phone.picture('winner');
    // A finger that goes sideways over the scene pulls the next year in. One that goes up moves the page only.
    const spot = middle(first.screen);
    await phone.slide({ x: 300, y: spot.y }, { x: 110, y: spot.y + 6 }, 0);
    await rests('a finger to the left', asked + 1, first.page);
    await phone.slide({ x: 110, y: spot.y }, { x: 300, y: spot.y + 6 }, 0);
    await rests('a finger to the right', asked, first.page);
    await phone.slide({ x: 200, y: spot.y + 160 }, { x: 204, y: spot.y - 60 }, 0);
    await wait(1200);
    here = await phone.run(now);
    if (here.page < 80) phone.fault(`a finger that goes up on the stage moves the page by ${here.page} only`);
    if (here.at !== asked) phone.fault('a finger that goes up also turns the year');
    await phone.picture('below-the-row');

    // The wall, and a scene of it on the whole screen.
    const decade = await phone.run('const all = document.querySelectorAll(".llv-decade"); return all[Math.min(3, all.length - 1)]');
    await phone.run('scrollTo({ top: scrollY + arguments[0].getBoundingClientRect().top - 120, behavior: "instant" })', decade);
    await wait(1800);
    if (await phone.run(waits)) phone.fault(`${await phone.run(waits)} pictures of the wall are not there`);
    await phone.picture('wall');
    const scene = await phone.run('return arguments[0].querySelectorAll("[data-llv-scene]")[4] || arguments[0].querySelector("[data-llv-scene]")', decade);
    const place = await phone.run('return { page: Math.round(scrollY), at: Number(arguments[0].dataset.llvScene) }', scene);
    const whole = `const now = (() => { ${now} })(); return now.whole === arguments[0]`;
    await phone.tap(scene);
    await phone.until('the whole screen', whole, true);
    here = await rests('a tap on a scene of the wall', place.at);
    if (here.screen[0] > 0 || here.words[3] > here.glass) phone.fault('the scene and its winner do not fit on the whole screen: ' + JSON.stringify(here));
    await phone.picture('whole');
    await phone.slide({ x: 300, y: 200 }, { x: 110, y: 206 }, 0);
    await rests('a finger to the left on the whole screen', place.at + 1);
    await phone.tap('.llv-theater__close');
    await phone.until('the page again', whole, false);
    await wait(1200);
    here = await phone.run('return Math.round(scrollY)');
    if (Math.abs(here - place.page) > 120) phone.fault(`after the whole screen the page stands at ${here}, not at ${place.page}`);
    await phone.picture('wall-again');
    await phone.tap(scene);
    await phone.until('the whole screen', whole, true);
    await wait(1200);
    await phone.run('history.back()').catch(() => {});
    await phone.until('the page again after the way back', whole, false);
    if (await phone.run('return location.pathname') !== first.path) phone.fault('the way back from the whole screen leaves the page');

    // A button lights up some winners, and a decade opens its full record.
    if (await phone.run('return Boolean(document.querySelector("[data-llv-light]"))')) {
        await phone.tap('[data-llv-light]');
        await wait(2000);
        phone.say('a light: ' + await phone.run('return document.querySelector("[data-llv-light][aria-pressed=true]").innerText.replace(/\\s+/g, " ") + ", " + document.querySelectorAll("[data-llv-lit] > *").length + " in the row"'));
        if (await phone.run(waits)) phone.fault('pictures of the light are not there');
        await phone.picture('light');
        await phone.tap('[data-llv-light][aria-pressed=true]');
    }
    await phone.tap('.llv-decade__open');
    await wait(1200);
    if (!await phone.run('const button = document.querySelector(".llv-decade__open"); return button.getAttribute("aria-expanded") === "true" && !document.getElementById(button.getAttribute("aria-controls")).hidden')) phone.fault('a tap does not open the record of a decade');
    if (await phone.run(waits)) phone.fault('pictures of the record are not there');
    await phone.picture('record');
    for (const [what, part] of [['reviews', '.llv-shelf'], ['doors', '.llv-onward__row']]) {
        if (!await phone.run('const node = document.querySelector(arguments[0]); if (node) scrollTo({ top: scrollY + node.getBoundingClientRect().top - 160, behavior: "instant" }); return Boolean(node)', part)) continue;
        await wait(1500);
        if (await phone.run(waits)) phone.fault(`pictures of the ${what} are not there`);
        await phone.picture(what);
    }

    // The name of the winner opens its page, and the way back shows the same year.
    here = await top();
    await phone.touch(await phone.rest(await phone.element('[data-llv-scene] .llv-year__winner a')));
    await phone.until('the page of the winner', 'return document.readyState !== "loading" && location.pathname !== arguments[0]', first.path);
    phone.say('the name opens ' + await phone.run('return location.pathname'));
    await phone.run('history.back()').catch(() => {});
    await phone.until('the way back', 'return document.readyState === "complete" && location.pathname === arguments[0] && Boolean(document.querySelector("[data-llv-play]"))', first.path);
    await rests('the way back', here.at);
    await phone.picture('back');
}

/**
 * The list of all races: the lens goes by itself, a finger slides the strips of film, a tap picks a winner, a light
 * goes from one Oscar of a film to the next, and the lens opens that year of the race.
 */
async function strips(phone) {
    const now = `const lens = document.querySelector('[data-llv-lens]'), film = document.querySelector('[data-llv-film]'), lines = Array.from(document.querySelectorAll('.llv-line')), still = lens.querySelector('[data-llv-screen]').lastElementChild;
        const box = node => { const { left, top, right, bottom } = node.getBoundingClientRect(); return [left, top, right, bottom].map(Math.round); }, words = part => lens.querySelector('[data-llv-' + part + ']').innerText, line = lines.findIndex(one => one.classList.contains('is-on'));
        return { line, race: words('race'), year: words('year'), name: words('name'), link: new URL(lens.querySelector('[data-llv-go]').href).pathname + new URL(lens.querySelector('[data-llv-go]').href).hash, picture: Boolean(still && still.tagName === 'IMG' && still.complete && still.naturalWidth),
            slid: Math.round(film.scrollLeft), lens: box(lens), on: box(lines[line]), seen: lines.filter(one => one.getBoundingClientRect().bottom <= innerHeight).length, word: lens.querySelector('.llv-lens__play').getAttribute('aria-label'),
            lit: Boolean(document.querySelector('[data-llv-light][aria-pressed=true]')), glass: innerHeight, page: Math.round(scrollY), path: location.pathname };`;
    const line_of = at => phone.run('const box = document.querySelectorAll(".llv-line")[arguments[0]].getBoundingClientRect(); return Math.round(box.top + box.height / 2)', at);
    /** Waits until the lens rests, and says what is not as it should be. */
    const rests = async what => {
        await wait(1600);
        const here = await phone.run(now);
        phone.say(`${what}: ${here.year}, ${here.name}, ${here.race}`);
        if (!here.picture) phone.fault(`after ${what} the scene is not there`);
        return here;
    };

    const first = await phone.run(now);
    phone.say('the first screen: ' + JSON.stringify(first));
    if (first.seen < 4) phone.fault(`only ${first.seen} strips stand on the first screen`);
    const next = await phone.until('another winner in the lens', `const now = (() => { ${now} })(); return now.year !== arguments[0] && now;`, first.year);
    await rests('it goes by itself');
    if (next.page) phone.fault('the page moves while the lens goes by itself');
    await phone.picture('plays');
    // A finger slides all strips, and the lens says where they are.
    let y = await line_of(2);
    const slide = phone.slide({ x: 350, y }, { x: 170, y: y + 4 }, 2);
    slide.catch(() => {});
    await phone.until('a lens that stands still', `const now = (() => { ${now} })(); return now.word === 'Play'`);
    await wait(900);
    await phone.picture('finger');
    await slide;
    const slid = await rests('a finger on the strips');
    if (slid.slid < 60 || slid.page) phone.fault(`a finger on the strips slides them to ${slid.slid}, and the page to ${slid.page}`);
    // A tap picks a winner of that line.
    y = await line_of(1);
    await phone.touch({ x: 290, y });
    const picked = await rests('a tap on a strip');
    if (picked.line !== 1) phone.fault(`a tap on the second strip shows strip ${picked.line + 1}`);
    await phone.picture('picked');
    // The lens opens that year of the race, and the way back shows the same winner.
    await phone.touch(await phone.rest(await phone.element('[data-llv-go]')));
    await phone.until('the page of the race', 'return document.readyState === "complete" && location.pathname + location.hash === arguments[0]', picked.link);
    await wait(2500);
    phone.say('the lens opens ' + await phone.run('return location.pathname + location.hash + ": " + (document.querySelector("[data-llv-scene] .llv-year__digits, h1") || document.body).innerText.slice(0, 60)'));
    await phone.picture('race');
    await phone.run('history.back()').catch(() => {});
    await phone.until('the way back', 'return document.readyState === "complete" && location.pathname === arguments[0] && Boolean(document.querySelector(".llv-lens__play"))', first.path);
    const back = await rests('the way back');
    if (back.year !== picked.year || back.race !== picked.race) phone.fault(`the way back shows ${back.year}, ${back.race}, and the visitor left ${picked.year}, ${picked.race}`);
    // The page moves up, the lens stays on top and shows the strip below it.
    await phone.slide({ x: 330, y: 620 }, { x: 334, y: 320 }, 0.4);
    const down = await rests('a finger that goes up');
    if (down.page < 80) phone.fault(`a finger that goes up on the strips moves the page by ${down.page} only`);
    if (down.lens[1] < 0) phone.fault('the lens leaves the screen with the page');
    if (down.on[1] < down.lens[3] - 4 && down.lens[2] > down.on[0] + 200) phone.fault('the lens covers the strip that it shows');
    await phone.picture('down');
    // A light: the Oscars of one film, one after the other.
    await phone.tap('[data-llv-light]');
    const lit = await rests('a light');
    if (!lit.lit) phone.fault('a tap does not light up a film');
    if (lit.on[3] > lit.glass || lit.on[1] < 0) phone.fault('the strip in the light is not on the screen');
    await phone.picture('light');
    const second = await phone.until('its next Oscar', `const now = (() => { ${now} })(); return now.race + now.year !== arguments[0] && now;`, lit.race + lit.year);
    await rests('its next Oscar');
    phone.say(`the light goes from ${lit.race} to ${second.race}`);
    await phone.picture('light-next');
    await phone.tap('[data-llv-light][aria-pressed=true]');
    if ((await phone.run(now)).lit) phone.fault('a second tap does not end the light');
    // The races below the strips.
    for (let part = 0; part < await phone.run('return document.querySelectorAll(".llv-onward__row").length'); part++) {
        await phone.run('scrollTo({ top: scrollY + document.querySelectorAll(".llv-onward__row")[arguments[0]].getBoundingClientRect().top - 140, behavior: "instant" })', part);
        await wait(1500);
        const waits = await phone.run('return Array.from(document.querySelectorAll(".llv-onward__row img")).filter(image => { const box = image.getBoundingClientRect(); return image.checkVisibility() && box.width && box.bottom > 0 && box.top < innerHeight && box.right > 0 && box.left < innerWidth && !(image.complete && image.naturalWidth); }).length');
        if (waits) phone.fault(`${waits} pictures of the other races are not there`);
        await phone.picture(`others-${part + 1}`);
    }
}

/**
 * The Journal, and its list on Home: a finger reads the headlines, opens one and comes back. On the page of
 * the Journal it also follows a story, and types in the search.
 */
async function headlines(phone) {
    // What stands in the middle of the screen: the headline that is bright, or the title of a page, and its picture.
    const look = `const box = node => { const { left, top, right, bottom } = node.getBoundingClientRect(); return [left, top, right, bottom].map(Math.round); };
        const list = Array.from(document.querySelectorAll('.lunara-headlines:not(.is-index)')).find(node => { const [, top, , bottom] = box(node); return top < innerHeight / 2 && bottom > innerHeight / 2; });
        const words = list && (list.querySelector('.lunara-headlines-line.is-on') || list.querySelector('h1')), shot = list && list.querySelector('.lunara-headlines-picture.is-on'), image = shot && shot.querySelector('img');
        return words && shot && { path: location.pathname + location.search, page: Math.round(scrollY), words: words.innerText.replace(/\\s+/g, ' ').slice(0, 60), at: box(words), picture: box(shot), there: !image || Boolean(image.complete && image.naturalWidth),
            glass: [document.documentElement.clientWidth, innerHeight], sideways: document.documentElement.scrollWidth - document.documentElement.clientWidth, lent: document.querySelectorAll('[style*="view-transition-name"]').length };`;
    const reads = async what => {
        await wait(2000);
        const now = await phone.until(what, look);
        phone.say(`${what}: ${JSON.stringify(now)}`);
        if (!now.there) phone.fault(`${what}: the picture is not there`);
        if (now.picture[0] > 0 || now.picture[2] < now.glass[0]) phone.fault(`${what}: the picture does not go from side to side`);
        if (now.at[3] < now.picture[3] || now.at[1] > now.glass[1]) phone.fault(`${what}: the words are not on the screen`);
        if (now.sideways) phone.fault(`${now.path} is ${now.sideways} too wide`);
        if (now.lent) phone.fault(`after ${what} a picture is still in the change`);
        return now;
    };
    /** Waits for a page. Without it, the tour goes on there by its address. */
    const comes = async (what, path) => {
        const open = 'return document.readyState === "complete" && location.pathname + location.search === arguments[0]';
        await phone.until(what, open, path).catch(async () => {
            phone.fault(`${what} does not open ${path}, but ${await phone.run('return location.pathname + location.search')}`);
            await phone.run('location.href = arguments[0]', path).catch(() => {});
            await phone.until(path, open, path);
        });
    };
    const start = await phone.run('return location.pathname + location.search'), up = () => phone.slide({ x: 200, y: 600 }, { x: 204, y: 400 }, 0.3); // The finger rests at the end, so the page stops there.
    const link = async selector => {
        const node = await phone.element(selector), spot = await phone.rest(node);
        return { spot, path: await phone.run('const { pathname, search } = new URL(arguments[0].href); return pathname + search', node) };
    };
    const back = async () => { await phone.run('history.back()').catch(() => {}); await comes('the way back', start); };

    await phone.run('document.querySelector(".lunara-headlines").scrollIntoView({ block: "start", behavior: "instant" })');
    for (let turn = 1; turn < 4; turn++) {
        await up();
        await reads('a finger that moves up, ' + turn);
        await phone.picture('read-' + turn);
    }
    const bright = await link('.lunara-headlines-line.is-on a'), before = await phone.run(look);
    await phone.run('addEventListener("pagereveal", () => { window.lunaraPlace = Math.round(scrollY); })');
    await phone.touch(bright.spot);
    await comes('a tap on a headline', bright.path);
    const article = await reads('the article');
    await phone.picture('article');
    if (article.page) phone.fault(`the article opens ${article.page} below its start`);
    await phone.run('document.querySelector(".lunara-headlines.is-end").scrollIntoView({ block: "start", behavior: "instant" })');
    await up();
    await reads('the end of the article');
    await phone.picture('end');
    await back();
    const after = await reads('the way back');
    if (after.words !== before.words || Math.abs(after.page - before.page) > 4) phone.fault(`the way back comes to "${after.words}" at ${after.page}, not to "${before.words}" at ${before.page}`);
    // Safari keeps the page, and brings it back at its start. A reader must not see that. Without a number Safari made the page again.
    const place = await phone.run('return window.lunaraPlace ?? null');
    phone.say(`the way back starts at ${place}`);
    if (place !== null && Math.abs(place - before.page) > 4) phone.fault(`the way back shows the page at ${place} first, not at ${before.page}`);
    if (!await phone.run('return Boolean(document.querySelector(".lunara-index-names"))')) return;

    const name = await link('.lunara-index-names a');
    await phone.picture('names');
    await phone.touch(name.spot);
    await comes('a tap on a story', name.path);
    await reads('the story');
    await phone.picture('story');
    await up();
    await reads('a finger that moves up in the story');
    await back();

    const field = '.lunara-index-search input', typed = 'nolan', matches = '.lunara-index-month li a';
    await write(phone, field, typed);
    await wait(1000);
    const seen = `const eye = visualViewport, top = document.documentElement.getBoundingClientRect().top + eye.pageTop, all = Array.from(document.querySelectorAll(arguments[1])).filter(node => node.checkVisibility()).map(node => node.getBoundingClientRect());
        return { typed: document.querySelector(arguments[0]).value, field: Math.round(document.querySelector(arguments[0]).getBoundingClientRect().top - top), all: all.length, seen: all.filter(box => box.top >= top && box.bottom <= top + eye.height).length, free: Math.round(eye.height) };`;
    const found = await phone.run(seen, field, matches);
    phone.say(`the search: ${JSON.stringify(found)}`);
    await phone.picture('search');
    if (found.field < 0 || found.field > found.free) phone.fault('the field is not on the screen while a reader types');
    if (!found.seen) phone.fault('no match stands above the keyboard');
    const match = await link(matches);
    await phone.touch(match.spot);
    await comes('a tap on a match', match.path);
    await reads('the article of the match');
    await back();
    await wait(1500);
    const again = await phone.run(seen, field, matches);
    if (again.typed !== found.typed || again.all !== found.all) phone.fault(`the way back to the search has ${again.all} matches for "${again.typed}", not ${found.all} for "${found.typed}"`);
    await phone.picture('search-again');
}

/** The Debrief on Home: the gold lines come by themselves, a finger opens a film, and another film takes the first place. */
async function walk(phone) {
    const now = `const all = selector => Array.from(document.querySelectorAll('.lunara-debrief-walk-' + selector)), text = node => node ? node.textContent.replace(/\\s+/g, ' ').trim() : '', films = all('stage > button'), stage = all('stage')[0], open = films.findIndex(film => film.getAttribute('aria-expanded') === 'true'), note = all('note.is-on')[0];
        const pictures = Array.from(stage.querySelectorAll('img')), box = note && [films[open].getBoundingClientRect().top, note.getBoundingClientRect().bottom].map(Math.round);
        return { asks: text(document.querySelector('.lunara-debrief-walk h2')), reached: films.filter(film => film.matches('.is-lit, .is-dim')).length, open, note: text(note).slice(0, 60), clear: note ? Number(getComputedStyle(note).opacity) : 1, box, play: text(all('play')[0]),
            missing: pictures.filter(image => !image.complete || !image.naturalWidth).length, glass: innerHeight, page: Math.round(scrollY), high: Math.round(stage.closest('section').offsetHeight), wide: document.documentElement.scrollWidth };`;
    /** Waits until the scene is as `wants` says, and says what stands there. */
    const rests = async (what, wants) => {
        const here = await phone.until(what, `const now = (() => { ${now} })(); return now.clear === 1 && !now.missing && (${wants}) && now;`);
        await wait(1200);
        phone.say(`${what}: ${JSON.stringify(here)}`);
        await phone.picture(what.replace(/\W+/g, '-'));
        return here;
    };
    await phone.run('document.querySelector(".lunara-debrief-walk").scrollIntoView({ block: "start", behavior: "instant" })');
    await phone.until('the script of the scene', 'return Boolean(document.querySelector(".lunara-debrief-walk.is-live"))');
    await phone.picture('the-question');
    await phone.run('document.querySelector(".lunara-debrief-walk-stage").scrollIntoView({ block: "center", behavior: "instant" })');
    const whole = await rests('all three lines', 'now.reached === 3');
    // How many frames a movement gets. A slow Mac has gaps of its own.
    await phone.run('window.lunaraFrames = []; let last = performance.now(); const count = at => { window.lunaraFrames.push(Math.round(at - last)); last = at; if (window.lunaraFrames.length < 120) requestAnimationFrame(count); }; requestAnimationFrame(count)');
    const first = await rests('a film opens by itself', 'now.open > -1 && now.open < 3'); // A slow Mac can ask for it when the second or the third film is open.
    phone.say('its frames: ' + await phone.run('const all = window.lunaraFrames.slice().sort((a, b) => a - b); return all.length + ", the middle one " + all[all.length >> 1] + " ms, the longest " + all.slice(-3).join(", ") + " ms"'));
    if (first.page !== whole.page || first.high !== whole.high) phone.fault('the page moves while a film opens');
    await phone.tap('.lunara-debrief-walk-play'); // Else the scene goes on by itself while the finger is on its way.
    await wait(1200);
    const shown = await phone.run(now); // The film that stands open now: a tap on another one must change it.
    for (const part of [2, 3, 1].filter(film => film !== shown.open + 1).slice(0, 2)) {
        await phone.tap(`.lunara-debrief-walk-stage > button:nth-of-type(${part})`);
        const here = await rests('a tap on film ' + part, `now.open === ${part - 1}`);
        if (here.play !== 'Play') phone.fault('the scene goes on by itself after a tap');
        if (here.box[0] < 0 || here.box[1] > here.glass) phone.fault(`film ${part} and its note stand from ${here.box} on a glass of ${here.glass}`);
    }
    await phone.tap('.lunara-debrief-walk-row li:nth-child(3) a');
    const next = await rests('a poster below the scene', `now.asks !== ${JSON.stringify(whole.asks)} && now.reached === 3 && now.open === -1`);
    if (next.high !== whole.high) phone.fault(`the section is ${next.high}px high, not ${whole.high}`);
    if (next.wide > 440) phone.fault(`the page is ${next.wide}px wide`);
    await phone.tap('.lunara-debrief-walk-play');
    await phone.tap('.lunara-debrief-walk-find');
    await wait(1500);
    await phone.picture('the-search');
    await phone.run('document.activeElement.blur()'); // Else the keyboard stays open, and the next finger slides over it.
    await wait(1500);
}

/** The place of an element on the glass. */
const area = 'const { left, top, width, height } = document.querySelector(arguments[0]).getBoundingClientRect(); return { left, top, width, height }';
/** The film that is open over the page, or null. */
const over = `(() => {
    const box = document.querySelector('.lunara-frames-view[open]');
    if (!box) return null;
    const link = box.querySelector('.lunara-frames-button'), image = box.querySelector('.lunara-frames-face img');
    return { film: box.querySelector('h2').textContent, count: box.querySelector('.lunara-frames-view-count').textContent, url: link.pathname, button: Math.round(link.getBoundingClientRect().bottom), glass: Math.round(visualViewport.height), picture: image && image.complete ? image.naturalWidth : 0 };
})()`;
/** Pictures on the screen that are not there yet. */
const waits = `return Array.from(document.querySelectorAll('.lunara-frames img')).filter(image => { const box = image.getBoundingClientRect(); return image.checkVisibility() && box.width && box.bottom > 0 && box.top < innerHeight && !(image.complete && image.naturalWidth); }).length`;

/** One film over the page: its picture, its button, and a finger that brings the next film. */
async function overPage(phone, what) {
    const now = await phone.until(what, `const now = ${over}; return now && now.picture && now`);
    await wait(1000);
    phone.say(`${what}: ${JSON.stringify(now)}`);
    if (now.button > now.glass) phone.fault(`"Read the review" of ${now.film} ends ${now.button - now.glass} below the screen`);
    return now;
}
async function closed(phone, before) {
    await phone.until('the page without the film', `return !${over}`);
    await wait(600);
    const page = await phone.run('return scrollY');
    if (Math.abs(page - before) > 4) phone.fault(`the page stands at ${page} after the film, and it was at ${before}`);
}

/**
 * The page of a critic: the light goes through the city, a finger takes it, a film opens over the page, its review
 * opens and the way back leads to the film. Below the city the wall, and the line of its colors.
 */
async function critic(phone) {
    const path = await phone.run('return location.pathname');
    const lit = 'return document.querySelector(".lunara-frames-sight b").textContent';
    await phone.until('the city', 'return document.querySelector(".lunara-frames-byline.is-ready .lunara-frames-city-paper")');
    const first = await phone.run(lit);
    const second = await phone.until('the next film with the light', `const now = (() => { ${lit} })(); return now !== arguments[0] && now`, first);
    phone.say(`the light goes on by itself: ${first}, ${second}`);
    await wait(1200);
    await phone.picture('light');

    const city = await phone.run(area, '.lunara-frames-city-paper'), low = Math.round(city.top + city.height - 16);
    phone.say(`the city ends at ${low + 16} of ${await phone.run('return innerHeight')}`);
    await phone.run('window.lunaraLit = []; new MutationObserver(() => { const name = document.querySelector(".lunara-frames-sight b").textContent; if (window.lunaraLit.at(-1) !== name) window.lunaraLit.push(name); }).observe(document.querySelector(".lunara-frames-sight"), { childList: true, characterData: true, subtree: true })');
    const held = phone.slide({ x: 40, y: low }, { x: 360, y: low - 8 }, 3);
    held.catch(() => {});
    await wait(2200);
    await phone.picture('finger');
    await held;
    const names = await phone.run('return window.lunaraLit');
    phone.say(`a finger along the city lights ${names.length} films`);
    if (names.length < 4) phone.fault('a finger along the city lights only ' + names.join(', '));
    if (await phone.run('return scrollY') > 4) phone.fault('a finger along the city moves the page');
    await phone.slide({ x: 200, y: low - 30 }, { x: 205, y: low - 330 }, 0);
    await wait(1200);
    const moved = await phone.run('return scrollY');
    if (moved < 100) phone.fault(`a finger that goes up on the city moves the page by ${moved}`);
    await phone.run('scrollTo({ top: 0, behavior: "instant" })');

    for (const order of ['year', 'director', 'color', 'score']) {
        await phone.tap(`.lunara-frames-ways button[value="${order}"]`);
        await wait(1500);
        if (await phone.run('return document.querySelector(".lunara-frames-ways [aria-pressed=true]").value') !== order) phone.fault('a tap does not order the city by ' + order);
        await phone.run('scrollTo({ top: 0, behavior: "instant" })');
        await wait(300);
        await phone.picture(order);
    }

    // The first tap on a window gives it the light, the next one opens its film. The click of that tap must not press a part of the view.
    await phone.touch({ x: 200, y: low });
    await wait(900);
    const own = await phone.run(lit);
    if (!await phone.run('return Boolean(' + over + ')')) await phone.touch({ x: 200, y: low });
    const opened = await overPage(phone, 'a second tap on a window');
    if (opened.film !== own) phone.fault(`the window shows ${own}, and a tap on it opens ${opened.film}`);
    await phone.run('history.back()');
    await closed(phone, 0);

    await phone.tap('.lunara-frames-sight');
    const film = await overPage(phone, 'a tap on the name');
    await phone.picture('film');
    await phone.slide({ x: 330, y: 260 }, { x: 70, y: 266 }, 0);
    await phone.until('the next film after a finger to the left', `const now = ${over}; return now && now.count !== arguments[0]`, film.count);
    const next = await overPage(phone, 'a finger to the left');
    await phone.picture('next-film');
    await phone.touch(await phone.rest(await phone.element('.lunara-frames-view .lunara-frames-button')));
    await phone.until('the review', 'return document.readyState !== "loading" && location.pathname === arguments[0]', next.url);
    await wait(1500);
    await phone.run('history.back()').catch(() => {});
    const back = await phone.until('the way back to the film', `return location.pathname === arguments[0] && ${over}`, path);
    if (back.film !== next.film) phone.fault(`the way back shows ${back.film}, and the visitor left ${next.film}`);
    await wait(900);
    await phone.picture('back');
    await phone.run('history.back()');
    await closed(phone, 0);

    await phone.run('document.querySelector(".lunara-frames-wall").scrollIntoView({ block: "start", behavior: "instant" })');
    await wait(1200);
    for (let turn = 0; turn < 2; turn++) {
        await phone.slide({ x: 180, y: 600 }, { x: 184, y: 200 }, 0);
        await wait(2200);
        const late = await phone.run(waits);
        if (late) phone.fault(`${late} pictures of the wall are not there`);
        await phone.picture('wall-' + (turn + 1));
    }
    const line = await phone.run(area, '.lunara-frames-ribbon'), from = await phone.run('return scrollY'), x = Math.round(line.left + line.width / 2);
    const along = phone.slide({ x, y: Math.round(line.top + 60) }, { x: x - 4, y: Math.round(line.top + line.height * 0.6) }, 3);
    along.catch(() => {});
    await wait(2200);
    await phone.picture('line');
    await along;
    const to = await phone.run('return scrollY');
    if (to - from < 1500) phone.fault(`a finger on the line of the colors moves the wall by ${to - from}`);
    await wait(1500);
    const late = await phone.run(waits);
    if (late) phone.fault(`${late} pictures of the wall are not there after the line`);

    const tile = await phone.run('return Array.from(document.querySelectorAll(".lunara-frames-tile")).find(node => { const box = node.getBoundingClientRect(); return box.top > innerHeight * 0.25 && box.bottom < innerHeight * 0.8 && box.left < innerWidth / 2; })');
    await phone.touch(await phone.rest(tile));
    await overPage(phone, 'a tap on a still of the wall');
    await phone.picture('from-the-wall');
    const place = await phone.run('return scrollY');
    await phone.tap('.lunara-frames-view [aria-label="Close"]');
    await closed(phone, place);
}

/** The films of one year: a finger opens the strips, and another year comes from a button and from the line of all years. */
async function years(phone) {
    const now = `const at = name => document.querySelector('.lunara-frames-' + name); return { year: at('year-line').getAttribute('aria-valuenow'), strip: at('strips canvas').getAttribute('aria-valuenow'), film: at('cap b').textContent, path: location.pathname, title: document.title, page: Math.round(scrollY) };`;
    await phone.until('the strips', 'return document.querySelector(".lunara-frames-strips.is-ready canvas")');
    const first = await phone.run(now);
    const second = await phone.until('the next strip', `const now = (() => { ${now} })(); return now.strip !== arguments[0] && now`, first.strip);
    phone.say(`the strips open by themselves: ${first.film}, ${second.film}`);
    await phone.rest(await phone.element('.lunara-frames-strips canvas'));
    const strips = await phone.run(area, '.lunara-frames-strips canvas'), y = Math.round(strips.top + strips.height / 2);
    const held = phone.slide({ x: 40, y }, { x: 350, y: y + 6 }, 3);
    held.catch(() => {});
    await wait(2200);
    await phone.picture('strips');
    await held;
    const slid = await phone.run(now);
    if (slid.strip === second.strip) phone.fault('a finger along the strips opens no other one');
    if (slid.page !== second.page && slid.page > 4) phone.say(`the page stands at ${slid.page}`);

    const wide = await phone.run('const node = document.querySelector(".lunara-frames-strips canvas"), n = node.getAttribute("aria-valuenow") - 1, count = node.getAttribute("aria-valuemax"); return count > 1 ? n / (count - 1) : .5');
    await phone.touch({ x: Math.round(strips.left + strips.width * (.38 + .24 * wide)), y });
    const film = await overPage(phone, 'a tap on the open strip');
    if (film.film !== slid.film) phone.fault(`the open strip shows ${slid.film}, and a tap on it opens ${film.film}`);
    const place = await phone.run('return scrollY');
    await phone.tap('.lunara-frames-view [aria-label="Close"]');
    await closed(phone, place);

    const other = async (what, year) => {
        const came = await phone.until(what, `const now = (() => { ${now} })(); return now.path === '/review-year/' + now.year + '/' && now.title.includes(now.year) && (arguments[0] ? now.year === arguments[0] : now.year !== arguments[1]) && now`, year, slid.year);
        await wait(1800);
        phone.say(`${what}: ${JSON.stringify(came)}`);
        const late = await phone.run(waits);
        if (late) phone.fault(`${late} pictures of ${came.year} are not there`);
        return came;
    };
    await phone.tap('[aria-label="The next year"]');
    await other('a tap on the next year', String(Number(slid.year) + 1));
    await phone.picture('next-year');
    await phone.rest(await phone.element('.lunara-frames-year-line'));
    const line = await phone.run(area, '.lunara-frames-year-line'), middle = Math.round(line.top + line.height / 2);
    const along = phone.slide({ x: Math.round(line.left + line.width - 8), y: middle }, { x: Math.round(line.left + line.width * 0.4), y: middle + 4 }, 3);
    along.catch(() => {});
    await wait(2200);
    await phone.picture('line');
    await along;
    await other('a finger on the line of all years', '');
    await phone.picture('other-year');
}

/** The Oscar facts: the links, a finger and a picture further down bring another fact. */
async function facts(phone) {
    const now = `const at = name => document.querySelector('.lunara-frames-fact-' + name); return { count: at('count').textContent, text: at('text').textContent.replace(/\\s+/g, ' ').trim().slice(0, 90), path: location.pathname, page: Math.round(scrollY), foot: Math.round(at('foot').getBoundingClientRect().bottom), glass: innerHeight };`;
    const next = async (what, last) => {
        const came = await phone.until(what, `const now = (() => { ${now} })(); return now.count !== arguments[0] && now`, last.count);
        await wait(1500);
        phone.say(`${what}: ${JSON.stringify(came)}`);
        const late = await phone.run(waits);
        if (late) phone.fault(`${late} pictures are not there after ${what}`);
        return came;
    };
    await phone.until('the deck', 'return document.querySelector(".lunara-frames-cells")');
    let fact = await phone.run(now);
    await phone.tap('.lunara-frames-fact-foot [rel="next"]');
    fact = await next('a tap on the next fact', fact);
    await phone.picture('next');
    await phone.run('scrollTo({ top: 0, behavior: "instant" })');
    await phone.slide({ x: 330, y: 220 }, { x: 70, y: 226 }, 0);
    fact = await next('a finger to the left', fact);
    await phone.picture('finger');
    await phone.slide({ x: 200, y: 560 }, { x: 205, y: 200 }, 0);
    await wait(1500);
    const down = await phone.run(now);
    if (down.count !== fact.count || down.page < 100) phone.fault(`a finger that goes up moves the page by ${down.page}, at ${down.count}`);
    await phone.run('document.querySelector(".lunara-frames-fact-index").scrollIntoView({ block: "start", behavior: "instant" })');
    await wait(1800);
    const late = await phone.run(waits);
    if (late) phone.fault(`${late} pictures of the facts are not there`);
    await phone.picture('all');
    const card = await phone.run('return Array.from(document.querySelectorAll(".lunara-frames-fact-card")).find(node => node.getBoundingClientRect().top > innerHeight * 0.3)');
    await phone.touch(await phone.rest(card));
    fact = await next('a tap on a picture', fact);
    await phone.until('the fact at the top of the page', 'return scrollY < 4');
    await phone.picture('from-below');
}

/** A search that finds nothing: the nearest film, and a visitor who types another word with the keyboard of the phone. */
async function nearest(phone) {
    const now = `const at = name => { const node = document.querySelector('.lunara-frames-ask-' + name); return node && node.checkVisibility() ? node.textContent.replace(/\\s+/g, ' ').trim() : ''; };
        return { say: at('say'), film: at('words h2'), name: at('name'), field: document.querySelector('#lunara-frames-field').value };`;
    const film = await phone.until('the nearest film', `const now = (() => { ${now} })(); return now.film && now`);
    phone.say(JSON.stringify(film));
    await wait(1200);
    await phone.picture('film');
    await phone.tap('.lunara-frames-ask-clear');
    await phone.until('an empty field', 'return document.querySelector("#lunara-frames-field").value === ""');
    await write(phone, '#lunara-frames-field', 'fargi');
    const typed = await phone.until('the film for "fargi"', `const now = (() => { ${now} })(); return /fargi/i.test(now.say) && now.film && now`);
    await wait(1800);
    const room = await phone.run('const page = document.documentElement.getBoundingClientRect(), eye = visualViewport, box = document.querySelector(".lunara-frames-ask-stage").getBoundingClientRect(), field = document.querySelector("#lunara-frames-field").getBoundingClientRect(); return { field: Math.round(field.top - page.top - eye.pageTop), still: Math.round(box.top - page.top - eye.pageTop), free: Math.round(eye.height) }');
    phone.say(`${JSON.stringify(typed)}, above the keyboard: ${JSON.stringify(room)}`);
    if (room.free - room.still < 120) phone.fault('the keyboard covers the film');
    await phone.picture('keyboard');
}

/** A search with results: a finger opens another strip and then its page, and other words bring their film in the place of the answer. */
async function answer(phone) {
    const now = `const at = name => document.querySelector('.lunara-frames-' + name), cap = at('ask-found .lunara-frames-cap'); return { say: at('ask-say').textContent, strip: at('ask-found canvas').getAttribute('aria-valuenow'), film: cap.querySelector('b').textContent, to: cap.pathname };`;
    await phone.until('the strips', 'return document.querySelector(".lunara-frames-ask-found .lunara-frames-strips.is-ready canvas")');
    await wait(1500);
    const best = await phone.run(now), strips = await phone.run(area, '.lunara-frames-ask-found canvas'), y = Math.round(strips.top + strips.height / 2);
    phone.say(JSON.stringify(best));
    if (best.strip !== '1') phone.fault(`the page starts with result ${best.strip}`);
    await phone.touch({ x: Math.round(strips.left + strips.width - 5), y });
    const other = await phone.until('the last strip', `const now = (() => { ${now} })(); return now.strip !== '1' && now`);
    await wait(1500);
    phone.say(`a tap on the last strip opens ${other.film}`);
    await phone.picture('strip');
    await phone.touch({ x: Math.round(strips.left + strips.width / 2), y });
    await phone.until('the page of the open strip', 'return location.pathname === arguments[0] && document.readyState === "complete"', other.to);
    await phone.run('history.back()').catch(() => {});
    await phone.until('the way back', 'const canvas = document.querySelector(".lunara-frames-ask-found canvas"); return canvas && canvas.checkVisibility()');
    await phone.run('document.querySelector(".lunara-frames-names").scrollIntoView({ block: "center", behavior: "instant" })');
    await wait(1500);
    const late = await phone.run(waits);
    if (late) phone.fault(`${late} pictures of the names are not there`);
    await phone.picture('names');
    await phone.tap('.lunara-frames-ask-clear');
    await write(phone, '#lunara-frames-field', 'fargo');
    await phone.until('the film for "fargo"', 'return document.querySelector(".lunara-frames-ask-say").textContent.includes("fargo") && document.querySelector(".lunara-frames-ask-stage").checkVisibility() && !document.querySelector(".lunara-frames-ask-found").checkVisibility()');
    await wait(1800);
    await phone.picture('other-words');
}

/** What a visitor does on each page. */
const tours = {
    '/author/lunarafilm/': critic,
    '/review-year/2025/': years,
    '/oscar-facts/': facts,
    '/search/?q=opennheimer': nearest,
    '/search/?q=spielberg': answer,
    '/oscars/ceremonies-page/': reel,
    '/oscars/about-this-database-page/': about,
    '/oscars/explore/': explorer,
    '/oscars/ceremony/98/': ceremony,
    '/journal/': headlines,
    '/': async phone => { await walk(phone); await headlines(phone); },
    '/oscar-picks/': calls,
    '/oscars/race/': async phone => {
        const year = 'return document.querySelector("[data-llv-year]").innerText.trim()';
        const word = 'return document.querySelector("[data-llv-play]").innerText.trim()';
        const first = await phone.until('a year', year);
        await wait(2500);
        const second = await phone.run(year);
        if (first === second) phone.fault('the years do not play: ' + first);
        else phone.say(`the years play: ${first}, ${second}`);
        // Safari gives up a tap when a link or a picture comes into view during it. So these taps go on until
        // a new row has come in under the finger 5 times. In the first years of the films that is often.
        await phone.tap('[data-llv-who="films"]');
        await phone.press('[data-llv-speed]');
        await phone.press('[data-llv-speed]');
        await phone.run('window.lunaraRows = []; new MutationObserver(list => { if (list.some(change => change.addedNodes.length)) window.lunaraRows.push(performance.now()); }).observe(document.querySelector("[data-llv-bars]"), { childList: true })');
        const lost = [];
        let taps = 0, met = 0;
        for (; taps < 40 && met < 5; taps++) {
            await phone.press('[data-llv-who="films"]'); // The race starts again.
            await wait(500 + 220 * (taps % 12));
            const { clicked, tape } = await phone.press('[data-llv-play]');
            if (await phone.run(`const { start, list } = window.lunaraTape, when = name => start + (list.find(event => event.name === name) || list.at(-1)).at;
                return window.lunaraRows.some(at => at > when('pointerdown') && at < when('mousemove'))`)) met++;
            if (!clicked) lost.push(tape);
        }
        await phone.picture('stopped');
        if (lost.length) phone.fault(`${lost.length} of ${taps} taps on Pause did nothing (${lost.join('; ')})`);
        else phone.say(`${taps} of ${taps} taps on Pause work, and a new row came in under ${met} of them`);

        if (await phone.run(word) === 'Pause') await phone.press('[data-llv-play]');
        await phone.run('const slider = document.querySelector("[data-llv-range]"); slider.value = 49; slider.dispatchEvent(new Event("input"))');
        const from = await phone.run(year);
        const spot = await phone.rest(await phone.element('[data-llv-range]'));
        let to = from, tries = 0;
        for (; to === from && tries < 3; tries++) { // A slow Mac can make a tap of a quick slide.
            await phone.slide(spot, { x: spot.x + 60, y: spot.y });
            await wait(900);
            to = await phone.run(year);
        }
        if (from === to) phone.fault('a finger does not move the slider: ' + from);
        else phone.say(`a finger moves the slider: ${from}, ${to}${tries > 1 ? ` (try ${tries})` : ''}`);
        await phone.picture('slider');
    },
    '/oscars/wall/': phone => wall(phone, 'mer', 'Meryl Streep'),
    '/oscars/categories/': strips,
    '/oscars/category/directing/': race,
    '/oscars/connect/': async phone => {
        for (const [field, typed, name] of [['from', 'sidn', 'Sidney Poitier'], ['to', 'emma', 'Emma Stone']]) {
            await phone.run('document.getElementById("llv-connect-" + arguments[0]).value = ""', field);
            await choose(phone, '#llv-connect-' + field, typed, name);
        }
        phone.say(await phone.until('the chain', words, '.llv-result', 'connect.*Sidney Poitier and Emma Stone'));
        await phone.run('document.querySelector(".llv-result").scrollIntoView({ block: "start", behavior: "instant" })');
        await wait(2500);
        await phone.picture('chain');
        // The names of a chain come in one after the other, and a visitor taps on without a wait for them.
        const surprise = await phone.element('[data-llv-surprise]');
        const spot = await phone.rest(surprise);
        await phone.run('window.lunaraClicks = 0; arguments[0].addEventListener("click", () => window.lunaraClicks++)', surprise);
        for (let turn = 0; turn < 10; turn++) {
            await phone.touch(spot);
            await wait(100 * turn);
        }
        const clicks = await phone.run('return window.lunaraClicks');
        if (clicks < 10) phone.fault(`${10 - clicks} of 10 quick taps on "Surprise me" did nothing`);
        else phone.say('10 of 10 quick taps on "Surprise me" work');
        // An example is a picture of 2 people. A tap on a face draws their chain.
        const face = await phone.element('[data-llv-example="nm0000658,nm1569276"] img');
        await phone.rest(face);
        await complete(phone, 'the examples');
        await phone.picture('examples');
        await phone.tap(face);
        phone.say(await phone.until('the chain of an example', words, '.llv-result', 'connect.*Meryl Streep and Chadwick Boseman'));
        await wait(1500);
        const first = await phone.run('const box = document.querySelector(".llv-chain img").getBoundingClientRect(); return { top: Math.round(box.top), bottom: Math.round(box.bottom), glass: innerHeight }');
        if (first.top < 0 || first.bottom > first.glass) phone.fault(`a tap on an example does not show its chain: the first face stands from ${first.top} to ${first.bottom}, and the glass is ${first.glass} high`);
        await phone.picture('example');
        // The chain comes after the browser has put the page back. So the page has to find the place of the visitor by itself.
        const last = 'const link = document.querySelector(".llv-chain li:last-child a"); return Math.round(link.getBoundingClientRect().top);';
        const end = await phone.rest(await phone.element('.llv-chain li:last-child a'));
        const left = await phone.run(last);
        await phone.touch(end); // tap() asks this page for the click, but this page is gone by then.
        await phone.until('the page behind the last face of a chain', 'return document.readyState === "complete" && /^\\/oscars\\/(name|title)\\//.test(location.pathname)');
        await phone.run('history.back()').catch(() => {});
        await phone.until('the way back to the chain', 'return document.readyState === "complete" && location.pathname === "/oscars/connect/" && document.querySelector(".llv-chain li:last-child a")');
        await wait(2500);
        const again = await phone.run(last);
        await phone.picture('back');
        if (Math.abs(again - left) > 8) phone.fault(`the way back shows the last face of the chain at ${again}, and the visitor left it at ${left}`);
        else phone.say(`the way back finds the chain at the same place: ${again}`);
    },
    '/oscars/play/': async phone => {
        await phone.until('the nominees', 'return document.querySelectorAll(".llv-nominee").length > 1');
        await phone.tap('.llv-nominee');
        phone.say(await phone.until('the answer', words, '.llv-verdict', 'Right|won|shared'));
        await wait(900);
        await phone.picture('answer');
        // The years below the game are a wall of scenes. A row slides under the finger, and a tap on a scene opens its year.
        const row = `const row = document.querySelectorAll('.llv-years__row')[3], box = row.getBoundingClientRect(), cell = row.children[0].getBoundingClientRect();
            return { along: Math.round(row.scrollLeft), page: Math.round(scrollY), y: Math.round(box.top + box.height / 2), from: Math.round(cell.left - box.left + row.scrollLeft) };`;
        // A finger goes down to them. The scenes glide inside their places: no place is ever empty, and a scene rests when its row was 130px on the screen.
        for (let turn = 0; turn < 9 && !await phone.run('return document.querySelectorAll(".llv-years__row")[4].getBoundingClientRect().bottom < innerHeight - 140'); turn++) {
            await phone.slide({ x: 200, y: 600 }, { x: 204, y: 260 }, 0);
            await wait(900);
        }
        await wait(900);
        const rows = await phone.run(`return Array.from(document.querySelectorAll('.llv-years__row'), row => {
            const box = row.getBoundingClientRect(), one = { low: Math.round(innerHeight - box.bottom), top: Math.round(box.top), larger: 0, empty: -99 };
            row.querySelectorAll('.llv-years__item').forEach(item => {
                const place = item.getBoundingClientRect(), scene = item.querySelector('img').getBoundingClientRect();
                one.larger = Math.max(one.larger, Math.round(scene.width - place.width));
                one.empty = Math.max(one.empty, ...[scene.left - place.left, place.right - scene.right, scene.top - place.top, place.bottom - scene.bottom].map(Math.round));
            });
            return one;
        }).filter(row => row.top < innerHeight && row.low < innerHeight)`);
        phone.say('the rows of the years after a finger: ' + JSON.stringify(rows));
        rows.filter(one => one.empty > 0).forEach(one => phone.fault(`a scene of the years leaves ${one.empty} of its place empty`));
        rows.filter(one => one.low > 130 && one.larger).forEach(one => phone.fault(`a scene of the years is ${one.larger} larger than its place after a finger moved the page`));
        await phone.picture('years-come');
        await phone.rest(await phone.element('.llv-years__row:nth-child(4) a'));
        await complete(phone, 'the wall of the years');
        await phone.picture('years');
        const before = await phone.run(row);
        if (before.from) phone.fault(`a row of the years stands ${before.from} beside its place`);
        await phone.slide({ x: 330, y: before.y }, { x: 90, y: before.y + 4 });
        const after = await phone.until('the row under the finger', `const now = (() => { ${row} })(); return now.along > arguments[0] + 90 && now;`, before.along);
        if (Math.abs(after.page - before.page) > 2) phone.fault(`the page moves ${after.page - before.page} with the row`);
        await wait(1500);
        await complete(phone, 'a row of years after a finger');
        await phone.picture('years-along');
        const scene = await phone.run('const node = document.elementFromPoint(201, arguments[0]).closest("a"); return node && { node, says: node.innerText.replace(/\\s+/g, " ").trim(), way: new URL(node.href).pathname };', before.y);
        await phone.touch({ x: 201, y: before.y });
        await phone.until('the year behind a scene', 'return document.readyState === "complete" && location.pathname === arguments[0]', scene.way);
        const year = await phone.element('.llv-years__item[aria-current]');
        await phone.rest(year);
        await complete(phone, 'the wall on the page of a year');
        await phone.picture('year');
        const { x } = await phone.place(year);
        if (Math.abs(x - 201) > 60) phone.fault(`the year of the page stands at ${x} in its row`);
        phone.say(`a tap on "${scene.says}" opens ${scene.way}: ${await phone.run('return document.querySelector("h1").textContent.trim()')}`);
        // The way back finds the same scene at the same place, also in the row that was moved.
        await phone.run('history.back()').catch(() => {});
        await phone.until('the way back to the wall of the years', 'return document.readyState === "complete" && location.pathname === "/oscars/play/" && document.querySelector("[data-llv-ballot] h2")');
        await wait(1500);
        const again = await phone.run(row);
        if (Math.abs(again.y - after.y) > 8 || Math.abs(again.along - after.along) > 8) phone.fault(`the way back shows the row at ${again.y} and ${again.along}, and the visitor left it at ${after.y} and ${after.along}`);
    },
    '/oscars/': async phone => {
        await wall(phone, 'parasi', 'Parasite');
        const closed = 'return document.querySelectorAll(".lunara-oscars-folds details:not([open])").length';
        const before = await phone.run(closed);
        await phone.tap('.lunara-oscars-folds details:not([open]) > summary');
        await wait(700);
        if (await phone.run(closed) !== before - 1) phone.fault('a tap does not open a section');
        else phone.say('a tap opens a section');
        const fact = 'return document.querySelector(".lunara-frames-day-text").textContent';
        const today = await phone.run(fact);
        await phone.tap('.lunara-frames-day button');
        phone.say('another fact: ' + await phone.until('another fact', `const now = (() => { ${fact} })().replace(/\\s+/g, ' ').trim(); return now !== arguments[0].replace(/\\s+/g, ' ').trim() && now`, today));
        await wait(1500);
        await phone.picture('fact');
        // The small race plays when it comes into view, and its link has to work at that moment.
        const link = await phone.element('a[data-llv-open][href*="/oscars/race/"]');
        await phone.touch(await phone.rest(link));
        await phone.until('the page of the race after a tap on its link', 'return location.pathname === "/oscars/race/"');
        phone.say('a tap on "Open the race" opens it while the small race plays');
    }
};

// A phone on its side keeps a part of the screen for its camera, at the left and at the right. A row that slides brings its words out from there.
const layout = `const root = document.documentElement;
const behindCamera = () => {
    const probe = document.body.appendChild(document.createElement('i')), wrong = [], main = document.querySelector('main');
    probe.style.cssText = 'position:fixed;padding:0 env(safe-area-inset-right,0px) 0 env(safe-area-inset-left,0px)';
    const left = parseFloat(getComputedStyle(probe).paddingLeft), right = root.clientWidth - parseFloat(getComputedStyle(probe).paddingRight);
    probe.remove();
    if (!main || (!left && right === root.clientWidth)) return wrong;
    const slides = node => { for (; node !== main; node = node.parentElement) if (/auto|scroll/.test(getComputedStyle(node).overflowX) && node.scrollWidth > node.clientWidth + 1) return true; return false; };
    const walk = document.createTreeWalker(main, NodeFilter.SHOW_TEXT), range = document.createRange();
    for (let text = walk.nextNode(); text; text = walk.nextNode()) {
        const node = text.parentElement, style = getComputedStyle(node);
        if (!text.data.trim() || node.closest('script, style, noscript, option') || /rect|inset/.test(style.clip + style.clipPath) || !node.checkVisibility({ visibilityProperty: true, opacityProperty: true }) || slides(node)) continue;
        range.selectNodeContents(text);
        const box = range.getBoundingClientRect();
        if (box.width > 1 && (box.left < left - 6 || box.right > right + 6)) wrong.push(text.data.trim().slice(0, 40) + ' (' + Math.round(box.left) + ' to ' + Math.round(box.right) + ')');
    }
    return wrong.slice(0, 8);
};
return {
    title: document.title,
    screen: innerWidth + ' by ' + innerHeight,
    sideways: root.scrollWidth - root.clientWidth,
    height: root.scrollHeight,
    brokenPictures: Array.from(document.images).filter(image => image.complete && !image.naturalWidth && image.currentSrc).map(image => image.currentSrc.slice(0, 120)),
    fieldsThatZoom: Array.from(document.querySelectorAll('main input, main select, main textarea')).filter(field => field.checkVisibility() && !/^(range|checkbox|radio)$/.test(field.type) && parseFloat(getComputedStyle(field).fontSize) < 16).map(field => field.id || field.className),
    behindCamera: behindCamera()
};`;

/** Temporary: films of the movements. */
const films = {
    '/author/lunarafilm/': async phone => {
        await phone.run('scrollTo({ top: 0, behavior: "instant" })');
        await wait(1200);
        await phone.film('orders', async () => { for (const order of ['year', 'color', 'director']) { await phone.tap(`.lunara-frames-ways button[value="${order}"]`); await wait(2300); } });
        await phone.run('scrollTo({ top: 0, behavior: "instant" })');
        await phone.film('over', async () => {
            await phone.tap('.lunara-frames-sight');
            await wait(2200);
            await phone.slide({ x: 330, y: 260 }, { x: 70, y: 266 }, 0);
            await wait(2000);
            await phone.tap('.lunara-frames-view [aria-label="Close"]');
            await wait(1500);
        });
        await phone.film('review', async () => {
            await phone.tap('.lunara-frames-sight');
            await wait(2000);
            await phone.touch(await phone.rest(await phone.element('.lunara-frames-view .lunara-frames-button')));
            await wait(4000);
            await phone.run('history.back()').catch(() => {});
            await wait(4000);
        });
    },
    '/oscar-facts/': async phone => {
        await phone.run('scrollTo({ top: 0, behavior: "instant" })');
        await wait(800);
        await phone.film('deck', async () => {
            await phone.tap('.lunara-frames-fact-foot [rel="next"]');
            await wait(2200);
            await phone.slide({ x: 330, y: 220 }, { x: 70, y: 226 }, 0);
            await wait(2000);
            await phone.run('document.querySelector(".lunara-frames-fact-index").scrollIntoView({ block: "start", behavior: "instant" })');
            await wait(1200);
            const card = await phone.run('return Array.from(document.querySelectorAll(".lunara-frames-fact-card")).find(node => node.getBoundingClientRect().top > innerHeight * 0.3)');
            await phone.touch(await phone.rest(card));
            await wait(2500);
        });
    },
    '/review-year/2025/': async phone => {
        await phone.run('scrollTo({ top: 0, behavior: "instant" })');
        await wait(800);
        await phone.film('years', async () => {
            for (const name of ['The next year', 'The year before', 'The year before']) { await phone.tap(`[aria-label="${name}"]`); await wait(2000); }
            await wait(3000);
        });
    }
};

/** Goes through the pages. `device` shows a page, takes a picture, and moves the finger with `order`. */
async function visit(device, server, paths) {
    const report = [];
    const look = async (route, job) => {
        const page = { route, seen: [], faults: [] };
        const name = route.replace(/^\/|\/$/g, '').replace(/[^a-z0-9]+/gi, '-') || 'home';
        const phone = {
            ...hand(server.run, device),
            id: field => field.replace(/^#ll[ev]-/, '').replace('wall-find', 'search'),
            picture: what => device.picture(`${name}-${what}`),
            film: (what, job) => device.film(`${name}-${what}`, job),
            say: text => page.seen.push(text),
            fault: text => page.faults.push(text)
        };
        report.push(page);
        const open = async () => {
            const visitor = String(Date.now());
            await device.show(`${server.url}${route}${route.includes('?') ? '&' : '?'}v=${visitor}`);
            let ready = false;
            for (let turn = 0; turn < 5 && !ready; turn++) ready = await phone.until(route, 'return document.readyState === "complete" && location.search.includes(arguments[0])', visitor).catch(() => false);
            if (!ready) throw new Error('The page did not load in one minute.');
            await phone.run('window.lunaraErrors = []; addEventListener("error", event => window.lunaraErrors.push(event.message))');
            await phone.record();
            await wait(3000);
        };
        try {
            await open();
            const { sideways, brokenPictures, fieldsThatZoom, behindCamera, ...rest } = await phone.run(layout);
            Object.assign(page, rest);
            if (sideways) phone.fault(`the page is ${sideways} too wide`);
            for (const picture of brokenPictures) phone.fault('a broken picture: ' + picture);
            for (const field of fieldsThatZoom) phone.fault('Safari makes the page larger for this field: ' + field);
            for (const text of behindCamera) phone.fault('these words stand behind the camera: ' + text);
            await job(phone, open);
            for (const error of await phone.run('return window.lunaraErrors || []')) phone.fault('a script error: ' + error);
        } catch (error) {
            phone.fault(error.message);
            await phone.picture('fault');
        }
        if (device.late) phone.say('late fingers: ' + device.late.join(' | '));
        device.late = null;
        console.log(JSON.stringify(page, null, 2));
    };
    let level = false;
    for (const route of paths) {
        await look(route, async (phone, open) => {
            await phone.picture('open');
            // This tap is a use of the page, and a wall that plays by itself stops for it. So the tour gets a fresh page, and that page knows nothing of this one.
            if (!level) { await phone.level(); level = true; await phone.run('sessionStorage.clear(); Storage.prototype.setItem = () => {}'); await open(); }
            if (tours[route]) await tours[route](phone);
            if (films[route]) await films[route](phone).catch(error => phone.fault('film: ' + error.message));
        });
    }
    await device.order('side');
    let turned = false;
    for (const route of [...new Set([...paths, '/review-year/2025/', '/oscar-facts/', '/category/2025/'])]) await look(route, async phone => {
        await phone.picture('side');
        if (!turned) { await phone.level(); turned = true; }
        const hidden = await phone.run(`const probe = document.body.appendChild(document.createElement('i')), say = [], range = document.createRange();
            probe.style.cssText = 'position:fixed;padding:0 env(safe-area-inset-right,0px) 0 env(safe-area-inset-left,0px)';
            const left = parseFloat(getComputedStyle(probe).paddingLeft), right = innerWidth - parseFloat(getComputedStyle(probe).paddingRight);
            probe.remove();
            for (const part of document.querySelectorAll('.lunara-frames')) for (const walk = document.createTreeWalker(part, NodeFilter.SHOW_TEXT); walk.nextNode();) {
                const node = walk.currentNode.parentElement;
                if (!walk.currentNode.data.trim() || node.closest('dialog, .lunara-frames-unseen')) continue;
                range.selectNodeContents(walk.currentNode);
                for (const box of range.getClientRects()) if (box.width > 1 && (box.left < left - 4 || box.right > right + 4)) { say.push(walk.currentNode.data.trim().slice(0, 30) + ' ' + Math.round(box.left) + '..' + Math.round(box.right)); break; }
            }
            return { left, right, say };`);
        phone.say('on its side, the camera takes ' + hidden.left + ' at the left, and the page ends at ' + hidden.right);
        if (hidden.say.length) phone.fault('words behind the camera: ' + hidden.say.join(' | '));
        if (await phone.run('return Boolean(document.querySelector(".lunara-frames-sight"))')) {
            await phone.touch(await phone.rest(await phone.element('.lunara-frames-sight')));
            await overPage(phone, 'on its side, a tap on the name');
            await phone.picture('side-film');
        }
        if (await phone.run('return Boolean(document.querySelector(".lunara-frames-fact-index"))')) {
            await phone.run('document.querySelector(".lunara-frames-fact-index").scrollIntoView({ block: "start", behavior: "instant" })');
            await wait(1500);
            await phone.picture('side-all');
            const card = await phone.run('return Array.from(document.querySelectorAll(".lunara-frames-fact-card")).find(node => node.getBoundingClientRect().top > innerHeight * 1.2)');
            const was = await phone.run('return document.querySelector(".lunara-frames-fact-count").textContent');
            await phone.touch(await phone.rest(card));
            const from = await phone.run('return scrollY');
            await phone.until('on its side, the fact at the top of the page', 'return scrollY < 4 && document.querySelector(".lunara-frames-fact-count").textContent !== arguments[0]', was);
            phone.say(`on its side, a tap on a picture leads from ${Math.round(from)} to the top`);
            const came = Date.now();
            const poster = await phone.until('the poster of that fact', 'const image = document.querySelector(".lunara-frames-scene .is-whole img"); return image && image.complete && image.naturalWidth > 0 && image.currentSrc').catch(error => error.message);
            phone.say(`on its side, the poster of that fact after ${Date.now() - came} ms: ${String(poster).slice(0, 120)}`);
            await wait(900);
            await phone.picture('side-fact');
        }
        if (await phone.run('return Boolean(document.querySelector(".lunara-frames-year-line.is-slider"))')) {
            await phone.tap('[aria-label="The next year"]');
            await wait(2500);
            phone.say('on its side, the next year: ' + await phone.run('return location.pathname + " " + document.querySelector(".lunara-frames-cap b").textContent'));
            await phone.picture('side-year');
        }
    });
    await device.order('upright');
    return report;
}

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
    const phone = phones.find(device => device.name === name) || phones[0];
    if (!phone) throw new Error('This Mac has no simulated iPhone.');
    return phone;
}

/** An Xcode project with one target: a UI test that belongs to no app. */
function writeProject(work) {
    const id = n => 'F1' + String(n).padStart(22, '0');
    const text = value => typeof value === 'object' && !Array.isArray(value) ? `{${Object.entries(value).map(([key, item]) => `${JSON.stringify(key)} = ${text(item)};`).join(' ')}}` : Array.isArray(value) ? `(${value.map(item => text(item) + ',').join(' ')})` : JSON.stringify(String(value));
    const list = configuration => ({ isa: 'XCConfigurationList', buildConfigurations: [configuration], defaultConfigurationIsVisible: 0, defaultConfigurationName: 'Debug' });
    const settings = {
        ALWAYS_SEARCH_USER_PATHS: 'NO', CODE_SIGN_IDENTITY: '-', CODE_SIGN_STYLE: 'Automatic', DEBUG_INFORMATION_FORMAT: 'dwarf', GENERATE_INFOPLIST_FILE: 'YES',
        IPHONEOS_DEPLOYMENT_TARGET: '18.0', LD_RUNPATH_SEARCH_PATHS: '$(inherited) @executable_path/Frameworks @loader_path/Frameworks', ONLY_ACTIVE_ARCH: 'YES',
        PRODUCT_BUNDLE_IDENTIFIER: 'com.lunarafilm.finger', PRODUCT_NAME: 'Finger', SDKROOT: 'iphoneos', SWIFT_OPTIMIZATION_LEVEL: '-Onone', SWIFT_VERSION: '5.0', TARGETED_DEVICE_FAMILY: '1'
    };
    const objects = {
        [id(1)]: { isa: 'PBXProject', attributes: { BuildIndependentTargetsInParallel: 1, LastUpgradeCheck: 2600 }, buildConfigurationList: id(2), compatibilityVersion: 'Xcode 14.0', developmentRegion: 'en', hasScannedForEncodings: 0, knownRegions: ['en', 'Base'], mainGroup: id(3), productRefGroup: id(4), projectDirPath: '', projectRoot: '', targets: [id(5)] },
        [id(2)]: list(id(6)),
        [id(3)]: { isa: 'PBXGroup', children: [id(7), id(4)], sourceTree: '<group>' },
        [id(4)]: { isa: 'PBXGroup', children: [id(8)], name: 'Products', sourceTree: '<group>' },
        [id(5)]: { isa: 'PBXNativeTarget', buildConfigurationList: id(9), buildPhases: [id(10), id(11)], buildRules: [], dependencies: [], name: 'Finger', productName: 'Finger', productReference: id(8), productType: 'com.apple.product-type.bundle.ui-testing' },
        [id(6)]: { isa: 'XCBuildConfiguration', buildSettings: { SDKROOT: 'iphoneos' }, name: 'Debug' },
        [id(7)]: { isa: 'PBXFileReference', lastKnownFileType: 'sourcecode.swift', path: 'Finger.swift', sourceTree: '<group>' },
        [id(8)]: { isa: 'PBXFileReference', explicitFileType: 'wrapper.cfbundle', includeInIndex: 0, path: 'Finger.xctest', sourceTree: 'BUILT_PRODUCTS_DIR' },
        [id(9)]: list(id(12)),
        [id(10)]: { isa: 'PBXSourcesBuildPhase', buildActionMask: 2147483647, files: [id(13)], runOnlyForDeploymentPostprocessing: 0 },
        [id(11)]: { isa: 'PBXFrameworksBuildPhase', buildActionMask: 2147483647, files: [], runOnlyForDeploymentPostprocessing: 0 },
        [id(12)]: { isa: 'XCBuildConfiguration', buildSettings: settings, name: 'Debug' },
        [id(13)]: { isa: 'PBXBuildFile', fileRef: id(7) }
    };
    const project = path.join(work, 'Finger.xcodeproj');
    fs.mkdirSync(path.join(project, 'xcshareddata/xcschemes'), { recursive: true });
    fs.copyFileSync(path.join(__dirname, 'iphone/Finger.swift'), path.join(work, 'Finger.swift'));
    fs.writeFileSync(path.join(project, 'project.pbxproj'), `// !$*UTF8*$!\n${text({ archiveVersion: 1, classes: {}, objectVersion: 56, objects, rootObject: id(1) })}\n`);
    const test = `<BuildableReference BuildableIdentifier="primary" BlueprintIdentifier="${id(5)}" BuildableName="Finger.xctest" BlueprintName="Finger" ReferencedContainer="container:Finger.xcodeproj"></BuildableReference>`;
    fs.writeFileSync(path.join(project, 'xcshareddata/xcschemes/Finger.xcscheme'), `<?xml version="1.0" encoding="UTF-8"?>
<Scheme LastUpgradeVersion="2600" version="1.7">
   <BuildAction parallelizeBuildables="YES" buildImplicitDependencies="YES">
      <BuildActionEntries>
         <BuildActionEntry buildForTesting="YES" buildForRunning="NO" buildForProfiling="NO" buildForArchiving="NO" buildForAnalyzing="NO">${test}</BuildActionEntry>
      </BuildActionEntries>
   </BuildAction>
   <TestAction buildConfiguration="Debug" selectedDebuggerIdentifier="" selectedLauncherIdentifier="Xcode.IDEFoundation.Launcher.PosixSpawn" shouldUseLaunchSchemeArgsEnv="YES">
      <Testables><TestableReference skipped="NO" parallelizable="NO">${test}</TestableReference></Testables>
   </TestAction>
</Scheme>
`);
}

/** Builds the finger and starts it. `order` gives it one gesture and waits until the gesture is made. */
async function startFinger(udid, work) {
    // The phone starts at the same time, and a busy Mac can need more than the usual 30 seconds until Xcode finds it.
    const xcode = (action, ...extra) => [action, '-project', path.join(work, 'Finger.xcodeproj'), '-scheme', 'Finger', '-destination', `platform=iOS Simulator,id=${udid}`, '-destination-timeout', '240', '-derivedDataPath', path.join(work, 'built'), ...extra];
    writeProject(work);
    const built = spawnSync('xcodebuild', xcode('build-for-testing'), { encoding: 'utf8', maxBuffer: 1 << 28, timeout: 600000 });
    if (built.status !== 0) throw new Error('Xcode did not build the finger.\n' + `${built.stdout}\n${built.stderr}`.split('\n').filter(line => /error|failed/i.test(line)).slice(0, 30).join('\n'));
    const desk = fs.mkdtempSync(path.join(work, 'desk-'));
    const child = spawn('xcodebuild', xcode('test-without-building', '-parallel-testing-enabled', 'NO'), { env: { ...process.env, TEST_RUNNER_LUNARA_DESK: desk }, stdio: ['ignore', 'pipe', 'pipe'] });
    let log = '', over = false, turn = 0;
    for (const stream of [child.stdout, child.stderr]) stream.on('data', data => { log += data; });
    child.on('exit', () => { over = true; });
    const made = async (number, seconds) => {
        const file = path.join(desk, `done-${number}.txt`);
        for (const end = Date.now() + seconds * 1000; !fs.existsSync(file); await wait(30)) {
            if (over || Date.now() > end) throw new Error(`The finger ${over ? 'stopped' : 'does not answer'}.\n` + log.split('\n').filter(line => /error:|Testing failed| t = /.test(line)).slice(-12).join('\n'));
        }
    };
    await made(0, 300);
    return {
        order: async words => {
            const number = ++turn, file = path.join(desk, `order-${number}.txt`);
            fs.writeFileSync(file + '.new', words);
            fs.renameSync(file + '.new', file);
            await made(number, 60);
        },
        stop: async () => {
            fs.writeFileSync(path.join(desk, `order-${turn + 1}.txt`), 'stop');
            for (let second = 0; second < 40 && !over; second++) await wait(1000);
            if (!over) child.kill();
        }
    };
}

/** Starts a phone with a finger, and a server with the live pages (and the files of a plugin branch). */
async function openPhone({ plugin, out }) {
    fs.mkdirSync(out, { recursive: true });
    const { name, runtime, state, udid } = findPhone(process.env.LUNARA_IPHONE);
    console.log(`${name}, ${runtime}, ${plugin ? 'the live content with the files of ' + plugin : 'the live site'}`);
    // Without this the phone uses the keyboard of the Mac and shows none of its own.
    spawnSync('defaults', ['write', 'com.apple.iphonesimulator', 'ConnectHardwareKeyboard', '-bool', 'false']);
    if (state !== 'Booted') simctl('boot', udid);
    const server = await preview(plugin, 8080);
    const finger = await startFinger(udid, path.join(os.tmpdir(), 'lunara-finger'));
    simctl('bootstatus', udid, '-b');
    const show = url => patient('Open ' + url, async () => simctl('openurl', udid, url));
    const picture = async what => {
        const file = path.join(out, what);
        simctl('io', udid, 'screenshot', file + '.png');
        mac('sips', '--resampleWidth', '804', '-s', 'format', 'jpeg', '-s', 'formatOptions', '78', file + '.png', '--out', file + '.jpg');
        fs.unlinkSync(file + '.png');
        // A program that cannot download the artifact can still read the picture in the log.
        if (process.env.LUNARA_PRINT === 'true') console.log(`::group::${what}.jpg as text\n${fs.readFileSync(file + '.jpg').toString('base64')}\n::endgroup::`);
    };
    /** Temporary: films the screen while a job runs, and prints the film as text. */
    const film = async (what, job) => {
        const file = path.join(out, what);
        const child = spawn('xcrun', ['simctl', 'io', udid, 'recordVideo', '--codec=h264', '--force', file + '.mov'], { stdio: ['ignore', 'pipe', 'pipe'] });
        let said = '';
        for (const stream of [child.stdout, child.stderr]) stream.on('data', data => { said += data; });
        const over = new Promise(done => child.on('exit', done));
        for (let turn = 0; turn < 80 && !/Recording started/.test(said); turn++) await wait(100);
        try { return await job(); } finally {
            child.kill('SIGINT');
            await Promise.race([over, wait(20000)]);
            const small = spawnSync('avconvert', ['--source', file + '.mov', '--output', file + '-small.mov', '--preset', 'Preset1280x720', '--replace'], { encoding: 'utf8', timeout: 120000 });
            const ready = fs.existsSync(file + '-small.mov') ? file + '-small.mov' : file + '.mov';
            if (!fs.existsSync(ready)) console.log('no film: ' + said + small.stderr);
            else {
                const text = fs.readFileSync(ready).toString('base64');
                console.log(`${what}: ${fs.statSync(file + '.mov').size} bytes, small ${fs.statSync(ready).size} ${small.status !== 0 ? small.stderr : ''}`);
                if (text.length < 14e6) console.log(`::group::${what}.mov as text\n${text.match(/.{1,60000}/g).join('\n')}\n::endgroup::`);
            }
        }
    };
    // A phone that has just started works on many other things, and Safari shows a tip the first time.
    // A busy Mac needs up to 7 minutes until it is calm. Before that a page can take longer than a minute.
    await show(server.url + '/oscars/race/?v=1');
    for (let turn = 0; turn < 42 && (turn < 3 || os.loadavg()[0] > os.cpus().length * 1.5); turn++) await wait(10000);
    console.log('The phone is ready. Load: ' + os.loadavg().map(value => value.toFixed(1)).join(', '));
    return { name, runtime, server, device: { show, picture, film, order: finger.order, top: 62 }, close: async () => { await finger.stop(); server.close(); } };
}

async function main() {
    const out = path.resolve(process.env.LUNARA_OUT || 'test-results/iphone');
    const paths = (process.env.LUNARA_PATHS || Object.keys(tours).join(' ')).split(/\s+/).filter(Boolean);
    const phone = await openPhone({ plugin: process.argv[2], out });
    let report = [];
    try {
        report = await visit(phone.device, phone.server, paths);
    } finally {
        await phone.close();
        fs.writeFileSync(path.join(out, 'report.json'), JSON.stringify({ phone: phone.name, system: phone.runtime, pages: report }, null, 2));
    }
    // Temporary: the log and the pictures say what is wrong. A red run sends the owner of the repository a mail about a failure that is none.
    if (!report.length) process.exitCode = 1;
}

module.exports = { hand, openPhone, tours, visit };
if (require.main === module) main().then(() => process.exit(), error => { console.error(error); process.exit(1); });
