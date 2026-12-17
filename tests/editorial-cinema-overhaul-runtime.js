'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright-core');
const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');

const root = path.resolve(__dirname, '..');
const css = fs.readFileSync(path.join(root, 'assets/css/lunara-editorial-cinema.css'), 'utf8');
const js = fs.readFileSync(path.join(root, 'assets/js/lunara-editorial-dynamics.js'), 'utf8');
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || process.env.CHROME_PATH || '/usr/bin/google-chrome';

(async () => {
	const browser = await chromium.launch({ headless: true, ...(fs.existsSync(executablePath) ? { executablePath } : {}) });
	let checks = 0;
	const check = (cond, msg) => { checks++; assert.ok(cond, msg); };

	try {
		// 1. Single Review: archival ivory essay surface, GPU reading progress hairline, interactive Debrief spotlight, Swup teardown.
		const ctx = await browser.newContext({ viewport: { width: 1280, height: 800 }, reducedMotion: 'no-preference' });
		const page = await ctx.newPage();
		const errors = [];
		page.on('pageerror', e => errors.push(e.message));
		await page.setContent(`<!doctype html><html><head><style>body{margin:0;height:2400px}${css}</style></head><body class="single-review">
			<section class="lunara-review-single-hero"><h1>The Brutalist</h1></section>
			<div class="lunara-review-single-body"><div class="lunara-review-single-content"><p>Opening paragraph with drop cap.</p><blockquote><p>Pull quote.</p></blockquote></div></div>
			<div class="lunara-pair-cards-grid">
				<article class="lunara-pair-card" tabindex="0"><p>Theme Echo</p></article>
				<article class="lunara-pair-card" tabindex="0"><p>Counter Program</p></article>
				<article class="lunara-pair-card" tabindex="0"><p>Career Context</p></article>
			</div>
			<span data-lunara-count-to="98">0</span>
			<script>${js}</script></body></html>`, { waitUntil: 'load' });

		await assertSquareSurfaces(page, 'Editorial Cinema Review');
		check(await page.locator('#lunara-reading-progress').count() === 1, 'Reading progress hairline mounts on single-review');
		const ivoryBg = await page.locator('.lunara-review-single-body').evaluate(el => getComputedStyle(el).backgroundColor);
		check(ivoryBg === 'rgb(243, 237, 226)', 'Single review essay uses archival ivory (#f3ede2) surface');

		await page.locator('.lunara-pair-card').first().hover();
		const spotlight = await page.evaluate(() => ({
			gridOn: document.querySelector('.lunara-pair-cards-grid').classList.contains('is-debrief-spotlight'),
			firstActive: document.querySelectorAll('.lunara-pair-card')[0].classList.contains('is-debrief-active'),
			secondActive: document.querySelectorAll('.lunara-pair-card')[1].classList.contains('is-debrief-active'),
		}));
		assert.deepEqual(spotlight, { gridOn: true, firstActive: true, secondActive: false });
		checks++;

		// Swup teardown cleans up progress bar and spotlight state cleanly.
		await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown')));
		check(await page.locator('#lunara-reading-progress').count() === 0, 'Swup teardown removes reading progress bar');
		assert.deepEqual(errors, [], 'Zero pageerrors in Editorial Cinema Dynamics');
		checks++;
		await ctx.close();

		// 2. Reduced motion omits reading progress bar and scroll-hide.
		const rmCtx = await browser.newContext({ viewport: { width: 1280, height: 800 }, reducedMotion: 'reduce' });
		const rmPage = await rmCtx.newPage();
		await rmPage.setContent(`<!doctype html><html><head><style>${css}</style></head><body class="single-review"><script>${js}</script></body></html>`, { waitUntil: 'load' });
		check(await rmPage.locator('#lunara-reading-progress').count() === 0, 'prefers-reduced-motion skips reading progress bar');
		await rmCtx.close();

		console.log(`Editorial Cinema Overhaul browser: ${checks} checks passed.`);
	} finally {
		await browser.close();
	}
})().catch(err => {
	console.error(err);
	process.exit(1);
});
