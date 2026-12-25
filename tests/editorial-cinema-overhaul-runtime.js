'use strict';
/**
 * End-to-end Playwright browser contract for the 3.4.0 Dark Cinema Stage &
 * Asymmetric Editorial Grid Overhaul under the real generated route-sliced CSS:
 *   1. 100% Unified Dark Cinema Palette — zero #f3ede2 / rgb(243, 237, 226) ivory
 *      surfaces anywhere on Single Review or Homepage, zero opacity<1 hidden
 *      sections on initial paint, and zero list bullets on Home.
 *   2. Gold Eclipse Ring isolation (0..0.92*H) from 1663x490 horizontal custom_logo
 *      lockups in both Header and Masthead paired with custom-typeset 'Bebas Neue'
 *      + Oscar Gold "LUNARA FILM" wordmark.
 *   3. Zero gold-on-gold active or :hover collisions (>= 7:1 contrast across header
 *      nav links, Story Reel slates, hero & Ledger primary gold CTAs, Milestone
 *      preset pills, Head-to-Head matchup tabs, and Running Order action link,
 *      explicitly defeating lunara-shell-non-portal.css's (0,8,2) link !important).
 *   4. The headlines of the Journal beside their picture, Horizontal 4-Up Widescreen
 *      Debrief Marquee + interactive 3-film spotlighting, pause-on-hover Story Reel,
 *      live Oscars search typeahead & Head-to-Head switcher, [data-lunara-framed="1"]
 *      per-slot focal-point authority, and LunaraApp Swup lifecycle churn.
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
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || process.env.CHROME_PATH || ['/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome'].find(fs.existsSync);

const lifecycleJs = read('assets/js/lunara-page-lifecycle.js');
const dynamicsJs = read('assets/js/lunara-editorial-dynamics.js');
const bebasFile = path.join(root, 'assets/fonts/bebas-neue-latin-400.woff2');
const bebasData = fs.existsSync(bebasFile)
	? `@font-face{font-family:'Bebas Neue';font-style:normal;font-weight:400;src:url(data:font/woff2;base64,${fs.readFileSync(bebasFile).toString('base64')}) format('woff2');}`
	: '';
const liveTokens = ':root:root{--lunara-bg-primary:#0a1520;--lunara-bg-secondary:#0f1d2e}:root{--lunara-border:rgba(255,255,255,0.24)}';
const headerFixture = JSON.parse(php('header-navigation-runtime.php', ['--fixture']));

const reviewCssStack = [
	'assets/css/lunara-base.css',
	'assets/css/generated/style-reviews.css',
	'assets/css/lunara-shell-non-portal.css',
	'assets/css/lunara-review-components.css',
	'assets/css/lunara-review-single.css',
	'assets/css/generated/guardrails-reviews.css',
	'assets/css/lunara-editorial-cinema.css',
].map(read).join('\n') + '\n' + liveTokens + '\n' + bebasData;

const journalCssStack = [
	'assets/css/lunara-base.css',
	'assets/css/generated/style-journal.css',
	'assets/css/lunara-shell-non-portal.css',
	'assets/css/lunara-journal-single.css',
	'assets/css/generated/guardrails-journal.css',
	'assets/css/lunara-editorial-cinema.css',
].map(read).join('\n') + '\n' + liveTokens + '\n' + bebasData;

const shellRule = (read('header.php').match(/body\.home \.lunara-front-page,\s*body\.home main\.lunara-front-page \{[^}]*\}/) || [''])[0];
const homeCssStack = [
	'assets/css/lunara-base.css',
	'assets/css/generated/style-home.css',
	'assets/css/lunara-shell-non-portal.css',
	'assets/css/lunara-home-modules.css',
	'assets/css/lunara-cinematic-home.css',
	'assets/css/lunara-home-carousels.css',
	'assets/css/lunara-home-running-order.css',
	'assets/css/lunara-home-stills-that-rhyme.css',
	'assets/css/lunara-home-ledger-band.css',
	'assets/css/generated/guardrails-home.css',
	'assets/css/lunara-editorial-cinema.css',
	'assets/css/lunara-headlines.css',
].map(read).join('\n') + '\n' + shellRule + '\n' + liveTokens + '\n' + bebasData;

const svgData = (w, h, fill = '#223244') =>
	'data:image/svg+xml,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><rect width="${w}" height="${h}" fill="${fill}"/></svg>`);

const aperturePngData = 'data:image/png;base64,' + fs.readFileSync(path.join(root, 'assets/images/lunara-film-icon-320.png')).toString('base64');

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
	const browser = await chromium.launch({ headless: true, ...(executablePath && fs.existsSync(executablePath) ? { executablePath } : {}) });
	let checks = 0;
	const check = (cond, msg, detail) => {
		checks++;
		if (!cond) {
			console.error(msg, detail || '');
			assert.fail(msg);
		}
	};

	try {
		// 1. Single Review Dark-Cinema Three-Act Arc under REAL generated route-sliced CSS stack (1440px & 390px).
		const articleFixtures = JSON.parse(php('article-layout-runtime.php'));
		const reviewFixture = articleFixtures['review-with-two-rail'] || articleFixtures['review-normal'];
		const headerHtml = headerFixture.html
			.replace(/\ssrcset="[^"]*"/g, '')
			.replace(/<img([^>]*class="[^"]*lunara-header-logo[^"]*"[^>]*)src="[^"]*"/g, `<img$1src="${aperturePngData}"`);

		for (const width of [1440, 390]) {
			const ctx = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'no-preference' });
			const page = await ctx.newPage();
			const errors = [];
			page.on('pageerror', e => errors.push(e.message));
			await page.route('**/*', route => route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720"><rect width="1280" height="720" fill="#1d2d3e"/></svg>' }));

			await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*,*::before,*::after{box-sizing:border-box}body{margin:0}${reviewCssStack}</style>${reviewFixture.authority}${headerFixture.css}</head><body class="single single-review lunara-header-takeover">${headerHtml}<div id="main-container"><main id="main">${reviewFixture.html}</main></div><script>${lifecycleJs}</script><script>${dynamicsJs}</script></body></html>`, { waitUntil: 'load' });

			await page.evaluate(() => {
				const content = document.querySelector('.lunara-review-single-content');
				if (content && !content.querySelector('blockquote')) {
					const bq = document.createElement('blockquote');
					bq.innerHTML = '<p>Cinema measured in stone, shadow, and architectural nerve.</p>';
					content.appendChild(bq);
				}
			});

			await assertSquareSurfaces(page, `Single Review Dark Cinema@${width}`);
			check(await page.evaluate(() => window.LunaraApp && window.LunaraApp.has('editorial-dynamics')), `LunaraApp registers editorial-dynamics@${width}`);
			check(await page.locator('#lunara-reading-progress').count() === 0, `Reading progress hairline permanently removed@${width}`);

			const surfaces = await page.evaluate(() => {
				const headerCrop = document.querySelector('.lunara-brand-ring-crop.is-icon-mark')?.getBoundingClientRect();
				const headerImg = document.querySelector('.lunara-brand-ring-crop.is-icon-mark .lunara-header-logo');
				const ivoryNodes = [...document.querySelectorAll('*')].filter(el => getComputedStyle(el).backgroundColor === 'rgb(243, 237, 226)').length;
				return {
					heroBg: getComputedStyle(document.querySelector('.lunara-review-single-hero')).backgroundColor,
					bodyBg: getComputedStyle(document.querySelector('.lunara-review-single-body')).backgroundColor,
					ivoryNodes,
					headerCrop: headerCrop ? { width: headerCrop.width, height: headerCrop.height } : null,
					headerNatural: headerImg ? { w: headerImg.naturalWidth, h: headerImg.naturalHeight } : null,
					headerWordmark: document.querySelector('.lunara-brand-wordmark')?.textContent.trim().replace(/\s+/g, ' '),
					hasInlineDebriefBg: [...document.querySelectorAll('.lunara-review-single-debrief-section')].some(s => (s.getAttribute('style') || '').includes('url(')),
					dropCapSize: parseFloat(getComputedStyle(document.querySelector('.lunara-review-single-content > p:first-of-type'), '::first-letter').fontSize),
					scroll: document.documentElement.scrollWidth,
				};
			});
			const expectedRing = width === 1440 ? 40 : 30;
			check(surfaces.heroBg === 'rgb(5, 11, 18)', `Act 1 hero uses Theater Obsidian (#050b12)@${width}`, surfaces);
			check(surfaces.bodyBg === 'rgb(10, 21, 32)' && surfaces.ivoryNodes === 0, `Act 2 essay uses Brand Midnight Navy (#0a1520) with zero #f3ede2 ivory nodes@${width}`, surfaces);
			check(surfaces.headerCrop && Math.abs(surfaces.headerCrop.width - expectedRing) <= 1 && Math.abs(surfaces.headerCrop.height - expectedRing) <= 1 && surfaces.headerNatural?.w === 320 && surfaces.headerNatural?.h === 320 && surfaces.headerWordmark === 'LUNARA FILM', `Header renders 1:1 authentic crescent-aperture PNG (${expectedRing}px) beside LUNARA FILM wordmark@${width}`, surfaces);
			check(!surfaces.hasInlineDebriefBg, `Act 3 Debrief emits zero inline background URL styles (Unison #2)@${width}`, surfaces);
			check(surfaces.dropCapSize >= 48, `Act 2 opening essay paragraph renders Oscar Gold drop-cap@${width}`, surfaces);
			const letter = await page.evaluate(() => {
				document.querySelectorAll('.lunara-review-single-content > p:empty').forEach(p => p.remove());
				const first = document.querySelector('.lunara-review-single-content > p');
				const words = first.innerHTML;
				first.textContent = 'It forgets to dance.';
				const seen = { letter: parseFloat(getComputedStyle(first, '::first-letter').fontSize) * 0.82, paragraph: first.getBoundingClientRect().height };
				first.innerHTML = words;
				return seen;
			});
			check(letter.paragraph >= letter.letter, `A first paragraph of one line is as high as its large letter@${width}`, letter);
			check(surfaces.scroll <= width + 1, `Zero horizontal overflow@${width}`, surfaces);

			const contrasts = await page.evaluate(contrastEvaluatorScript(), [
				'.lunara-review-single-content > p:first-of-type',
				'.lunara-review-single-content > h2',
				'.lunara-review-single-content blockquote p',
			]);
			for (const c of contrasts) {
				check(!c.missing && c.ratio >= 7, `High dark-cinema contrast >=7:1 on ${c.sel}@${width} (got ${c.ratio})`, c);
			}

			await page.evaluate(async () => {
				await window.LunaraApp.destroy('swup-nav-1');
				await window.LunaraApp.mount(document.querySelector('#main'));
				await window.LunaraApp.destroy('swup-nav-2');
			});
			check(await page.locator('#lunara-reading-progress').count() === 0, `LunaraApp.destroy leaves no reading progress@${width}`);
			await page.evaluate(() => window.LunaraApp.mount(document.querySelector('#main')));
			check(await page.locator('#lunara-reading-progress').count() === 0, `LunaraApp.mount keeps reading progress removed@${width}`);
			check(errors.length === 0, `Zero pageerrors on Single Review@${width}`, errors);
			await ctx.close();
		}

		// 2. Homepage 3.4.1 Full-Bleed Cinema Stage + Authentic Crescent-Aperture Mark + the Journal beside its picture + 4-Up Debrief + Oscars Command Stage + Hover Contrast Audit.
		const mastheadHtml = php('home-front-desk-runtime.php', ['--fixture'])
			.replace(/\ssrcset="[^"]*"/g, '')
			.replace(/<img([^>]*class="[^"]*lunara-home-masthead-logo[^"]*"[^>]*)src="[^"]*"/g, `<img$1src="${aperturePngData}"`)
			.replace(/src="https?:[^"]*"/g, `src="${svgData(1600, 900)}"`);
		const journalHtml = JSON.parse(php('journal-headlines-runtime.php', ['--fixture'])).pages['/'][1].match(/<section class="lunara-headlines is-home[\s\S]*?<\/section>/)[0].replace(/src="(?:https?:|\/)[^"]*"/g, `src="${svgData(1200, 750)}"`).replace(/\ssrcset="[^"]*"/g, '');
		const debriefHtml = php('home-stills-that-rhyme-runtime.php', ['--fixture']).replace(/src="https?:[^"]*"/g, `src="${svgData(600, 900)}"`).replace(/\ssrcset="[^"]*"/g, '');
		const matchupBlockHtml = `
			<div class="lunara-home-ledger-matchup" data-lunara-ledger-matchup>
				<div class="lunara-home-ledger-matchup-head">
					<span class="lunara-home-ledger-matchup-kicker">Head-to-Head Oscar Matchup</span>
					<div class="lunara-home-ledger-matchup-tabs" role="group" aria-label="Choose an Oscar matchup">
						<a class="lunara-home-ledger-matchup-tab is-active" href="https://example.test/oscars/explore/" data-lunara-matchup-entities="nm0000229,nm0000217" aria-current="true">Spielberg vs. Scorsese</a>
						<a class="lunara-home-ledger-matchup-tab" href="https://example.test/oscars/explore/" data-lunara-matchup-entities="nm0000031,nm0000658">Hepburn vs. Streep</a>
						<a class="lunara-home-ledger-matchup-tab" href="https://example.test/oscars/explore/" data-lunara-matchup-entities="tt0120338,tt0042192">Titanic vs. All About Eve</a>
					</div>
				</div>
				<div class="lunara-home-ledger-matchup-stage" data-lunara-matchup-stage>
					<div class="lunara-home-ledger-contender is-left" data-contender="left">
						<strong class="lunara-home-ledger-contender-name" data-contender-name>Steven Spielberg</strong>
						<span class="lunara-home-ledger-contender-stats" data-contender-stats>3 wins · 23 nominations</span>
						<span class="lunara-home-ledger-contender-track" aria-hidden="true"><span class="lunara-home-ledger-contender-bar" data-contender-bar style="transform:scaleX(1.000);"></span></span>
					</div>
					<div class="lunara-home-ledger-contender is-right" data-contender="right">
						<strong class="lunara-home-ledger-contender-name" data-contender-name>Martin Scorsese</strong>
						<span class="lunara-home-ledger-contender-stats" data-contender-stats>1 win · 16 nominations</span>
						<span class="lunara-home-ledger-contender-track" aria-hidden="true"><span class="lunara-home-ledger-contender-bar" data-contender-bar style="transform:scaleX(0.696);"></span></span>
					</div>
				</div>
				<div class="lunara-home-ledger-matchup-foot">
					<a class="lunara-home-ledger-matchup-cta" href="https://example.test/oscars/explore/" data-lunara-matchup-link>Compare full record in Explorer <span aria-hidden="true">&rarr;</span></a>
				</div>
			</div>`;
		const ledgerHtml = php('home-ledger-band-runtime.php', ['--fixture'])
			.replace(/src="https?:[^"]*"/g, `src="${svgData(342, 513)}"`)
			.replace(/\ssrcset="[^"]*"/g, '')
			.replace(/<\/div>\s*<\/section>\s*$/, `${matchupBlockHtml}</div></section>`);
		const runningHtml = php('home-running-order-runtime.php', ['--fixture']).replace(/src="https?:[^"]*"/g, `src="${svgData(342, 513)}"`).replace(/\ssrcset="[^"]*"/g, '');
		const coverHeaderHtml = headerFixture.cover_html
			.replace(/\ssrcset="[^"]*"/g, '')
			.replace(/<img([^>]*class="[^"]*lunara-header-logo[^"]*"[^>]*)src="[^"]*"/g, `<img$1src="${aperturePngData}"`);

		const homeCtx = await browser.newContext({ viewport: { width: 1440, height: 960 }, reducedMotion: 'no-preference' });
		const homePage = await homeCtx.newPage();
		const homeErrors = [];
		homePage.on('pageerror', e => homeErrors.push(e.message));
		await homePage.route('**/wp-json/lunara-ledger/v1/search**', route => route.fulfill({
			contentType: 'application/json',
			body: JSON.stringify({ films: [{ title: 'Anora (2024)', subtitle: '5 wins · 6 nominations', url: 'https://example.test/oscars/title/tt28607951/' }] }),
		}));
		await homePage.route('**/wp-json/lunara-ledger/v1/compare**', route => route.fulfill({
			contentType: 'application/json',
			body: JSON.stringify({
				left: { name: 'Katharine Hepburn', wins: 4, nominations: 12 },
				right: { name: 'Meryl Streep', wins: 3, nominations: 21 },
				explore_url: 'https://example.test/oscars/explore/?entities=nm0000031,nm0000658',
			}),
		}));

		await homePage.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*,*::before,*::after{box-sizing:border-box}body{margin:0;background:#0a1520}${homeCssStack}</style>${headerFixture.css}</head><body class="home lunara-home-cover lunara-header-takeover lunara-header-cover">${coverHeaderHtml}<main id="main"><div id="primary" class="site-main lunara-front-page">${mastheadHtml}${journalHtml}${debriefHtml}${ledgerHtml}${runningHtml}</div></main><script>${lifecycleJs}</script><script>${dynamicsJs}</script></body></html>`, { waitUntil: 'load' });

		await assertSquareSurfaces(homePage, 'Homepage Cinema Stage@1440');

		// Verify zero ivory slabs, zero opacity<1 section blackouts, zero list bullets, 1:1 authentic masthead aperture mark, the Journal beside its picture, and 4-up Debrief marquee!
		const homeAudit = await homePage.evaluate(() => {
			const ivoryNodes = [...document.querySelectorAll('*')].filter(el => getComputedStyle(el).backgroundColor === 'rgb(243, 237, 226)').length;
			const dimmedSections = [...document.querySelectorAll('.lunara-home-masthead, .lunara-home-section')].filter(el => parseFloat(getComputedStyle(el).opacity) < 1 || el.classList.contains('lunara-cinema-reveal')).length;
			const bulletLists = [...document.querySelectorAll('.lunara-front-page ul, .lunara-front-page ol, .lunara-front-page li')].filter(el => getComputedStyle(el).listStyleType !== 'none').length;
			const headerRing = document.querySelector('.lunara-header-brand .lunara-brand-ring-crop.is-icon-mark')?.getBoundingClientRect();
			const headerImg = document.querySelector('.lunara-header-brand .lunara-header-logo');
			const headerBox = document.querySelector('.lunara-header')?.getBoundingClientRect();
			const stage = document.querySelector('.lunara-home-cinema-stage')?.getBoundingClientRect();
			const journalHead = document.querySelector('.lunara-headlines.is-home .lunara-headlines-title')?.getBoundingClientRect();
			const journalLines = [...document.querySelectorAll('.lunara-headlines.is-home .lunara-headlines-line')].map(line => line.getBoundingClientRect());
			const journalPicture = document.querySelector('.lunara-headlines.is-home .lunara-headlines-picture.is-on')?.getBoundingClientRect();
			const debriefReview = document.querySelector('.lunara-home-stills-item.is-review')?.getBoundingClientRect();
			const debriefThree = document.querySelector('.lunara-home-stills-three')?.getBoundingClientRect();
			return { ivoryNodes, dimmedSections, bulletLists, headerRing, headerNatural: headerImg ? { w: headerImg.naturalWidth, h: headerImg.naturalHeight } : null, headerBox, stage, journalHead, journalLines, journalPicture, debriefReview, debriefThree };
		});
		check(homeAudit.ivoryNodes >= 1, 'Warm ivory (#f3ede2) paper contrast band renders on Home (3.4.3)', homeAudit);
		check(homeAudit.dimmedSections === 0, 'Zero opacity<1 or .lunara-cinema-reveal blacked-out sections on Home', homeAudit);
		check(homeAudit.bulletLists === 0, 'Zero list bullets leak into any Home list or wire', homeAudit);
		check(homeAudit.headerRing && homeAudit.headerRing.width >= 30 && Math.abs(homeAudit.headerRing.width - homeAudit.headerRing.height) <= 2 && homeAudit.headerNatural?.w === 320 && homeAudit.headerNatural?.h === 320, 'Header renders 1:1 authentic 320x320 crescent-aperture PNG cleanly on 1440px Home', homeAudit);
		check(homeAudit.stage && homeAudit.headerBox && Math.abs(homeAudit.stage.top - homeAudit.headerBox.bottom) <= 1.1, 'The lead story starts directly under the header, with no bar between them (5.2.2)', homeAudit);
		check(homeAudit.journalHead && homeAudit.journalLines.length === 5 && homeAudit.journalLines[0].top >= homeAudit.journalHead.bottom && homeAudit.journalLines[0].top - homeAudit.journalHead.bottom <= 60, 'The first Journal story follows its section title, with no status box between them (5.2.2)', homeAudit);
		check(homeAudit.journalPicture && Math.abs(homeAudit.journalPicture.right - 1440) <= 1 && homeAudit.journalLines.every(line => line.right <= 1440 * .6), 'At 1440px the headlines of the Journal stand at the left, and their picture goes to the right edge', homeAudit);
		check(homeAudit.debriefReview && homeAudit.debriefThree && homeAudit.debriefReview.right <= homeAudit.debriefThree.left + 1, 'Horizontal 4-Up Widescreen Debrief Marquee places reviewed dossier left of 3 pairings at 1440px', homeAudit);

		// Verify zero gold-on-gold collisions at rest/active AND under real :hover!
		const interactiveTargets = [
			'.lunara-header-nav a:not([aria-current])',
			'.lunara-home-front-desk-cta',
			'.lunara-headlines-more a',
			'.lunara-home-ledger-search-btn',
			'.lunara-home-ledger-preset',
			'.lunara-home-ledger-matchup-tab',
			'.lunara-home-running-order-all',
		];
		const restContrasts = await homePage.evaluate(contrastEvaluatorScript(), interactiveTargets);
		for (const c of restContrasts) {
			check(!c.missing && c.ratio >= 7, `Rest/active contrast >=7:1 (zero gold-on-gold) on ${c.sel} (got ${c.ratio})`, c);
		}
		for (const sel of interactiveTargets) {
			await homePage.locator(sel).first().hover();
			const [hovered] = await homePage.evaluate(contrastEvaluatorScript(), [sel]);
			check(!hovered.missing && hovered.ratio >= 7, `:hover contrast >=7:1 (zero gold-on-gold) on ${sel} (got ${hovered.ratio})`, hovered);
		}

		// Verify streamlined Hero omits redundant cover-desk/doors clutter by default
		check(await homePage.locator('.lunara-home-cover-desk').count() === 0 && await homePage.locator('.lunara-home-masthead-routes').count() === 0, 'Streamlined default omits redundant 3-tab switcher and 3-photo doors clutter (4.9.0)');

		// Verify Home Debrief spotlighting
		await homePage.locator('.lunara-home-stills-three .lunara-home-stills-item').first().hover();
		check(await homePage.locator('.lunara-home-stills-three.is-debrief-spotlight').count() === 1, 'Home Debrief 4-up marquee activates spotlighting on hover');

		// Verify Living Oscars Command Stage: rolling counters, search typeahead, Head-to-Head switcher
		check(await homePage.locator('.lunara-home-ledger-stat-num[data-lunara-count-to]').count() >= 3, 'Living Oscars Command Stage renders tabular stat counters');
		check(await homePage.locator('.lunara-home-ledger-preset').count() === 6, 'Living Oscars Command Stage renders all 6 Milestone Preset pills');
		await homePage.locator('#lunara-home-ledger-q').fill('Anora');
		await homePage.waitForFunction(() => {
			const box = document.querySelector('[data-lunara-ledger-suggest]');
			return box && !box.hidden && box.querySelectorAll('.lunara-home-ledger-suggest-item').length > 0;
		}, null, { timeout: 3000 });
		const suggestText = await homePage.locator('.lunara-home-ledger-suggest-item').first().textContent();
		check(suggestText.includes('Anora'), 'Inline Oscars search renders live typeahead suggestion');
		await homePage.keyboard.press('Escape');
		check(await homePage.locator('[data-lunara-ledger-suggest]').evaluate(el => el.hidden), 'Escape dismisses Oscars typeahead dropdown');

		const matchupTabs = homePage.locator('[data-lunara-matchup-entities]');
		check(await matchupTabs.count() === 3, 'Head-to-Head duel switcher renders 3 curated Oscar rivalries');
		const firstContender = await homePage.locator('[data-contender-name]').first().textContent();
		await matchupTabs.nth(1).click();
		await homePage.waitForFunction(() => {
			const el = document.querySelector('[data-contender-name]');
			return el && el.textContent.includes('Katharine Hepburn');
		}, null, { timeout: 3000 });
		const secondContender = await homePage.locator('[data-contender-name]').first().textContent();
		check(secondContender !== firstContender && secondContender.includes('Katharine Hepburn'), 'Clicking Head-to-Head rivalry tab updates contenders via REST compare');

		check(homeErrors.length === 0, 'Zero pageerrors on Homepage', homeErrors);
		await homeCtx.close();

		// 3. A Journal article with prefers-reduced-motion. The framing of its picture has its test in journal-headlines-browser-runtime.js.
		const rmCtx = await browser.newContext({ viewport: { width: 1280, height: 800 }, reducedMotion: 'reduce' });
		const rmPage = await rmCtx.newPage();
		await rmPage.setContent(`<!doctype html><html><head><style>${journalCssStack}</style></head><body class="single single-journal"><main id="main"><div class="lunara-review-single-content"><p>Article copy.</p></div></main><script>${lifecycleJs}</script><script>${dynamicsJs}</script></body></html>`, { waitUntil: 'load' });

		const progress = await rmPage.evaluate(() => {
			const bar = document.getElementById('lunara-reading-progress');
			return bar ? getComputedStyle(bar).display : 'none';
		});
		check(progress === 'none', 'prefers-reduced-motion hides reading progress animation', progress);
		await rmCtx.close();

		// 4. The point and the fit that an editor saved for one picture, against the !important values that a page gives to all its pictures.
		const framePage = await browser.newPage();
		await framePage.setContent(`<!doctype html><html><head><style>${reviewCssStack}</style></head><body class="post-type-archive-review" style="--lunara-review-archive-image-focus:50% 20%"><div class="lunara-review-grid"><img class="lunara-review-grid-poster" data-lunara-framed="1" style="--lunara-focal-x:18%;--lunara-focal-y:74%;--lunara-image-fit:contain" src="${svgData(1200, 800)}" alt=""><img class="lunara-review-grid-poster" src="${svgData(1200, 800)}" alt=""></div></body></html>`, { waitUntil: 'load' });
		const framing = await framePage.evaluate(() => [...document.querySelectorAll('.lunara-review-grid-poster')].map(img => { const looks = getComputedStyle(img); return `${looks.objectPosition} ${looks.objectFit}`; }));
		check(framing[0] === '18% 74% contain', 'Per-slot [data-lunara-framed="1"] beats the !important defaults of its page', framing);
		check(framing[1] === '50% 20% cover', 'A review picture without a framing of its own keeps the defaults', framing);
		await framePage.close();

		console.log(`Editorial Cinema Overhaul 3.4.0 browser runtime passed: ${checks} checks.`);
	} finally {
		await browser.close();
	}
})().catch(err => {
	console.error(err);
	process.exit(1);
});
