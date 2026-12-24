'use strict';
// Uses the live Oscars pages in the real Safari of a simulated iPhone, with real taps and the real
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
    /** Finds the place of the page on the glass: a tap on the title says where it came down. */
    const level = async () => {
        // The title of a page can be hidden, or stand under the header: any words that are no link will do.
        const words = await run('return Array.from(document.querySelectorAll("main h1, main h2, main h3, main p")).find(node => { const box = node.getBoundingClientRect(), x = box.left + box.width / 2, y = box.top + box.height / 2; const top = y > 130 && y < innerHeight - 130 && document.elementFromPoint(x, y); return top && node.contains(top) && !node.closest("a") && !top.closest("a, button") && !node.querySelector("a, button"); }) || null');
        if (!words) throw new Error('No words on this screen to tap on.');
        const spot = await rest(words);
        await run('window.lunaraSeen = []; const start = performance.now(); for (const name of ["touchstart", "touchend", "touchcancel", "pointerdown", "pointerup", "pointercancel", "click", "scroll", "visibilitychange", "pagehide"]) addEventListener(name, event => { const touch = event.changedTouches ? event.changedTouches[0] : event; window.lunaraSeen.push([name, Math.round(performance.now() - start), Math.round(touch.clientX || 0), Math.round(touch.clientY || 0), event.target.className || event.target.nodeName]); }, { capture: true, passive: true })');
        glass.words = await run('const box = arguments[0].getBoundingClientRect(); return [arguments[0].textContent.trim().slice(0, 40), Math.round(box.left), Math.round(box.top), Math.round(box.width), Math.round(box.height), Math.round(scrollY)]', words) + ' tap at ' + JSON.stringify(spot);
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

/** A visitor types a name and takes a match, with the keyboard of the phone on the screen. */
async function choose(phone, field, typed, name) {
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
        if (got !== typed) phone.fault(`the keys "${typed}" gave "${got}"`);
    } else {
        await phone.run('const field = document.querySelector(arguments[0]); field.value = arguments[1]; field.dispatchEvent(new Event("input", { bubbles: true }))', field, typed);
    }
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

/** What a visitor does on each page. */
const tours = {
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

const state = `const stage = document.querySelector('.lunara-debrief-stage'), parts = Array.from(stage.querySelectorAll('.lunara-debrief-stage-part')), box = stage.firstElementChild.getBoundingClientRect();
return { live: stage.matches('.is-live'), on: parts.findIndex(part => part.matches('.is-on')), words: parts.map(part => Number(getComputedStyle(part.querySelector('.lunara-debrief-stage-words').firstElementChild).opacity).toFixed(2)).join(' '), pictures: parts.map(part => { const image = part.querySelector('.lunara-debrief-stage-picture img'); return image && image.complete && image.naturalWidth ? 1 : 0; }).join(''), top: Math.round(box.top), bottom: Math.round(box.bottom), high: innerHeight, sideways: document.documentElement.scrollWidth - document.documentElement.clientWidth, y: Math.round(scrollY), born: Math.round(performance.timeOrigin) };`;
/** The Debrief on one stage: a finger goes through the films and back, taps a poster, swipes, and gives stars. */
async function debrief(phone) {
    const now = async what => { const at = await phone.run(state); phone.say(what + ': ' + JSON.stringify(at)); return at; };
    /** Waits until a film is on, on a slow Mac up to 12 seconds, and says how long it took. */
    const comes = async (what, film) => {
        const start = Date.now();
        while ((await phone.run(state)).on !== film && Date.now() - start < 12000) await wait(250);
        const took = Date.now() - start;
        await wait(1200);
        const at = await now(`${what} (after ${took} ms)`);
        if (at.on !== film) phone.fault(`${what} shows film ${at.on}`);
        return at;
    };
    await phone.run('const at = document.querySelector(".lunara-debrief-stage").getBoundingClientRect(); scrollTo({ top: scrollY + at.top - 260, behavior: "instant" })');
    await wait(3500);
    const first = await now('before the stage');
    if (!first.live) phone.fault('the stage is not live');
    await phone.picture('0-before');
    let at = first; const seen = [];
    for (let turn = 0; turn < 12 && !(at.on === 3 && at.bottom < at.high - 60) && at.bottom > 200; turn++) {
        await phone.slide({ x: 200, y: 560 }, { x: 200, y: 300 }, 0.05);
        await wait(1500);
        at = await now('slide ' + (turn + 1));
        if (seen[seen.length - 1] !== at.on) { seen.push(at.on); await phone.picture('film-' + at.on); }
    }
    // Under a review and on the Debrief page the page turns the films. On the reviews page only a tap or a swipe does.
    const turns = await phone.run('return document.querySelector(".lunara-debrief-stage").dataset.lunaraDebriefStage') === 'scroll' ? '0,1,2,3' : '0';
    if (seen.join() !== turns) phone.fault('the finger met the films in this order: ' + seen.join());
    for (let turn = 0; turn < 12 && at.on > 0; turn++) { await phone.slide({ x: 200, y: 300 }, { x: 200, y: 560 }, 0.05); await wait(1300); at = await now('back ' + (turn + 1)); }
    if (at.on !== 0) phone.fault('the way back ends on film ' + at.on);
    await phone.run('const stage = document.querySelector(".lunara-debrief-stage"); scrollTo({ top: scrollY + stage.getBoundingClientRect().top + 2, behavior: "instant" })');
    await wait(1200);
    const posters = await phone.run('return document.querySelectorAll(".lunara-debrief-stage-strip button").length');
    for (const n of [2, 1, 3, 0].filter(n => n < posters)) {
        const spot = await phone.place(await phone.run('return document.querySelectorAll(".lunara-debrief-stage-strip button")[arguments[0]]', n));
        await phone.touch(spot);
        at = await comes('a tap on poster ' + n, n);
        if (n === 1) await phone.picture('tap-1');
    }
    await phone.slide({ x: 330, y: 240 }, { x: 60, y: 240 }, 0);
    at = await comes('a swipe to the left', 1);
    await phone.slide({ x: 60, y: 240 }, { x: 330, y: 240 }, 0);
    at = await comes('a swipe to the right', 0);
    const own = await phone.run('const row = document.querySelector(".lunara-debrief-stage-slide"); if (!row) return null; const box = row.getBoundingClientRect(); return { left: Math.round(box.left), right: Math.round(box.right), y: Math.round(box.top + box.height / 2) }');
    if (own) {
        await phone.slide({ x: own.left + 20, y: own.y }, { x: Math.round(own.left + (own.right - own.left) * .7), y: own.y }, 0.4);
        await wait(900);
        phone.say('the stars of the reader: ' + await phone.run('return document.querySelector(".lunara-debrief-stage-own").innerText.replace(/\\s+/g, " ")'));
        await phone.picture('stars');
    }
    const last = await now('the end');
    if (last.born !== first.born) phone.fault('Safari loaded the page again: it stopped once');
}
const rowState = `const list = document.querySelector('.lunara-more-reviews-row'), box = list.getBoundingClientRect(), cards = Array.from(list.children).map(card => card.getBoundingClientRect()), top = visualViewport.offsetTop;
return { left: Math.round(list.scrollLeft), most: list.scrollWidth - list.clientWidth, page: Math.round(scrollY), wide: innerWidth, high: innerHeight, top: Math.round(box.top - top), bottom: Math.round(box.bottom - top), whole: cards.filter(card => card.left > -1 && card.right < innerWidth + 1).length, starts: cards.map(card => Math.round(card.left)).join(' '), poster: Math.round(list.querySelector('.lunara-more-reviews-poster').getBoundingClientRect().height), pictures: Array.from(list.querySelectorAll('img')).map(image => image.complete ? image.naturalWidth : 'waits').join(' '), sideways: document.documentElement.scrollWidth - innerWidth };`;
/** The row of reviews: a finger moves it to its end and back, moves the page over it, and opens a review. */
async function row(phone) {
    const now = async what => { const at = await phone.run(rowState); phone.say(what + ': ' + JSON.stringify(at)); return at; };
    await phone.run('document.querySelector(".lunara-more-reviews").scrollIntoView({ block: "center", behavior: "instant" })');
    await wait(4000);
    const first = await now('the row');
    if (first.left !== 0) phone.fault('the row does not begin with its first poster: ' + first.left);
    if (first.sideways > 0) phone.fault('the page is wider than the screen by ' + first.sideways);
    await phone.picture('row-0');
    const y = Math.round(first.top + first.poster / 2);
    let at = first;
    for (let turn = 1; turn < 9 && at.left < at.most - 2; turn++) {
        const before = at.left;
        await phone.slide({ x: 340, y }, { x: 90, y: y + 5 }, 0);
        await wait(2000);
        at = await now('swipe ' + turn);
        if (at.left < before + 60 && at.left < at.most - 2) phone.fault(`swipe ${turn} moves the row by ${at.left - before} only`);
        if (Math.abs(at.page - first.page) > 6) phone.fault('a swipe over the row moves the page by ' + (at.page - first.page));
        if (turn === 1) await phone.picture('row-1');
    }
    if (at.left < at.most - 2) phone.fault('the row does not come to its end');
    await phone.picture('row-end');
    for (let turn = 1; turn < 9 && at.left > 2; turn++) { await phone.slide({ x: 60, y }, { x: 320, y: y + 5 }, 0); await wait(2000); at = await now('back ' + turn); }
    if (at.left > 2) phone.fault('the row does not come back to its first poster');
    await phone.slide({ x: 200, y: y + 90 }, { x: 206, y: y - 70 }, 0.05);
    await wait(1800);
    at = await now('a finger that moves up');
    if (at.page < first.page + 60) phone.fault(`a finger that moves up on a poster moves the page by ${at.page - first.page} only`);
    if (at.left > 2) phone.fault('a finger that moves up also moves the row by ' + at.left);
    await phone.run('document.querySelector(".lunara-more-reviews").scrollIntoView({ block: "center", behavior: "instant" })');
    await wait(1200);
    const link = await phone.run('return document.querySelectorAll(".lunara-more-reviews-card")[1].getAttribute("href")');
    const spot = await phone.place(await phone.run('return document.querySelectorAll(".lunara-more-reviews-card")[1].querySelector(".lunara-more-reviews-poster")'));
    await phone.touch(spot);
    const there = await phone.until('the review of the second poster', 'return document.readyState === "complete" && arguments[0].includes(location.pathname) && location.pathname.length > 10 ? location.pathname : ""', link).catch(error => { phone.fault(error.message); return ''; });
    phone.say('a tap on the second poster opens ' + there);
    await wait(2500);
    await phone.picture('row-tap');
    await phone.run('history.back()');
    await wait(5000);
    phone.say('back on ' + await phone.run('return location.pathname + " at " + Math.round(scrollY)'));
}
tours['/reviews/men-one-face-every-man/'] = row;
for (const route of ['/reviews/', '/debrief/']) tours[route] = debrief;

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
            if (!level) {
                level = true;
                await phone.level().catch(async error => {
                    phone.say(error.message + ' ' + device.words);
                    for (const wait_ of [0, 5000, 5000]) { await wait(wait_); phone.say('the page got: ' + JSON.stringify((await phone.run('return window.lunaraSeen || null') || []).slice(0, 14))); }
                    await phone.touch({ x: 200, y: 180 });
                    await wait(4000);
                    phone.say('after a second tap: ' + JSON.stringify((await phone.run('return window.lunaraSeen || null') || []).slice(0, 14)));
                    device.top = 62;
                });
                phone.say('the page begins ' + device.top + ' below the top of the glass');
            }
            if (tours[route]) await tours[route](phone);
        });
    }
    await device.order('side');
    for (const route of paths.slice(0, 1)) await look(route, async phone => {
        await phone.run('document.querySelector(".lunara-more-reviews").scrollIntoView({ block: "center", behavior: "instant" })');
        await wait(3000);
        let at = await phone.run(rowState);
        phone.say('on its side: ' + JSON.stringify(at));
        if (at.left !== 0) phone.fault('on its side the row does not begin with its first poster: ' + at.left);
        await phone.picture('side');
        await device.order('upright');
        await wait(2500);
        at = await phone.run(rowState);
        phone.say('upright again: ' + JSON.stringify(at));
        if (at.left !== 0) phone.fault('after the turn the row stands at ' + at.left);
        await phone.run('document.querySelector(".lunara-more-reviews").scrollIntoView({ block: "center", behavior: "instant" })');
        await wait(1200);
        await phone.picture('upright');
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
    // A phone that has just started works on many other things, and Safari shows a tip the first time.
    await show(server.url + '/reviews/men-one-face-every-man/?v=1');
    for (let turn = 0; turn < 20 && (turn < 3 || os.loadavg()[0] > os.cpus().length * 1.5); turn++) await wait(10000);
    console.log('The phone is ready. Load: ' + os.loadavg().map(value => value.toFixed(1)).join(', '));
    return { name, runtime, server, device: { show, picture, order: finger.order, top: 62 }, close: async () => { await finger.stop(); server.close(); } };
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
