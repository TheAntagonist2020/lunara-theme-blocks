'use strict';
// The Debrief page once grew wider than a phone, so its right edge was cut off:
// one long film name did it. The real stylesheet, the longest real words, at the
// width of a phone. (The scores of the Editorial Policy did the same. They have
// tests/page-scenes-browser-runtime.js now.)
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

test('no page is wider than a phone', async () => {
	const browser = await chromium.launch({ headless: true, executablePath });
	try {
		for (const width of [320, 390]) {
			const page = await browser.newPage({ viewport: { width, height: 700 } });
			await page.setContent(`<!doctype html><style>*{box-sizing:border-box}body{margin:0}</style>${debrief}`);
			assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width, `${width}: a long film name makes the Debrief page wider`);
			assert.ok(await page.locator('.lunara-debrief-orbit-tab').evaluateAll(nodes => Math.max(...nodes.map(node => Math.ceil(node.getBoundingClientRect().right)))) < width, `${width}: a film button leaves the Debrief page`);
			await page.close();
		}
	} finally {
		await browser.close();
	}
});
