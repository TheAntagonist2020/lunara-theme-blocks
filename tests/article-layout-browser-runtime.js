const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');
'use strict';
/* Real Review/Journal template geometry; JavaScript is disabled throughout. */
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const { chromium } = require('playwright-core');
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome'].find(fs.existsSync);
const root = path.resolve(__dirname, '..');
const reviewOnly=process.env.LUNARA_ARTICLE_SCOPE==='review';
const selectedArticle=process.env.LUNARA_ARTICLE_CASE;
const fixtures = JSON.parse(execFileSync('php', [path.join(__dirname, 'article-layout-runtime.php')], { encoding: 'utf8' }));
const sharedCss = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-review-components.css', 'assets/css/lunara-public-guardrails.css'].map(file => fs.readFileSync(path.join(root, file), 'utf8')).join('\n');
const journalCss = fs.readFileSync(path.join(root, 'assets/css/lunara-journal-single.css'), 'utf8');
const reviewCss = fs.readFileSync(path.join(root, 'assets/css/lunara-review-single.css'), 'utf8');
const editorialCinemaCss = fs.readFileSync(path.join(root, 'assets/css/lunara-editorial-cinema.css'), 'utf8');
const headlinesCss = fs.readFileSync(path.join(root, 'assets/css/lunara-headlines.css'), 'utf8');
const debriefCss = fs.readFileSync(path.join(root, 'assets/css/lunara-debrief-method.css'), 'utf8');
const debriefMethod = execFileSync('php', [path.join(__dirname, 'debrief-method-runtime.php'), '--fixture'], { encoding: 'utf8' });
const pairFixtures = JSON.parse(execFileSync('php', ['-r', `ob_start();require '${path.join(__dirname, 'fixtures/debrief-public-renderer-harness.php').replace(/\\/g, '/')}';ob_end_clean();$canonical['expected_notes']=array_column(lunara_test_record(201)['pairings'],'editorial_reason');$poster_fallback['expected_notes']=array_column(lunara_test_record(206)['pairings'],'editorial_reason');echo json_encode(array($canonical, $poster_fallback));`], { encoding: 'utf8' }));
// The production compatibility path consumes the saved fixed movie/note trio
// independently of the staging-only canonical renderer. Exercise its real
// complete and missing-art outputs in the same public geometry contract.
pairFixtures.push(...JSON.parse(execFileSync('php', [path.join(__dirname, 'debrief-relational-public-runtime.php'), '--fixture'], { encoding: 'utf8' })));
// Route each real canonical/missing-art fragment through the unchanged Review
// template, so pairing geometry includes the actual Debrief section wrapper.
const pairingTemplates=pairFixtures.map(parts=>JSON.parse(execFileSync('php',['-r',`$GLOBALS['article_pair_parts']=json_decode(stream_get_contents(STDIN),true);function lunara_get_review_debrief_render_parts($id){return $GLOBALS['article_pair_parts'];}require '${path.join(__dirname,'article-layout-runtime.php').replace(/\\/g,'/')}';`],{encoding:'utf8',input:JSON.stringify(parts)}))['review-normal']);
let assertions = 0;
const assert = (condition, message, value) => { assertions++; if (!condition) throw new Error(message + (value ? '\n' + JSON.stringify(value, null, 2) : '')); };
const metrics = [];
const expectedRoleNames = ['Theme Echo', 'Counter Program', 'Career Context'];
// Inspect the rendered glyph ranges, not CSS source or a shortened string fixture.
const fullHeadingMetrics = (page, selector) => page.locator(selector).evaluateAll(elements => elements.map(el => {
    const box=el.getBoundingClientRect(), style=getComputedStyle(el), range=document.createRange();range.selectNodeContents(el);
    const ranges=[...range.getClientRects()], clips=[];
    for(let ancestor=el;ancestor&&ancestor!==document.body;ancestor=ancestor.parentElement){const css=getComputedStyle(ancestor);if(['hidden','clip'].includes(css.overflowX)||['hidden','clip'].includes(css.overflowY)){const r=ancestor.getBoundingClientRect();clips.push({left:r.left,right:r.right,top:r.top,bottom:r.bottom,x:['hidden','clip'].includes(css.overflowX),y:['hidden','clip'].includes(css.overflowY)});}}
    const parent=el.closest('.lunara-pair-card-body,.lunara-debrief-move') || el.parentElement;
    const parentBox=parent.getBoundingClientRect();
    return {text:el.textContent.trim().replace(/\s+/g,' '),visible:box.width>0&&box.height>0&&style.visibility!=='hidden'&&Number(style.opacity)>0,clamp:style.webkitLineClamp,align:style.textAlign,fontSize:parseFloat(style.fontSize),centerDelta:Math.abs(box.left+box.width/2-parentBox.left-parentBox.width/2),fits:ranges.length>0&&ranges.every(r=>r.left>=box.left-1&&r.right<=box.right+1&&clips.every(clip=>(!clip.x||(r.left>=clip.left-1&&r.right<=clip.right+1))&&(!clip.y||(r.top>=clip.top-1&&r.bottom<=clip.bottom+1))))&&el.scrollWidth<=el.clientWidth+1};
}));
// The words of the Oscar box: one nomination, many, and a film that the Academy never named. Before the show, a new film can still win.
for (const [oscars, words, year = '2026', today = '2026-09-13'] of [['1,0', '1 nomination, no Oscar'], ['8,2', '8 nominations, 2 Oscars'], ['0,0', ''],
    ['8,0', '8 nominations', '2026', '2027-02-10'], ['8,0', '8 nominations, no Oscar', '2026', '2027-05-01'], ['8,0', '8 nominations, no Oscar', '2019', '2027-02-10']]) {
    const html = JSON.parse(execFileSync('php', [path.join(__dirname, 'article-layout-runtime.php')], { encoding: 'utf8', env: { ...process.env, LUNARA_TEST_OSCARS: oscars, LUNARA_TEST_YEAR: year, LUNARA_TEST_TODAY: today } }))['review-with-rail'].html;
    const box = (html.match(/lunara-review-single-ledger-card[^]*?<strong>([^]*?)<\/strong>/) || ['', ''])[1].replace(/\s+/g, ' ').trim();
    assert(box === words, `The Oscar box of a film of ${year} with ${oscars}, read on ${today}`, { box });
}
(async () => {
    const browser = await chromium.launch({ headless: true, executablePath });
    try {
        for (const width of [320, 390, 640, 641, 768, 1440]) {
            for (const [name, fixture] of Object.entries(fixtures)) {
                if ((reviewOnly&&fixture.type==='journal')||(selectedArticle&&!selectedArticle.split(',').includes(name))||(fixture.type==='journal'&&[640,641].includes(width))) continue;
                const page = await browser.newPage({ viewport: { width, height: 1000 }, javaScriptEnabled: false });
                let journalStyleRequests = 0;
                await page.route('**/*', route => {
                    if (route.request().url().includes('/assets/css/lunara-journal-single.css?ver=')) { journalStyleRequests++; return route.fulfill({ contentType: 'text/css', body: journalCss }); }
                    const portrait = route.request().url().endsWith('/poster.svg');
                    const hardCropped = route.request().url().endsWith('/hard-cropped.svg');
                    const w = portrait ? 1000 : 1920, h = portrait ? 1500 : 1080;
                    return route.fulfill({ contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><defs><linearGradient id="sky"><stop stop-color="${hardCropped ? '#9f3355' : '#8ca8bb'}"/><stop offset="1" stop-color="#173342"/></linearGradient></defs><rect width="${w}" height="${h}" fill="url(#sky)"/><rect x="${w * .06}" y="${h * .1}" width="${w * .22}" height="${h * .72}" fill="#dac49a"/><rect x="${w * .64}" y="${h * .26}" width="${w * .26}" height="${h * .7}" fill="#091824"/><path d="M0 ${h * .83}L${w} ${h * .83}" stroke="#c9a961" stroke-width="12"/></svg>` });
                });
                // Blocksy supplies border-box and the outer main shell. Header
                // behavior has its own fixture; this neutral stand-in is68px.
                await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*,*::before,*::after{box-sizing:border-box}body{margin:0}.fixture-header{height:68px;padding:20px 16px;background:#09151e;color:#dbb761;font:20px Georgia}</style><style>${sharedCss}</style>${fixture.type === 'review' ? '<style>' + reviewCss + '</style>' : ''}${fixture.authority}<style>${editorialCinemaCss}</style>${fixture.type === 'journal' ? '<style>' + headlinesCss + '</style>' : ''}</head><body class="single single-${fixture.type}"><div id="main-container"><header class="fixture-header">Lunara Film</header><main id="main">${fixture.html}</main></div></body></html>`, { waitUntil: 'load' });
                const data = await page.evaluate(() => {
                    const rect = node => { if (!node) return null; const r = node.getBoundingClientRect(); return { left: r.left, right: r.right, top: r.top, bottom: r.bottom, width: r.width, height: r.height }; };
                    const title = document.querySelector('h1'), content = document.querySelector('.lunara-review-single-content');
                    const hero = document.querySelector('.lunara-journal-opening .lunara-headlines-picture,.lunara-review-single-cinematic-hero');
                    const img = hero && hero.querySelector('img');
                    const reading = [...content.querySelectorAll('h2,p')];
                    const body=document.querySelector('.lunara-review-single-body'), grid=body.querySelector('.lunara-review-single-body-grid'), rail=document.querySelector('.lunara-review-single-rail-sticky');
                    const reviewLayout=document.body.classList.contains('single-review')?{text:[...content.querySelectorAll(':scope > :is(p,ul,ol,blockquote)')].filter(el=>el.getBoundingClientRect().height>0).map(el=>({left:rect(el).left,width:rect(el).width,size:parseFloat(getComputedStyle(el).fontSize)})),body:rect(body),grid:rect(grid),columns:getComputedStyle(grid).gridTemplateColumns,rowGap:parseFloat(getComputedStyle(grid).rowGap),bodyPaddingTop:parseFloat(getComputedStyle(body).paddingTop),bodyBefore:getComputedStyle(body,'::before').display,heroMarginBottom:parseFloat(getComputedStyle(document.querySelector('.lunara-review-single-hero')).marginBottom),emptyParagraphs:[...content.querySelectorAll('p:empty')].map(el=>({display:getComputedStyle(el).display,height:el.getBoundingClientRect().height})),studio:document.querySelectorAll('#lunara-review-single-studio-css').length,railColumns:rail?getComputedStyle(rail).gridTemplateColumns:'',railGap:rail?parseFloat(getComputedStyle(rail).gap):null,hiddenRailCards:rail?[...rail.children].filter(el=>getComputedStyle(el).display==='none').length:0,railCards:rail?[...rail.children].filter(el=>el.getBoundingClientRect().height>0).map(rect):[]}:null;
                    const sections=[...document.querySelector('article.lunara-review-single').children].filter(node=>node.getBoundingClientRect().height>0).map(rect);
                    const sectionGaps=sections.slice(1).map((box,index)=>box.top-sections[index].bottom);
                    const clipping = [title, ...reading].flatMap(node => {
                        const bounds = rect(node); const range = document.createRange(); range.selectNodeContents(node);
                        return [...range.getClientRects()].filter(r => r.left < bounds.left - 1 || r.right > bounds.right + 1 || (['hidden','clip'].includes(getComputedStyle(node).overflowY) && r.bottom > bounds.bottom + 1)).map(r => ({ text: node.textContent.slice(0, 80), range: { left: r.left, right: r.right, bottom: r.bottom }, bounds }));
                    });
                    return { reviewLayout, document: document.documentElement.scrollWidth, viewport: innerWidth, h1Count: document.querySelectorAll('h1').length, title: rect(title), titleAlign: getComputedStyle(title).textAlign, rail: rect(document.querySelector('.lunara-review-single-rail')), railLinks: [...document.querySelectorAll('.lunara-review-single-rail a[href]')].map(el=>({href:el.href,visible:el.getClientRects().length>0})), subheadings: reading.filter(el=>el.tagName==='H2').map(el=>({box:rect(el),align:getComputedStyle(el).textAlign})), titleText: title.textContent, titleSize: parseFloat(getComputedStyle(title).fontSize), metadata: document.querySelector('.lunara-review-single-meta').textContent, duplicateMetaDots: [...document.querySelectorAll('.lunara-review-single-meta > span')].some(node=>!['none','normal'].includes(getComputedStyle(node,'::after').content)), markers: [...document.querySelectorAll('[data-lunara-site-studio-section]')].map(node=>node.dataset.lunaraSiteStudioSection), galleryControls: [...document.querySelectorAll('.lunara-journal-carousel-btn')].map(rect), content: rect(content), firstParagraph: rect(content.querySelector('p')), paragraphSize: parseFloat(getComputedStyle(content.querySelector('p')).fontSize), hero: rect(hero), image: rect(img), imageFit: img ? getComputedStyle(img).objectFit : '', imagePosition: img ? getComputedStyle(img).objectPosition : '', imageSource: img ? {src:img.currentSrc,loading:img.loading,priority:img.getAttribute('fetchpriority')} : null, imagePoint: img ? ['--x','--y'].map(name=>Number(getComputedStyle(img).getPropertyValue(name))*100) : null, natural: img ? { width: img.naturalWidth, height: img.naturalHeight } : null, clipping, sectionGaps, bodyText: content.textContent, linkCount: content.querySelectorAll('a[href]').length };
                });
                const label = `${name}@${width}`;
                assert(journalStyleRequests === (fixture.type === 'journal' ? 1 : 0), `${label}: route loads exactly one versioned Journal stylesheet before layout checks`, journalStyleRequests);
                if (fixture.type === 'journal') assert(fixture.authority.length < 850 && !fixture.authority.includes('!important') && fixture.authority.indexOf('<link ') < fixture.authority.indexOf('<style '), `${label}: HTML carries only the synchronous link and private presentation variables`, fixture.authority);
                assert(data.document <= width + 1, `${label}: no document overflow`, data);
                assert(await page.locator('main').count() === 1 && await page.locator('main > div.lunara-review-single-page,main > div.lunara-journal-single-page').count() === 1, `${label}: one shared main landmark and neutral article wrapper`);
                assert(data.h1Count === 1 && data.titleText === fixture.title, `${label}: one complete server-rendered article heading`, data);
                assert(data.clipping.length === 0, `${label}: full headlines, paragraphs and long links remain readable`, data.clipping);
                assert(data.bodyText.includes('The ending rewards another look.') && data.linkCount > 0, `${label}: complete article and navigation survive without JavaScript`);
                const centered = box => box && Math.abs(box.left + box.width / 2 - width / 2) <= 1;
                // A Journal article opens as its headline stands in the list, from the left (tests/journal-headlines-browser-runtime.js). A review has its heading in the middle.
                const onLeft = fixture.type === 'journal';
                assert((onLeft ? data.title.left >= 19 && data.title.right <= width - 19 && data.titleAlign !== 'center' : centered(data.title) && data.titleAlign === 'center') && centered(data.content), `${label}: the heading has its place, and the readable column stands in the middle`, data);
                assert(data.subheadings.every(heading=>centered(heading.box)&&heading.align===(onLeft?'left':'center')), `${label}: article subheadings stay balanced inside the reading column`, data.subheadings);
                // The page of a review keeps 24px free on both sides above 760px, stops at 1480px, and has a padding of 3% (22px to 54px). Nothing inside adds a second gutter.
                const room=(width<=760?width:Math.min(1480,width-48))-2*Math.min(54,Math.max(22,width*.03));
                if (fixture.type === 'review') {
                    const layout=data.reviewLayout, expectedCards={ 'with-two-rail': 2, 'with-rail': 1, spoiler: 1 }[fixture.scenario]||0;
                    assert(layout.studio===1, `${label}: the actual late Review Studio authority participates without Additional CSS`, layout);
                    assert(centered(layout.body)&&Math.abs(layout.grid.width-Math.min(760,room))<=1&&layout.columns.trim().split(/\s+/).length===1&&layout.rowGap===40, `${label}: one centered 760px reading grid keeps its fixed 40px row gap`, layout);
                    // 39 times the size of the letters is a line of about 78 letters.
                    assert(layout.text.length>1&&layout.text.every(part=>Math.abs(part.left-layout.grid.left)<=1&&part.width/part.size<=39), `${label}: every part of the text starts at the edge of the column, and no line is too long to read`, layout.text);
                    assert(layout.heroMarginBottom===0&&layout.bodyPaddingTop===0&&layout.bodyBefore==='none'&&layout.emptyParagraphs.length===1&&layout.emptyParagraphs.every(p=>p.display==='none'&&p.height===0), `${label}: no stacked opening gap, decorative pseudo-element or empty paragraph chamber`, layout);
                    assert(layout.railCards.length===expectedCards, `${label}: the real template renders exactly the available record cards`, layout);
                    if(expectedCards) {
                        assert(centered(data.rail)&&data.rail.top>=data.content.bottom&&data.railLinks.some(link=>link.visible&&link.href.endsWith('/tt0100001/')), `${label}: record destinations remain visible below the reading column`, data);
                        assert(layout.railColumns.trim().split(/\s+/).length===(width<=640?1:2)&&layout.railGap===12, `${label}: rail changes from two columns to one exactly at640px`, layout);
                        if(expectedCards===1) assert((fixture.scenario!=='with-rail'||layout.hiddenRailCards>=2)&&centered(layout.railCards[0])&&Math.abs(layout.railCards[0].width-data.rail.width)<=1, `${label}: one visible record spans the centered rail despite hidden Where/Details siblings`, layout);
                        if(expectedCards===2) assert(width<=640?layout.railCards[1].top>=layout.railCards[0].bottom:Math.abs(layout.railCards[1].top-layout.railCards[0].top)<=1, `${label}: both record cards follow the expected visual reading order`, layout);
                        // Both boxes have one form. Only the fact is underlined, and side by side the words of both have one middle.
                        const boxes = await page.evaluate(() => [...document.querySelectorAll('.lunara-review-single-rail .lunara-review-dossier-link')].filter(link => link.getClientRects().length).map(link => { const fact = link.querySelector('strong'), copy = link.querySelector('.lunara-review-dossier-copy').getBoundingClientRect(); return { words: fact.textContent.replace(/\s+/g, ' ').trim(), middle: copy.top + copy.height / 2, lines: [getComputedStyle(link).textDecorationLine, getComputedStyle(link).borderBottomWidth, getComputedStyle(fact).textDecorationLine].join(' ') }; }));
                        assert(boxes.length === expectedCards && boxes[0].words === '3 nominations, 1 Oscar' && boxes.every(box => box.lines === 'none 0px underline') && (width <= 640 || Math.abs(boxes[0].middle - boxes[boxes.length - 1].middle) <= 12), `${label}: the boxes of the record have one form`, boxes);
                    } else assert(data.rail===null, `${label}: no empty rail is emitted`, layout);
                }
                if (fixture.type === 'review') {
                    // The complete title group precedes artwork in both the document
                    // and the painted layout. Landscape art keeps its wide frame; a
                    // poster stays in the reading column.
                    const d = await page.evaluate(room => {
                        const still = document.querySelector('.lunara-review-single-still'), hero = document.querySelector('.lunara-review-single-hero');
                        const image = document.querySelector('.lunara-review-single-cinematic-hero img');
                        const body = document.querySelector('.lunara-review-single-body');
                        const film = document.querySelector('.lunara-review-single-title-film'), take = document.querySelector('.lunara-review-single-title-take');
                        const titleBox = hero.getBoundingClientRect(), imageBox = image && image.getBoundingClientRect();
                        const stillBox = still && still.getBoundingClientRect(), bodyBox = body.getBoundingClientRect();
                        return {
                            still: !!still,
                            titleBeforeImage: !image || !!(hero.compareDocumentPosition(image) & Node.DOCUMENT_POSITION_FOLLOWING),
                            titleBottom: titleBox.bottom, imageTop: imageBox && imageBox.top,
                            stillGap: stillBox && stillBox.top - titleBox.bottom,
                            sectionGap: parseFloat(getComputedStyle(hero.parentElement).rowGap),
                            stillBeforeBody: !still || !!(still.compareDocumentPosition(body) & Node.DOCUMENT_POSITION_FOLLOWING),
                            stillBottom: stillBox && stillBox.bottom, bodyTop: bodyBox.top,
                            stillWidth: stillBox && stillBox.width,
                            expectedStillWidth: Math.min(parseFloat(getComputedStyle(document.querySelector('.lunara-review-single-page')).getPropertyValue('--lunara-review-single-hero-max')) || 980, room),
                            heroInColumn: !!document.querySelector('.lunara-review-single-body-grid > .lunara-review-single-cinematic-hero:first-child'),
                            film: film && film.textContent, take: take && take.textContent,
                            filmFont: film && getComputedStyle(film).fontFamily, takeStyle: take && getComputedStyle(take).fontStyle
                        };
                    }, room);
                    assert(d.titleBeforeImage && (d.imageTop === null || d.imageTop >= d.titleBottom - 1), `${label}: the complete title group precedes artwork in document and painted order`, d);
                    // The lines under the title: the film and the author have a line each below 901px, and share one above. The script adds the button, so the test does it too.
                    const head = await page.evaluate(() => {
                        const meta = document.querySelector('.lunara-review-single-meta'), button = document.createElement('button');
                        button.className = 'lunara-cinema-mode-btn'; button.textContent = 'Dim Lights'; meta.append(button);
                        const mid = meta.getBoundingClientRect().left + meta.getBoundingClientRect().width / 2;
                        const box = node => { const range = document.createRange(); range.selectNodeContents(node); const lines = [...range.getClientRects()]; return { top: Math.min(...lines.map(r => r.top)), bottom: Math.max(...lines.map(r => r.bottom)), off: (Math.min(...lines.map(r => r.left)) + Math.max(...lines.map(r => r.right))) / 2 - mid, left: Math.min(...lines.map(r => r.left)), right: Math.max(...lines.map(r => r.right)) }; };
                        const parts = [...meta.querySelectorAll('.lunara-review-single-credits-part')], stars = meta.querySelector('.lunara-review-single-score-wrap'), light = button.getBoundingClientRect(), score = stars && stars.getBoundingClientRect();
                        const mark = (node, side) => getComputedStyle(node, side).content.replace(/["']/g, '');
                        return { room: meta.getBoundingClientRect().width, left: meta.getBoundingClientRect().left, right: meta.getBoundingClientRect().right, parts: parts.map(box), all: box(meta.querySelector('.lunara-review-single-credits')),
                            before: [...meta.querySelectorAll('span')].map(node => mark(node, '::before')).filter(text => text !== 'none' && text !== 'normal'),
                            slashes: parts.map(part => [...part.children].map(node => mark(node, '::after').replace('none', '')).join('|')),
                            links: [...meta.querySelectorAll('a')].map(node => getComputedStyle(node).textDecorationLine + ' ' + getComputedStyle(node).borderBottomWidth),
                            group: score && Math.abs(score.top + score.height / 2 - light.top - light.height / 2) < 4 ? (score.left + light.right) / 2 - mid : light.left + light.width / 2 - mid,
                            top: Math.min(score ? score.top : light.top, light.top) };
                    });
                    // One review names a director and a year, one names a long list of directors without a year, and the others have only the plain line.
                    const year = fixture.scenario === 'with-rail', named = year || fixture.scenario === 'with-two-rail';
                    assert(head.before.length === 0 && head.parts.length === 2, `${label}: no line under the title begins with a slash`, head);
                    assert(Math.abs(head.all.off) < 9 && head.all.left >= head.left - 1 && head.all.right <= head.right + 1, `${label}: the credits stand in the middle, complete`, head);
                    assert(Math.abs(head.group) <= 1 && head.top >= head.all.bottom - 1, `${label}: the stars and the button stand in the middle, on a line below the credits`, head);
                    if (width <= 900) assert(head.parts[1].top >= head.parts[0].bottom - 1 && head.parts.every(part => Math.abs(part.off) < 9) && head.slashes[0] === (year ? '/|' : '') && head.slashes[1] === '/|', `${label}: the film and the author have a line each`, head);
                    else assert(head.slashes[0] === (year ? '/|/' : '/') && head.slashes[1] === '/|' && (Math.abs(head.parts[1].top - head.parts[0].top) <= 1 || (fixture.scenario === 'with-two-rail' && head.parts[1].top >= head.parts[0].bottom - 1)), `${label}: the film and the author share one line on a wide screen`, head);
                    assert(head.links.length === (named ? 3 : 1) && head.links.every(link => link === 'underline 0px'), `${label}: each name in the credits has one underline`, head);
                    if (year) {
                        // Three directors, and an author with a long name whose reader wants large letters.
                        const long = await page.evaluate(width => {
                            const lines = node => { const range = document.createRange(); range.selectNodeContents(node); return [...range.getClientRects()].filter(line => line.width); };
                            const [film, author] = document.querySelectorAll('.lunara-review-single-credits-part'), names = [film.querySelector('a'), author.querySelector('a')], short = names.map(node => node.textContent);
                            names[0].textContent = 'Joaquim Dos Santos, Kemp Powers, Justin K. Thompson';
                            const mixed = Math.max(...lines(film).map(line => line.bottom)) > Math.min(...lines(author).map(line => line.top)) + 1;
                            names[1].textContent = 'Alexandria Montgomery-Fitzgerald';
                            const root = document.documentElement;
                            root.style.fontSize = width < 390 ? '130%' : '200%';
                            const cut = lines(document.querySelector('.lunara-review-single-hero')).filter(line => line.left < 0 || line.right > width).length;
                            root.style.fontSize = '';
                            names.forEach((node, index) => { node.textContent = short[index]; });
                            return { mixed, cut };
                        }, width);
                        assert(!long.mixed && !long.cut, `${label}: with many or long names, the film and the author keep their own lines and nothing leaves the screen`, long);
                    }
                    if (fixture.art === 'landscape') {
                        assert(d.still && !d.heroInColumn && d.stillBeforeBody && d.bodyTop >= d.stillBottom - 1, `${label}: landscape artwork follows the heading and precedes criticism`, d);
                        assert(Math.abs(d.stillWidth - d.expectedStillWidth) <= 1 && Math.abs(d.stillGap - d.sectionGap) <= 1, `${label}: landscape artwork retains its Studio width with one opening gap`, d);
                    } else if (fixture.art === 'poster') assert(!d.still && d.heroInColumn, `${label}: a poster keeps its place below the heading in the reading column`, d);
                    else assert(!d.still && !d.heroInColumn && d.imageTop === null, `${label}: missing artwork emits no still or empty media frame`, d);
                    assert(d.film && d.filmFont.startsWith('"GT Sectra Display"'), `${label}: the film name carries the signature face`, d);
                    if (fixture.title.includes(' – ')) assert(d.film === fixture.title.split(' – ')[0] && d.take === fixture.title.split(' – ')[1] && d.takeStyle === 'italic', `${label}: the take line sits beneath the film name in reading italic`, d);
                    else assert(d.take === null && d.film === fixture.title, `${label}: a title without a take stays whole`, d);
                }
                assert(data.paragraphSize >= 16, `${label}: phone body text stays at least16px`, data);
                assert(!data.duplicateMetaDots, `${label}: metadata uses one separator between items`, data);
                if (width <= 640) {
                    assert(data.content.width >= width - 48 && data.content.left >= 20 && data.content.right <= width - 20, `${label}: consistent useful reading width and 20px phone gutters`, data);
                    assert(data.title.width >= width - 48, `${label}: heading uses available phone width`, data);
                    assert(data.sectionGaps.every(gap=>gap>=-1&&gap<=40), `${label}: phone sections have one spacing rhythm without stacked margins`, data);
                }
                if (fixture.art === 'missing') {
                    assert(!data.hero && !data.image, `${label}: missing artwork leaves no empty media frame`, data);
                } else {
                    // The picture of a Journal article goes to the edge of the screen. Its frame cuts what is outside.
                    const frame = onLeft ? data.hero : data.image;
                    assert(onLeft ? Math.abs(data.hero.right - width) <= 1 : centered(data.hero) && centered(data.image), `${label}: article artwork has its place`, data);
                    assert(data.natural.width > 0 && data.image.width > 0 && frame.left >= -1 && frame.right <= width + 1, `${label}: artwork loads within the viewport`, data);
                    if (fixture.type === 'journal') {
                        assert(!data.imageSource.src.includes('hard-cropped') && data.imageSource.loading === 'eager' && data.imageSource.priority === 'high', `${label}: the picture is the complete one, and it comes first`, data.imageSource);
                        if (fixture.art === 'poster') assert(Math.abs(data.natural.width / data.natural.height - 2 / 3) < .01, `${label}: full-fit and focal controls never receive the hard-cropped derivative`, data);
                        const x = fixture.mods.lunara_journal_single_image_position_x ?? 50, y = fixture.mods.lunara_journal_single_image_position_y ?? 30;
                        assert(data.imagePoint.every((part, axis) => Math.abs(part - [x, y][axis]) < .01) && data.imageFit === (fixture.mods.lunara_journal_single_image_fit || 'cover'), `${label}: the point of view and the fit are the ones of Site Studio`, data);
                    } else {
                        assert(Math.abs(data.image.width / data.image.height - data.natural.width / data.natural.height) < .02, `${label}: Review artwork keeps its complete native proportion`, data);
                    }
                    if (fixture.scenario === 'normal' && width <= 640) assert(data.hero.top + Math.min(data.hero.height, 160) <= 844, `${label}: the first phone viewport includes useful artwork below the opening`, data);
                }
                if(fixture.type==='journal') {
                    assert(data.markers.includes('hero')&&data.markers.includes('article'), `${label}: real article sections expose shared preview markers`, data);
                    if(data.galleryControls.length) assert(data.markers.includes('gallery')&&data.galleryControls.every(box=>box.width>=44&&box.height>=44), `${label}: gallery controls have reachable44px targets and a real preview marker`, data);
                    if(fixture.private) assert(fixture.public_unchanged&&data.metadata.includes('6 min read')&&!data.metadata.includes('September 13')&&data.metadata.includes('Dalton Johnson')===fixture.mods.lunara_journal_show_byline, `${label}: private provider filters reach actual metadata without public writes`, data);
                }
                if (process.env.LUNARA_ARTICLE_ARTIFACT_DIR && (((fixture.scenario === 'normal' || fixture.art === 'landscape') && [390, 1440].includes(width)) || (width === 390 && fixture.scenario !== 'normal'))) {
                    fs.mkdirSync(process.env.LUNARA_ARTICLE_ARTIFACT_DIR, { recursive: true });
                    await page.screenshot({ path: path.join(process.env.LUNARA_ARTICLE_ARTIFACT_DIR, label.replace('@', '-') + '.png'), fullPage: true });
                }
                await assertSquareSurfaces(page, label);
                metrics.push({ case: label, contentWidth: data.content.width, titleHeight: data.title.height, titleSize: data.titleSize, hero: data.hero, paragraphSize: data.paragraphSize });
                await page.close();
            }
        }
        if(!reviewOnly&&!selectedArticle) for(const width of [320,390,768,1440]) {
            const normal=metrics.find(row=>row.case===`journal-normal@${width}`),small=metrics.find(row=>row.case===`journal-framed-small@${width}`),large=metrics.find(row=>row.case===`journal-framed-large@${width}`);
            assert(small.titleSize<=normal.titleSize&&normal.titleSize<large.titleSize, `Journal headline size affects actual private rendering at${width}px while preserving a readable phone floor`, {small,normal,large});
        }
        // Compatibility only: the current Review template emits record cards,
        // not these historical Browse Reviews / Director Archive actions.
        for(const width of [390,640,641,1440]) {
            const page=await browser.newPage({viewport:{width,height:1000},javaScriptEnabled:false});
            await page.setContent(`<style>*,*::before,*::after{box-sizing:border-box}body{margin:0}</style><style>${sharedCss}\n${reviewCss}</style>${fixtures['review-normal'].authority}<body class="single-review"><main><article class="lunara-review-single"><aside class="lunara-review-single-rail"><div class="lunara-review-single-rail-sticky"><div class="lunara-review-single-rail-actions"><a class="lunara-btn lunara-btn-ghost" href="/reviews/">Browse Reviews</a><a class="lunara-btn lunara-btn-ghost" href="/director/sample/">Director Archive</a></div></div></aside></article></main></body>`);
            const actions=await page.locator('.lunara-review-single-rail-actions').evaluate(el=>({columns:getComputedStyle(el).gridTemplateColumns,gap:parseFloat(getComputedStyle(el).gap),buttons:[...el.querySelectorAll('a')].map(a=>{const r=a.getBoundingClientRect();return{top:r.top,bottom:r.bottom,width:r.width,height:r.height,text:a.textContent,href:a.getAttribute('href'),fits:a.scrollWidth<=a.clientWidth+1};})}));
            assert(actions.columns.trim().split(/\s+/).length===(width<=640?1:2)&&actions.gap===12&&actions.buttons.length===2&&actions.buttons.every(b=>b.width>0&&b.height>=44&&b.fits&&b.href), `Legacy Review actions@${width}: both full destinations fit in2/1columns with12px gaps`, actions);
            assert(width<=640?Math.abs(actions.buttons[1].top-actions.buttons[0].bottom-12)<=1:Math.abs(actions.buttons[1].top-actions.buttons[0].top)<=1, `Legacy Review actions@${width}: rendered anchors switch rows at640px`, actions);
            await page.close();
        }
        // The same production pairing renderer serves Review and Method. Exercise
        // its canonical and missing-poster outputs with complete arguments, no JS.
        for (const width of [320, 640, 641, 768, 1024, 1440]) {
            for (const [index, fixture] of pairFixtures.entries()) {
                const page = await browser.newPage({ viewport: { width, height: 1000 }, javaScriptEnabled: false });
                await page.route('**/*', route => route.fulfill({ contentType:'image/svg+xml', body:'<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300"><rect width="200" height="300" fill="#183441"/></svg>' }));
                const pairMarkup=pairingTemplates[index].html.replace(/<img\b[^>]*>/g,tag=>/\bsrc=/.test(tag)?tag:tag.replace(/>$/, ' src="https://example.test/poster.svg">'));
                await page.setContent(`<style>*,*::before,*::after{box-sizing:border-box}body{margin:0}</style><style>${sharedCss}\n${reviewCss}</style>${fixtures['review-normal'].authority}<body class="single-review"><main>${pairMarkup}</main></body>`, {waitUntil:'load'});
                const pairing = await page.evaluate(() => {
                    const rect=el=>{const r=el.getBoundingClientRect();return{left:r.left,right:r.right,top:r.top,bottom:r.bottom,width:r.width,height:r.height};};
                    const section=document.querySelector('.lunara-pair-cards'), grid=document.querySelector('.lunara-pair-cards-grid'), frame=document.querySelector('.lunara-review-single-debrief-section');
                    return {frame:rect(frame),section:rect(section),availableWidth:section.parentElement.clientWidth-parseFloat(getComputedStyle(section.parentElement).paddingLeft)-parseFloat(getComputedStyle(section.parentElement).paddingRight),columns:getComputedStyle(grid).gridTemplateColumns,gap:parseFloat(getComputedStyle(grid).gap),width:document.documentElement.scrollWidth,cards:[...document.querySelectorAll('.lunara-pair-card')].map(card=>{
                        const note=card.querySelector('.lunara-pair-card-note'),title=card.querySelector('.lunara-pair-card-title-link'),body=card.querySelector('.lunara-pair-card-body'),poster=card.querySelector('.lunara-pair-card-poster'),img=poster&&poster.querySelector('img'),range=document.createRange();range.selectNodeContents(note);
                        const copy=rect(note),style=getComputedStyle(card);
                        return {box:rect(card),lead:rect(card.querySelector('.lunara-pair-card-lead')),chips:card.querySelector('.lunara-pair-card-chips')?rect(card.querySelector('.lunara-pair-card-chips')):null,poster:poster?rect(poster):null,padding:[style.paddingTop,style.paddingRight,style.paddingBottom,style.paddingLeft].map(parseFloat),note:copy,title:rect(title),noteSize:parseFloat(getComputedStyle(note).fontSize),noteLine:parseFloat(getComputedStyle(note).lineHeight),titleMargin:parseFloat(getComputedStyle(card.querySelector('.lunara-pair-card-title')).marginTop)+parseFloat(getComputedStyle(card.querySelector('.lunara-pair-card-title')).marginBottom),noteText:note.textContent.trim(),titleClamp:getComputedStyle(title).webkitLineClamp,noteClamp:getComputedStyle(note).webkitLineClamp,textVisible:[...range.getClientRects()].every(r=>r.bottom<=copy.bottom+1&&r.right<=copy.right+1&&r.left>=copy.left-1),hasLink:!!card.querySelector('a[href]'),imageFit:img?getComputedStyle(img).objectFit:null};
                    })};
                });
                await assertSquareSurfaces(page, `Pairings ${index}@${width}`);
                const pairs=pairing.cards, roles=await fullHeadingMetrics(page,'.lunara-pair-card-role');
                assert(roles.length===3&&roles.every((role,index)=>role.text===expectedRoleNames[index]&&role.visible&&role.fits&&role.clamp==='none'&&role.align==='left'&&role.fontSize>=13), `Pairings ${index}@${width}: full role names remain visible beside the poster`, roles);
                const threeUp=width>=1101, rowMode=width>=641&&width<=1100, posterWidth=width<=640?96:128;
                assert(pairing.width<=width+1&&Math.abs(pairing.section.width-pairing.availableWidth)<=1&&pairing.columns.trim().split(/\s+/).length===(threeUp?3:1)&&pairing.gap===(threeUp?28:20), `Pairings ${index}@${width}: the cards fill the Debrief frame, three across from1101px and one column below,28px/20px apart`, pairing);
                assert(pairs.length===3&&pairs.every((card,i)=>card.box.left>=(width<=640?19:0)&&card.box.right<=width-(width<=640?19:0)&&card.noteSize===15&&card.noteLine<=23&&card.titleMargin===0&&card.textVisible&&card.hasLink&&card.titleClamp==='none'&&card.noteClamp==='none'&&card.noteText===fixture.expected_notes[i]), `Pairings ${index}@${width}: every complete argument and film destination remains readable`, pairs);
                assert(Math.abs(pairing.frame.left+pairing.frame.width/2-width/2)<=1&&(width<1440||Math.abs(pairing.frame.width-1060)<=1), `Pairings ${index}@${width}: the Debrief frame is centred (1060px at1440px)`, pairing.frame);
                if(threeUp) assert(pairs.every(card=>Math.abs(card.box.top-pairs[0].box.top)<=1&&Math.abs(card.box.height-pairs[0].box.height)<=1)&&pairs.slice(1).every((card,i)=>Math.abs(card.box.left-pairs[i].box.right-28)<=1), `Pairings ${index}@${width}: three equal-height cards share one row28px apart`, pairs);
                if(threeUp) assert(pairs.every(card=>card.chips&&Math.abs(card.chips.bottom-card.box.bottom)<=1.5), `Pairings ${index}@${width}: the links sit at the bottom of every card`, pairs);
                else assert(pairs.slice(1).every((card,i)=>Math.abs(card.box.top-pairs[i].box.bottom-20)<=1), `Pairings ${index}@${width}: one column of cards20px apart`, pairs);
                assert(pairs.every(card=>card.padding.every((value,i)=>value===(width<=640?[12,0,0,0]:[14,0,0,0])[i])), `Pairings ${index}@${width}: cards stand unboxed on the band under a14px accent gap (12px on phones)`, pairs);
                assert(pairs.filter(card=>card.poster).every(card=>Math.abs(card.poster.width-posterWidth)<=1&&Math.abs(card.poster.width/card.poster.height-2/3)<.01&&card.poster.right+12<=card.lead.left&&Math.abs(card.poster.top-card.lead.top)<=1&&(!card.imageFit||card.imageFit==='cover')), `Pairings ${index}@${width}: a${posterWidth}px native-ratio poster sits beside the role, question and title`, pairs);
                if(rowMode) assert(pairs.every(card=>card.note.top>=card.lead.bottom-1&&Math.abs(card.note.left-card.lead.left)<=1&&(!card.poster||card.note.left>=card.poster.right+12)), `Pairings ${index}@${width}: the note runs beside the poster, under the title`, pairs);
                else assert(pairs.every(card=>card.note.top>=(card.poster||card.lead).bottom-1&&Math.abs(card.note.left-(card.poster||card.lead).left)<=1&&Math.abs(card.note.right-card.lead.right)<=1), `Pairings ${index}@${width}: the note runs under the poster at the card's full width`, pairs);
                if(index===1||fixture.expected_missing_poster) assert(pairs.some(card=>!card.poster)&&pairs.filter(card=>!card.poster).every(card=>Math.abs(card.lead.left-card.box.left)<=1&&Math.abs(card.lead.right-card.box.right)<=1), `Pairings ${index}@${width}: without a poster there is no box, and the words take the whole card`, pairs);
                // Band one: the reviewed film's poster beside its signature data at every width, the copy hidden, nothing wider than the panel.
                const bandOne=await page.evaluate(()=>{const wrap=document.querySelector('.lunara-review-single-debrief-wrap');if(!wrap)return null;const r=el=>el.getBoundingClientRect();const media=wrap.querySelector('.lunara-review-single-debrief-media'),panel=wrap.querySelector('.lunara-review-single-debrief'),copy=wrap.querySelector('.lunara-review-single-debrief-media-copy'),kicker=wrap.querySelector('.lunara-review-single-debrief-media > .lunara-home-section-kicker');return {hasMedia:wrap.classList.contains('has-signature-media'),columns:getComputedStyle(wrap).gridTemplateColumns.trim().split(/\s+/).length,mediaWidth:media?r(media).width:null,mediaRight:media?r(media).right:null,mediaTop:media?r(media).top:null,panelLeft:r(panel).left,panelTop:r(panel).top,copyDisplay:copy?getComputedStyle(copy).display:'none',kickerSize:kicker?parseFloat(getComputedStyle(kicker).fontSize):null,kickerInside:kicker?(r(kicker).right<=r(panel).left+1&&kicker.scrollWidth<=kicker.clientWidth+1):true,panelOverflow:panel.scrollWidth>panel.clientWidth+1,chipsInside:[...panel.querySelectorAll('.lunara-review-watch-card')].every(chip=>r(chip).right<=r(panel).right+1)};});
                if(bandOne&&bandOne.hasMedia){const posterColumn=width<=420?88:width<=640?104:width<=900?128:220;assert(bandOne.columns===2&&Math.abs(bandOne.mediaWidth-posterColumn)<=1&&bandOne.mediaRight<=bandOne.panelLeft+1&&(width>900||Math.abs(bandOne.mediaTop-bandOne.panelTop)<=2)&&bandOne.copyDisplay==='none'&&bandOne.kickerSize>=13&&bandOne.kickerInside&&!bandOne.panelOverflow&&bandOne.chipsInside, `Debrief band one ${index}@${width}: a${posterColumn}px poster column beside the signature data, the copy hidden, a13px kicker inside its column, nothing wider than the panel`, bandOne);}
                // A page the edge cached before 3.2.147 has no lead group: the body stands in for it beside the poster, children in source order.
                if(index===0&&[390,1440].includes(width)){
                    const stale=await browser.newPage({viewport:{width,height:1000},javaScriptEnabled:false});
                    await stale.route('**/*', route => route.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300"><rect width="200" height="300" fill="#183441"/></svg>'}));
                    const staleMarkup=pairMarkup.replace(/<div class="lunara-pair-card-lead">([\s\S]*?)<\/div>(?=<p class="lunara-pair-card-note"|<div class="lunara-pair-card-chips"|<\/div><\/article>)/g,'$1');
                    assert(!staleMarkup.includes('lunara-pair-card-lead')&&staleMarkup!==pairMarkup, `Stale pairing fixture@${width}: the lead group was stripped`, {length:staleMarkup.length});
                    await stale.setContent(`<style>*,*::before,*::after{box-sizing:border-box}body{margin:0}</style><style>${sharedCss}\n${reviewCss}</style>${fixtures['review-normal'].authority}<body class="single-review"><main>${staleMarkup}</main></body>`, {waitUntil:'load'});
                    const staleCards=await stale.evaluate(()=>[...document.querySelectorAll('.lunara-pair-card')].map(card=>{const r=el=>el.getBoundingClientRect();const poster=card.querySelector('.lunara-pair-card-poster'),role=card.querySelector('.lunara-pair-card-role'),title=card.querySelector('.lunara-pair-card-title'),note=card.querySelector('.lunara-pair-card-note'),chips=card.querySelector('.lunara-pair-card-chips');return {roleRightOfPoster:r(role).left>=r(poster).right+10,titleBelowRole:r(title).top>=r(role).bottom-1,noteBelowTitle:r(note).top>=r(title).bottom-1,chipsBelowNote:!chips||r(chips).top>=r(note).bottom-1,noteVisible:r(note).height>0&&note.scrollHeight<=note.clientHeight+1,insideCard:r(note).right<=r(card).right+1};}));
                    assert(staleCards.length===3&&staleCards.every(c=>c.roleRightOfPoster&&c.titleBelowRole&&c.noteBelowTitle&&c.chipsBelowNote&&c.noteVisible&&c.insideCard), `Stale pairing fixture@${width}: without the lead group the argument still reads beside the poster in source order`, staleCards);
                    await stale.close();
                }
                const questions=await fullHeadingMetrics(page,'.lunara-pair-card-question');
                assert(questions.length===3&&new Set(questions.map(q=>q.text)).size===3&&questions.every(q=>q.text.endsWith('?')&&q.visible&&q.fits&&q.align==='left'&&q.fontSize>=13), `Pairings ${index}@${width}: each row states its Method question beneath the role`, questions);
                await page.close();
            }
            if(reviewOnly||selectedArticle||[640,641].includes(width)) continue;
            const method=await browser.newPage({viewport:{width,height:1000},javaScriptEnabled:false});
            await method.route('**/*', route => route.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300"><rect width="200" height="300" fill="#183441"/></svg>'}));
            await method.setContent(`<style>body{margin:0}</style><style>${sharedCss}\n${debriefCss}</style>${debriefMethod}`, {waitUntil:'load'});
            await assertSquareSurfaces(method, `Debrief ${width}`);
            const composition=await method.evaluate(()=>({width:document.documentElement.scrollWidth,centers:[...document.querySelectorAll('.lunara-debrief-page,.lunara-debrief-title,.lunara-debrief-thesis,.lunara-debrief-section-title,.lunara-debrief-why-body,.lunara-debrief-words-body,.lunara-debrief-moves-list,.lunara-debrief-orbit-slide,.lunara-debrief-recent-list,.lunara-debrief-next')].map(el=>({selector:el.className,center:el.getBoundingClientRect().left+el.getBoundingClientRect().width/2})),headingAlign:[...document.querySelectorAll('.lunara-debrief-title,.lunara-debrief-section-title')].map(el=>getComputedStyle(el).textAlign),moves:[...document.querySelectorAll('.lunara-debrief-move')].map(el=>({top:el.getBoundingClientRect().top,width:el.getBoundingClientRect().width,font:parseFloat(getComputedStyle(el.querySelector('.lunara-debrief-move-copy')).fontSize)})),title:document.querySelector('.lunara-debrief-title').textContent}));
            const methodRoles = await fullHeadingMetrics(method, '.lunara-debrief-move-name');
            assert(methodRoles.length===3&&methodRoles.every((role,index)=>role.text===expectedRoleNames[index]&&role.visible&&role.fits&&role.clamp==='none'&&role.align==='center'&&role.centerDelta<=1), `Method@${width}: full relationship headings remain visible, unclipped and centered`, methodRoles);
            const methodTitle = await fullHeadingMetrics(method, '.lunara-debrief-title');
            assert(methodTitle.length===1&&methodTitle[0].visible&&methodTitle[0].fits&&methodTitle[0].clamp==='none', `Method@${width}: the entire main heading remains visible`, methodTitle);
            assert(composition.width<=width+1&&composition.moves.length===3&&composition.moves.every(move=>move.font>=16)&&composition.title.length>0, `Method@${width}: all relationships and headline remain readable without JS`, composition);
            assert(composition.centers.every(item=>Math.abs(item.center-width/2)<=1)&&composition.headingAlign.every(align=>align==='center'), `Method@${width}: headings, reading and relationship groups share one center`, composition);
            if(width===1440) assert(composition.moves.every(move=>Math.abs(move.top-composition.moves[0].top)<1), 'Method uses three aligned editorial columns on desktop', composition);
            await method.close();
        }
        if (process.env.LUNARA_ARTICLE_ARTIFACT_DIR) fs.writeFileSync(path.join(process.env.LUNARA_ARTICLE_ARTIFACT_DIR, 'article-layout-metrics.json'), JSON.stringify(metrics, null, 2));
        process.stdout.write(`Article layout browser: ${metrics.length} actual-template scenarios, ${assertions} assertions passed.\n`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
