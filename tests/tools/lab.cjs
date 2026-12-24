'use strict';
// Temporary: does Safari give up a tap when a row of The Race comes into view under the finger?
const path = require('node:path');
const { hand, openPhone } = require('./lunara-iphone.cjs');
const wait = ms => new Promise(done => setTimeout(done, ms));
const say = (what, value) => console.log(`LAB ${what}: ${typeof value === 'string' ? value : JSON.stringify(value)}`);

/** Keeps the moment at which each row comes into view, with what Safari could take for something to tap. */
const sampler = `window.lunaraRows = [];
    const seen = new WeakMap();
    (function look() {
        for (const row of document.querySelectorAll('.llv-bar')) {
            const shown = Number(getComputedStyle(row).opacity) > 0.001, before = seen.get(row);
            if (shown && !before) { const picture = row.querySelector('img'); window.lunaraRows.push({ at: performance.now(), name: row.querySelector('.llv-bar__words').textContent, link: Boolean(row.querySelector('a[href]')), picture: picture ? getComputedStyle(picture).webkitTouchCallout || 'unknown' : 'none yet' }); }
            seen.set(row, shown);
        }
        requestAnimationFrame(look);
    })();`;

async function lab(device, server, rounds) {
    const phone = hand(server.run, device);
    const visitor = String(Date.now());
    await device.show(`${server.url}/oscars/race/?v=${visitor}`);
    let ready = false;
    for (let turn = 0; turn < 6 && !ready; turn++) ready = await phone.until('the race', 'return document.readyState === "complete" && location.search.includes(arguments[0]) && document.querySelector("[data-llv-year]").innerText', visitor).catch(() => false);
    if (!ready) throw new Error('No page');
    await wait(3000);
    await phone.level();
    say('top', String(device.top));
    await phone.press('[data-llv-who="films"]');
    await phone.press('[data-llv-speed]');
    await phone.press('[data-llv-speed]');
    await phone.run(sampler);
    const table = { 'a row came, lost': 0, 'a row came, worked': 0, 'no row came, lost': 0, 'no row came, worked': 0 };
    const press = async (name, target) => {
        const { clicked, tape } = await phone.press(target);
        const { rows, year } = await phone.run(`const { start, list } = window.lunaraTape;
            const down = list.find(event => event.name === 'pointerdown').at, moves = list.filter(event => event.name === 'mousemove'), end = moves.length ? moves[0].at : down + 200;
            return { year: document.querySelector('[data-llv-year]').innerText, rows: window.lunaraRows.map(row => ({ ...row, at: Math.round(row.at - start - down) })).filter(row => row.at > -40 && row.at < end - down + 20) };`);
        table[`${rows.length ? 'a row came' : 'no row came'}, ${clicked ? 'worked' : 'lost'}`]++;
        say(clicked ? 'ok  ' : 'LOST', `${name} ${year} (${tape}) ${rows.map(row => `${row.name} at ${row.at}${row.link ? ', link' : ''}, picture ${row.picture}`).join('; ') || 'no new row'}`);
    };
    for (let turn = 0; turn < rounds; turn++) {
        await press('Films', '[data-llv-who="films"]');
        await wait(400 + Math.round(Math.random() * 2600));
        await press('Pause', '[data-llv-play]');
    }
    say('result', table);
}

module.exports = { lab };
if (require.main === module) (async () => {
    const { device, server, close } = await openPhone({ plugin: process.argv[2], out: path.resolve('test-results/lab') });
    await lab(device, server, Number(process.env.LUNARA_ROUNDS || 30));
    await close();
    process.exit();
})().catch(error => { console.error(error); process.exit(1); });
