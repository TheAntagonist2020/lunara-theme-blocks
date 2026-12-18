'use strict';

/**
 * Edition profile for the canonical release gates.
 *
 * The Journal and Oscars coherency gates read classic markup: the classic
 * route root, the classic critical CSS and the classic cards. An edition page
 * (docs/EDITION-2027.md) prints none of them, so the classic contracts cannot
 * judge it. This module holds the contracts for an edition page.
 *
 * A page reports its edition in the class of its one <body>:
 *   lunara-edition lunara-edition-<name> lunara-edition-route-<slug>
 * (inc/edition.php, lunara_edition_body_class()). A page without these
 * classes is the classic design.
 *
 * The operator states the edition that the page must report. The gate reads
 * the edition from the page and compares. It never chooses the profile from
 * the page alone: a page that reports the wrong edition must fail.
 *
 * Every contract defaults to failure, as in the classic gates.
 */

const EDITION_MARKER_CLASS = 'lunara-edition';
const EDITION_NAME_PREFIX = 'lunara-edition-';
const EDITION_ROUTE_PREFIX = 'lunara-edition-route-';
const EDITION_TEMPLATE_PREFIX = 'lunara-edition-template-';
const BUILD_META_NAME = 'lunara-build';
const EDITION_BASE_SHEET_ID = 'lunara-edition-base-css';
const EDITION_NAME_PATTERN = /^[a-z0-9][a-z0-9-]*$/;

function attributeValue(tag, name) {
	// Lookbehind instead of \b: a word boundary would let `data-id` satisfy a
	// probe for `id`.
	const match = String(tag).match(
		new RegExp('(?<![\\w-])' + name + '\\s*=\\s*("([^"]*)"|\'([^\']*)\')', 'i')
	);
	if (!match) {
		return null;
	}
	return match[2] !== undefined ? match[2] : match[3];
}

function classTokens(tag) {
	const value = attributeValue(tag, 'class');
	if (value === null) {
		return [];
	}
	return value.split(/\s+/).filter(Boolean);
}

function visibleTextContent(fragment) {
	let text = String(fragment);
	let previous;
	do {
		previous = text;
		text = text.replace(/<[^>]*>/g, '');
	} while (text !== previous);
	return text.replace(/&[a-z#0-9]+;/gi, ' ').trim();
}

function escapeForPattern(value) {
	return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function countElementId(html, id) {
	const matches = String(html).match(new RegExp('(?<![\\w-])id\\s*=\\s*["\']' + escapeForPattern(id) + '["\']', 'gi'));
	return matches ? matches.length : 0;
}

/** True for an edition name that the gates can state: "classic" or a clean key. */
function isEditionName(value) {
	return typeof value === 'string' && EDITION_NAME_PATTERN.test(value);
}

/**
 * Read the edition that a page reports.
 *
 * `edition` is "classic" when no <body> carries an edition class. It is the
 * edition name when the claim is whole: one <body>, the marker class, one
 * name class and one route class. Any other claim is "mixed", and `problems`
 * says why.
 */
function readPageEdition(html) {
	const document = typeof html === 'string' ? html : '';
	const bodyTags = document.match(/<body\b[^>]*>/gi) || [];
	const names = new Set();
	const routes = new Set();
	let marker = false;

	for (const tag of bodyTags) {
		for (const token of classTokens(tag)) {
			if (token === EDITION_MARKER_CLASS) {
				marker = true;
			} else if (token.startsWith(EDITION_ROUTE_PREFIX)) {
				routes.add(token.slice(EDITION_ROUTE_PREFIX.length));
			} else if (token.startsWith(EDITION_TEMPLATE_PREFIX)) {
				// The template class names one template. It is not part of the identity.
			} else if (token.startsWith(EDITION_NAME_PREFIX)) {
				names.add(token.slice(EDITION_NAME_PREFIX.length));
			}
		}
	}

	const report = {
		bodyCount: bodyTags.length,
		marker,
		editions: Array.from(names).sort(),
		routeSlugs: Array.from(routes).sort(),
		edition: 'classic',
		routeSlug: '',
		problems: [],
	};

	if (!marker && names.size === 0 && routes.size === 0) {
		return report;
	}

	if (bodyTags.length !== 1) {
		report.problems.push('expected exactly one <body>, found ' + bodyTags.length);
	}
	if (!marker) {
		report.problems.push('edition classes without the ' + EDITION_MARKER_CLASS + ' marker class');
	}
	if (names.size !== 1) {
		report.problems.push('expected exactly one edition name class, found ' + names.size);
	}
	if (routes.size !== 1) {
		report.problems.push('expected exactly one edition route class, found ' + routes.size);
	}
	report.edition = report.problems.length === 0 ? report.editions[0] : 'mixed';
	report.routeSlug = routes.size === 1 ? report.routeSlugs[0] : '';

	return report;
}

/**
 * Read the public build stamp: <meta name="lunara-build" content="<version>+<time>">.
 * The stamp prints on classic pages and on edition pages.
 */
function readBuildStamp(html) {
	const document = typeof html === 'string' ? html : '';
	const stamps = (document.match(/<meta\b[^>]*>/gi) || []).filter((tag) => attributeValue(tag, 'name') === BUILD_META_NAME);
	const content = stamps.length === 1 ? attributeValue(stamps[0], 'content') : null;
	return {
		count: stamps.length,
		content,
		version: typeof content === 'string' && content !== '' ? content.split('+')[0] : null,
	};
}

/** The stylesheet <link> tags of a fragment that carry one id. */
function stylesheetLinksWithId(fragment, id) {
	return (String(fragment).match(/<link\b[^>]*>/gi) || []).filter((tag) => attributeValue(tag, 'id') === id);
}

/**
 * True when the link loads as a normal, render-blocking stylesheet. A sheet
 * that an optimizer defers carries another media value (print, not all) until
 * it loads; a preload or an alternate sheet does not style the first paint.
 */
function isBlockingStylesheetLink(tag) {
	const rel = (attributeValue(tag, 'rel') || '').toLowerCase().split(/\s+/);
	const media = (attributeValue(tag, 'media') || 'all').trim().toLowerCase();
	return rel.includes('stylesheet')
		&& !rel.includes('preload')
		&& !rel.includes('alternate')
		&& (media === 'all' || media === 'screen' || media === '');
}

/**
 * The shared contracts of one edition page.
 *
 * @param {object}   input
 * @param {string}   input.html              The response HTML.
 * @param {string}   input.expectedEdition   The edition the page must report.
 * @param {string}   input.expectedVersion   The deployed theme version.
 * @param {string}   input.routeSlug         The sheet slug of the route ("journal", "oscars").
 * @param {string[]} input.classicRootClasses Classes of the classic route root. None may appear.
 * @param {string[]} input.classicAssetIds   Ids of classic route CSS. None may appear.
 * @returns {{contracts: object, failures: string[], detail: object}}
 */
function analyzeEditionPage({
	html,
	expectedEdition,
	expectedVersion,
	routeSlug,
	classicRootClasses = [],
	classicAssetIds = [],
}) {
	const contracts = {
		'edition-identity': false,
		'theme-version-binding': false,
		'edition-zero-classic-roots': false,
		'edition-structural-css-before-body': false,
		'edition-no-classic-route-assets': false,
		'edition-one-main-one-h1': false,
		'edition-in-page-link-integrity': false,
	};
	const failures = [];
	const detail = {
		expectedEdition: typeof expectedEdition === 'string' ? expectedEdition : null,
		reportedEdition: null,
		reportedRouteSlug: null,
		expectedRouteSlug: routeSlug,
		expectedVersion: typeof expectedVersion === 'string' ? expectedVersion : null,
		buildStamp: null,
		buildVersion: null,
		classicRootCount: 0,
		classicAssetIds: [],
		mainCount: 0,
		h1Count: 0,
		danglingAnchorLinks: [],
		duplicateAnchorTargets: [],
	};
	const fail = (contract, message) => {
		failures.push(contract + ': ' + message);
	};

	if (!isEditionName(expectedEdition) || expectedEdition === 'classic') {
		fail('edition-identity', 'the edition profile needs the name of an edition; failing closed');
		return { contracts, failures, detail };
	}
	if (typeof expectedVersion !== 'string' || expectedVersion.trim() === '') {
		fail('theme-version-binding', 'an expected deployed theme version is required; failing closed');
		return { contracts, failures, detail };
	}

	const document = typeof html === 'string' ? html : '';
	const bodyIndex = document.search(/<body\b/i);
	if (document === '' || bodyIndex === -1) {
		fail('edition-structural-css-before-body', 'response HTML is empty or has no <body>; failing closed');
		return { contracts, failures, detail };
	}
	const headHtml = document.slice(0, bodyIndex);

	// Identity: the one <body> reports the expected edition and the route.
	const reported = readPageEdition(document);
	detail.reportedEdition = reported.edition;
	detail.reportedRouteSlug = reported.routeSlug;
	contracts['edition-identity'] = reported.problems.length === 0
		&& reported.edition === expectedEdition
		&& reported.routeSlug === routeSlug;
	for (const problem of reported.problems) {
		fail('edition-identity', problem);
	}
	if (reported.problems.length === 0 && reported.edition !== expectedEdition) {
		fail('edition-identity', 'the page reports the ' + reported.edition + ' design, not the edition ' + expectedEdition
			+ (reported.edition === 'classic' ? ' — a stored classic page, or the route has no edition template' : ''));
	} else if (reported.problems.length === 0 && reported.routeSlug !== routeSlug) {
		fail('edition-identity', 'the page reports the route ' + reported.routeSlug + ', expected ' + routeSlug);
	}

	// Version: the build stamp in the <head> names the deployed theme.
	const stamp = readBuildStamp(headHtml);
	detail.buildStamp = stamp.content;
	detail.buildVersion = stamp.version;
	contracts['theme-version-binding'] = stamp.count === 1 && stamp.version === expectedVersion;
	if (stamp.count !== 1) {
		fail('theme-version-binding', 'expected exactly one ' + BUILD_META_NAME + ' meta in <head>, found ' + stamp.count);
	} else if (stamp.version !== expectedVersion) {
		fail('theme-version-binding', 'served HTML identity ' + String(stamp.version) + ' does not match deployed theme ' + expectedVersion);
	}

	// No classic route root inside the edition page: the mixed identity.
	const tags = document.match(/<[a-zA-Z][\w-]*\b[^>]*>/g) || [];
	for (const tag of tags) {
		const tokens = classTokens(tag);
		if (classicRootClasses.some((name) => tokens.includes(name))) {
			detail.classicRootCount += 1;
		}
	}
	contracts['edition-zero-classic-roots'] = detail.classicRootCount === 0;
	if (detail.classicRootCount !== 0) {
		fail('edition-zero-classic-roots', 'found ' + detail.classicRootCount + ' classic route root(s): the page prints classic route markup');
	}

	// The base sheet and the route sheet: in the <head>, blocking, in that order.
	const routeSheetId = 'lunara-edition-' + routeSlug + '-css';
	const baseLinks = stylesheetLinksWithId(headHtml, EDITION_BASE_SHEET_ID);
	const routeLinks = stylesheetLinksWithId(headHtml, routeSheetId);
	const baseOk = baseLinks.length === 1 && isBlockingStylesheetLink(baseLinks[0]);
	const routeOk = routeLinks.length === 1 && isBlockingStylesheetLink(routeLinks[0]);
	const orderOk = baseOk && routeOk && headHtml.indexOf(baseLinks[0]) < headHtml.indexOf(routeLinks[0]);
	contracts['edition-structural-css-before-body'] = baseOk && routeOk && orderOk;
	if (baseLinks.length !== 1) {
		fail('edition-structural-css-before-body', 'expected one #' + EDITION_BASE_SHEET_ID + ' stylesheet link in <head>, found ' + baseLinks.length);
	} else if (!baseOk) {
		fail('edition-structural-css-before-body', '#' + EDITION_BASE_SHEET_ID + ' is not a render-blocking stylesheet link');
	}
	if (routeLinks.length !== 1) {
		fail('edition-structural-css-before-body', 'expected one #' + routeSheetId + ' stylesheet link in <head>, found ' + routeLinks.length);
	} else if (!routeOk) {
		fail('edition-structural-css-before-body', '#' + routeSheetId + ' is not a render-blocking stylesheet link');
	}
	if (baseOk && routeOk && !orderOk) {
		fail('edition-structural-css-before-body', 'the route sheet loads before the base sheet');
	}

	// No classic route CSS.
	detail.classicAssetIds = classicAssetIds.filter((id) => countElementId(document, id) > 0);
	contracts['edition-no-classic-route-assets'] = detail.classicAssetIds.length === 0;
	if (detail.classicAssetIds.length !== 0) {
		fail('edition-no-classic-route-assets', 'classic route CSS on an edition page: ' + detail.classicAssetIds.map((id) => '#' + id).join(', '));
	}

	// One main landmark and one nonblank h1.
	detail.mainCount = (document.match(/<main\b[^>]*>/gi) || []).length;
	const headings = document.match(/<h1\b[^>]*>[\s\S]*?<\/h1>/gi) || [];
	detail.h1Count = headings.length;
	const h1Text = headings.length === 1 ? visibleTextContent(headings[0]) : '';
	contracts['edition-one-main-one-h1'] = detail.mainCount === 1 && detail.h1Count === 1 && h1Text !== '';
	if (detail.mainCount !== 1) {
		fail('edition-one-main-one-h1', 'expected one main landmark, found ' + detail.mainCount);
	}
	if (detail.h1Count !== 1) {
		fail('edition-one-main-one-h1', 'expected one h1, found ' + detail.h1Count);
	} else if (h1Text === '') {
		fail('edition-one-main-one-h1', 'the h1 is blank');
	}

	// Every in-page link resolves to one element of the page.
	const linked = new Set();
	const hrefPattern = /href\s*=\s*("#([^"\s]+)"|'#([^'\s]+)')/gi;
	let match = hrefPattern.exec(document);
	while (match !== null) {
		linked.add(match[2] || match[3]);
		match = hrefPattern.exec(document);
	}
	for (const id of Array.from(linked).sort()) {
		const count = countElementId(document, id);
		if (count === 0) {
			detail.danglingAnchorLinks.push(id);
		} else if (count > 1) {
			detail.duplicateAnchorTargets.push(id);
		}
	}
	contracts['edition-in-page-link-integrity'] = detail.danglingAnchorLinks.length === 0 && detail.duplicateAnchorTargets.length === 0;
	if (detail.danglingAnchorLinks.length !== 0) {
		fail('edition-in-page-link-integrity', 'in-page link(s) point at element(s) that do not exist: ' + detail.danglingAnchorLinks.map((id) => '#' + id).join(', '));
	}
	if (detail.duplicateAnchorTargets.length !== 0) {
		fail('edition-in-page-link-integrity', 'in-page link target(s) exist more than once: ' + detail.duplicateAnchorTargets.map((id) => '#' + id).join(', '));
	}

	return { contracts, failures, detail };
}

/**
 * The contract that a classic profile adds: the page must not report an
 * edition. After the flip, the classic gate then names the real cause, and
 * does not tell an operator to roll back a good release.
 *
 * @returns {{ok: boolean, edition: string, message: string}}
 */
function classicEditionIdentity(html) {
	const reported = readPageEdition(html);
	if (reported.edition === 'classic') {
		return { ok: true, edition: 'classic', message: '' };
	}
	return {
		ok: false,
		edition: reported.edition,
		message: 'the page reports the edition ' + reported.edition + ', and this run expects the classic design. '
			+ 'After the edition went live, run the gate with --expected-edition ' + (reported.edition === 'mixed' ? '<name>' : reported.edition),
	};
}

module.exports = {
	EDITION_MARKER_CLASS,
	EDITION_BASE_SHEET_ID,
	BUILD_META_NAME,
	isEditionName,
	readPageEdition,
	readBuildStamp,
	analyzeEditionPage,
	classicEditionIdentity,
	visibleTextContent,
	classTokens,
	attributeValue,
};
