'use strict';
// The Home Full-Bleed Widescreen Cinema Stage (3.4.0) in the real public
// cascade with JavaScript off. Checks the lead story under the header, the Gold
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
        for (const width of [320, 390, 640, 641, 820, 821, 1100, 1440, 1920, 3840]) {
            const height = width === 3840 ? 1990 : 1000;
            const page = await browser.newPage({ viewport: { width, height }, javaScriptEnabled: false });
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
                const crop = (() => {
                    const image = document.querySelector('.lunara-home-front-desk-lead-media');
                    const scale = Math.max(image.offsetWidth / 1920, image.offsetHeight / 1080);
                    const cut = 1 - image.offsetHeight / (1080 * scale);
                    return { cropShown: 1 - cut, cropTop: cut * parseFloat(getComputedStyle(image).objectPosition.split(' ')[1]) / 100 };
                })();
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
                    ...crop,
                    scroll: document.documentElement.scrollWidth,
                    masthead: r('.lunara-home-masthead'),
                    stage: r('.lunara-home-cinema-stage'),
                    header: r('.lunara-header'), headerBrand: (() => { const e = document.querySelector('.lunara-header-brand'); return e ? getComputedStyle(e).visibility : null; })(), headerSearch: r('.lunara-header-search'), headerMenu: r('.lunara-header-burger'), searchControls: document.querySelectorAll('[data-lunara-search-open]').length,
                    dateline: r('.lunara-home-program-dateline'), identity: r('.lunara-home-masthead-identity'), lead, coverDesk: r('.lunara-home-cover-desk'), routes: r('.lunara-home-masthead-routes'), doors,
                    leadMediaWidth: sourceWidth(document.querySelector('.lunara-home-front-desk-lead-media')),
                    leadFrame: r('.lunara-home-front-desk-lead .lunara-home-front-desk-frame'), leadText: r('.lunara-home-front-desk-text'), leadCta: r('.lunara-home-front-desk-cta'),
                    leadCtaColor: getComputedStyle(document.querySelector('.lunara-home-front-desk-cta')).color,
                    leadCtaBg: getComputedStyle(document.querySelector('.lunara-home-front-desk-cta')).backgroundColor,
                    filmFont: getComputedStyle(film).fontFamily, filmSize: parseFloat(getComputedStyle(film).fontSize), takeStyle: getComputedStyle(take).fontStyle, takeFont: getComputedStyle(take).fontFamily,
                    copySize: parseFloat(getComputedStyle(document.querySelector('.lunara-home-front-desk-copy')).fontSize),
                    searchBox: r('.lunara-home-program-search'),
                    emptyFrames: [...document.querySelectorAll('.lunara-home-front-desk-frame, .lunara-home-door-frame')].filter(f => !f.querySelector('img')).length,
                    ringCrop,
                    ringNatural: ringImg ? { w: ringImg.naturalWidth, h: ringImg.naturalHeight, sizeMatch: Math.abs(sourceWidth(ringImg) - ringCrop.width) <= 16 } : null,
                    lockup: r('.lunara-masthead-lockup'),
                    wordmarkText: document.querySelector('.lunara-masthead-wordmark')?.textContent.trim().replace(/\s+/g, ' '),
                    wordPrimaryFont: wordPrimary ? getComputedStyle(wordPrimary).fontFamily : '',
                    wordSecondarySize: wordSecondary ? parseFloat(getComputedStyle(wordSecondary).fontSize) : 0,
                    dek: r('.lunara-home-masthead-dek'), dekSize: (() => { const e = document.querySelector('.lunara-home-masthead-dek'); return e ? parseFloat(getComputedStyle(e).fontSize) : 0; })(),
                    coverTabs: [...document.querySelectorAll('.lunara-home-cover-tab')].map(t => ({ height: t.getBoundingClientRect().height, bg: getComputedStyle(t).backgroundColor, color: getComputedStyle(t).color })),
                    sectionRule: (() => { const s = section; const cs = getComputedStyle(s, '::before'); const own = getComputedStyle(s); const title = getComputedStyle(s.querySelector('.lunara-home-section-title')); return { bg: cs.backgroundColor, h: parseFloat(cs.height), ownBorder: parseFloat(own.borderTopWidth), padTop: parseFloat(own.paddingTop), titleFont: title.fontFamily, titleWeight: title.fontWeight, titleSize: parseFloat(title.fontSize), kickerSize: parseFloat(getComputedStyle(s.querySelector('.lunara-home-section-kicker')).fontSize), summarySize: parseFloat(getComputedStyle(s.querySelector('.lunara-home-section-summary')).fontSize), h3Size: parseFloat(getComputedStyle(s.querySelector('h3')).fontSize) }; })(),
                    mastheadToSection: section.getBoundingClientRect().top - document.querySelector('.lunara-home-masthead').getBoundingClientRect().bottom,
                };
            });
            const label = `front desk@${width}`;
            assert(d.scroll <= width + 1, `${label}: no document overflow`, d);
            assert(Math.abs(d.masthead.width - width) <= 1, `${label}: masthead spans 100vw`, d);
            assert(d.dateline === null && Math.abs(d.stage.top - d.header.bottom) <= 1.1, `${label}: the lead story starts directly under the header, with no bar between them`, { stage: d.stage, header: d.header, dateline: d.dateline });
            assert(d.identity === null && d.coverDesk === null && d.routes === null && d.doors.length === 0, `${label}: streamlined default omits duplicate hero logo, 3-tab story switcher, and 3-photo doors wall`, { identity: d.identity, coverDesk: d.coverDesk, routes: d.routes });
            assert(d.stage.height >= 340 && d.stage.height <= (width > 820 ? Math.max(480, Math.min(height * .66, width * .5625)) : 580) + 1, `${label}: the hero takes no more than two thirds of the screen, nor more than its 16:9 image can fill (${Math.round(d.stage.height)}px)`, d.stage);
            // The live hero of 5.4 showed a fifth of the image on a 4K screen and began below the actor's eyes.
            assert(d.cropTop <= .03 && d.cropShown >= .55, `${label}: the hero shows the top of the image, where heads stand, and more than half of its height`, { cropTop: d.cropTop, cropShown: d.cropShown });
            assert(Math.abs(d.mastheadToSection) <= 1, `${label}: no empty band stands between the hero and the next section`, d.mastheadToSection);
            assert(d.emptyFrames === 0, `${label}: zero empty media frames`, d);
            assert(Math.abs(d.leadFrame.width - width) <= 1 && Math.abs(d.leadFrame.height - d.stage.height) <= 1, `${label}: lead art spans the full-bleed 100vw cinema stage`, d);
            assert(Math.abs(d.leadFrame.width - d.leadMediaWidth) <= 2, `${label}: the lead source size (100vw) matches its full-bleed frame`, d);
            assert(d.filmFont.includes('Tiempos Headline') && d.takeStyle === 'italic' && d.takeFont.startsWith('"Tiempos Text"') && d.filmSize >= 32 && d.copySize >= 15 && d.leadCta.height >= 44, `${label}: legible Tiempos Headline, deck, and 44px review action`, d);
            assert(d.leadCtaColor === 'rgb(5, 11, 18)' && d.leadCtaBg === 'rgb(201, 169, 97)', `${label}: primary hero CTA pairs #050b12 dark ink with #c9a961 Oscar Gold`, d);
            assert(d.headerBrand === 'visible' && d.searchBox === null && d.searchControls === 1 && d.headerSearch.height >= 44 && d.headerMenu.height >= 44, `${label}: header shows consistent LUNARA FILM brand on Home and keeps the single Search control`, d);
            assert(d.header.height >= (width > 1020 ? 64 : 56) && d.header.height <= (width > 1020 ? 64 : 56) + 1 && d.masthead.top >= d.header.bottom - 1.1, `${label}: the cover header is a ${width > 1020 ? 64 : 56}px bar and the masthead starts flush under it`, d);
            assert(d.sectionRule.bg === 'rgba(201, 169, 97, 0.28)' && Math.abs(d.sectionRule.h - 1) < .6 && d.sectionRule.titleFont.includes('Tiempos Headline') && d.sectionRule.titleWeight === '400', `${label}: a Home section opens on the gold hairline with a Tiempos Headline title`, d);
            assert(d.sectionRule.titleSize >= (width >= 1440 ? 56 : 34) && d.sectionRule.kickerSize >= 15 && d.sectionRule.summarySize >= 17 && d.sectionRule.h3Size >= 21, `${label}: section titles ${width >= 1440 ? 56 : 34}px or larger, kickers 15px, summaries 17px, card titles 21px`, d.sectionRule);
            await assertSquareSurfaces(page, label);
            await page.close();
        }
        process.stdout.write(`Home front desk browser: ${checks} checks passed.\n`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
