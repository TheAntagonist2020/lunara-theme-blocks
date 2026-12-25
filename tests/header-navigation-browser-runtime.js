const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const {chromium} = require('playwright-core');
const root = path.resolve(__dirname, '..');
const fixture = JSON.parse(execFileSync('php', [path.join(__dirname, 'header-navigation-runtime.php'), '--fixture'], {encoding:'utf8'}));
(async () => {
    const executablePath=process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe','C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe','/usr/bin/chromium','/usr/bin/chromium-browser','/usr/bin/google-chrome'].find(fs.existsSync);
    const browser = await chromium.launch({headless:true, executablePath});
    let checks = 0;
    try {
        for (const scripts of [true, false]) for (const width of [320,390,768,1021,1280,1440]) {
            const context = await browser.newContext({viewport:{width,height:900}, javaScriptEnabled:scripts, reducedMotion:'reduce'});
            const page = await context.newPage();
            await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*{box-sizing:border-box}body{margin:0;background:#09151e;color:#f4efe3}main{padding:20px}</style>${fixture.css}</head><body class="lunara-header-takeover">${fixture.html}<main><h1>A complete article headline</h1><p>Readable content below the shared header.</p></main>${scripts?'<script>'+fs.readFileSync(path.join(root,'assets/js/lunara-header.js'),'utf8')+'</script>':''}</body></html>`);
            assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth),true,`No overflow ${width}, JS ${scripts}`); ++checks;
            await assertSquareSurfaces(page, `Header ${width}, JS ${scripts}`);
            // For a person who is logged in, WordPress has its own bar on top: 32px, and 46px up to 782px.
            const under = await page.evaluate(() => {
                const bar = document.createElement('style');
                bar.textContent = 'html{--wp-admin--admin-bar--height:32px;margin-top:32px}@media(max-width:782px){html{--wp-admin--admin-bar--height:46px;margin-top:46px}}';
                document.head.append(bar);
                document.body.classList.add('admin-bar');
                const top = document.querySelector('.lunara-header').getBoundingClientRect().top;
                document.body.classList.remove('admin-bar');
                bar.remove();
                return top;
            });
            assert.equal(under, width<=782 ? 46 : 32, `The header stands right under the bar of WordPress at ${width}, JS ${scripts}`); ++checks;
            if (scripts && width===768) {
                // An iPhone on its side has its camera in the first or the last 62px. A test browser has no camera, so the rule gets its number here.
                const beside = await page.evaluate(() => {
                    const own = document.querySelector('#lunara-header-command-css'), side = document.createElement('style');
                    side.textContent = own.textContent.replace(/env\(safe-area-inset-(?:left|right)\)/g, '62px');
                    own.after(side);
                    document.querySelector('#lunara-offcanvas').hidden = false;
                    const box = selector => document.querySelector(selector).getBoundingClientRect();
                    const panel = box('.lunara-offcanvas-panel');
                    const found = [box('.lunara-header-search').left, innerWidth - box('.lunara-header-burger').right, panel.right - box('.lunara-offcanvas-close').right];
                    document.querySelector('#lunara-offcanvas').hidden = true;
                    side.remove();
                    return found;
                });
                assert.ok(beside.every(space => space>=62), `With a phone on its side, no button of the header or of the menu is under the camera: ${beside}`); ++checks;
            }
            const composition = await page.evaluate(() => {
                const box = selector => { const r=document.querySelector(selector).getBoundingClientRect(); return {left:r.left,right:r.right,center:(r.left+r.right)/2,width:r.width}; };
                return {width:innerWidth,brand:box('.lunara-header-brand'),nav:box('.lunara-header-nav'),search:box('.lunara-header-search'),menu:box('.lunara-header-burger')};
            });
            const centered = width<=1020 ? composition.brand : composition.nav;
            assert.ok(Math.abs(centered.center-width/2)<=1, `Centered ${width<=1020?'wordmark':'navigation'} at ${width}, JS ${scripts}`); ++checks;
            if (!scripts) { assert.ok(Math.abs(composition.nav.center-width/2)<=1, `Centered no-JavaScript navigation at ${width}`); ++checks; }
            if (width<=1020) {
                assert.ok(composition.search.right<=composition.brand.left+1, `Mobile search clears the centered wordmark at ${width}`); ++checks;
                if(scripts) { assert.ok(composition.brand.right<=composition.menu.left+1, `Mobile menu clears the centered wordmark at ${width}`); ++checks; }
            } else if(scripts) {
                assert.ok(composition.brand.right<=composition.nav.left+1&&composition.nav.right<=composition.search.left+1, `Desktop navigation clears both side groups at ${width}`); ++checks;
            }
            const search = page.locator('[data-lunara-search-open]');
            const box = await search.boundingBox();
            assert.ok(box.width >=44 && box.height >=44, 'Search touch target'); ++checks;
            assert.equal(await search.getAttribute('href'), 'https://lunara.test/search/'); ++checks;
            if (!scripts || width>1020) {
                assert.equal(await page.locator('.lunara-header-nav').isVisible(), true); ++checks;
                assert.equal(await page.locator('.lunara-header-nav a[aria-current]').textContent(),'Reviews'); ++checks;
            }
            if (scripts && width<1020) {
                const opener=page.locator('[data-lunara-nav-open]');
                await opener.focus(); await page.keyboard.press('Enter');
                await page.locator('#lunara-offcanvas.is-open').waitFor({state:'visible'});
                assert.equal(await opener.getAttribute('aria-expanded'),'true'); ++checks;
                assert.equal(await page.locator('.lunara-offcanvas-nav a').count(),6); ++checks;
                await assertSquareSurfaces(page, `Open menu ${width}`);
                const closer=page.locator('.lunara-offcanvas-close');
                for(const control of [opener,closer]) {const target=await control.boundingBox();assert.ok(target.width>=44&&target.height>=44,'Navigation touch target');++checks;}
                await closer.focus(); await page.keyboard.press('Shift+Tab');
                assert.equal(await page.locator('.lunara-offcanvas-nav a').last().evaluate(e=>e===document.activeElement),true,'Focus wraps backwards'); ++checks;
                await page.keyboard.press('Tab');
                assert.equal(await closer.evaluate(e=>e===document.activeElement),true,'Focus wraps forwards'); ++checks;
                await page.keyboard.press('Escape');
                await page.locator('#lunara-offcanvas').waitFor({state:'hidden'});
                assert.equal(await opener.evaluate(e=>e===document.activeElement),true); ++checks;
                await opener.click();
                await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown')));
                assert.equal(await page.locator('#lunara-offcanvas').evaluate(el=>el.hidden&&!el.classList.contains('is-open')),true,'Navigation closes the persistent menu immediately'); ++checks;
                await page.evaluate(() => new Promise(resolve => requestAnimationFrame(resolve)));
                assert.equal(await opener.getAttribute('aria-expanded'),'false','No pending frame reopens the outgoing menu'); ++checks;
            }
            if(scripts&&width>1020) {
                // Exercise the real logo box and the longer five-destination menu,
                // alongside the renderer's text-wordmark / four-link fixture.
                const fullMenu=await page.evaluate(() => {
                    const brand=document.querySelector('.lunara-header-brand');
                    const logo=document.createElement("img");logo.className="lunara-header-logo";logo.width=420;logo.height=236;logo.alt="Lunara Film";logo.src="data:image/svg+xml,"+encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="420" height="236"></svg>');brand.replaceChildren(logo);
                    const nav=document.querySelector('.lunara-header-nav');
                    const item=document.createElement('li'),link=document.createElement('a');link.href='/lunara-debrief/';link.textContent='Lunara Debrief';item.append(link);nav.append(item);
                    const b=brand.getBoundingClientRect(),n=nav.getBoundingClientRect(),s=document.querySelector('.lunara-header-search').getBoundingClientRect();
                    return {brand:{left:b.left,right:b.right,width:b.width},nav:{left:n.left,right:n.right},search:{left:s.left},width:innerWidth,scroll:document.documentElement.scrollWidth};
                });
                assert.ok(fullMenu.scroll<=width&&Math.abs((fullMenu.nav.left+fullMenu.nav.right)/2-width/2)<=1&&fullMenu.brand.right<=fullMenu.nav.left+1&&fullMenu.nav.right<=fullMenu.search.left+1, `Logo and five-section menu stay centered without collisions at ${width}`);++checks;
            }
            // The Home cover (4.9.0 default): the same bar, 64px on desktop and
            // 56px on phones, search and menu still 44px targets, navigation
            // centered on desktop. The brand is always visible by default so
            // the Homepage keeps a single consistent header logo without a
            // duplicate hero wordmark; removing .is-always-visible (via
            // Customizer toggle) still supports the masthead scroll-reveal mode.
            await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*{box-sizing:border-box}body{margin:0;background:#09151e;color:#f4efe3}main{padding:20px}</style>${fixture.css}</head><body class="home lunara-header-takeover lunara-header-cover">${fixture.cover_html}<main><section class="lunara-home-masthead"><div class="lunara-home-masthead-logo-frame" style="height:100px">The masthead wordmark</div></section><div style="height:3000px">The program</div></main>${scripts?'<script>'+fs.readFileSync(path.join(root,'assets/js/lunara-header.js'),'utf8')+'</script>':''}</body></html>`);
            const coverState = () => page.evaluate(() => {
                const box = selector => { const e=document.querySelector(selector); if(!e) return null; const r=e.getBoundingClientRect(); return {left:r.left,right:r.right,top:r.top,bottom:r.bottom,center:(r.left+r.right)/2,width:r.width,height:r.height}; };
                const brand=document.querySelector('.lunara-header-brand');
                return {scroll:document.documentElement.scrollWidth, brand:box('.lunara-header-brand'), brandVisibility:brand?getComputedStyle(brand).visibility:null, brandOpacity:brand?parseFloat(getComputedStyle(brand).opacity):null, revealed:document.querySelector('.lunara-header').classList.contains('is-brand-revealed'), header:box('.lunara-header'), nav:box('.lunara-header-nav'), search:box('.lunara-header-search'), menu:box('.lunara-header-burger'), bodyPad:parseFloat(getComputedStyle(document.body).paddingTop)};
            });
            const cover = await coverState();
            assert.ok(cover.scroll<=width && cover.brand!==null && cover.brandVisibility==='visible' && cover.brandOpacity===1 && cover.search.width>=44 && cover.search.height>=44, `Cover header: the brand is visible by default at the top of the page, search keeps its target at ${width}, JS ${scripts}`); ++checks;
            if (scripts) {
                const bar = width<=1020 ? 56 : 64;
                assert.ok(cover.header.height>=bar && cover.header.height<=bar+1 && cover.bodyPad===bar, `Cover header is a ${bar}px bar and the page starts under it at ${width}`); ++checks;
                if (width<=1020) {
                    assert.ok(cover.menu.width>=44 && cover.menu.height>=44, `Cover menu keeps its target at ${width}`); ++checks;
                    assert.ok(cover.search.right<=cover.brand.left+1 && cover.brand.right<=cover.menu.left+1, `Cover mobile brand stays clear of search and menu at ${width}`); ++checks;
                } else {
                    assert.ok(Math.abs(cover.nav.center-width/2)<=1 && cover.brand.right<=cover.nav.left+1 && cover.nav.right<=cover.search.left+1, `Cover desktop brand and centered navigation stay clear of each other at ${width}`); ++checks;
                }
                // Opt-out mode: removing .is-always-visible restores hidden-at-top + desktop scroll-reveal.
                await page.evaluate(() => {
                    const b = document.querySelector('.lunara-header-brand');
                    if (b) b.classList.remove('is-always-visible');
                });
                const hiddenTop = await coverState();
                assert.ok(hiddenTop.brandVisibility==='hidden' && !hiddenTop.revealed, `Cover brand waits hidden when always-visible is toggled off at ${width}`); ++checks;
                await page.evaluate(() => window.scrollTo(0, 800));
                await page.waitForFunction(() => document.querySelector('.lunara-header').classList.contains('is-brand-revealed'), null, {timeout: 2000}).catch(() => {});
                const down = await coverState();
                if (width>1020) {
                    assert.ok(down.revealed && down.brandVisibility==='visible' && down.brandOpacity===1, `Cover brand returns once the masthead wordmark scrolls under the bar at ${width}`); ++checks;
                    assert.ok(down.brand.height<=bar && down.brand.top>=down.header.top-1 && down.brand.bottom<=down.header.bottom+1 && down.brand.right<=down.nav.left+1 && Math.abs(down.nav.center-width/2)<=1, `The returned brand fits the ${bar}px bar and clears the centered navigation at ${width}`); ++checks;
                    await page.evaluate(() => window.scrollTo(0, 0));
                    await page.waitForFunction(() => !document.querySelector('.lunara-header').classList.contains('is-brand-revealed'), null, {timeout: 2000}).catch(() => {});
                    const back = await coverState();
                    assert.ok(!back.revealed && back.brandVisibility==='hidden', `Cover brand hides again when the masthead wordmark is back on screen at ${width}`); ++checks;
                } else {
                    assert.ok(down.brandVisibility==='hidden', `On phones the cover brand stays hidden while the header scrolls away when always-visible is off at ${width}`); ++checks;
                }
            }
            if(process.env.LUNARA_HEADER_ARTIFACTS) {
                fs.mkdirSync(process.env.LUNARA_HEADER_ARTIFACTS,{recursive:true});
                await page.screenshot({path:path.join(process.env.LUNARA_HEADER_ARTIFACTS,`header-${width}-${scripts?'js':'no-js'}.png`),fullPage:true});
            }
            await context.close();
        }
        console.log(`Header browser runtime passed: ${checks} checks.`);
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
