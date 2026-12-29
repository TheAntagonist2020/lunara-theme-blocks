const assertSquareSurfaces=require('./tools/assert-square-surfaces.cjs');
'use strict';
// Real public templates and active CSS; no frontend JavaScript or network dependency.
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const { chromium } = require('playwright-core');
const root = path.resolve(__dirname, '..');
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome'].find(fs.existsSync);
const fixtures = JSON.parse(execFileSync('php', [path.join(__dirname, 'footer-recovery-layout-fixture.php')], { encoding: 'utf8' }));
// Optional scratch stylesheet supports isolated mutation proofs without changing
// the shared candidate while the full release suite is running.
const css = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-review-components.css', 'assets/css/lunara-public-guardrails.css'].map(file => fs.readFileSync(file === 'style.css' && process.env.LUNARA_RECOVERY_STYLE_SOURCE ? process.env.LUNARA_RECOVERY_STYLE_SOURCE : path.join(root, file), 'utf8')).join('\n');
const pictureCss = fs.readFileSync(path.join(root, 'assets/css/lunara-search-pictures.css'), 'utf8'); // Only a search page loads it.
let checks = 0;
const failures = [], metrics = [];
function check(condition, message, evidence) { checks++; if (!condition) failures.push({ message, evidence }); }
(async () => {
    const browser = await chromium.launch({ headless: true, executablePath });
    try {
        for (const width of [320, 390, 480, 640, 768, 1440]) {
            const scenarios = Object.entries(fixtures);
            // A native input's intrinsic width depends on platform font metrics.
            // Exercise a larger HTML size hint, without replacing any layout CSS,
            // so the Linux CI failure is also reproducible on Windows browsers.
            if (width <= 390) for (const name of ['404', '404-long', 'search-blank', 'search-no-results']) {
                scenarios.push([`${name}-wide-native`, { ...fixtures[name], native_size: 40 }]);
            }
            for (const [name, fixture] of scenarios) {
                const page = await browser.newPage({ viewport: { width, height: 1000 }, javaScriptEnabled: false });
                await page.route('**/*', route => route.abort());
                // Blocksy supplies this reset and WordPress screen-reader utility.
                // The main opener/closer, public body
                // and footer are extracted from their actual production templates.
                let document = fixture.html.replace('</head>', `<meta name="viewport" content="width=device-width,initial-scale=1"><style>*,*::before,*::after{box-sizing:border-box}body{margin:0}.screen-reader-text{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(1px,1px,1px,1px);white-space:nowrap;border:0}</style><style>${css}</style>${fixture.authority}${fixture.body_class.startsWith('search')?`<style>${pictureCss}</style>`:''}</head>`).replace('<body>', `<body class="${fixture.body_class}">`);
                if (fixture.native_size) document = document.replace(/<input\b(?=[^>]*\btype="search")/g, `<input size="${fixture.native_size}"`);
                await page.setContent(document, { waitUntil: 'load' });
                await assertSquareSurfaces(page, `Footer/recovery ${name} ${width}`);
                const data = await page.evaluate(() => {
                    const rect = node => { const r=node.getBoundingClientRect(); return {left:r.left,right:r.right,top:r.top,bottom:r.bottom,width:r.width,height:r.height}; };
                    const label = node => node.tagName.toLowerCase() + (node.className ? '.' + String(node.className).trim().replace(/\s+/g,'.') : '');
                    const visible = node => node.getBoundingClientRect().height>0 && getComputedStyle(node).visibility!=='hidden' && !node.closest('.screen-reader-text');
                    const text = [...document.querySelectorAll('h1,h2,h3,h4,p,strong,span,a')].filter(node => visible(node) && !node.children.length && node.textContent.trim());
                    const clipped = text.flatMap(node => {
                        const range=document.createRange();range.selectNodeContents(node);const box=rect(node),ink=range.getBoundingClientRect();
                        const s=getComputedStyle(node);
                        const clip = (s.overflowY==='hidden'||s.overflowY==='clip') && ink.bottom>box.bottom+2;
                        return ink.left<box.left-2||ink.right>box.right+2||clip ? [{selector:label(node),text:node.textContent,box,ink:{left:ink.left,right:ink.right,bottom:ink.bottom},overflow:s.overflow,clamp:s.webkitLineClamp}] : [];
                    });
                    const controls=[...document.querySelectorAll('a[href],button,input:not([type=hidden])')].filter(visible).map(node=>({selector:label(node),text:node.textContent.trim(),...rect(node)}));
                    // A picture may reach beyond its frame when the frame cuts it off: only the part that shows can make a page wider.
                    const shown = node => { const r=rect(node); for(let up=node.parentElement;up&&!up.matches('main,footer,body,html');up=up.parentElement) if(getComputedStyle(up).overflowX!=='visible'){const u=rect(up);r.left=Math.max(r.left,u.left);r.right=Math.min(r.right,u.right);} return r; };
                    const overflow=[...document.querySelectorAll('main *,footer *')].filter(visible).filter(node=>{const r=shown(node);return r.left< -1||r.right>innerWidth+1;}).map(node=>({selector:label(node),...rect(node)}));
                    return {
                        width:innerWidth,scrollWidth:document.documentElement.scrollWidth,overflow,clipped,controls,
                        main:document.querySelectorAll('main').length,h1:document.querySelectorAll('h1').length,
                        footer:document.querySelectorAll('footer.lunara-site-footer').length,
                        lists:[...document.querySelectorAll('.lunara-footer-curated-list')].map(node=>node.querySelectorAll('a').length),
                        footerLabels:[...document.querySelectorAll('.lunara-footer-nav-grid a')].map(node=>node.textContent),
                        footerPresentation:[...document.querySelectorAll('.lunara-footer-nav-grid,.lunara-footer-nav-col')].map(node=>({
                            shadow:getComputedStyle(node).boxShadow,
                            background:getComputedStyle(node).backgroundImage,
                            labels:[...node.querySelectorAll('a,h2,h3,h4,p')].filter(visible).map(item=>parseFloat(getComputedStyle(item).fontSize))
                        })),
                        bodyText:document.body.textContent,
                        titles:[...document.querySelectorAll('.lunara-search-result-title')].map(node=>node.textContent),
                        excerpts:[...document.querySelectorAll('.lunara-search-result-copy')].map(node=>({text:node.textContent,...rect(node)})),
                        images:document.querySelectorAll('.lunara-search-result-card img').length,
                        pictures:[...document.querySelectorAll('.lunara-search-result-card')].map(card=>{
                            const frame=card.querySelector('.lunara-search-picture');
                            return {card:rect(card),words:rect(card.querySelector('.lunara-search-words').firstElementChild),frame:frame&&rect(frame),image:frame&&rect(frame.querySelector('img')),poster:!!card.querySelector('.has-poster')};
                        }),
                        forms:[...document.querySelectorAll('form[role=search]')].map(node=>{
                            const box=rect(node),style=getComputedStyle(node);
                            const left=box.left+parseFloat(style.borderLeftWidth)+parseFloat(style.paddingLeft),right=box.right-parseFloat(style.borderRightWidth)-parseFloat(style.paddingRight);
                            return {action:node.getAttribute('action'),method:node.method,input:node.querySelector('input')?.name,nativeSize:node.querySelector('input')?.size,box,
                                outside:[...node.querySelectorAll('input:not([type=hidden]),button')].filter(visible).map(child=>({selector:label(child),...rect(child)})).filter(child=>child.left<left-1||child.right>right+1)};
                        }),
                        still:[...document.querySelectorAll('.lunara-404-page .lunara-entity-still')].map(node=>({frame:rect(node),image:rect(node.querySelector('img')),title:rect(document.querySelector('h1')),name:document.querySelector('.lunara-404-film a')?.textContent,link:document.querySelector('.lunara-404-film a')?.getAttribute('href'),source:node.querySelector('img').getAttribute('src')})),
                        notes:document.querySelectorAll('.lunara-404-page .lunara-editorial-archive-debrief-list li').length,
                        cards:[...document.querySelectorAll('.lunara-404-page .lunara-pillar-desk-link')].map(card=>{const frame=card.querySelector('.lunara-card-still');return {card:rect(card),frame:frame&&rect(frame),image:frame&&rect(frame.querySelector('img')),words:rect(card.querySelector('.lunara-pillar-desk-kicker'))};}),
                        footerBox:rect(document.querySelector('.lunara-site-footer')),
                        footerGeometry:{
                            frame:rect(document.querySelector('.lunara-footer-inner')),
                            nav:document.querySelector('.lunara-footer-nav-grid') ? rect(document.querySelector('.lunara-footer-nav-grid')) : null,
                            lists:[...document.querySelectorAll('.lunara-footer-curated-list')].map(node=>({list:rect(node),links:[...node.querySelectorAll('a')].map(rect)})),
                            closing:[...document.querySelectorAll('.lunara-footer-brand,.lunara-footer-utility')].filter(visible).map(rect)
                        },
                    };
                });
                const tag=`${name}@${width}`;
                check(data.main===1&&data.h1===(fixture.footer_only?0:1)&&data.footer===1, `${tag}: actual templates retain landmarks`, data);
                check(data.scrollWidth<=width+1&&data.overflow.length===0, `${tag}: no horizontal overflow`, data.overflow);
                check(data.clipped.length===0, `${tag}: complete headings, labels and configured copy remain readable`, data.clipped);
                check(data.controls.length>0&&data.controls.every(item=>item.height>=43.9&&item.width>=43.9), `${tag}: every public link, input and button has a44px target`, data.controls.filter(item=>item.height<43.9||item.width<43.9));
                check(JSON.stringify(data.lists)===JSON.stringify(fixture.expected_lists), `${tag}: exact standard/custom links with empty groups omitted`, data.lists);
                check(data.footerPresentation.every(group=>group.shadow==='none'&&group.background==='none'&&group.labels.every(size=>size>=13)), `${tag}: footer remains flat with readable navigation`, data.footerPresentation);
                const centered = (box,center) => Math.abs((box.left+box.right)/2-center)<=1;
                const geometry=data.footerGeometry;
                check(centered(geometry.frame,width/2)&&(!geometry.nav||centered(geometry.nav,width/2))&&geometry.closing.every(box=>centered(box,width/2)), `${tag}: shared footer frame, brand and closing groups share the page center`, geometry);
                check(geometry.lists.every(list=>{
                    const rows=new Map();for(const link of list.links){const key=Math.round(link.top);rows.set(key,[...(rows.get(key)||[]),link]);}
                    return [...rows.values()].every(row=>centered({left:Math.min(...row.map(x=>x.left)),right:Math.max(...row.map(x=>x.right))},(list.list.left+list.list.right)/2));
                }), `${tag}: each wrapping footer row remains centered`, geometry.lists);
                if(fixture.compact_default) {
                    check(data.footerBox.height<(width<=480?190:150),`${tag}: standard footer remains a small closing strip, including configured Privacy`,data.footerBox);
                    const rows=new Map();for(const link of geometry.lists[0].links){const key=Math.round(link.top);rows.set(key,(rows.get(key)||0)+1);}
                    check(JSON.stringify([...rows.values()])===JSON.stringify(width<=480?[3,2]:[5]),`${tag}: five standard links form balanced phone rows and one desktop row`,[...rows.values()]);
                }
                check(JSON.stringify(data.footerLabels)===JSON.stringify(fixture.footer_labels), `${tag}: all standard and complete custom labels retain their order`, data.footerLabels);
                if (fixture.saved_copy.length) check(fixture.saved_copy.every(copy=>data.bodyText.includes(copy)), `${tag}: all customized recovery copy reaches the actual public template`);
                if (!fixture.footer_only) {
                    check(data.forms.length>0&&data.forms.every(form=>form.action==='https://example.test/search/'&&form.method==='get'&&form.input==='q'), `${tag}: recovery forms work without JavaScript`, data.forms);
                    check(data.forms.every(form=>form.outside.length===0), `${tag}: native controls stay within the form content box`, data.forms);
                    if (fixture.native_size) check(data.forms.every(form=>form.nativeSize===fixture.native_size), `${tag}: wider native input hint is active`, data.forms);
                }
                if (name==='search-query') {
                    check(JSON.stringify(data.titles)===JSON.stringify(fixture.titles), `${tag}: long source headlines remain complete`, data.titles);
                    check(data.excerpts.length===3&&data.excerpts.every(row=>row.text.includes('word50')&&!row.text.includes('word51'))&&data.images===0, `${tag}: configured excerpts and missing-art cards render without empty artwork`, data.excerpts);
                }
                if (name==='search-pictures') {
                    const framed=data.pictures.filter(one=>one.frame), beside=framed.filter(one=>one.words.left>=one.frame.right-1);
                    check(data.pictures.length===6&&framed.length===5, `${tag}: a result without a picture has no empty frame`, data.pictures);
                    check(framed.every(({frame,image})=>Math.abs(image.width-frame.width)<1&&Math.abs(image.height-frame.height)<1&&frame.width/frame.height<=1.79), `${tag}: each picture fills its frame, and none is a flat strip`, framed);
                    check(framed.every(({frame,words,poster})=>words.left>=frame.right-1||(!poster&&width>700&&words.top>=frame.bottom-1)), `${tag}: the title stands beside a poster, and beside or below a still`, framed);
                    check(framed.every(({words})=>words.width>=130), `${tag}: the title keeps room beside a picture`, framed);
                    check(width<=700||beside.every(({card,frame})=>card.bottom-frame.bottom<=1.5), `${tag}: a picture beside the title is as high as its card`, beside);
                }
                if (name.startsWith('404')) {
                    check(data.still.length===(name==='404-still'?1:0), `${tag}: a page without a still has no empty frame`, data.still);
                    check(data.notes===(name.startsWith('404-long')?2:0), `${tag}: the page lists the notes of the editor, and no list without them`, data.notes);
                    check(data.cards.length===3&&data.cards.filter(one=>one.frame).length===(name==='404-still'?2:0)&&data.cards.every((one,k)=>width>640?one.card.top===data.cards[0].card.top:!k||one.card.top>=data.cards[k-1].card.bottom), `${tag}: the way to the newest article, the newest review and the Oscars, 3 in a row or one below the other`, data.cards);
                }
                if (name==='404-still') {
                    const {frame,image,title,name:film,link,source}=data.still[0];
                    check(frame.top<=1&&frame.width>=width*.6&&frame.right>=width-1&&frame.height>=150&&image.left<frame.left+1&&image.right>frame.right-1&&image.top<frame.top+1&&image.bottom>frame.bottom-1&&image.width<frame.width*1.05, `${tag}: the still is large, fills its frame and opens the page`, data.still);
                    check(width>768?title.right<=frame.right&&title.top<frame.bottom:title.bottom>frame.bottom-frame.height*.4, `${tag}: the words stand on the dark side of the still, or at its lower edge on a phone`, data.still);
                    check(data.cards.filter(one=>one.frame).every(({card,frame,image,words})=>Math.abs(frame.width-card.width)<1&&Math.abs(image.height-frame.height)<1&&Math.abs(frame.width/frame.height-1.5)<.02&&words.top>=frame.bottom), `${tag}: each card opens with a picture over its whole width, and the words stand below it`, data.cards);
                    check(film==='The still: A Film With a Rather Long English Title'&&source.includes(link.match(/\/oscars\/title\/(tt\d+)\/$/)[1]), `${tag}: the page names the film of its still and leads to it`, data.still);
                }
                // Native tab navigation remains available even with scripts disabled.
                await page.keyboard.press('Tab');
                check(await page.evaluate(()=>document.activeElement.matches('a[href],button,input')), `${tag}: keyboard reaches a native public control`);
                if(process.env.LUNARA_FOOTER_RECOVERY_ARTIFACT_DIR&&[390,1440].includes(width)) {
                    fs.mkdirSync(process.env.LUNARA_FOOTER_RECOVERY_ARTIFACT_DIR,{recursive:true});
                    await page.screenshot({path:path.join(process.env.LUNARA_FOOTER_RECOVERY_ARTIFACT_DIR,`${name}-${width}.png`),fullPage:true});
                }
                metrics.push({case:tag,footer:data.footerBox,controls:data.controls.length,lists:data.lists});
                await page.close();
            }
        }
    } finally { await browser.close(); }
    if(process.env.LUNARA_FOOTER_RECOVERY_ARTIFACT_DIR)fs.writeFileSync(path.join(process.env.LUNARA_FOOTER_RECOVERY_ARTIFACT_DIR,'layout-metrics.json'),JSON.stringify({metrics,failures,checks},null,2));
    if(failures.length) throw new Error(`${failures.length} layout assertions failed\n${JSON.stringify(failures,null,2)}`);
    process.stdout.write(`Footer/Search/404 public layout: ${metrics.length} actual-template scenarios, ${checks} assertions passed with JavaScript disabled.\n`);
})().catch(error=>{console.error(error);process.exit(1);});
