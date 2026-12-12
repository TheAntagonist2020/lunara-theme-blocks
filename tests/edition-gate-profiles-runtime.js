'use strict';

/**
 * Behavior contract for the edition profiles of the release gates.
 *
 * The Journal and Oscars canonical gates and the public design watch read
 * classic markup. After the owner makes an edition live, the same routes
 * print edition markup. These checks hold three promises:
 *
 * - a gate reads the edition that the page reports, and compares it with the
 *   edition that the operator states. It never takes the profile from the
 *   page alone;
 * - the classic profile is not weaker than before: a coherent classic page
 *   still passes, and a classic run on an edition page fails with the cause;
 * - the edition profile fails closed on each defect that the flip can cause:
 *   a stored classic page, a stale build, a classic root or classic CSS in an
 *   edition page, a missing or deferred edition sheet, a blank headline.
 *
 * No network. The gates run on fixtures, and their command lines run in
 * replay mode.
 *
 * Run: node tests/edition-gate-profiles-runtime.js
 */

const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');

const profile = require('./tools/lunara-edition-gate-profile.js');
const journal = require('./tools/lunara-journal-canonical-coherency-gate.js');
const oscars = require('./tools/lunara-oscars-canonical-coherency-gate.js');
const watch = require('./tools/lunara-public-design-watch.cjs');

const VERSION = '9.8.7';
const EDITION = '2027';
let checks = 0;
const ok = (value, message) => { checks += 1; assert.ok(value, message); };
const equal = (actual, expected, message) => { checks += 1; assert.equal(actual, expected, message); };
const same = (actual, expected, message) => { checks += 1; assert.deepEqual(actual, expected, message); };

/* ---- Fixtures --------------------------------------------------------------- */

/** An edition page as the edition layer prints it. Each option breaks one part. */
function editionPage(slug, options = {}) {
	const o = {
		edition: EDITION,
		version: VERSION,
		bodyClass: null,
		base: `<link rel='stylesheet' id='lunara-edition-base-css' href='/wp-content/themes/t/assets/css/lunara-edition-base.css?ver=1' media='all' />`,
		route: `<link rel='stylesheet' id='lunara-edition-${slug}-css' href='/wp-content/themes/t/assets/css/lunara-edition-${slug}.css?ver=1' media='all' />`,
		stamp: null,
		headExtra: '',
		main: null,
		bodyExtra: '',
		...options,
	};
	const stamp = o.stamp === null ? `<meta name="lunara-build" content="${o.version}+20270101-000000" />` : o.stamp;
	const bodyClass = o.bodyClass === null ? `page lunara-edition lunara-edition-${o.edition} lunara-edition-route-${slug} lunara-edition-template-x` : o.bodyClass;
	const main = o.main === null
		? `<main id="main" class="ed-main"><h1 class="ed-display">The page</h1>
			<section id="part-one"><h2 class="ed-head">Latest</h2>
			<ol><li><h4 class="ed-wire__head"><a href="/journal/a/">First story</a></h4><p>Dek.</p></li>
			<li><h4 class="ed-notice__head"><a href="/journal/b/">Second story</a></h4></li></ol></section>
			<nav aria-label="On this page"><a href="#part-one">Latest</a></nav></main>`
		: o.main;
	return `<!doctype html><html lang="en-US"><head><meta charset="utf-8">${stamp}${o.base}${o.route}${o.headExtra}</head>`
		+ `<body class="${bodyClass}"><a class="ed-skip" href="#main">Skip to content</a><header class="ed-header"></header>${main}${o.bodyExtra}<footer class="ed-footer"></footer></body></html>`;
}

/** A coherent classic Journal page: the markup that the classic contracts read. */
function classicJournalPage(bodyClass = 'post-type-archive-journal') {
	const cards = Array.from({ length: journal.EXPECTED_CARD_COUNT }, (unused, index) => (
		`<article class="lunara-journal-archive-card${index === 0 ? ' is-lead' : ''}"><h${index === 0 ? 2 : 3} class="lunara-review-grid-title"><a href="/journal/${index}/">Story ${index}</a></h${index === 0 ? 2 : 3}></article>`
	)).join('');
	return `<!doctype html><html><head><meta name="lunara-build" content="${VERSION}+20270101-000000" />`
		+ `<link rel="preload" as="font" href="/fonts/${journal.TIEMPOS_BOLD_PRELOAD_FILE}" crossorigin>`
		+ `<style id="${journal.STRUCTURAL_VARS_STYLE_ID}">:root{}</style><style id="${journal.STRUCTURAL_SEED_STYLE_ID}">a{}</style>`
		+ `<link rel="stylesheet" id="${journal.ROUTE_STYLESHEET_LINK_ID}" href="/journal.css"></head>`
		+ `<body class="${bodyClass}"><div id="primary" class="lunara-journal-archive-page ${journal.TIEMPOS_MARKER_CLASS}" ${journal.VERSION_ATTRIBUTE}="${VERSION}">${cards}</div></body></html>`;
}

/** A coherent classic Oscars portal page. */
function classicOscarsPage(bodyClass = 'page-template-page-oscars') {
	const sections = oscars.REQUIRED_ANCHOR_IDS.map((id) => `<section id="${id}"></section>`).join('');
	return `<!doctype html><html><head><meta name="lunara-build" content="${VERSION}+20270101-000000" />`
		+ `<link rel="preload" as="font" href="/fonts/${oscars.TIEMPOS_BOLD_PRELOAD_FILE}" crossorigin>`
		+ `<style id="${oscars.STRUCTURAL_SEED_STYLE_ID}">a{}</style><link rel="stylesheet" id="${oscars.ROUTE_STYLESHEET_LINK_ID}" href="/portal.css"></head>`
		+ `<body class="${bodyClass}"><main id="primary" class="site-main ${oscars.PORTAL_ROOT_CLASS} ${oscars.TIEMPOS_MARKER_CLASS}" ${oscars.VERSION_ATTRIBUTE}="${VERSION}">`
		+ `<a href="#${oscars.REQUIRED_ANCHOR_IDS[0]}">Doors</a>${sections}</main></body></html>`;
}

const journalRun = (html, extra = {}) => journal.analyzeJournalCanonicalCoherency({
	url: journal.CANONICAL_JOURNAL_URL, statusCode: 200, html, expectedVersion: VERSION, ...extra,
});
const oscarsRun = (html, extra = {}) => oscars.analyzeOscarsCanonicalCoherency({
	url: oscars.CANONICAL_OSCARS_URL, statusCode: 200, html, expectedVersion: VERSION, ...extra,
});
const failed = (verdict) => Object.keys(verdict.contracts).filter((name) => !verdict.contracts[name]).sort();

/* ---- 1. The edition a page reports ------------------------------------------- */

same(
	[profile.readPageEdition(classicJournalPage()).edition, profile.readPageEdition(classicJournalPage()).problems],
	['classic', []],
	'a page without edition classes is the classic design'
);
const reported = profile.readPageEdition(editionPage('journal'));
same([reported.edition, reported.routeSlug, reported.problems], [EDITION, 'journal', []], 'an edition page reports its edition and its route');
equal(profile.readPageEdition(editionPage('journal', { bodyClass: 'home has-lunara-edition-notice data-lunara-edition-2027' })).edition, 'classic', 'a class that only contains the words is not a claim');
for (const [bodyClass, why] of [
	['lunara-edition-2027 lunara-edition-route-journal', 'the marker class is missing'],
	['lunara-edition lunara-edition-route-journal', 'the edition name is missing'],
	['lunara-edition lunara-edition-2027', 'the route is missing'],
	['lunara-edition lunara-edition-2027 lunara-edition-2031 lunara-edition-route-journal', 'two edition names'],
	['lunara-edition lunara-edition-2027 lunara-edition-route-journal lunara-edition-route-oscars', 'two routes'],
]) {
	const claim = profile.readPageEdition(editionPage('journal', { bodyClass }));
	ok(claim.edition === 'mixed' && claim.problems.length > 0, 'a claim that is not whole is "mixed": ' + why);
}
const twoBodies = editionPage('journal').replace('</body>', '</body><body class="lunara-edition lunara-edition-2027 lunara-edition-route-journal">');
equal(profile.readPageEdition(twoBodies).edition, 'mixed', 'two <body> elements are not one identity');
same([profile.readPageEdition('').edition, profile.readPageEdition(null).edition], ['classic', 'classic'], 'no HTML reports no edition');

same(profile.readBuildStamp(editionPage('journal')).version, VERSION, 'the build stamp gives the theme version');
equal(profile.readBuildStamp(editionPage('journal', { stamp: '' })).count, 0, 'a page without the stamp has none');
ok(profile.isEditionName('classic') && profile.isEditionName('2027') && !profile.isEditionName('20 27') && !profile.isEditionName('') && !profile.isEditionName(undefined), 'an edition name is a clean key');

/* ---- 2. The classic profile is not weaker ------------------------------------- */

const classicJournal = journalRun(classicJournalPage());
ok(classicJournal.coherent, 'a coherent classic Journal page passes the classic profile: ' + classicJournal.failures.join(' | '));
ok(classicJournal.contracts['edition-identity'] === true && classicJournal.detail.reportedEdition === 'classic', 'the classic profile reads the edition of the page');
ok(journalRun(classicJournalPage(), { expectedEdition: 'classic' }).coherent, 'the default is the classic profile');

const classicOscars = oscarsRun(classicOscarsPage());
ok(classicOscars.coherent, 'a coherent classic Oscars page passes the classic profile: ' + classicOscars.failures.join(' | '));
ok(classicOscars.contracts['edition-identity'] === true, 'the classic Oscars profile reads the edition of the page');

// The same classic markup, but the page reports an edition: the classic run fails, and says why.
const editionClaim = 'lunara-edition lunara-edition-2027 lunara-edition-route-journal';
const claimedJournal = journalRun(classicJournalPage(editionClaim));
same(failed(claimedJournal), ['edition-identity'], 'a classic run fails on a page that reports an edition');
ok(claimedJournal.failures.some((line) => line.includes('--expected-edition 2027')), 'the failure names the argument for the edition run');
same(failed(oscarsRun(classicOscarsPage('lunara-edition lunara-edition-2027 lunara-edition-route-oscars'))), ['edition-identity'], 'the classic Oscars run fails in the same way');

// A real edition page under the classic profile: the cause comes first.
const editionUnderClassic = journalRun(editionPage('journal'));
ok(!editionUnderClassic.coherent && editionUnderClassic.failures[0].startsWith('edition-identity:'), 'an edition page under the classic profile fails with the edition as the first cause');
ok(!oscarsRun(editionPage('oscars')).coherent, 'an edition Oscars page fails the classic profile');

/* ---- 3. The Journal edition profile -------------------------------------------- */

const editionJournal = journalRun(editionPage('journal'), { expectedEdition: EDITION });
ok(editionJournal.coherent, 'a whole edition Journal page passes the edition profile: ' + editionJournal.failures.join(' | '));
same([editionJournal.detail.reportedEdition, editionJournal.detail.buildVersion, editionJournal.detail.headlineCount], [EDITION, VERSION, 2], 'the verdict reports what the page said');
ok(!('journal-modern-root-identity' in editionJournal.contracts) && !('tiempos-label-ownership' in editionJournal.contracts), 'the edition profile holds no classic markup contract');

const journalDefects = [
	['a stored classic page', classicJournalPage(), 'edition-identity'],
	['another edition', editionPage('journal', { edition: '2031' }), 'edition-identity'],
	['another route', editionPage('journal', { bodyClass: 'lunara-edition lunara-edition-2027 lunara-edition-route-utility' }), 'edition-identity'],
	['a claim without the marker', editionPage('journal', { bodyClass: 'lunara-edition-2027 lunara-edition-route-journal' }), 'edition-identity'],
	['no build stamp', editionPage('journal', { stamp: '' }), 'theme-version-binding'],
	['a stale build', editionPage('journal', { version: '9.8.6' }), 'theme-version-binding'],
	['two build stamps', editionPage('journal', { headExtra: '<meta name="lunara-build" content="9.8.6+x">' }), 'theme-version-binding'],
	['a classic root in the page', editionPage('journal', { bodyExtra: '<div class="lunara-journal-archive-page"></div>' }), 'edition-zero-classic-roots'],
	['no base sheet', editionPage('journal', { base: '' }), 'edition-structural-css-before-body'],
	['no route sheet', editionPage('journal', { route: '' }), 'edition-structural-css-before-body'],
	['a deferred route sheet', editionPage('journal', { route: `<link rel='stylesheet' id='lunara-edition-journal-css' href='/x.css' media='not all' onload="this.media='all'" />` }), 'edition-structural-css-before-body'],
	['a print-media base sheet', editionPage('journal', { base: `<link rel='stylesheet' id='lunara-edition-base-css' href='/x.css' media='print' />` }), 'edition-structural-css-before-body'],
	['a preload in place of the sheet', editionPage('journal', { route: `<link rel='preload' as='style' id='lunara-edition-journal-css' href='/x.css' />` }), 'edition-structural-css-before-body'],
	['the route sheet before the base sheet', editionPage('journal', { base: '', headExtra: `<link rel='stylesheet' id='lunara-edition-base-css' href='/b.css' media='all' />` }), 'edition-structural-css-before-body'],
	['the sheets after <body>', editionPage('journal', { base: '', route: '', bodyExtra: `<link rel='stylesheet' id='lunara-edition-base-css' href='/b.css'><link rel='stylesheet' id='lunara-edition-journal-css' href='/j.css'>` }), 'edition-structural-css-before-body'],
	['classic critical CSS', editionPage('journal', { headExtra: `<style id="${journal.STRUCTURAL_SEED_STYLE_ID}">a{}</style>` }), 'edition-no-classic-route-assets'],
	['the classic route stylesheet', editionPage('journal', { headExtra: `<link rel="stylesheet" id="${journal.ROUTE_STYLESHEET_LINK_ID}" href="/c.css">` }), 'edition-no-classic-route-assets'],
	['two main landmarks', editionPage('journal', { bodyExtra: '<main></main>' }), 'edition-one-main-one-h1'],
	['no h1', editionPage('journal', { main: '<main id="main"><h2><a href="/a/">Story</a></h2></main>' }), 'edition-one-main-one-h1'],
	['a blank h1', editionPage('journal', { main: '<main id="main"><h1> <span></span></h1><h2><a href="/a/">Story</a></h2></main>' }), 'edition-one-main-one-h1'],
	['a link to a part that is not there', editionPage('journal', { bodyExtra: '<a href="#gone">Gone</a>' }), 'edition-in-page-link-integrity'],
	['a link target that exists twice', editionPage('journal', { bodyExtra: '<div id="part-one"></div>' }), 'edition-in-page-link-integrity'],
	['a blank headline', editionPage('journal', { main: '<main id="main"><h1>Journal</h1><h3><a href="/a/">Story</a></h3><h3><a href="/b/"> <span></span> </a></h3></main>' }), 'edition-nonblank-headlines'],
	['no story headline', editionPage('journal', { main: '<main id="main"><h1>Journal</h1><h2>Latest</h2><p>Nothing here.</p></main>' }), 'edition-nonblank-headlines'],
];
for (const [name, html, contract] of journalDefects) {
	const verdict = journalRun(html, { expectedEdition: EDITION });
	ok(!verdict.coherent && verdict.contracts[contract] === false, `the edition profile fails on ${name} (${contract}). Failed: ${failed(verdict).join(', ')}`);
	ok(verdict.failures.some((line) => line.startsWith(contract + ':')), `the failure for ${name} names its contract`);
}
// One defect breaks one contract: the profile does not fail everything at once.
same(failed(journalRun(editionPage('journal', { version: '9.8.6' }), { expectedEdition: EDITION })), ['theme-version-binding'], 'a stale build fails the version binding only');
same(failed(journalRun(editionPage('journal', { bodyExtra: '<a href="#gone">Gone</a>' }), { expectedEdition: EDITION })), ['edition-in-page-link-integrity'], 'a dead in-page link fails its contract only');

ok(!journalRun(editionPage('journal'), { expectedEdition: EDITION, minimumHeadlineCount: 3 }).coherent, 'the operator can ask for more headlines than the page has');
ok(journalRun(editionPage('journal'), { expectedEdition: EDITION, minimumHeadlineCount: 2 }).coherent, 'the minimum is met by two headlines');
ok(!journalRun(editionPage('journal'), { expectedEdition: EDITION, minimumHeadlineCount: 0 }).coherent, 'a minimum of zero is refused: the census cannot be switched off');

// The request and the response keep the classic identity rules.
ok(!journal.analyzeJournalCanonicalCoherency({ url: journal.CANONICAL_JOURNAL_URL + '?x=1', statusCode: 200, html: editionPage('journal'), expectedVersion: VERSION, expectedEdition: EDITION }).coherent, 'a query URL is not the canonical proof for an edition either');
ok(!journal.analyzeJournalCanonicalCoherency({ url: journal.CANONICAL_JOURNAL_URL, statusCode: 503, html: editionPage('journal'), expectedVersion: VERSION, expectedEdition: EDITION }).coherent, 'a failed response is not coherent');
ok(!journal.analyzeJournalCanonicalCoherency({ url: journal.CANONICAL_JOURNAL_URL, finalUrl: 'https://lunarafilm.com/', statusCode: 200, html: editionPage('journal'), expectedVersion: VERSION, expectedEdition: EDITION }).coherent, 'a response that settled on another route is not coherent');
ok(!journalRun(editionPage('journal'), { expectedEdition: EDITION, expectedVersion: '' }).coherent, 'the edition profile needs the expected version');
ok(!journalRun('', { expectedEdition: EDITION }).coherent && !journalRun('<html><head></head></html>', { expectedEdition: EDITION }).coherent, 'empty HTML fails closed');
ok(!journalRun(editionPage('journal'), { expectedEdition: 'not a name' }).coherent, 'an edition name that is not a clean key fails closed');

/* ---- 4. The Oscars edition profile ---------------------------------------------- */

const editionOscars = oscarsRun(editionPage('oscars'), { expectedEdition: EDITION });
ok(editionOscars.coherent, 'a whole edition Oscars page passes the edition profile: ' + editionOscars.failures.join(' | '));
for (const [name, html, contract] of [
	['a stored classic page', classicOscarsPage(), 'edition-identity'],
	['the Journal route', editionPage('journal'), 'edition-identity'],
	['a stale build', editionPage('oscars', { version: '9.8.6' }), 'theme-version-binding'],
	['a classic portal root', editionPage('oscars', { bodyExtra: `<div class="${oscars.PORTAL_ROOT_CLASS}"></div>` }), 'edition-zero-classic-roots'],
	['classic portal CSS', editionPage('oscars', { headExtra: `<style id="${oscars.STRUCTURAL_SEED_STYLE_ID}">a{}</style>` }), 'edition-no-classic-route-assets'],
	['no route sheet', editionPage('oscars', { route: '' }), 'edition-structural-css-before-body'],
	['a dead navigator link', editionPage('oscars', { bodyExtra: '<a href="#oscars-winners">Winners</a>' }), 'edition-in-page-link-integrity'],
]) {
	const verdict = oscarsRun(html, { expectedEdition: EDITION });
	ok(!verdict.coherent && verdict.contracts[contract] === false, `the Oscars edition profile fails on ${name} (${contract}). Failed: ${failed(verdict).join(', ')}`);
}
ok(!oscars.analyzeOscarsCanonicalCoherency({ url: 'https://lunarafilm.com/oscars/?x=1', statusCode: 200, html: editionPage('oscars'), expectedVersion: VERSION, expectedEdition: EDITION }).coherent, 'a query URL is refused for the Oscars edition run');

/* ---- 5. The command lines, in replay mode ----------------------------------------- */

same([journal.parseArgs(['--expected-version', VERSION]).expectedEdition, oscars.parseArgs(['--expected-version', VERSION]).expectedEdition], ['classic', 'classic'], 'without the argument, a run expects the classic design');
equal(journal.parseArgs(['--expected-version', VERSION, '--expected-edition', EDITION]).expectedEdition, EDITION, 'the argument states the edition');
assert.throws(() => journal.parseArgs(['--expected-version', VERSION, '--expected-edition', 'two words']), /expected-edition/); checks += 1;
assert.throws(() => oscars.parseArgs(['--expected-version', VERSION, '--expected-edition']), /expected-edition/); checks += 1;

const work = fs.mkdtempSync(path.join(os.tmpdir(), 'lunara-edition-gate-'));
try {
	const files = {
		journalEdition: [editionPage('journal'), 'lunara-journal-canonical-coherency-gate.js', journal.CANONICAL_JOURNAL_URL],
		journalClassic: [classicJournalPage(), 'lunara-journal-canonical-coherency-gate.js', journal.CANONICAL_JOURNAL_URL],
		oscarsEdition: [editionPage('oscars'), 'lunara-oscars-canonical-coherency-gate.js', oscars.CANONICAL_OSCARS_URL],
		oscarsClassic: [classicOscarsPage(), 'lunara-oscars-canonical-coherency-gate.js', oscars.CANONICAL_OSCARS_URL],
	};
	const replay = (key, edition) => {
		const [html, script, url] = files[key];
		const file = path.join(work, key + '.html');
		fs.writeFileSync(file, html);
		const args = [path.join(__dirname, 'tools', script), '--expected-version', VERSION, '--replay-html-file', file, '--replay-status', '200', '--replay-final-url', url];
		if (edition) {
			args.push('--expected-edition', edition);
		}
		const result = spawnSync(process.execPath, args, { encoding: 'utf8' });
		return { status: result.status, output: result.status === 2 ? {} : JSON.parse(result.stdout) };
	};
	// Exit 3 is "replay coherent". Exit 0 belongs to a live probe only.
	for (const [key, edition, status] of [
		['journalEdition', EDITION, journal.REPLAY_COHERENT_EXIT],
		['journalEdition', '', journal.INCOHERENT_EXIT],
		['journalEdition', 'classic', journal.INCOHERENT_EXIT],
		['journalClassic', '', journal.REPLAY_COHERENT_EXIT],
		['journalClassic', EDITION, journal.INCOHERENT_EXIT],
		['oscarsEdition', EDITION, oscars.REPLAY_COHERENT_EXIT],
		['oscarsEdition', '', oscars.INCOHERENT_EXIT],
		['oscarsClassic', '', oscars.REPLAY_COHERENT_EXIT],
		['oscarsClassic', EDITION, oscars.INCOHERENT_EXIT],
	]) {
		const run = replay(key, edition);
		equal(run.status, status, `${key} with edition "${edition || '(none)'}" exits ${status}`);
		equal(run.output.expectedEdition, edition || 'classic', 'the report states the edition that the run expected');
		equal(run.output.proof, false, 'a replay is never proof');
	}
	equal(replay('journalEdition', 'two words').status, journal.USAGE_ERROR_EXIT, 'a bad edition name is a usage error');
} finally {
	fs.rmSync(work, { recursive: true, force: true });
}

/* ---- 6. The design watch, in a real browser ------------------------------------------ */

same(watch.editionCoherenceFor([{ status: 200, edition: 'classic' }, { status: 200 }, { status: 200, edition: 'classic' }]), [], 'routes that all report classic are one site');
same(watch.editionCoherenceFor([{ status: 200, edition: EDITION }, { status: 200, edition: EDITION }]), [], 'routes that all report the edition are one site');
equal(watch.editionCoherenceFor([{ status: 200, edition: EDITION }, { status: 200, edition: 'classic' }]).length, 1, 'routes with two designs are a mixed site');
same(watch.editionCoherenceFor([{ status: 200, edition: EDITION }, { status: 404, edition: 'classic' }]), [], 'a failed response is judged by its own status, not as a second design');

(async () => {
	const { chromium } = require('playwright-core');
	const browser = await chromium.launch({ headless: true, ...(process.env.LUNARA_BROWSER_EXECUTABLE ? { executablePath: process.env.LUNARA_BROWSER_EXECUTABLE } : { channel: 'chrome' }) });
	try {
		const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
		const style = '<style>body{margin:20px;background:#0a1520;color:#fafbfc;font:17px/1.5 serif}.ed-vh{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.ed-label{font-size:15px}</style>';
		const body = '<header class="ed-header"><a class="ed-label" href="/">LUNARA FILM</a></header><main id="main" class="ed-main"><h1 class="ed-vh">Lunara Film: reviews, news, and the Oscars</h1><section class="ed-sheet"><p class="ed-label">Reviews</p><p>Film criticism.</p></section></main><footer class="ed-footer"><p class="ed-label">Colophon</p></footer>';
		const html = (bodyClass) => `<!doctype html><html><head><meta name="lunara-build" content="${VERSION}+fixture">${style}</head><body class="${bodyClass}">${body}</body></html>`;

		await page.setContent(html('home lunara-edition lunara-edition-2027 lunara-edition-route-home'));
		const edition = { status: 200, pageErrors: [], ...await watch.inspectPage(page) };
		same([edition.edition, edition.editionRoute], [EDITION, 'home'], 'the watch reads the edition and the route from the <body> class');
		same(watch.failuresFor(edition, VERSION, EDITION), [], 'a flat, readable edition page passes the edition probes');
		equal(watch.failuresFor(edition, VERSION, 'classic').length, 1, 'an edition page fails a run that expects the classic design');
		same(watch.failuresFor(edition, VERSION), [], 'without an expected edition, the page is judged by its own probes only');

		// The classic selectors do not exist on an edition page. The edition probes still see each defect.
		await page.addStyleTag({ content: '.ed-sheet{background-image:radial-gradient(#c9a961,transparent)}' });
		equal(watch.failuresFor({ status: 200, pageErrors: [], ...await watch.inspectPage(page) }, VERSION, EDITION).length, 1, 'ornament on an edition surface is caught');
		await page.addStyleTag({ content: '.ed-footer .ed-label{font-size:11px}' });
		const small = { status: 200, pageErrors: [], ...await watch.inspectPage(page) };
		equal(watch.failuresFor(small, VERSION, EDITION).length, 2, 'text under 13px anywhere on an edition page is caught');
		ok(small.metadata.some((item) => item.text === 'Colophon'), 'the report names the small text');
		await page.addStyleTag({ content: '.ed-main{width:700px}' });
		equal(watch.failuresFor({ status: 200, pageErrors: [], ...await watch.inspectPage(page) }, VERSION, EDITION).length, 3, 'overflow on an edition page is caught');

		// The same body without the edition classes is a classic page: the classic probes run, as before.
		await page.setContent(html('home'));
		await page.addStyleTag({ content: '.ed-footer .ed-label{font-size:11px}' });
		const classic = { status: 200, pageErrors: [], ...await watch.inspectPage(page) };
		same([classic.edition, classic.editionRoute], ['classic', ''], 'a page without the classes is the classic design');
		same(watch.failuresFor(classic, VERSION, 'classic'), [], 'the classic probes are not widened: they still read the classic selectors only');
		equal(watch.failuresFor(classic, VERSION, EDITION).length, 1, 'a classic page fails a run that expects the edition');
		await page.close();
	} finally {
		await browser.close();
	}
	console.log(`Edition gate profiles: ${checks} checks passed.`);
})().catch((error) => { console.error(error); process.exitCode = 1; });
