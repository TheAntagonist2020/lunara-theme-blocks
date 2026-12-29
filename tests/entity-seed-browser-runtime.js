'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs'), path = require('node:path');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright-core');
const root = path.resolve(__dirname, '..');
const seed = execFileSync('php', [path.join(__dirname, 'image-delivery-runtime.php'), '--entity-seed'], { encoding: 'utf8' });
const css = fs.readFileSync(path.join(root, 'style.css'), 'utf8');
const properties = {
    '.lunara-entity-grid': ['display','gridTemplateColumns','gap','marginTop'],
    '.lunara-entity-hero-inner': ['position','zIndex','display','gap','alignItems','padding'],
    '.lunara-entity-hero-poster': ['flexBasis','aspectRatio','overflow','width'],
    '.lunara-entity-body > section': ['marginTop'],
    '.lunara-entity-awards': ['padding','borderTopWidth','borderTopColor','borderRadius'],
    '.lunara-entity-award': ['display','flexWrap','alignItems','gap','padding'],
    '.lunara-entity-award-state': ['marginLeft','padding'],
    '.has-still': ['maxWidth','paddingLeft'],
    '.has-still .lunara-entity-still': ['position','left','top','right','height','overflow'],
    '.has-still .lunara-entity-still img': ['width','height','objectFit','scale'],
    '.has-still .lunara-entity-hero-inner': ['flexDirection','alignItems','gap','minHeight','maxWidth','paddingTop','paddingLeft'],
    '.has-still .lunara-entity-hero-poster': ['width','height','marginTop'],
    '.has-still .lunara-entity-hero-copy': ['maxWidth'],
    '.has-light': ['maxWidth','paddingLeft'],
    '.has-light .lunara-entity-light': ['position','left','top','right','bottom','overflow'],
    '.has-light .lunara-entity-hero-inner': ['flexDirection','maxWidth','paddingTop','paddingBottom','paddingLeft'],
    '.has-light .lunara-entity-hero-poster': ['width','height','marginTop'],
};
const markup = '<main style="width:100%"><div class="lunara-entity-hero-inner"><div class="lunara-entity-hero-poster"></div></div><div class="lunara-entity-body"><div></div><section class="lunara-entity-awards"><div class="lunara-entity-award"><span class="lunara-entity-award-state" style="width:100px">Won</span></div></section></div><div class="lunara-entity-grid"><div>Film</div><div>Person</div></div></main>';
const inLight = '<div class="lunara-entity-page has-light"><header class="lunara-entity-hero"><div class="lunara-entity-light"><img alt=""></div><div class="lunara-entity-hero-inner"><div class="lunara-entity-hero-poster"></div><div class="lunara-entity-hero-copy">A film</div></div></header></div>';
const withStill = '<div class="lunara-entity-page has-still"><header class="lunara-entity-hero"><div class="lunara-entity-still"><img alt=""></div><div class="lunara-entity-hero-inner"><div class="lunara-entity-hero-poster"></div><div class="lunara-entity-hero-copy">A film</div></div></header></div>';
(async () => {
    const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe','/usr/bin/google-chrome'].find(fs.existsSync);
    const browser = await chromium.launch({ headless: true, executablePath });
    try {
        for (const [width, height] of [[320, 1000], [390, 1000], [768, 1000], [900, 600], [1440, 1000]]) {
            const page = await browser.newPage({ viewport: { width, height } });
            await page.setContent('<style>*{box-sizing:border-box}body{margin:0}</style>' + seed + markup + withStill + inLight);
            const measure = () => page.evaluate(properties => Object.fromEntries(Object.entries(properties).map(([selector, props]) => {
                const css = getComputedStyle(document.querySelector(selector));
                return [selector, Object.fromEntries(props.map(prop => [prop, css[prop]]))];
            })), properties);
            const initial = await measure();
            // Remove the seed to test the final stylesheet's own declarations.
            await page.locator('#lunara-entity-geometry-css').evaluate(el => el.remove());
            await page.addStyleTag({ content: css });
            assert.deepEqual(await measure(), initial, `Dossier seed and final geometry agree at ${width}px`);
            assert.equal(initial['.lunara-entity-awards'].borderRadius, '0px', 'First paint is square too');
            await page.close();
        }
    } finally { await browser.close(); }
    console.log('Entity seed/final computed geometry: five viewport sizes passed.');
})().catch(error => { console.error(error); process.exit(1); });

