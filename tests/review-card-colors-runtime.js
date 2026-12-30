'use strict';
// A review card has a gold label, and its title and excerpt are white (Dalton, 2026-12-30). The Journal cards use
// the same class names and keep the color that the Customizer gives their titles.
const fs = require('fs'), path = require('path'), assert = require('assert');
const { chromium } = require('playwright-core');
const css = name => fs.readFileSync(path.join(__dirname, '../assets/css/generated', name), 'utf8');
const card = kind => `<article class="lunara-review-grid-card ${kind}"><a class="lunara-review-grid-link" href="#"><div class="lunara-review-grid-copy">
  <p class="lunara-review-grid-kicker">Lunara Film Review</p><h3 class="lunara-review-grid-title">Maestro</h3>
  <p class="lunara-review-grid-excerpt lunara-review-grid-quote">Six minutes.</p></div></a></article>`;

(async () => {
    const browser = await chromium.launch({ headless: true, executablePath: process.env.LUNARA_BROWSER_EXECUTABLE || undefined });
    try {
        const page = await browser.newPage();
        const colors = async (type, body, kind) => {
            await page.setContent(`<style>${css(`page-${type}-core.css`)}${css(`page-${type}-shell.css`)}</style><body class="${body}"><div id="primary">${card(kind)}</div>`);
            return page.evaluate(() => ['kicker', 'title', 'excerpt'].map(part => getComputedStyle(document.querySelector(`.lunara-review-grid-${part}`)).color));
        };
        const wanted = ['rgb(224, 196, 129)', 'rgb(250, 251, 252)', 'rgb(250, 251, 252)'];
        assert.deepStrictEqual(await colors('reviews', 'archive post-type-archive-review', 'lunara-review-archive-card'), wanted, 'The Reviews list');
        assert.deepStrictEqual(await colors('home', 'home', ''), wanted, 'The homepage');
        const [, title] = await colors('journal', 'archive post-type-archive-journal', 'lunara-journal-archive-card');
        assert.strictEqual(title, 'rgb(201, 169, 97)', 'A Journal title stays gold');
        console.log('review-card-colors-runtime: 3 checks passed');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
