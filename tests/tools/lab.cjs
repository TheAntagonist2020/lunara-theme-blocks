'use strict';
// Temporary: measures what Safari on the iPhone does with a tap during the race, with the slider and with the keyboard.
const path = require('node:path');
const { hand, openPhone } = require('./lunara-iphone.cjs');
const wait = ms => new Promise(done => setTimeout(done, ms));
const say = (what, value) => console.log(`LAB ${what}: ${typeof value === 'string' ? value : JSON.stringify(value)}`);

const geometry = `const eye = visualViewport, page = document.documentElement.getBoundingClientRect(), field = (document.activeElement || document.body).getBoundingClientRect(), list = Array.from(document.querySelectorAll('[role=listbox]')).find(node => node.checkVisibility());
    return { scrollY: Math.round(scrollY), pageTop: Math.round(eye.pageTop), offsetTop: Math.round(eye.offsetTop), height: Math.round(eye.height), inner: innerHeight, root: document.documentElement.clientHeight, html: Math.round(page.top), field: Math.round(field.top), focus: document.activeElement.id || document.activeElement.tagName, value: document.activeElement.value, list: list ? [Math.round(list.getBoundingClientRect().top), Math.round(list.getBoundingClientRect().bottom)] : null };`;

async function open(phone, device, server, route) {
    const visitor = String(Date.now());
    await device.show(`${server.url}${route}${route.includes('?') ? '&' : '?'}v=${visitor}`);
    let ready = false;
    for (let turn = 0; turn < 6 && !ready; turn++) ready = await phone.until(route, 'return document.readyState === "complete" && location.search.includes(arguments[0])', visitor).catch(() => false);
    if (!ready) throw new Error('No page: ' + route);
    await wait(3500);
}

async function race(phone, device, count) {
    const word = 'return document.querySelector("[data-llv-play]").innerText.trim()';
    const year = 'return document.querySelector("[data-llv-year]").innerText.trim()';
    await phone.until('the race', word);
    await phone.tap('[data-llv-who="films"]');
    await phone.press('[data-llv-speed]');
    await phone.press('[data-llv-speed]');
    // What enters the page, with its time.
    await phone.run(`window.lunaraNews = []; new MutationObserver(list => { for (const change of list) { if (change.type === 'childList') for (const node of change.addedNodes) window.lunaraNews.push([Math.round(performance.now()), 'new', node.className || node.nodeName]); else window.lunaraNews.push([Math.round(performance.now()), change.attributeName, change.target.className || change.target.nodeName, String(change.target.getAttribute(change.attributeName)).slice(0, 60)]); } window.lunaraNews = window.lunaraNews.slice(-400); }).observe(document.querySelector('[data-ledger-race]'), { subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'href', 'hidden', 'disabled', 'src'] });`);
    let taps = 0, lost = 0;
    for (let turn = 1; turn <= count * 2 && taps < count; turn++) {
        if (await phone.run(word) !== 'Pause') await phone.press('[data-llv-play]');
        await wait(150 + Math.round(Math.random() * 900));
        if (await phone.run(word) !== 'Pause') continue;
        const from = await phone.run(year);
        const { clicked, tape } = await phone.press('[data-llv-play]');
        const to = await phone.run('return document.querySelector("[data-llv-year]").innerText.trim() + " " + document.querySelector("[data-llv-play]").innerText.trim()');
        if (!clicked && !/Pause/.test(to)) { say('race', `ended under the finger, ${from} to ${to} (${tape})`); continue; }
        taps++;
        if (!clicked) lost++;
        say('race', `${clicked ? 'ok  ' : 'LOST'} ${from} to ${to} (${tape})`);
        if (!clicked) {
            await wait(1500);
            say('race later', await phone.run('return { tape: window.lunaraTape.list.map(event => event.name + " " + event.at), word: document.querySelector("[data-llv-play]").innerText.trim() }'));
            say('race news', await phone.run('const start = window.lunaraTape.start; return window.lunaraNews.map(item => [Math.round(item[0] - start), ...item.slice(1)]).filter(item => item[0] > -300 && item[0] < 2600).slice(0, 60)'));
        }
    }
    say('race result', `${lost} of ${taps} taps lost`);
    await device.picture('lab-race');
}

async function sliders(phone, device) {
    if (await phone.run('return document.querySelector("[data-llv-play]").innerText.trim()') === 'Pause') await phone.press('[data-llv-play]');
    await phone.run(`window.lunaraMoves = [];
        for (const name of ['pointerdown', 'pointermove', 'pointerup', 'pointercancel', 'input', 'change']) addEventListener(name, event => { const last = window.lunaraMoves.at(-1); if (last && last[0] === name) { last[3] = Math.round(event.clientX || event.target.value); last[4]++; } else window.lunaraMoves.push([name, event.target.id || event.target.className || event.target.nodeName, Math.round(event.clientX || event.target.value), 0, 1]); }, { capture: true, passive: true });
        const make = (id, top, css, inside) => { const input = document.createElement('input'); Object.assign(input, { type: 'range', min: 0, max: 97, id }); input.value = 49; input.style.cssText = 'position:absolute;z-index:999;left:100px;width:200px;top:' + top + 'px;' + css; if (inside) input.className = 'llv-range'; (inside ? document.querySelector('.llv') : document.body).append(input); };
        make('plain', 20, ''); make('bare', 70, 'appearance:none;height:44px;background:#345');`);
    const real = '[data-llv-range]';
    await phone.run('const slider = document.querySelector(arguments[0]); slider.value = 49; slider.dispatchEvent(new Event("input"))', real);
    await wait(600);
    await device.picture('lab-sliders');
    for (const [name, css, hold, press] of [['the race, quick', real, 0.1, 0.05], ['the race, after a longer press', real, 0.1, 0.4], ['a plain slider', '#plain', 0.1, 0.05], ['a bare slider', '#bare', 0.1, 0.05], ['the race, again', real, 0.4, 0.05]]) {
        await phone.run('const slider = document.querySelector(arguments[0]); slider.value = 49; slider.dispatchEvent(new Event("input")); window.lunaraMoves.length = 0', css);
        const spot = await phone.rest(await phone.element(css));
        const under = await phone.run('const node = document.elementFromPoint(arguments[0], arguments[1]); return node.id || node.className || node.nodeName', spot.x, spot.y);
        await device.order(`slide ${spot.x} ${spot.y + device.top} ${spot.x + 60} ${spot.y + device.top} ${hold} ${press}`);
        await wait(500);
        say('slider', { name, spot, under, value: await phone.run('return document.querySelector(arguments[0]).value', css), events: await phone.run('return window.lunaraMoves') });
    }
    // The thumb of the race with a track as high as the thumb.
    await phone.run('const style = document.createElement("style"); style.textContent = ".llv .llv-range::-webkit-slider-runnable-track { height: 44px } .llv .llv-range::-webkit-slider-thumb { margin-top: 0 }"; document.head.append(style); const slider = document.querySelector("[data-llv-range]"); slider.value = 49; slider.dispatchEvent(new Event("input")); window.lunaraMoves.length = 0');
    await wait(600);
    await device.picture('lab-slider-high');
    const spot = await phone.rest(await phone.element(real));
    await device.order(`slide ${spot.x} ${spot.y + device.top} ${spot.x + 60} ${spot.y + device.top} 0.1 0.05`);
    await wait(500);
    say('slider', { name: 'the race with a high track', value: await phone.run('return document.querySelector("[data-llv-range]").value'), events: await phone.run('return window.lunaraMoves') });
    await phone.run('const slider = document.querySelector("[data-llv-range]"); slider.value = 49; slider.dispatchEvent(new Event("input"))');
    // A finger on the line, away from the thumb.
    await device.order(`tap ${spot.x + 60} ${spot.y + device.top}`);
    await wait(500);
    say('slider', { name: 'a tap on the line', value: await phone.run('return document.querySelector("[data-llv-range]").value') });
}

const keys = Object.fromEntries([['qwertyuiop', 23, 612], ['asdfghjkl', 42, 666], ['zxcvbnm', 82, 719]].flatMap(([row, x, y]) => Array.from(row, (key, n) => [key, { x: Math.round(x + n * 39.4), y }])));

async function keyboard(phone, device, server, route, field, typed, name) {
    await open(phone, device, server, route);
    say('keyboard ' + field, await phone.run(geometry));
    await phone.tap(field);
    await wait(2500);
    say('  open', await phone.run(geometry));
    for (const letter of typed) await device.order(`tap ${keys[letter].x} ${keys[letter].y}`);
    await wait(2000);
    say('  typed', await phone.run(geometry));
    await device.picture('lab-' + field.replace(/\W+/g, '') + '-typed');
    const match = await phone.until('the match', 'return Array.from(document.querySelectorAll("[role=option]")).find(node => node.checkVisibility() && node.innerText.includes(arguments[0]))', name);
    const spot = await phone.rest(match);
    say('  the match', { spot, geometry: await phone.run(geometry) });
    const { clicked, tape } = await phone.press(match).catch(error => ({ clicked: false, tape: error.message }));
    say('  tap on the match', `${clicked ? 'ok' : 'LOST'} (${tape})`);
    await wait(1800);
    say('  after', { ...await phone.run(geometry), taken: await phone.run('return document.querySelector(arguments[0]).value', field) });
    await device.picture('lab-' + field.replace(/\W+/g, '') + '-taken');
}

(async () => {
    const { device, server, close } = await openPhone({ plugin: process.argv[2], out: path.resolve('test-results/lab') });
    const phone = hand(server.run, device);
    const part = async (name, job) => { try { await job(); } catch (error) { say(name + ' stopped', error.message); await device.picture('lab-' + name.replace(/\W+/g, '-') + '-stopped'); } };
    await part('race', async () => { await open(phone, device, server, '/oscars/race/'); await phone.level(); say('top', String(device.top)); await race(phone, device, Number(process.env.LUNARA_TAPS || 24)); });
    await part('sliders', () => sliders(phone, device));
    await part('wall keyboard', () => keyboard(phone, device, server, '/oscars/wall/', '#llv-wall-find', 'mer', 'Meryl Streep'));
    await part('connect keyboard', () => keyboard(phone, device, server, '/oscars/connect/', '#llv-connect-to', 'emma', 'Emma Stone'));
    await part('front keyboard', () => keyboard(phone, device, server, '/oscars/', '#llv-wall-find', 'parasi', 'Parasite'));
    await close();
    process.exit();
})().catch(error => { console.error(error); process.exit(1); });
