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
    /**
     * Taps an element, and keeps a tape of what the page got: Safari can take the finger and give no click.
     * `clicked` says if the click came, and `tape` what came at which millisecond.
     */
    const press = async target => {
        const node = await element(target);
        const spot = await rest(node);
        await run(`const seen = window.lunaraTape = { on: arguments[0], start: performance.now(), list: [] };
            if (!window.lunaraTapes) {
                window.lunaraTapes = true;
                for (const name of ["pointerdown", "pointerup", "pointercancel", "mousemove", "mousedown", "click"]) addEventListener(name, event => {
                    const now = window.lunaraTape;
                    now.list.push({ name, at: Math.round(performance.now() - now.start), x: Math.round(event.clientX), y: Math.round(event.clientY), hit: now.on.contains(event.target) });
                }, { capture: true, passive: true });
            }`, node);
        await touch(spot);
        const tape = () => run('return window.lunaraTape ? window.lunaraTape.list : []');
        let list = [];
        for (let turn = 0; turn < 15 && !list.some(event => event.name === 'click'); turn++) { await wait(100); list = await tape(); }
        const down = list.find(event => event.name === 'pointerdown'), click = list.find(event => event.name === 'click');
        if (!down) throw new Error(`The finger did not reach the page at ${spot.x}, ${spot.y}.`);
        if (!down.hit || (click && !click.hit)) throw new Error(`The finger missed: it aimed at ${spot.x}, ${spot.y}. The page got ${JSON.stringify(list)}`);
        return { clicked: Boolean(click), tape: list.map(event => `${event.name} ${event.at}`).join(', ') };
    };
    const tap = async target => {
        let { clicked, tape } = await press(target);
        // On a slow Mac the finger can rest too long. The phone then takes the tap for a long press, and cancels it.
        for (let turn = 0; turn < 2 && /pointercancel/.test(tape); turn++) ({ clicked, tape } = await press(target));
        if (!clicked) throw new Error(`Safari gave up a tap on ${typeof target === 'string' ? target : 'an element'}: the finger came, the click did not (${tape}). Did a link or a picture come into view at that moment?`);
    };
    /** Slides a finger over the glass, and lets it rest there for some seconds before it goes up. */
    const key = spot => glass.order(`tap ${spot.x} ${spot.y}`);
    const slide = (from, to, seconds = 0.1) => glass.order(`slide ${from.x} ${from.y + glass.top} ${to.x} ${to.y + glass.top} ${seconds}`);
    return { run, until, element, place, rest, touch, key, level, press, tap, slide };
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

/** A visitor types a name and takes a match. */
async function choose(phone, field, typed, name) {
    let open = await write(phone, field, typed);
    const match = await phone.until(`the match "${name}"`, 'return Array.from(document.querySelectorAll("[role=option]")).find(node => node.checkVisibility() && node.innerText.includes(arguments[0]))', name);
    await wait(900);
    const room = await phone.run(`const eye = visualViewport, start = document.documentElement.getBoundingClientRect().top + eye.pageTop;
        const list = arguments[0].closest("[role=listbox]"), frame = list.getBoundingClientRect();
        const all = Array.from(list.querySelectorAll("[role=option]")).filter(node => node.checkVisibility()).map(node => node.getBoundingClientRect());
        const low = Math.min(frame.bottom, start + eye.height) + 1, high = Math.max(frame.top, start) - 1;
        return { all: all.length, seen: all.filter(box => box.top >= high && box.bottom <= low).length, field: Math.round(document.activeElement.getBoundingClientRect().top - start), free: Math.round(eye.height), scrolls: list.scrollHeight > list.clientHeight + 1 };`, match);
    await phone.picture(`${phone.id(field)}-matches`);
    phone.say(`"${typed}": ${room.seen} of ${room.all} matches stand above the keyboard (the field is ${room.field} below the top, ${room.free} are free${room.scrolls ? ', the list scrolls' : ''})`);
    if (room.seen < Math.min(4, room.all)) phone.fault('the keyboard covers the matches');
    await phone.tap(match);
    await phone.until('a closed list of matches', 'return !Array.from(document.querySelectorAll("[role=option]")).some(node => node.checkVisibility())');
    for (let turn = 0; turn < 24 && open; turn++) { await wait(250); open = await phone.run(keyboard); }
    if (open) phone.fault('the keyboard stays over the answer');
    const taken = await phone.run('return document.querySelector(arguments[0]).value', field);
    if (taken !== name) phone.fault(`a tap on "${name}" leaves "${taken}" in the field`);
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
        const at = (await phone.run(now)).at;
        const next = await phone.until('the next year', `const now = (() => { ${now} })(); return now.at !== arguments[0] && now;`, at);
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

/** Two rivals: a tap on another year, or on another face, shows that race, and its two scenes stand on the screen. */
async function rival(phone, what) {
    const duel = `const meets = Array.from(document.querySelectorAll('[data-llv-meet]')), at = meets.findIndex(meet => !meet.hidden);
        if (meets.length < 2) return null;
        const { top, bottom } = meets[at].firstElementChild.getBoundingClientRect();
        return { at, top: Math.round(top), bottom: Math.round(bottom) };`;
    const before = await phone.run(duel);
    if (!before) return;
    await phone.tap('[data-ledger-duel] [aria-pressed="false"]');
    await wait(1200);
    const after = await phone.run(duel);
    if (after.at === before.at) phone.fault('a tap on a rival changes nothing');
    else phone.say(`a tap on a rival shows race ${after.at + 1}, its scenes stand at ${after.top} to ${after.bottom}`);
    if (after.bottom < (after.bottom - after.top) / 2) phone.fault(`a tap on a rival changes two scenes above the screen: they end at ${after.bottom}`);
    await phone.picture(what);
}

/**
 * The Oscars page of one film, person or company: it turns by itself, a finger runs along the strip and pulls the next
 * scene in, and the way back finds the same nomination.
 */
async function nominations(phone) {
    const now = `const noms = Array.from(document.querySelectorAll('[data-llv-nom]')), at = noms.findIndex(nom => !nom.hidden), screen = document.querySelector('[data-llv-screen]'), reel = document.querySelector('[data-llv-reel]');
        const box = node => { const { left, top, right, bottom } = node.getBoundingClientRect(); return [left, top, right, bottom].map(Math.round); };
        const image = screen.lastElementChild && screen.lastElementChild.querySelector('img'), faces = Array.from(noms[at].querySelectorAll('.llv-nom__faces img'));
        return { at, of: noms.length, open: noms.filter(nom => !nom.hidden).length, title: noms[at].querySelector('.llv-nom__title').innerText, path: location.pathname, hash: location.hash, page: Math.round(scrollY), glass: innerHeight,
            screen: box(screen), strip: box(reel), words: box(noms[at].querySelector('.llv-nom__title')), scenes: screen.children.length, picture: Boolean(image && image.complete && image.naturalWidth), faces: faces.length, empty: faces.filter(face => !(face.complete && face.naturalWidth)).length,
            word: document.querySelector('[data-llv-play]').getAttribute('aria-label') };`;
    const middle = box => ({ x: Math.round((box[0] + box[2]) / 2), y: Math.round((box[1] + box[3]) / 2) });
    /** Waits until the page rests on a nomination, and says what is not as it should be. */
    const rests = async (what, at, page) => {
        await phone.until(what, `const now = (() => { ${now} })(); return now.at === arguments[0]`, at).catch(() => {});
        await wait(1600);
        const here = await phone.run(now);
        phone.say(`${what}: ${here.at + 1} of ${here.of}, ${here.title}`);
        if (here.at !== at) phone.fault(`${what} shows ${here.at + 1} and not ${at + 1}`);
        if (here.open !== 1 || here.scenes !== 1 || !here.picture) phone.fault(`after ${what}: ${here.open} nominations, ${here.scenes} scenes, ${here.picture ? 'with' : 'without'} its picture`);
        if (here.empty) phone.fault(`after ${what}: ${here.empty} of ${here.faces} faces are not there`);
        if (page !== undefined && Math.abs(here.page - page) > 2) phone.fault(`${what} moves the page by ${here.page - page}`);
        return here;
    };

    await phone.film('film-load', async () => {
        await phone.run('location.reload()').catch(() => {});
        await wait(400);
        await phone.until('the page again', 'return document.readyState === "complete" && Boolean(document.querySelector(".llv-nom"))');
        await wait(1800);
    });
    const first = await phone.run(now);
    phone.say('the first screen: ' + JSON.stringify(first));
    if (first.words[3] > first.glass) phone.fault(`the name of the nomination ends ${first.words[3] - first.glass} below the first screen`);
    // It turns by itself, and a finger on the strip stops it. Under the finger, the scenes follow at once.
    let second;
    await phone.film('film-turns', async () => {
        const at = (await phone.run(now)).at;
        second = await phone.until('the next nomination', `const now = (() => { ${now} })(); return now.at !== arguments[0] && now;`, at);
        await wait(1500);
    });
    phone.say(`it turns by itself: ${second.at + 1} of ${second.of}, ${second.title}`);
    await phone.picture('turned');
    const line = Math.round((first.strip[1] + first.strip[3]) / 2), end = first.strip[2] - 6;
    const last = Math.floor((end - first.strip[0]) / (first.strip[2] - first.strip[0]) * first.of);
    let under;
    await phone.film('film-strip', async () => {
    const slide = phone.slide({ x: first.strip[0] + 30, y: line }, { x: end, y: line + 3 }, 4);
    slide.catch(() => {}); // The wait below tells of it.
    await phone.until('the last nomination under the finger', `const now = (() => { ${now} })(); return now.at === arguments[0] && now.word === 'Play'`, last);
    await wait(1500);
    await phone.picture('finger');
    under = await phone.run(now);
    if (under.empty || !under.picture) phone.fault(`under a finger that rests, ${under.empty} of ${under.faces} faces are not there${under.picture ? '' : ', and no scene'}`);
    await slide;
    await wait(900);
    });
    await rests('a finger that runs along the strip', last, first.page);
    await phone.picture('last');

    const start = await phone.run('return arguments[0].parentNode.children.length > 5 ? 3 : 1', await phone.element('[data-llv-reel] > li'));
    await phone.tap(`[data-llv-go="${start}"]`);
    let here = await rests('a tap on a slice', start, first.page);
    if (here.hash !== await phone.run('return document.querySelector(arguments[0]).hash', `[data-llv-go="${start}"]`)) phone.fault('the address does not name the nomination: ' + here.hash);
    // A finger that goes sideways over the scene pulls the next one in. A short pull lets it go back.
    const spot = middle(here.screen);
    await phone.film('film-pull', async () => {
        await phone.slide({ x: 300, y: spot.y }, { x: 100, y: spot.y + 6 }, 0);
        await rests('a pull to the left', start + 1, first.page);
        await phone.slide({ x: 100, y: spot.y }, { x: 300, y: spot.y + 6 }, 0);
        await rests('a pull to the right', start, first.page);
        await phone.slide({ x: 220, y: spot.y }, { x: 170, y: spot.y + 2 }, 0.6);
        await rests('a short pull', start, first.page);
    });
    // A finger that goes up moves the page, and nothing else.
    await phone.slide({ x: spot.x, y: spot.y + 60 }, { x: spot.x + 4, y: spot.y - 140 }, 0);
    await phone.until('the page moves', 'return scrollY > 80').catch(() => {});
    here = await phone.run(now);
    if (here.page < 80) phone.fault(`a finger that goes up on the scene moves the page by ${here.page} only`);
    if (here.at !== start) phone.fault('a finger that goes up also turns the nomination');
    await phone.run('scrollTo({ top: 0, behavior: "instant" })');
    await wait(400);

    // Each part below, with all of its pictures.
    const parts = await phone.run('return Array.from(document.querySelectorAll(".llv-entity .llv-nom:not([hidden]) .llv-nom__race, .llv-entity > .llv-part")).filter(node => node.checkVisibility()).length');
    for (let part = 0; part < parts; part++) {
        const name = await phone.run('const node = Array.from(document.querySelectorAll(".llv-entity .llv-nom:not([hidden]) .llv-nom__race, .llv-entity > .llv-part")).filter(node => node.checkVisibility())[arguments[0]]; scrollTo({ top: scrollY + node.getBoundingClientRect().top - 24, behavior: "instant" }); return node.className.split(/[ _-]+/).pop()', part);
        await wait(1500);
        const waits = await phone.run('return Array.from(document.querySelectorAll(".llv-entity img")).filter(image => { const box = image.getBoundingClientRect(); return getComputedStyle(image.parentNode).visibility === "visible" && box.width && box.bottom > 0 && box.top < innerHeight && box.right > 0 && box.left < innerWidth && !(image.complete && image.naturalWidth); }).length');
        if (waits) phone.fault(`${name}: ${waits} pictures on the screen are not there`);
        await phone.picture(`part-${part + 1}-${name}`);
    }
    await rival(phone, 'rival');

    // A name opens its page, and the way back finds the same nomination.
    await phone.run('scrollTo({ top: 0, behavior: "instant" })');
    await wait(400);
    here = await phone.run(now);
    await phone.film('film-back', async () => {
        await phone.touch(await phone.rest(await phone.element('.llv-nom:not([hidden]) .llv-nom__title a')));
        await phone.until('the page behind the name', 'return document.readyState === "complete" && location.pathname !== arguments[0]', here.path);
        phone.say('the name opens ' + await phone.run('return location.pathname'));
        await wait(1200);
        await phone.run('history.back()').catch(() => {});
        await phone.until('the way back', 'return document.readyState === "complete" && location.pathname === arguments[0] && Boolean(document.querySelector("[data-llv-nom]"))', here.path);
        await wait(1500);
    });
    await rests('the way back', here.at);
    await phone.picture('back');
}

/** Temporary: a page without a strip, and pages with rare parts. Every screen of it, one after the other. */
async function screens(phone) {
    await phone.film('film-load', async () => {
        await phone.run('location.reload()').catch(() => {});
        await wait(400);
        await phone.until('the page again', 'return document.readyState === "complete" && Boolean(document.querySelector(".llv-nom"))');
        await wait(1800);
    });
    const high = await phone.run('return document.querySelector(".llv-entity").getBoundingClientRect().bottom + scrollY'), glass = await phone.run('return innerHeight');
    phone.say('first screen: ' + JSON.stringify(await phone.run('const box = name => { const node = document.querySelector(name); if (!node) return null; const { left, top, right, bottom } = node.getBoundingClientRect(); return [left, top, right, bottom].map(Math.round); }; return { screen: box(".llv-show__screen"), title: box("h1"), strip: box(".llv-reel"), name: box(".llv-nom:not([hidden]) .llv-nom__title"), race: box(".llv-nom:not([hidden]) .llv-nom__race"), glass: innerHeight }')));
    let turn = 0;
    for (let top = glass - 98; top < high && turn < 6; top += glass - 160) {
        await phone.run('scrollTo({ top: arguments[0], behavior: "instant" })', top);
        await wait(1500);
        const waits = await phone.run('return Array.from(document.querySelectorAll(".llv-entity img")).filter(image => { const box = image.getBoundingClientRect(); return getComputedStyle(image.parentNode).visibility === "visible" && box.width && box.bottom > 0 && box.top < innerHeight && box.right > 0 && box.left < innerWidth && !(image.complete && image.naturalWidth); }).length');
        if (waits) phone.fault(waits + ' pictures on the screen are not there');
        await phone.picture('screen-' + ++turn);
    }
    if (await phone.run('return Boolean(document.querySelector(".llv-nom:not([hidden]) details, .llv-entity > .llv-part details"))')) {
        await phone.tap('.llv-entity details > summary');
        await wait(700);
        await phone.picture('remark');
        phone.say('the remark is open: ' + await phone.run('return document.querySelector(".llv-entity details").open'));
    }
}

/** Temporary: a finger on a page whose pictures are not there yet, and a page that lost its connection. */
async function late(phone) {
    const now = `const noms = Array.from(document.querySelectorAll('[data-llv-nom]')), at = noms.findIndex(nom => !nom.hidden), screen = document.querySelector('[data-llv-screen]'), scenes = JSON.parse(document.querySelector('[data-llv-pictures]').textContent).scenes;
        const box = screen.lastElementChild, still = box && box.querySelector('.llv-show__still'), good = image => image.complete && image.naturalWidth > 0;
        const shown = Array.from(document.querySelectorAll('.llv-entity img')).filter(image => { const { width, right, left, top } = image.getBoundingClientRect(); return image.checkVisibility({ visibilityProperty: true }) && width && right > 0 && left < innerWidth && top < innerHeight + 100; });
        const broken = Array.from(document.querySelectorAll('.llv-entity img[src]')).filter(image => image.complete && !image.naturalWidth && image.checkVisibility() && !(image.loading === 'lazy' && !image.currentSrc)).map(image => image.src.slice(-40));
        const strip = Array.from(document.querySelectorAll('.llv-reel__slice img'));
        return { at, title: noms[at].querySelector('.llv-nom__title').innerText, stage: still ? still.tagName + (still.tagName === 'IMG' && !good(still) ? ' empty' : '') : 'nothing', right: Boolean(box && box.dataset.key === scenes[at]), wide: still ? still.naturalWidth || still.width : 0,
            strip: strip.filter(good).length + ' of ' + strip.length, pictures: shown.length, there: shown.filter(good).length, broken: broken.length, line: (({ left, top, right, bottom }) => [left, top, right, bottom].map(Math.round))(document.querySelector('[data-llv-reel]').getBoundingClientRect()), screen: (({ left, top, right, bottom }) => [left, top, right, bottom].map(Math.round))(screen.getBoundingClientRect()) };`;
    const says = async (what, stage) => {
        const here = await phone.run(now);
        phone.say(what + ': ' + JSON.stringify(here));
        if (!here.right || !stage.includes(here.stage)) phone.fault(`${what}: the stage shows ${here.stage}${here.right ? '' : ' of another scene'} under ${here.title}`);
        return here;
    };
    const passes = [];
    const again = async hold => {
        // The first scene is the one that the server names. The stage can show another one at this moment.
        await phone.run('window.lunaraFirst = ""; fetch(location.pathname).then(answer => answer.text()).then(text => { window.lunaraFirst = new DOMParser().parseFromString(text, "text/html").querySelector(".llv-show__still").getAttribute("src").split("/").pop(); }); return true');
        const file = await phone.until('the first scene of the page', 'return window.lunaraFirst');
        passes.push(file);
        phone.line.pass = passes;
        phone.line.hold = hold;
        await phone.run('scrollTo({ top: 0, behavior: "instant" }); location.hash = ""; location.reload()').catch(() => {});
        await wait(500);
        await phone.until('the page again', 'return document.readyState !== "loading" && Boolean(document.querySelector(".llv-show__still") && document.querySelector(".llv-show__still").naturalWidth)');
        await wait(1200);
    };
    // The line brings the first scene and then nothing.
    await again('wait');
    let here = await says('the first scene alone', ['IMG']);
    await phone.picture('late-start');
    const first = here, y = Math.round((here.line[1] + here.line[3]) / 2), x = i => Math.round(here.line[0] + (here.line[2] - here.line[0]) * (i + 0.5) / Number(here.strip.split(' of ')[1]));
    await phone.film('film-late', async () => {
        const slide = phone.slide({ x: x(1), y }, { x: x(Number(first.strip.split(' of ')[1]) - 2), y: y + 3 }, 3);
        slide.catch(() => {});
        await phone.until('a nomination under the finger', `const now = (() => { ${now} })(); return now.at > 9`);
        await wait(1200);
        here = await says('a finger on the strip, no picture is there', ['CANVAS']);
        await phone.picture('late-finger');
        await slide;
        await wait(400);
        await phone.touch({ x: x(4), y });
        await wait(1900);
        here = await says('a tap, no picture is there', ['CANVAS']);
        await phone.picture('late-tap');
        const spot = { x: 300, y: Math.round((here.screen[1] + here.screen[3]) / 2) };
        await phone.slide(spot, { x: 100, y: spot.y + 6 }, 0);
        await wait(1900);
        const next = await says('a pull, no picture is there', ['CANVAS']);
        if (next.at === here.at) phone.fault('a pull does not bring the next scene');
        await phone.picture('late-pull');
        phone.line.go();
        await wait(4500);
    });
    here = await says('the pictures are there', ['IMG']);
    if (here.pictures !== here.there || here.broken || here.wide < 402 * Math.min(await phone.run('return devicePixelRatio'), 2) * 0.9) phone.fault(`${here.pictures - here.there} pictures are not there, and the scene is ${here.wide} wide`);
    await phone.picture('late-end');
    // The phone loses its connection after the first scene, and gets it back.
    await again('cut');
    here = await says('without a connection', ['IMG']);
    await phone.picture('cut-start');
    await phone.touch({ x: x(Number(here.strip.split(' of ')[1]) - 3), y });
    await wait(1900);
    here = await says('a tap without a connection', ['CANVAS']);
    await phone.picture('cut-tap');
    phone.line.go();
    const before = phone.line.asked.length;
    await phone.run('window.dispatchEvent(new Event("online"))');
    await wait(5000);
    here = await says('the connection is back', ['IMG']);
    phone.say(`the page asked for ${phone.line.asked.length - before} pictures again`);
    if (here.pictures !== here.there || here.broken || here.strip.split(' of ')[0] !== here.strip.split(' of ')[1]) phone.fault('not every picture came back: ' + JSON.stringify(here));
    await phone.picture('cut-end');
    // The visitor leaves while the pictures are on their way, and comes back.
    await again('wait');
    await phone.touch({ x: x(9), y });
    await wait(1900);
    const left = await says('a tap, then away', ['CANVAS', 'IMG']);
    await leave(phone);
    here = await says('the way back', ['IMG']);
    phone.say(`the browser kept the page: ${await phone.run('return window.lunaraKept || 0')}`);
    if (here.at !== left.at || here.pictures !== here.there || here.broken || here.strip.split(' of ')[0] !== here.strip.split(' of ')[1]) phone.fault('the way back: ' + JSON.stringify(here));
    await phone.picture('way-back');
}

/** Temporary: to another page while pictures are still on their way, and back when the line is free. */
async function leave(phone) {
    const path = await phone.run('return location.pathname');
    await phone.run('const link = document.createElement("a"); link.href = "/oscars/title/tt19770238/"; document.body.append(link); setTimeout(() => link.click(), 50)');
    await phone.until('the other page', 'return document.readyState === "complete" && location.pathname !== arguments[0]', path);
    await wait(600);
    phone.line.go();
    await phone.run('setTimeout(() => history.back(), 50)');
    await phone.until('the way back', 'return document.readyState === "complete" && location.pathname === arguments[0]', path);
    await wait(5500);
}

/** Temporary: a live page that a visitor leaves too early. Which pictures are lost on the way back? */
async function early(phone) {
    const now = `const all = Array.from(document.images).filter(image => image.getAttribute('src') || image.srcset), good = image => image.complete && image.naturalWidth > 0;
        const seen = all.filter(image => { const { width, right, left, top, bottom } = image.getBoundingClientRect(); return image.checkVisibility({ visibilityProperty: true }) && width && right > 0 && left < innerWidth && top < innerHeight && bottom > 0; });
        return { kept: window.lunaraKept || 0, screen: seen.filter(good).length + ' of ' + seen.length, eager: all.filter(image => image.loading !== 'lazy' && good(image)).length + ' of ' + all.filter(image => image.loading !== 'lazy').length, all: all.filter(good).length + ' of ' + all.length,
            lost: all.filter(image => image.complete && !image.naturalWidth).map(image => (image.currentSrc || image.src).split('/').pop().slice(0, 40)).slice(0, 6) };`;
    phone.say('at first: ' + JSON.stringify(await phone.run(now)));
    phone.line.hold = 'wait';
    phone.line.pass = '';
    await phone.run('setTimeout(() => location.reload(), 50)');
    await wait(1500);
    await phone.until('the page again', 'return document.readyState !== "loading"');
    await wait(2500);
    phone.say('no picture is there yet: ' + JSON.stringify(await phone.run(now)));
    const asked = phone.line.asked.length;
    await leave(phone);
    phone.say('the way back: ' + JSON.stringify(await phone.run(now)));
    await phone.picture('early-back');
    phone.say('the script of this branch came ' + (phone.line.themed || 0) + ' times, and the pictures were asked for ' + (phone.line.asked.length - asked) + ' times after the visitor left');
}

/** What a visitor does on each page. */
const tours = {
    '/late/oscars/name/nm0000658/': late,
    '/late/oscars/title/tt0120338/': late,
    '/late/': early,
    '/late/journal/': early,
    '/late/reviews/': early,
    '/late/oscars/ceremony/98/': early,
    '/oscars/title/tt1454029/': screens,
    '/oscars/ceremony/98/': ceremony,
    '/oscars/title/tt0120338/': nominations,
    '/oscars/name/nm0000658/': nominations,
    '/journal/': headlines,
    '/': headlines,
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
    },
    '/oscars/play/': async phone => {
        await phone.until('the nominees', 'return document.querySelectorAll(".llv-nominee").length > 1');
        await phone.tap('.llv-nominee');
        phone.say(await phone.until('the answer', words, '.llv-verdict', 'Right|won|shared'));
        await wait(900);
        await phone.picture('answer');
    },
    '/oscars/': async phone => {
        await wall(phone, 'parasi', 'Parasite');
        const closed = 'return document.querySelectorAll(".lunara-oscars-folds details:not([open])").length';
        const before = await phone.run(closed);
        await phone.tap('.lunara-oscars-folds details:not([open]) > summary');
        await wait(700);
        if (await phone.run(closed) !== before - 1) phone.fault('a tap does not open a section');
        else phone.say('a tap opens a section');
        // The small race plays when it comes into view, and its link has to work at that moment.
        const link = await phone.element('a[data-llv-open][href*="/oscars/race/"]');
        await phone.touch(await phone.rest(link));
        await phone.until('the page of the race after a tap on its link', 'return location.pathname === "/oscars/race/"');
        phone.say('a tap on "Open the race" opens it while the small race plays');
    }
};

const layout = `const root = document.documentElement;
return {
    title: document.title,
    screen: innerWidth + ' by ' + innerHeight,
    sideways: root.scrollWidth - root.clientWidth,
    height: root.scrollHeight,
    brokenPictures: Array.from(document.images).filter(image => image.complete && !image.naturalWidth && image.currentSrc).map(image => image.currentSrc.slice(0, 120)),
    fieldsThatZoom: Array.from(document.querySelectorAll('main input, main select, main textarea')).filter(field => field.checkVisibility() && field.type !== 'range' && parseFloat(getComputedStyle(field).fontSize) < 16).map(field => field.id || field.className)
};`;

/** Goes through the pages. `device` shows a page, takes a picture, and moves the finger with `order`. */
async function visit(device, server, paths) {
    const report = [];
    const look = async (route, job) => {
        const page = { route, seen: [], faults: [] };
        const name = route.replace(/^\/|\/$/g, '').replace(/[^a-z0-9]+/gi, '-') || 'home';
        const phone = {
            ...hand(server.run, device),
            id: field => field.replace(/^#llv-/, '').replace('wall-find', 'search'),
            picture: what => device.picture(`${name}-${what}`),
            film: (what, job) => device.film ? device.film(`${name}-${what}`, job) : job(),
            say: text => page.seen.push(text),
            line: server.line,
            fault: text => page.faults.push(text)
        };
        report.push(page);
        try {
            const visitor = String(Date.now());
            await device.show(`${server.url}${route}?v=${visitor}`);
            let ready = false;
            for (let turn = 0; turn < 5 && !ready; turn++) ready = await phone.until(route, 'return document.readyState === "complete" && location.search.includes(arguments[0])', visitor).catch(() => false);
            if (!ready) throw new Error('The page did not load in one minute.');
            await phone.run('window.lunaraErrors = []; addEventListener("error", event => window.lunaraErrors.push(event.message))');
            await wait(3000);
            const { sideways, brokenPictures, fieldsThatZoom, ...rest } = await phone.run(layout);
            Object.assign(page, rest);
            if (sideways) phone.fault(`the page is ${sideways} too wide`);
            for (const picture of brokenPictures) phone.fault('a broken picture: ' + picture);
            for (const field of fieldsThatZoom) phone.fault('Safari makes the page larger for this field: ' + field);
            await job(phone);
            for (const error of await phone.run('return window.lunaraErrors || []')) phone.fault('a script error: ' + error);
        } catch (error) {
            phone.fault(error.message);
            await phone.picture('fault');
        }
        console.log(JSON.stringify(page, null, 2));
    };
    let level = false;
    for (const route of paths) {
        await look(route, async phone => {
            await phone.picture('open');
            if (!level) { await phone.level(); level = true; }
            if (tours[route]) await tours[route](phone);
        });
    }
    await device.order('side');
    level = false; // The bar of Safari has another height now.
    for (const route of paths.slice(0, 2)) {
        await look(route, async phone => {
            await phone.picture('side');
            if (!level) { await phone.level(); level = true; }
            await rival(phone, 'side-rival');
            // Temporary: a scene with a light sky behind the words.
            if (route.includes('tt0120815')) {
                await phone.run('scrollTo({ top: 0, behavior: "instant" }); document.querySelectorAll(".llv-reel__slice")[7].click()');
                await wait(2500);
                await phone.picture('side-light');
            }
        });
    }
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
    const xcode = (action, ...extra) => [action, '-project', path.join(work, 'Finger.xcodeproj'), '-scheme', 'Finger', '-destination', `platform=iOS Simulator,id=${udid}`, '-derivedDataPath', path.join(work, 'built'), ...extra];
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
            const small = spawnSync('avconvert', ['--source', file + '.mov', '--output', file + '-small.mov', '--preset', fs.statSync(file + '.mov').size > 12e6 ? 'Preset1280x720' : 'Preset1920x1080', '--replace'], { encoding: 'utf8', timeout: 120000 });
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
    await show(server.url + '/oscars/title/tt1454029/?v=1');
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
    if (!report.length || report.some(page => page.faults.length)) process.exitCode = 1;
}

module.exports = { hand, openPhone, tours, visit };
if (require.main === module) main().then(() => process.exit(), error => { console.error(error); process.exit(1); });
