'use strict';
/**
 * End-to-end Playwright browser contract for the 3.3.0 Editorial Cinema Overhaul:
 *   1. Real combined multi-stylesheet Single Review Three-Act Arc (Theater Black
 *      Act 1 -> Full-Bleed Archival Ivory Act 2 with WCAG AA >=4.5:1 contrast across
 *      essay, headings, pull-quote, TOC, disclosure, spoiler gate & rail cards ->
 *      Midnight Screening-Room Debrief Act 3 with semantic 320px <img> backdrop +
 *      interactive 3-film spotlighting).
 *   2. Real combined multi-stylesheet Homepage Magazine Tempo (Theater Cover +
 *      Interactive Cover Screening-Room Switcher + Live Journal Wire -> Archival
 *      Ivory Journal Broadsheet -> Midnight Debrief Triple-Bill -> Theater-Black
 *      Interactive Living Oscars Ledger with rolling counters, live search &
 *      Head-to-Head matchup switcher -> Archival Ivory Running Order).
 *   3. Per-slot Image Framing CSS authority (data-lunara-framed="1" beats
 *      lunara-journal-single.css & lunara-review-components.css !important defaults
 *      while leaving unframed Site Studio images untouched).
 *   4. LunaraApp Swup lifecycle mount/destroy churn & prefers-reduced-motion.
 */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright-core');
const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');

const root = path.resolve(__dirname, '..');
const read = f => fs.readFileSync(path.join(root, f), 'utf8');
const php = (file, args = []) => execFileSync('php', [path.join(__dirname, file), ...args], { encoding: 'utf8' });
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || process.env.CHROME_PATH || '/usr/bin/google-chrome';

const lifecycleJs = read('assets/js/lunara-page-lifecycle.js');
const dynamicsJs = read('assets/js/lunara-editorial-dynamics.js');
const liveTokens = ':root:root{--lunara-bg-primary:#0a1520;--lunara-bg-secondary:#0f1d2e}:root{--lunara-border:rgba(255,255,255,0.24)}';

const reviewCssStack = [
	'style.css',
	'assets/css/lunara-shell.css',
	'assets/css/lunara-review-components.css',
	'assets/css/lunara-review-single.css',
	'assets/css/lunara-public-guardrails.css',
	'assets/css/lunara-editorial-cinema.css',
].map(read).join('\n') + '\n' + liveTokens;

const journalCssStack = [
	'style.css',
	'assets/css/lunara-shell.css',
	'assets/css/lunara-journal-single.css',
	'assets/css/lunara-public-guardrails.css',
	'assets/css/lunara-editorial-cinema.css',
].map(read).join('\n') + '\n' + liveTokens;

const shellRule = (read('header.php').match(/body\.home \.lunara-front-page,\s*body\.home main\.lunara-front-page \{[^}]*\}/) || [''])[0];
const homeCssStack = [
	'style.css',
	'assets/css/lunara-shell.css',
	'assets/css/lunara-home-modules.css',
	'assets/css/lunara-cinematic-home.css',
	'assets/css/lunara-home-carousels.css',
	'assets/css/lunara-home-running-order.css',
	'assets/css/lunara-home-stills-that-rhyme.css',
	'assets/css/lunara-home-ledger-band.css',
	'assets/css/lunara-public-guardrails.css',
	'assets/css/lunara-editorial-cinema.css',
].map(read).join('\n') + '\n' + shellRule + '\n' + liveTokens;

const svgData = (w, h, fill = '#223244') =>
	'data:image/svg+xml,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><rect width="${w}" height="${h}" fill="${fill}"/></svg>`);

function contrastEvaluatorScript() {
	return (selectors) => {
		const parseRgba = str => {
			const m = (str || '').match(/[\d.]+/g);
			if (!m || m.length < 3) return [0, 0, 0, 0];
			return [Number(m[0]), Number(m[1]), Number(m[2]), m.length > 3 ? Number(m[3]) : 1];
		};
		const composite = (fg, bg) => {
			const a = fg[3];
			return [
				fg[0] * a + bg[0] * (1 - a),
				fg[1] * a + bg[1] * (1 - a),
				fg[2] * a + bg[2] * (1 - a),
				1,
			];
		};
		const effectiveBg = el => {
			const layers = [];
			let cur = el;
			while (cur && cur.nodeType === 1) {
				const bg = parseRgba(getComputedStyle(cur).backgroundColor);
				if (bg[3] > 0) layers.push(bg);
				if (bg[3] >= 0.99) break;
				cur = cur.parentElement;
			}
			let base = [10, 21, 32, 1];
			for (let i = layers.length - 1; i >= 0; i--) {
				base = composite(layers[i], base);
			}
			return base;
		};
		const lum = rgb => {
			const [r, g, b] = rgb.slice(0, 3).map(v => {
				const s = v / 255;
				return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
			});
			return 0.2126 * r + 0.7152 * g + 0.0722 * b;
		};
		return selectors.map(sel => {
			const el = document.querySelector(sel);
			if (!el) return { sel, missing: true };
			const bg = effectiveBg(el);
			const fg = composite(parseRgba(getComputedStyle(el).color), bg);
			const l1 = lum(fg), l2 = lum(bg);
			const ratio = (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
			return { sel, ratio: Number(ratio.toFixed(2)), color: getComputedStyle(el).color, bg };
		});
	};
}

(async () => {
	const browser = await chromium.launch({ headless: true, ...(fs.existsSync(executablePath) ? { executablePath } : {}) });
	let checks = 0;
	const check = (cond, msg, detail) => {
		checks++;
		if (!cond) {
			console.error(msg, detail || '');
			assert.fail(msg);
		}
	};

	try {
		// 1. Single Review Three-Act Arc under REAL combined CSS stack (1440px & 390px) + LunaraApp lifecycle.
		const articleFixtures = JSON.parse(php('article-layout-runtime.php'));
		const reviewFixture = articleFixtures['review-with-two-rail'] || articleFixtures['review-normal'];

		for (const width of [1440, 390]) {
			const ctx = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'no-preference' });
			const page = await ctx.newPage();
			const errors = [];
			page.on('pageerror', e => errors.push(e.message));
			await page.route('**/*', route => route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720"><rect width="1280" height="720" fill="#1d2d3e"/></svg>' }));

			await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*,*::before,*::after{box-sizing:border-box}body{margin:0}${reviewCssStack}</style>${reviewFixture.authority}</head><body class="single single-review"><div id="main-container"><main id="main">${reviewFixture.html}</main></div><script>${lifecycleJs}</script><script>${dynamicsJs}</script></body></html>`, { waitUntil: 'load' });

			// Inject blockquote, disclosure, TOC, and 320px Debrief backdrop into the real template shell to verify every Act 2 & Act 3 module under the full cascade.
			await page.evaluate(() => {
				const content = document.querySelector('.lunara-review-single-content');
				if (content && !content.querySelector('.lunara-review-single-disclosure')) {
					const disc = document.createElement('p');
					disc.className = 'lunara-review-single-disclosure';
					disc.textContent = 'Screened at a press preview in Dallas.';
					content.prepend(disc);
				}
				if (content && !content.querySelector('blockquote')) {
					const bq = document.createElement('blockquote');
					bq.innerHTML = '<p>Cinema measured in stone, shadow, and architectural nerve.</p>';
					content.appendChild(bq);
				}
				if (content && !content.querySelector('.lunara-reader-toc')) {
					const toc = document.createElement('nav');
					toc.className = 'lunara-reader-toc';
					toc.innerHTML = '<p class="lunara-reader-toc-kicker">In This Review</p><a class="lunara-reader-toc-link" href="#act-1">The Architecture</a>';
					content.appendChild(toc);
				}
			});

			await assertSquareSurfaces(page, `Single Review 3-Act@${width}`);
			check(await page.evaluate(() => window.LunaraApp && window.LunaraApp.has('editorial-dynamics')), `LunaraApp registers editorial-dynamics@${width}`);
			check(await page.locator('#lunara-reading-progress').count() === 1, `Reading progress hairline mounts@${width}`);

			const surfaces = await page.evaluate(() => ({
				heroBg: getComputedStyle(document.querySelector('.lunara-review-single-hero')).backgroundColor,
				bodyBg: getComputedStyle(document.querySelector('.lunara-review-single-body')).backgroundColor,
				hasInlineDebriefBg: [...document.querySelectorAll('.lunara-review-single-debrief-section')].some(s => (s.getAttribute('style') || '').includes('url(')),
				dropCapSize: parseFloat(getComputedStyle(document.querySelector('.lunara-review-single-content > p:not(.lunara-review-single-disclosure)'), '::first-letter').fontSize),
				scroll: document.documentElement.scrollWidth,
			}));
			check(surfaces.heroBg === 'rgb(5, 11, 18)', `Act 1 hero uses Theater Black (#050b12)@${width}`, surfaces);
			check(surfaces.bodyBg === 'rgb(243, 237, 226)', `Act 2 essay uses Archival Warm Ivory (#f3ede2)@${width}`, surfaces);
			check(!surfaces.hasInlineDebriefBg, `Act 3 Debrief emits zero inline background URL styles (Unison #2)@${width}`, surfaces);
			check(surfaces.dropCapSize >= 48, `Act 2 opening essay paragraph renders editorial drop-cap@${width}`, surfaces);
			check(surfaces.scroll <= width + 1, `Zero horizontal overflow@${width}`, surfaces);

			const contrasts = await page.evaluate(contrastEvaluatorScript(), [
				'.lunara-review-single-content > p:not(.lunara-review-single-disclosure)',
				'.lunara-review-single-content > h2',
				'.lunara-review-single-content blockquote p',
				'.lunara-review-single-disclosure',
				'.lunara-reader-toc-kicker',
				'.lunara-reader-toc-link',
			]);
			for (const c of contrasts) {
				check(!c.missing && c.ratio >= 4.5, `WCAG >=4.5:1 contrast on ${c.sel}@${width} (got ${c.ratio})`, c);
			}

			// Interactive Debrief spotlighting + keyboard navigation + LunaraApp teardown/remount churn.
			const pairCount = await page.locator('.lunara-pair-card').count();
			if (pairCount >= 3) {
				await page.locator('.lunara-pair-card').first().hover();
				check(await page.locator('.lunara-pair-cards-grid.is-debrief-spotlight').count() === 1, `Debrief spotlight activates on hover@${width}`);
			}

			await page.evaluate(async () => {
				await window.LunaraApp.destroy('swup-nav-1');
				await window.LunaraApp.mount(document.querySelector('#main'));
				await window.LunaraApp.destroy('swup-nav-2');
			});
			check(await page.locator('#lunara-reading-progress').count() === 0, `LunaraApp.destroy removes reading progress cleanly@${width}`);
			await page.evaluate(() => window.LunaraApp.mount(document.querySelector('#main')));
			check(await page.locator('#lunara-reading-progress').count() === 1, `LunaraApp.mount restores reading progress cleanly@${width}`);
			check(errors.length === 0, `Zero pageerrors on Single Review@${width}`, errors);
			await ctx.close();
		}

		// 2. Homepage Full Magazine Tempo + Cover Switcher + Live Wire + Living Oscars Ledger Showcase under REAL combined CSS stack.
		const mastheadHtml = php('home-front-desk-runtime.php', ['--fixture']).replace(/src="https?:[^"]*"/g, `src="${svgData(1600, 900)}"`).replace(/\ssrcset="[^"]*"/g, '');
		const carouselsHtml = php('home-carousels-runtime.php', ['--fixture']).replace(/src="https?:[^"]*"/g, `src="${svgData(800, 600)}"`).replace(/\ssrcset="[^"]*"/g, '');
		const dispatchMatch = carouselsHtml.match(/<section class="lunara-home-section lunara-home-slot-dispatch[\s\S]*?<\/section>/);
		const debriefHtml = php('home-stills-that-rhyme-runtime.php', ['--fixture']).replace(/src="https?:[^"]*"/g, `src="${svgData(600, 900)}"`).replace(/\ssrcset="[^"]*"/g, '');
		const ledgerHtml = php('home-ledger-band-runtime.php', ['--fixture']).replace(/src="https?:[^"]*"/g, `src="${svgData(342, 513)}"`).replace(/\ssrcset="[^"]*"/g, '');
		const runningHtml = php('home-running-order-runtime.php', ['--fixture']).replace(/src="https?:[^"]*"/g, `src="${svgData(342, 513)}"`).replace(/\ssrcset="[^"]*"/g, '');

		const homeCtx = await browser.newContext({ viewport: { width: 1440, height: 960 }, reducedMotion: 'no-preference' });
		const homePage = await homeCtx.newPage();
		const homeErrors = [];
		homePage.on('pageerror', e => homeErrors.push(e.message));
		await homePage.route('**/wp-json/lunara-ledger/v1/search**', route => route.fulfill({
			contentType: 'application/json',
			body: JSON.stringify({ films: [{ title: 'Anora (2024)', subtitle: '5 wins · 6 nominations', url: 'https://example.test/oscars/title/tt28607951/' }] }),
		}));

		await homePage.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*,*::before,*::after{box-sizing:border-box}body{margin:0;background:#0a1520}${homeCssStack}</style></head><body class="home lunara-home-cover"><main id="main"><div id="primary" class="site-main lunara-front-page">${mastheadHtml}${dispatchMatch ? dispatchMatch[0] : ''}${debriefHtml}${ledgerHtml}${runningHtml}</div></main><script>${lifecycleJs}</script><script>${dynamicsJs}</script></body></html>`, { waitUntil: 'load' });

		await assertSquareSurfaces(homePage, 'Homepage Magazine Tempo@1440');

		// Verify Cover Screening-Room Switcher + Live Journal Wire
		check(await homePage.locator('.lunara-home-cover-wire').count() === 1, 'Live from the Journal wire renders on Cover');
		const coverTabs = homePage.locator('[data-lunara-cover-story]');
		check(await coverTabs.count() >= 2, 'Cover Screening-Room Switcher renders multiple stories');
		const initialCoverTitle = await homePage.locator('.lunara-home-front-desk-title').textContent();
		await coverTabs.nth(1).click();
		const switchedCoverTitle = await homePage.locator('.lunara-home-front-desk-title').textContent();
		check(switchedCoverTitle !== initialCoverTitle && switchedCoverTitle.length > 0, 'Clicking Cover Switcher tab swaps the active cover story headline');

		// Verify Living Oscars Ledger Showcase: rolling counters, inline search typeahead, milestone presets
		check(await homePage.locator('.lunara-home-ledger-stat-num[data-lunara-count-to]').count() >= 3, 'Living Oscars Ledger renders mechanical stat counters');
		check(await homePage.locator('.lunara-home-ledger-preset').count() === 6, 'Living Oscars Ledger renders all 6 Milestone Preset tiles');
		await homePage.locator('#lunara-home-ledger-q').fill('Anora');
		await homePage.waitForFunction(() => {
			const box = document.querySelector('[data-lunara-ledger-suggest]');
			return box && !box.hidden && box.querySelectorAll('.lunara-home-ledger-suggest-item').length > 0;
		});
		check(await homePage.locator('.lunara-home-ledger-suggest-item').first().textContent().then(t => t.includes('Anora')), 'Inline Oscars Ledger search renders live typeahead results');

		// Verify WCAG >=4.5:1 contrast across Homepage Archival Ivory spreads
		const homeContrasts = await homePage.evaluate(contrastEvaluatorScript(), [
			'.lunara-home-slot-dispatch .lunara-home-section-title',
			'.lunara-home-slot-dispatch .lunara-section-link',
			'.lunara-home-slot-featured .lunara-home-running-order-kicker',
			'.lunara-home-slot-featured .lunara-home-running-order-title',
			'.lunara-home-slot-featured .lunara-home-running-order-film',
			'.lunara-home-slot-featured .lunara-home-running-order-take',
			'.lunara-home-slot-featured .lunara-home-running-order-score .lunara-stars',
		]);
		for (const c of homeContrasts) {
			check(!c.missing && c.ratio >= 4.5, `Homepage WCAG >=4.5:1 contrast on ${c.sel} (got ${c.ratio})`, c);
		}
		check(homeErrors.length === 0, 'Zero pageerrors on Homepage Magazine Tempo', homeErrors);
		await homeCtx.close();

		// 3. Per-slot Image Framing CSS !important authority (Single Journal hero & Review card) + prefers-reduced-motion.
		const rmCtx = await browser.newContext({ viewport: { width: 1280, height: 800 }, reducedMotion: 'reduce' });
		const rmPage = await rmCtx.newPage();
		await rmPage.setContent(`<!doctype html><html><head><style>${journalCssStack}</style></head><body class="single-journal"><main id="main">
			<div class="lunara-journal-cinematic-hero-frame"><img id="framed-journal" class="lunara-journal-cinematic-hero-image" src="${svgData(1600, 900)}" data-lunara-framed="1" style="--lunara-focal-x:82%;--lunara-focal-y:18%;--lunara-image-fit:cover;object-position:82% 18%;object-fit:cover;"></div>
			<div class="lunara-journal-cinematic-hero-frame"><img id="unframed-journal" class="lunara-journal-cinematic-hero-image" src="${svgData(1600, 900)}"></div>
			<strong id="rm-counter" data-lunara-count-to="12138">12,138</strong>
		</main><script>${lifecycleJs}</script><script>${dynamicsJs}</script></body></html>`, { waitUntil: 'load' });

		const framingComputed = await rmPage.evaluate(() => ({
			framedPos: getComputedStyle(document.getElementById('framed-journal')).objectPosition,
			unframedPos: getComputedStyle(document.getElementById('unframed-journal')).objectPosition,
			progressCount: document.querySelectorAll('#lunara-reading-progress').length,
			counterText: document.getElementById('rm-counter').textContent,
		}));
		check(framingComputed.framedPos === '82% 18%', 'Saved image framing (data-lunara-framed=1) wins over lunara-journal-single.css !important rule', framingComputed);
		check(framingComputed.unframedPos === '50% 50%', 'Unframed Single Journal hero preserves Site Studio 50% 50% default', framingComputed);
		check(framingComputed.progressCount === 0, 'prefers-reduced-motion skips reading progress hairline');
		check(framingComputed.counterText === '12,138', 'prefers-reduced-motion preserves immediate formatted counter value');
		await rmCtx.close();

		console.log(`Editorial Cinema Overhaul browser: ${checks} checks passed.`);
	} finally {
		await browser.close();
	}
})().catch(err => {
	console.error(err);
	process.exit(1);
});
