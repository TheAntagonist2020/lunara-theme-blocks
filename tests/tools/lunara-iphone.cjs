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
    /** Finds the place of the page on the glass: a tap on the title, or on a picture, says where it came down. */
    const level = async () => {
        const spot = await rest(await until('a place without a link', 'return Array.from(document.querySelectorAll("h1, main figure")).find(node => node.checkVisibility() && node.offsetWidth > 40 && !node.closest("a"))'));
        await run('window.lunaraLevel = null; addEventListener("pointerdown", event => { window.lunaraLevel = { y: Math.round(event.clientY - visualViewport.offsetTop) }; }, { capture: true, once: true })');
        await touch(spot);
        glass.top += spot.y - (await until('the finger on the page', 'return window.lunaraLevel')).y;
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

/** Temporary: the pages with large stills. What each screen shows now. */
const seen = `return Array.from(document.querySelectorAll('.lunara-scenes')).map(root => {
    const screen = root.querySelector('.lunara-scenes-screen'), box = root.getBoundingClientRect();
    if (!screen || box.bottom < 60 || box.top > innerHeight - 60) return null;
    const frame = screen.getBoundingClientRect(), on = Array.from(screen.children).filter(one => one.classList.contains('is-on')), show = on.length === 1 ? on[0] : screen.children[0];
    return { part: root.className.replace(/lunara-scenes|is-live/g, '').trim(), top: Math.round(frame.top), high: Math.round(frame.height), on: on.length, film: show.innerText.replace(/\\s+/g, ' ').trim().slice(0, 60),
        loaded: Array.from(show.querySelectorAll('img')).every(image => image.complete && image.naturalWidth), bright: root.querySelectorAll('.lunara-scenes-part.is-on').length };
}).filter(Boolean)`;
const line = list => list.map(one => `${one.part} "${one.film}" top ${one.top}${one.loaded ? '' : ' NOT LOADED'}`).join(' | ');

/** Puts each part of the words at the line where a reader reads, and compares its film with the one on the screen. */
async function turns(phone, part) {
    const all = await phone.run('return document.querySelectorAll(arguments[0] + " .lunara-scenes-part").length', part), wrong = [];
    for (let k = 0; k < all; k++) {
        const at = await phone.run(`const root = document.querySelector(arguments[0]), one = root.querySelectorAll('.lunara-scenes-part')[arguments[1]], box = one.getBoundingClientRect(), low = root.querySelector('.lunara-scenes-screen').getBoundingClientRect().height;
            scrollTo({ top: scrollY + (box.top + box.bottom) / 2 - low - (innerHeight - 98 - low) * .5, behavior: 'instant' }); return Math.round(scrollY)`, part, k);
        await wait(1500);
        const now = await phone.run(`const root = document.querySelector(arguments[0]), parts = root.querySelectorAll('.lunara-scenes-part'), on = Array.from(root.querySelector('.lunara-scenes-screen').children).findIndex(one => one.classList.contains('is-on')), box = parts[arguments[1]].getBoundingClientRect(), frame = root.querySelector('.lunara-scenes-screen').getBoundingClientRect();
            return { want: Number(parts[arguments[1]].dataset.scene), on, bright: parts[arguments[1]].classList.contains('is-on'), top: Math.round(box.top), bottom: Math.round(box.bottom), frame: Math.round(frame.top), low: Math.round(frame.bottom) }`, part, k);
        phone.say(`${part} ${k} at ${at}: ${JSON.stringify(now)}`);
        if (now.on !== now.want) wrong.push(`${k} shows ${now.on} and not ${now.want}`);
        if ([1, 4, 7, 10].includes(k)) await phone.picture(`${part.replace(/\W/g, '')}-${k}`);
    }
    if (wrong.length > 2) phone.fault(`${part}: ${wrong.join('; ')}`); else phone.say(`${part}: ${all - wrong.length} of ${all} parts show their film at the middle of the free place`);
}

/** Slides a finger up the page again and again, as a reader does. */
async function read(phone, times, from = 600, to = 220) {
    const films = [];
    for (let turn = 0; turn < times; turn++) {
        await phone.slide({ x: 320, y: from }, { x: 320, y: to }, 0.02);
        await wait(650);
        const now = await phone.run(seen);
        for (const one of now) {
            const name = `${one.part}: ${one.film}`;
            if (films.at(-1) !== name && !films.includes(name)) films.push(name);
            if (one.on !== 1 && !/opening|notes|credits/.test(one.part)) phone.fault(`${one.on} films on the screen of ${one.part}`);
        }
    }
    return films;
}

async function aboutPage(phone) {
    phone.say('open: ' + line(await phone.run(seen)));
    let films;
    await phone.film('film-scroll', async () => { await wait(400); films = await read(phone, 14); await wait(400); });
    phone.say('a reader saw: ' + films.join(', '));
    await turns(phone, '.is-critic');
    await turns(phone, '.is-prose');
    await turns(phone, '.is-desk');
    for (const [name, target] of [['doors', '.lunara-doors'], ['desk', '.is-desk']]) {
        await phone.run('document.querySelector(arguments[0]).scrollIntoView({ block: "start", behavior: "instant" })', target);
        await wait(1600);
        await phone.picture(name);
    }
    await phone.run('scrollTo({ top: document.documentElement.scrollHeight, behavior: "instant" })');
    await wait(1600);
    await phone.picture('end');
    // A tap on the link to the scoring page, with the change between the 2 pages.
    const link = await phone.element('.is-critic a[href*="editorial-policy"]');
    await phone.rest(link);
    await phone.film('film-page', async () => {
        await wait(500);
        await phone.touch(await phone.rest(link));
        await phone.until('the scoring page', 'return location.pathname === "/editorial-policy/" && document.readyState === "complete"');
        await wait(2500);
    });
    phone.say('after the tap: ' + await phone.run('return location.pathname + location.hash + " at " + Math.round(scrollY)'));
    await phone.film('film-back', async () => {
        await phone.run('history.back()').catch(() => {});
        await phone.until('the way back', 'return location.pathname === "/about/" && document.readyState === "complete"');
        await wait(2500);
    });
    phone.say('the way back: ' + line(await phone.run(seen)) + ' at ' + await phone.run('return Math.round(scrollY)'));
    await phone.picture('back');
}

const scale = `const root = document.querySelector('.lunara-scale'), row = root.querySelector('[data-score].is-on'), strip = row.querySelector('.lunara-scale-strip'), box = root.getBoundingClientRect(), control = root.querySelector('.lunara-scale-control').getBoundingClientRect(), film = row.querySelector('.lunara-scale-film'), on = Array.from(root.querySelectorAll('.lunara-scale-screen > .is-on img'));
    const list = strip ? strip.getBoundingClientRect() : null;
    return { hash: location.hash, y: Math.round(scrollY), top: Math.round(box.top), score: row.dataset.score, film: film ? film.innerText : '', posters: strip ? strip.children.length : 0, left: strip ? Math.round(strip.scrollLeft) : 0, strip: list ? [Math.round(list.top), Math.round(list.bottom)] : null, still: on.map(image => image.naturalWidth + (image.complete ? '' : ' not complete')).join(' '),
        stars: { x: Math.round(control.left), y: Math.round(control.top), w: Math.round(control.width), h: Math.round(control.height) }, free: innerHeight }`;

async function policyPage(phone) {
    phone.say('open: ' + line(await phone.run(seen)));
    await phone.film('film-scroll', async () => { await wait(400); phone.say('a reader saw: ' + (await read(phone, 8)).join(', ')); });
    await turns(phone, '.is-rules');
    // A review links to its own score.
    await phone.run('setTimeout(() => { location.href = "/editorial-policy/?from=review#score-4-5"; }, 50)');
    await phone.until('the page with the score', 'return location.search === "?from=review" && document.readyState === "complete" && document.querySelector(".lunara-scale .is-on .lunara-scale-strip")');
    await wait(3500);
    let now = await phone.run(scale);
    phone.say('a link to 4.5: ' + JSON.stringify(now));
    if (now.score !== '4.5' || Math.abs(now.top) > 3) phone.fault('the link to a score does not come to its place: ' + JSON.stringify(now));
    if (now.strip && now.strip[1] > now.free - 98) phone.fault('the bar of Safari covers the posters: ' + now.strip[1]);
    await phone.picture('score');
    const spot = score => ({ x: Math.round(now.stars.x + now.stars.w * (score - 0.25) / 5), y: Math.round(now.stars.y + now.stars.h / 2) });
    await phone.film('film-stars', async () => {
        await wait(500);
        for (const [from, to] of [[4.5, 1.5], [1.5, 3.5], [3.5, 0.5], [0.5, 5]]) {
            await phone.slide(spot(from), spot(to), 0.3);
            await wait(1300);
            const next = await phone.run(scale);
            phone.say(`a finger from ${from} to ${to}: ${next.score}, ${next.posters} posters, "${next.film}", hash ${next.hash}, still ${next.still}, moved ${next.y - now.y}`);
            if (Number(next.score) !== to) phone.fault(`a finger from ${from} to ${to} gives ${next.score}`);
            if (Math.abs(next.y - now.y) > 2) phone.fault(`the page moves by ${next.y - now.y} while a finger slides over the stars`);
        }
    });
    await phone.touch(spot(4));
    await wait(1500);
    now = await phone.run(scale);
    phone.say('a tap on 4 stars: ' + JSON.stringify(now));
    if (now.score !== '4.0') phone.fault('a tap on the fourth star gives ' + now.score);
    await phone.picture('tap');
    const row = Math.round((now.strip[0] + now.strip[1]) / 2);
    await phone.film('film-posters', async () => {
        await wait(400);
        for (let turn = 0; turn < 3; turn++) { await phone.slide({ x: 340, y: row }, { x: 70, y: row }, 0.02); await wait(1500); }
    });
    const next = await phone.run(scale);
    phone.say('3 pulls on the posters: ' + JSON.stringify(next));
    if (next.left < 200 || next.film === now.film) phone.fault('the row of posters does not move under a finger');
    await phone.picture('posters');
    // A tap on a poster opens the review, and the way back finds the same score.
    const poster = await phone.run('const strip = document.querySelector(".lunara-scale .is-on .lunara-scale-strip"), low = strip.getBoundingClientRect(); return Array.from(strip.querySelectorAll("a")).find(one => { const box = one.getBoundingClientRect(); return box.left > low.left + 40 && box.right < innerWidth - 20; })');
    await phone.touch(await phone.rest(poster));
    await phone.until('the review', 'return location.pathname.startsWith("/reviews/") && document.readyState === "complete"');
    phone.say('a tap on a poster opens ' + await phone.run('return location.pathname'));
    await wait(1500);
    await phone.film('film-back', async () => {
        await phone.run('history.back()').catch(() => {});
        await phone.until('the way back', 'return location.pathname === "/editorial-policy/" && document.readyState === "complete"');
        await wait(2500);
    });
    const after = await phone.run(scale);
    phone.say('the way back: ' + JSON.stringify(after));
    if (after.score !== next.score || Math.abs(after.y - next.y) > 4) phone.fault('the way back loses the place: ' + JSON.stringify(after));
    await phone.picture('back');
    await phone.run('scrollTo({ top: document.documentElement.scrollHeight, behavior: "instant" })');
    await wait(1200);
    await phone.picture('end');
}

async function contactPage(phone) {
    phone.say('open: ' + line(await phone.run(seen)));
    const mail = await phone.run('const box = document.querySelector(".lunara-scenes-mail a").getBoundingClientRect(); return { top: Math.round(box.top), bottom: Math.round(box.bottom), left: Math.round(box.left), right: Math.round(box.right), free: innerHeight, wide: innerWidth }');
    phone.say('the address: ' + JSON.stringify(mail));
    if (mail.bottom > mail.free - 98) phone.fault('the bar of Safari covers the mail address');
    if (mail.right > mail.wide) phone.fault('the mail address is too wide');
    const small = await phone.run('return Array.from(document.querySelectorAll(".lunara-scenes-verse a, .lunara-scenes-mail a, .lunara-scenes-picture.is-on .lunara-scenes-film a")).map(one => { const box = one.getClientRects()[0], x = (box.left + box.right) / 2, hit = y => (document.elementFromPoint(x, y) || document.body).closest("a") === one; let from = (box.top + box.bottom) / 2, to = from; if (from > innerHeight - 100) return null; while (hit(from - 1) && to - from < 60) from--; while (hit(to + 1) && to - from < 90) to++; return [one.textContent.trim().slice(0, 24), Math.round(to - from + 1)]; }).filter(Boolean)');
    phone.say('room for a finger: ' + JSON.stringify(small));
    if (small.some(one => one[1] < 44)) phone.fault('a link is too small for a finger: ' + JSON.stringify(small));
    await phone.film('film-scroll', async () => { await wait(400); phone.say('a reader saw: ' + (await read(phone, 7, 520, 440)).join(', ')); });
    await phone.picture('end');
}

/** What a visitor does on each page. */
const tours = {
    '/about/': aboutPage,
    '/editorial-policy/': policyPage,
    '/contact/': contactPage,
    '/oscars/ceremony/98/': ceremony,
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
            film: (what, job) => device.film(`${name}-${what}`, job),
            say: text => page.seen.push(text),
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
    for (const route of paths) await look(route, phone => phone.picture('side'));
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
            const small = spawnSync('avconvert', ['--source', file + '.mov', '--output', file + '-small.mov', '--preset', 'Preset1920x1080', '--replace'], { encoding: 'utf8', timeout: 120000 });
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
    await show(server.url + '/about/?v=1');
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
