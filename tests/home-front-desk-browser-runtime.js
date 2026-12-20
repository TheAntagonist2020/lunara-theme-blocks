'use strict';
// The Home Full-Bleed Widescreen Cinema Stage (3.4.0) in the real public
// cascade with JavaScript off. Checks the Live Wire & Dateline bar, the Gold
// Eclipse Ring + custom-typeset LUNARA FILM lockup, the 100vw Now Showing lead
// frame & Unison sizes="100vw", the docked Story Reel slates (zero gold-on-gold
// hover/active!), and the edge-to-edge 3-pillar cinema marquee doors.
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const { chromium } = require('playwright-core');
const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');
const root = path.resolve(__dirname, '..');
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome'].find(fs.existsSync);
const masthead = execFileSync('php', [path.join(__dirname, 'home-front-desk-runtime.php'), '--fixture'], { encoding: 'utf8' });
const header = JSON.parse(execFileSync('php', [path.join(__dirname, 'header-navigation-runtime.php'), '--fixture'], { encoding: 'utf8' }));
const coverHeader = header.cover_html.replace(/<noscript>[\s\S]*?<\/noscript>/, '');
const shellRule = (fs.readFileSync(path.join(root, 'header.php'), 'utf8').match(/body\.home \.lunara-front-page,\s*body\.home main\.lunara-front-page \{[^}]*\}/) || [''])[0];
const bebasFile = path.join(root, 'assets/fonts/bebas-neue-latin-400.woff2');
const bebasData = fs.existsSync(bebasFile)
    ? `@font-face{font-family:'Bebas Neue';font-style:normal;font-weight:400;src:url(data:font/woff2;base64,${fs.readFileSync(bebasFile).toString('base64')}) format('woff2');}`
    : '';
const css = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-home-modules.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css'].map(f => fs.readFileSync(path.join(root, f), 'utf8')).join('\n') + '\n' + shellRule + '\n' + bebasData;
const liveTokens = ':root{--lunara-border:rgba(255,255,255,0.24)}';
const still = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="1920" height="1080"><rect width="1920" height="1080" fill="#1c2633"/></svg>');
let checks = 0;
const assert = (ok, message, detail) => { checks++; if (!ok) { console.error(JSON.stringify(detail, null, 1)); throw new Error(message); } };
(async () => {
    const browser = await chromium.launch({ headless: true, executablePath });
    try {
        for (const width of [320, 390, 640, 641, 820, 821, 1100, 1440]) {
            const page = await browser.newPage({ viewport: { width, height: 1000 }, javaScriptEnabled: false });
            // Exercise the bundled authentic 1:1 brushed-gold 5-blade crescent-aperture PNG inside .lunara-masthead-ring-crop.is-icon-mark.
            const aperturePng = 'data:image/png;base64,' + fs.readFileSync(path.join(root, 'assets/images/lunara-film-icon-320.png')).toString('base64');
            const withLogo = masthead
                .replace(/\ssrcset="[^"]*"/g, '')
                .replace(/<img([^>]*class="[^"]*lunara-home-masthead-logo[^"]*"[^>]*)src="[^"]*"/g, `<img$1src="${aperturePng}"`)
                .replace(/src="https:[^"]+"/g, `src="${still}"`);
            await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*,*::before,*::after{box-sizing:border-box}body{margin:0}</style><style>${css}</style><style>${liveTokens}</style>${header.css}</head><body class="home lunara-home-cover lunara-header-takeover lunara-header-cover">${coverHeader}<div id="primary" class="site-main lunara-front-page">${withLogo}<section class="lunara-home-section lunara-home-slot-dispatch"><p class="lunara-home-section-kicker">Journal</p><h2 class="lunara-home-section-title">Fresh movement from the Journal</h2><p class="lunara-home-section-summary">A summary line.</p><h3>A card title</h3></section></div></body></html>`, { waitUntil: 'load' });
            const d = await page.evaluate(() => {
                const r = s => { const e = document.querySelector(s); if (!e) return null; const b = e.getBoundingClientRect(); return { left: b.left, right: b.right, top: b.top, bottom: b.bottom, width: b.width, height: b.height }; };
                const sourceWidth = image => {
                    if (!image?.sizes) return null;
                    const entries = [];
                    let depth = 0, start = 0;
                    for (let i = 0; i < image.sizes.length; i++) {
                        const char = image.sizes[i];
                        if (char === '(') depth++;
                        if (char === ')') depth--;
                        if (char === ',' && depth === 0) {
                            entries.push(image.sizes.slice(start, i).trim());
                            start = i + 1;
                        }
                    }
                    entries.push(image.sizes.slice(start).trim());
                    for (const entry of entries) {
                        const conditional = entry.match(/^(\([^)]*\))\s+(.+)$/);
                        if (conditional && !matchMedia(conditional[1]).matches) continue;
                        const length = conditional ? conditional[2] : entry;
                        if (length === 'auto' || !CSS.supports('width', length)) continue;
                        const ruler = document.createElement('span');
                        Object.assign(ruler.style, { position: 'absolute', visibility: 'hidden', width: length });
                        document.body.append(ruler);
                        const w = ruler.getBoundingClientRect().width;
                        ruler.remove();
                        return w;
                    }
                    return null;
                };
                const film = document.querySelector('.lunara-home-front-desk-title .lunara-home-front-desk-film'), take = document.querySelector('.lunara-home-front-desk-title .lunara-home-front-desk-take');
                const lead = r('.lunara-home-front-desk-lead');
                const doors = [...document.querySelectorAll('.lunara-home-door')].map(e => {
                    const label = e.querySelector('.lunara-home-masthead-route-label'), line = e.querySelector('.lunara-home-door-line'), cta = e.querySelector('.lunara-home-door-cta'), frame = e.querySelector('.lunara-home-door-frame'), media = e.querySelector('.lunara-home-door-media');
                    const b = e.getBoundingClientRect(), lb = label.getBoundingClientRect();
                    const lineCss = getComputedStyle(line);
                    return {
                        left: b.left, right: b.right, top: b.top, bottom: b.bottom, width: b.width, height: b.height,
                        labelLeftDelta: lb.left - b.left, labelSize: parseFloat(getComputedStyle(label).fontSize),
                        labelFont: getComputedStyle(label).fontFamily, labelColor: getComputedStyle(label).color, lineSize: parseFloat(lineCss.fontSize),
                        lineClamp: lineCss.webkitLineClamp, lineFits: line.scrollHeight <= line.clientHeight + 1,
                        statusSize: parseFloat(getComputedStyle(e.querySelector('.lunara-home-door-status')).fontSize),
                        ctaHeight: cta.getBoundingClientRect().height, frame: frame ? frame.getBoundingClientRect().width : null,
                        mediaFit: media ? getComputedStyle(media).objectFit : null, mediaWidth: sourceWidth(media), word: label.textContent.trim(),
                        radius: getComputedStyle(e).borderTopLeftRadius
                    };
                });
                const section = document.querySelector('.lunara-home-section');
                const ringCrop = r('.lunara-masthead-ring-crop.is-icon-mark');
                const ringImg = document.querySelector('.lunara-masthead-ring-crop.is-icon-mark .lunara-home-masthead-logo');
                const wordPrimary = document.querySelector('.lunara-masthead-word-primary');
                const wordSecondary = document.querySelector('.lunara-masthead-word-secondary');
                return {
                    scroll: document.documentElement.scrollWidth,
                    masthead: r('.lunara-home-masthead'),
                    stage: r('.lunara-home-cinema-stage'),
                    header: r('.lunara-header'), headerBrand: (() => { const e = document.querySelector('.lunara-header-brand'); return e ? getComputedStyle(e).visibility : null; })(), headerSearch: r('.lunara-header-search'), headerMenu: r('.lunara-header-burger'), searchControls: document.querySelectorAll('[data-lunara-search-open]').length,
                    dateline: r('.lunara-home-program-dateline'), wire: r('.lunara-home-cover-wire'), identity: r('.lunara-home-masthead-identity'), lead, coverDesk: r('.lunara-home-cover-desk'), routes: r('.lunara-home-masthead-routes'), doors,
                    leadMediaWidth: sourceWidth(document.querySelector('.lunara-home-front-desk-lead-media')),
                    leadFrame: r('.lunara-home-front-desk-lead .lunara-home-front-desk-frame'), leadText: r('.lunara-home-front-desk-text'), leadCta: r('.lunara-home-front-desk-cta'),
                    leadCtaColor: getComputedStyle(document.querySelector('.lunara-home-front-desk-cta')).color,
                    leadCtaBg: getComputedStyle(document.querySelector('.lunara-home-front-desk-cta')).backgroundColor,
                    filmFont: getComputedStyle(film).fontFamily, filmSize: parseFloat(getComputedStyle(film).fontSize), takeStyle: getComputedStyle(take).fontStyle, takeFont: getComputedStyle(take).fontFamily,
                    copySize: parseFloat(getComputedStyle(document.querySelector('.lunara-home-front-desk-copy')).fontSize),
                    datelineSize: Math.min(...[...document.querySelectorAll('.lunara-home-program-dateline-items span')].map(e => parseFloat(getComputedStyle(e).fontSize))),
                    datelineDots: [...document.querySelectorAll('.lunara-home-program-dateline-items span')].map(e => getComputedStyle(e, '::after').content),
                    searchBox: r('.lunara-home-program-search'),
                    emptyFrames: [...document.querySelectorAll('.lunara-home-front-desk-frame, .lunara-home-door-frame')].filter(f => !f.querySelector('img')).length,
                    ringCrop,
                    ringNatural: ringImg ? { w: ringImg.naturalWidth, h: ringImg.naturalHeight, sizeMatch: Math.abs(sourceWidth(ringImg) - ringCrop.width) <= 16 } : null,
                    lockup: r('.lunara-masthead-lockup'),
                    wordmarkText: document.querySelector('.lunara-masthead-wordmark')?.textContent.trim().replace(/\s+/g, ' '),
                    wordPrimaryFont: wordPrimary ? getComputedStyle(wordPrimary).fontFamily : '',
                    wordSecondarySize: wordSecondary ? parseFloat(getComputedStyle(wordSecondary).fontSize) : 0,
                    dek: r('.lunara-home-masthead-dek'), dekSize: parseFloat(getComputedStyle(document.querySelector('.lunara-home-masthead-dek')).fontSize),
                    coverTabs: [...document.querySelectorAll('.lunara-home-cover-tab')].map(t => ({ height: t.getBoundingClientRect().height, bg: getComputedStyle(t).backgroundColor, color: getComputedStyle(t).color })),
                    sectionRule: (() => { const s = section; const cs = getComputedStyle(s, '::before'); const own = getComputedStyle(s); const title = getComputedStyle(s.querySelector('.lunara-home-section-title')); return { bg: cs.backgroundColor, h: parseFloat(cs.height), ownBorder: parseFloat(own.borderTopWidth), padTop: parseFloat(own.paddingTop), titleFont: title.fontFamily, titleWeight: title.fontWeight, titleSize: parseFloat(title.fontSize), kickerSize: parseFloat(getComputedStyle(s.querySelector('.lunara-home-section-kicker')).fontSize), summarySize: parseFloat(getComputedStyle(s.querySelector('.lunara-home-section-summary')).fontSize), h3Size: parseFloat(getComputedStyle(s.querySelector('h3')).fontSize) }; })(),
                    mastheadToSection: section.getBoundingClientRect().top - document.querySelector('.lunara-home-masthead').getBoundingClientRect().bottom,
                };
            });
            const label = `front desk@${width}`;
            const narrow = width <= 820;
            const phone = width <= 640;
            assert(d.scroll <= width + 1, `${label}: no document overflow`, d);
            assert(Math.abs(d.masthead.width - width) <= 1 && Math.abs(d.routes.width - width) <= 1, `${label}: masthead and marquee doors span 100vw`, d);
            assert(d.dateline.bottom <= d.stage.top + 1 && d.stage.bottom <= d.routes.top + 2, `${label}: Live Wire dateline bar, cinema stage, then 3-pillar marquee doors`, d);
            assert(d.wire !== null && d.wire.height > 0, `${label}: Live Wire renders inside the top bar`, d.wire);
            assert(d.doors.length === 3 && d.doors.map(x => x.word).join(',') === 'Reviews,Journal,Oscars', `${label}: three doors read Reviews, Journal, Oscars`, d.doors);
            const [reviews, journal, oscars] = d.doors;
            if (phone) {
                assert(journal.top >= reviews.bottom - 1 && oscars.top >= journal.bottom - 1 && d.doors.every(x => Math.abs(x.width - d.routes.width) <= 1), `${label}: three full-width doors stack`, d.doors);
            } else {
                assert(journal.left >= reviews.right - 1 && Math.abs(journal.top - reviews.top) <= 1, `${label}: Reviews and Journal share the first row`, d.doors);
                if (narrow) {
                    assert(oscars.top >= reviews.bottom - 1 && Math.abs(oscars.width - d.routes.width) <= 1, `${label}: the third door spans the second row on tablet`, d.doors);
                } else {
                    assert(oscars.left >= journal.right - 1 && Math.abs(oscars.top - reviews.top) <= 1 && d.doors.every(x => Math.abs(x.width - reviews.width) <= 2), `${label}: three equal doors share the row`, d.doors);
                }
            }
            assert(d.doors.every(x => x.height >= (phone ? 180 : 220) && x.height <= 340 && x.labelLeftDelta >= 16 && x.labelLeftDelta <= 60 && x.labelSize >= 32 && x.labelFont.includes('Tiempos Headline') && x.labelColor === 'rgb(250, 251, 252)'), `${label}: left-aligned Tiempos Headline alabaster labels on cinema marquee doors`, d.doors);
            assert(d.doors.every(x => x.lineFits && x.lineClamp === 'none' && x.lineSize >= 14 && x.statusSize >= 13 && x.ctaHeight >= 44), `${label}: every door shows its whole line, readable status and a 44px Enter cue`, d.doors);
            assert(d.doors.filter(x => x.frame !== null).length >= 2 && d.emptyFrames === 0 && d.doors.every(x => x.frame === null || x.mediaFit === 'cover'), `${label}: artwork covers each available door frame`, d.doors);
            assert(d.doors.every(x => x.frame === null || Math.abs(Math.max(x.frame, x.height * 16 / 9) - x.mediaWidth) <= 32 || x.mediaWidth >= x.frame - 2), `${label}: door source sizes cover the painted marquee door frames without undersizing`, d.doors);
            assert(d.doors.every(x => x.radius === '0px'), `${label}: doors have square corners`, d.doors);
            assert(Math.abs(d.leadFrame.width - width) <= 1 && Math.abs(d.leadFrame.height - d.stage.height) <= 1, `${label}: lead art spans the full-bleed 100vw cinema stage`, d);
            assert(Math.abs(d.leadFrame.width - d.leadMediaWidth) <= 2, `${label}: the lead source size (100vw) matches its full-bleed frame`, d);
            assert(d.filmFont.startsWith('"GT Sectra Display"') && d.takeStyle === 'italic' && d.takeFont.startsWith('"Tiempos Text"') && d.filmSize >= 40 && d.copySize >= 15 && d.leadCta.height >= 44, `${label}: legible headline, deck, and 44px review action`, d);
            assert(d.leadCtaColor === 'rgb(5, 11, 18)' && d.leadCtaBg === 'rgb(201, 169, 97)', `${label}: primary hero CTA pairs #050b12 dark ink with #c9a961 Oscar Gold`, d);
            // Authentic 1:1 crescent-aperture icon & LUNARA FILM wordmark
            assert(d.ringCrop && d.ringCrop.height >= 50 && Math.abs(d.ringCrop.width - d.ringCrop.height) <= 1 && d.ringNatural && d.ringNatural.w === 320 && d.ringNatural.h === 320 && d.ringNatural.sizeMatch, `${label}: bundled 320x320 authentic crescent-aperture icon renders in a 1:1 square slot matching its sizes attribute`, { ringCrop: d.ringCrop, ringNatural: d.ringNatural });
            assert(d.wordmarkText === 'LUNARA FILM' && d.wordPrimaryFont.includes('Tiempos Headline') && d.wordSecondarySize >= 13, `${label}: custom-typeset Tiempos Headline + 13px gold LUNARA FILM masthead wordmark`, d);
            if (narrow) assert(d.dek.top >= d.lockup.bottom - 1 && d.dekSize >= 14, `${label}: dek stacks cleanly below lockup on narrow screens`, d);
            else assert(d.dek.left >= d.lockup.right + 12 && d.dekSize >= 14, `${label}: dek balances opposite lockup on desktop widescreen stage`, d);
            assert(d.coverTabs.length >= 2 && d.coverTabs.every(t => t.height >= 44), `${label}: docked Story Reel tabs meet 44px target height`, d.coverTabs);
            const firstDoor = page.locator('.lunara-home-door').first();
            await firstDoor.hover();
            const hover = await firstDoor.evaluate(door => ({
                cue: getComputedStyle(door.querySelector('.lunara-home-door-cta')).textDecorationLine,
                media: getComputedStyle(door.querySelector('.lunara-home-door-media')).transform
            }));
            assert(hover.cue.includes('underline') && hover.media === 'none', `${label}: hover underlines the cue without moving the art`, hover);
            assert(d.headerBrand !== 'visible' && d.searchBox === null && d.searchControls === 1 && d.headerSearch.height >= 44 && d.headerMenu.height >= 44, `${label}: the header shows no wordmark at the top of the cover, and the one Search control is the header's`, d);
            assert(d.header.height >= (width > 1020 ? 64 : 56) && d.header.height <= (width > 1020 ? 64 : 56) + 1 && d.dateline.top >= d.header.bottom - 1.1, `${label}: the cover header is a ${width > 1020 ? 64 : 56}px bar and the masthead starts flush under it`, d);
            assert(d.datelineSize >= 13 && d.datelineDots.slice(0, -1).every(c => c.includes('·')) && !d.datelineDots.at(-1).includes('·'), `${label}: the dateline meets the 13px floor with middle dots between items`, d);
            assert(d.sectionRule.bg === 'rgba(201, 169, 97, 0.28)' && Math.abs(d.sectionRule.h - 1) < .6 && d.sectionRule.titleFont.startsWith('"GT Sectra Display"') && d.sectionRule.titleWeight === '400', `${label}: a Home section opens on the gold hairline with a signature-face title`, d);
            assert(d.sectionRule.titleSize >= (width >= 1440 ? 56 : 34) && d.sectionRule.kickerSize >= 15 && d.sectionRule.summarySize >= 17 && d.sectionRule.h3Size >= 21, `${label}: section titles ${width >= 1440 ? 56 : 34}px or larger, kickers 15px, summaries 17px, card titles 21px`, d.sectionRule);
            if (width === 1100) {
                const status = firstDoor.locator('.lunara-home-door-status');
                const mark = status.locator('.lunara-pillar-desk-mark');
                const animation = () => mark.evaluate(e => getComputedStyle(e).animationName);
                assert(await animation() === 'none', `${label}: an older update stays still`);
                await page.emulateMedia({ reducedMotion: 'no-preference' });
                await status.evaluate(e => e.classList.add('is-live'));
                assert(await animation() !== 'none', `${label}: today's update can pulse`);
                await page.emulateMedia({ reducedMotion: 'reduce' });
                assert(await animation() === 'none', `${label}: reduced motion leaves today's update still`);
            }
            await assertSquareSurfaces(page, label);
            await page.close();
        }
        process.stdout.write(`Home front desk browser: ${checks} checks passed.\n`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
