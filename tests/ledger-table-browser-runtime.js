'use strict';
// The sortable table of the Oscars Ledger (?view=table) stands on the stylesheets of the Theme. This opens the
// markup of that table with the wide files and with the small files of its type of page: both must show the same
// table, and its buttons must be easy to read and to tap. The rules of the plugin are not in this repository.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { chromium } = require('playwright-core');

const root = path.resolve(__dirname, '..');
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE
    || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
const css = files => files.map(file => `<style>${fs.readFileSync(path.join(root, file), 'utf8')}</style>`).join('');
const GOLD = 'rgb(201, 169, 97)'; // The plugin paints this behind the word "Winner".
const made = name => `assets/css/generated/${name}.css`;
const FILES = {
    wide: ['assets/css/lunara-block-canvas.css', 'assets/css/oscars.css', 'assets/css/lunara-base.css', 'style.css', 'assets/css/lunara-shell-non-portal.css',
        'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css', 'assets/css/lunara-oscars-late-guardrails.css'],
    small: ['lunara-block-canvas', 'oscars', 'page-ledger-core', 'page-ledger-shell', 'page-ledger-late', 'lunara-oscars-late-guardrails'].map(made),
};
const row = (nominee, film, status) => `<tr><td class="aat-col-year"><span class="aat-year">2025</span></td>
    <td class="aat-col-category"><a class="aat-hub-link" href="/oscars/category/best-actor/"><span class="aat-category-pill">Best Actor</span></a></td>
    <td class="aat-col-nominee"><a class="aat-nominee-link" href="/oscars/name/nm1/">${nominee}</a></td>
    <td class="aat-col-film">${film}</td><td class="aat-col-status"><span class="aat-${status.toLowerCase()}-badge">${status}</span></td></tr>`;
const table = `<div class="aat-container aat-hub-page" id="ceremony-table"><div class="aat-hub-section aat-table-shell"><div class="aat-container aat-embedded">
    <div class="aat-filters"><div class="aat-filter-group"><label for="year">Year</label><select id="year"><option>All Years</option></select></div>
    <div class="aat-filter-group aat-filter-actions"><button type="button" class="aat-btn aat-btn-secondary aat-btn-reset">Reset</button></div></div>
    <div class="aat-table-wrapper"><table class="aat-datatable display responsive"><thead><tr><th>Year</th><th>Category</th><th>Nominee</th><th>Film</th><th>Status</th></tr></thead>
    <tbody>${row('Michael B. Jordan', 'Sinners', 'Winner')}${row('Timothée Chalamet', 'Marty Supreme', 'Nominee')}</tbody></table></div></div></div></div>`;

/** How much lighter one color is than another one (WCAG). */
function contrast(one, two) {
    const light = color => color.match(/[\d.]+/g).slice(0, 3).map(part => part / 255).map(part => (part <= .04045 ? part / 12.92 : ((part + .055) / 1.055) ** 2.4))
        .reduce((sum, part, index) => sum + part * [.2126, .7152, .0722][index], 0);
    const [dark, bright] = [light(one), light(two)].sort((a, b) => a - b);
    return (bright + .05) / (dark + .05);
}

(async () => {
    const browser = await chromium.launch({ headless: true, ...(executablePath ? { executablePath } : {}) });
    let checks = 0;
    const check = (value, message) => { checks++; assert.ok(value, message); };
    try {
        for (const width of [390, 1440]) {
            const seen = {};
            for (const [name, files] of Object.entries(FILES)) {
                const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce', javaScriptEnabled: false });
                await page.route('**/*', route => route.abort()); // No picture and no font from the network.
                await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">${css(files)}</head><body class="aat-shell-page lunara-oscars-family"><main>${table}</main></body></html>`);
                seen[name] = await page.evaluate(() => Array.from(document.querySelectorAll('main *')).map(node => {
                    const box = node.getBoundingClientRect(), style = getComputedStyle(node);
                    return [node.className || node.localName, box.x, box.y, box.width, box.height, style.color, style.backgroundColor, style.font, style.padding, style.borderBottom].join(' ');
                }));
                const label = `${name} files, ${width}px`;
                const ink = await page.locator('.aat-winner-badge').evaluate(node => getComputedStyle(node).color);
                check(contrast(ink, GOLD) >= 4.5, `${label}: "Winner" is easy to read (${ink} on gold)`);
                const button = page.locator('.aat-btn');
                await button.focus();
                check((await button.boundingBox()).height >= 43.99, `${label}: a finger can meet the button`);
                check(await button.evaluate(node => getComputedStyle(node).outlineStyle !== 'none'), `${label}: the button shows that it has the focus`);
                check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${label}: the page does not move to the side`);
                await page.close();
            }
            checks++;
            assert.deepEqual(seen.small, seen.wide, `${width}px: the small files show the same table`);
        }
        console.log(`Sortable table of the Ledger: ${checks} checks passed.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
