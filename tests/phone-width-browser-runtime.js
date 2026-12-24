'use strict';
// Two pages once grew wider than a phone, so their right edge was cut off: one
// long film name on the Debrief page, and the score table of the Editorial
// Policy. Real stylesheets, the longest real words, at the width of a phone.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { test } = require('node:test');
const { chromium } = require('playwright-core');

const root = path.resolve(__dirname, '..');
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || ['/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser'].find(fs.existsSync);
const css = file => fs.readFileSync(path.join(root, 'assets/css', file), 'utf8');

const names = ['Clayface', 'The Further Mis-Adventures of Cliff Booth', 'Mission: Impossible — The Final Reckoning'];
const debrief = `<style>${css('lunara-debrief-method.css')}</style><div class="lunara-debrief-page"><section class="lunara-debrief-specimen">
	<div class="lunara-debrief-orbit-controls"><div class="lunara-debrief-orbit-tabs">${names.map((name, i) => `<button type="button" class="lunara-debrief-orbit-tab"><span class="lunara-debrief-orbit-tab-num">0${i + 1}</span><span class="lunara-debrief-orbit-tab-name">${name}</span></button>`).join('')}</div></div>
</section></div>`;

const scores = [
	['5.0 / 5', '★★★★★', 'Essential Cinema', 'A rare, fully realized achievement where craft, voice, and urgency align without compromise.'],
	['4.0 / 5', '★★★★', 'Strong Recommendation', 'Confident, sharp, and deeply rewarding—well worth seeking out on the biggest screen available.'],
];
const policy = `<style>${css('lunara-public-guardrails.css')}</style><div class="lunara-policy-page"><section class="lunara-policy-section"><div class="lunara-rubric-table-wrap"><table class="lunara-rubric-table">
	<thead><tr><th scope="col">Rating</th><th scope="col">Stars</th><th scope="col">Verdict</th><th scope="col">Meaning</th></tr></thead>
	<tbody>${scores.map(([score, stars, label, meaning]) => `<tr><th scope="row">${score}</th><td class="lunara-rubric-stars">${stars}</td><td class="lunara-rubric-label">${label}</td><td class="meaning">${meaning}</td></tr>`).join('')}</tbody>
</table></div></section></div>`;

test('no page is wider than a phone', async () => {
	const browser = await chromium.launch({ headless: true, executablePath });
	try {
		for (const width of [320, 390]) {
			const page = await browser.newPage({ viewport: { width, height: 700 } });
			const right = selector => page.locator(selector).evaluateAll(nodes => Math.max(...nodes.map(node => Math.ceil(node.getBoundingClientRect().right))));
			const pageWidth = () => page.evaluate(() => document.documentElement.scrollWidth);

			await page.setContent(`<!doctype html><style>*{box-sizing:border-box}body{margin:0}</style>${debrief}`);
			assert.equal(await pageWidth(), width, `${width}: a long film name makes the Debrief page wider`);
			assert.ok(await right('.lunara-debrief-orbit-tab') < width, `${width}: a film button leaves the Debrief page`);

			await page.setContent(`<!doctype html><style>*{box-sizing:border-box}body{margin:0}</style>${policy}`);
			assert.equal(await pageWidth(), width, `${width}: the score table makes the Editorial Policy wider`);
			assert.ok(await right('.meaning') < width, `${width}: the meaning of a score hides to the right`);
			assert.ok(await page.locator('.meaning').first().evaluate(cell => cell.getBoundingClientRect().height < 120), `${width}: a score needs too many lines`);
			await page.close();
		}

		const desktop = await browser.newPage({ viewport: { width: 1200, height: 700 } });
		await desktop.setContent(`<!doctype html><style>*{box-sizing:border-box}body{margin:0}</style>${policy}`);
		assert.equal(await desktop.locator('.lunara-rubric-table tbody tr').first().evaluate(row => getComputedStyle(row).display), 'table-row', 'a desktop keeps the 4 columns');
	} finally {
		await browser.close();
	}
});
