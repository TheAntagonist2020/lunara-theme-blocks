'use strict';
// The top of a film page and of a talent page (5.17.1) in the public styles, with JavaScript off:
// the still stands in the light, free above the words on an upright screen and on their right on a wide one,
// and the words stay legible on a white picture. A page without a still has no box for one: it stands in the
// light of its poster (5.20.4), and its words stay legible beside a white poster. The longest word of a title fits.
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const { chromium } = require('playwright-core');
const root = path.resolve(__dirname, '..');
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome'].find(fs.existsSync);
const pages = JSON.parse(execFileSync('php', [path.join(__dirname, 'entity-surfaces-posters-runtime.php'), '--fixture'], { encoding: 'utf8' }));
const css = ['style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-public-guardrails.css'].map(f => fs.readFileSync(path.join(root, f), 'utf8')).join('\n');
const svg = (width, height, color) => 'data:image/svg+xml,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><rect width="${width}" height="${height}" fill="${color}"/></svg>`);
let checks = 0;
const assert = (ok, message, detail) => { checks++; if (!ok) { console.error(JSON.stringify(detail, null, 1)); throw new Error(message); } };
/** The least contrast behind each line of the words, on a white still. `reader` is a page that runs scripts. */
const contrast = async (page, reader) => {
    const parts = await page.evaluate(() => [...document.querySelectorAll('.lunara-entity-hero-copy > *')].map(element => {
        const range = document.createRange();
        range.selectNodeContents(element);
        return { name: element.className, color: getComputedStyle(element).color.match(/[\d.]+/g).slice(0, 3).map(Number), lines: [...range.getClientRects()].map(b => [b.left, b.top + scrollY, b.width, b.height].map(Math.round)).filter(b => b[2] && b[3]) };
    }));
    await page.evaluate(() => { document.querySelector('.lunara-entity-hero-copy').style.visibility = 'hidden'; });
    const shot = (await page.screenshot({ fullPage: true })).toString('base64');
    return reader.evaluate(async ([list, png]) => {
        const image = await createImageBitmap(await (await fetch('data:image/png;base64,' + png)).blob());
        const brush = new OffscreenCanvas(image.width, image.height).getContext('2d');
        brush.drawImage(image, 0, 0);
        const light = color => color.map(v => (v /= 255) <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4).reduce((sum, v, k) => sum + v * [.2126, .7152, .0722][k], 0);
        return list.map(({ name, color, lines }) => {
            let ground = 0;
            for (const box of lines) {
                const data = brush.getImageData(...box).data;
                for (let i = 0; i < data.length; i += 4) ground = Math.max(ground, light([data[i], data[i + 1], data[i + 2]]));
            }
            return { name, ratio: Math.round((light(color) + .05) / (ground + .05) * 10) / 10 };
        });
    }, [parts, shot]);
};
(async () => {
    const browser = await chromium.launch({ headless: true, executablePath });
    try {
        const reader = await browser.newPage();
        const sizes = [[320, 568], [390, 664], [667, 375], [760, 900], [768, 1024], [844, 390], [1024, 1366], [1024, 768], [1280, 720], [1440, 900], [1920, 1080], [3840, 1990]];
        for (const [width, height] of sizes) for (const [name, html] of Object.entries(pages)) {
            const label = `${name}@${width}x${height}`, above = width <= 760 || (width <= 1024 && height > width);
            const page = await browser.newPage({ viewport: { width, height }, javaScriptEnabled: false });
            const body = html.replace(/\ssrcset="[^"]*"/g, '').replace(/(lunara-entity-still"[^>]*><img[^>]*?) src="[^"]*"/, `$1 src="${svg(1920, 1080, '#fff')}"`).replace(/(lunara-entity-light"[^>]*><img) src="[^"]*"/, `$1 src="${svg(80, 120, '#fff')}"`).replace(/ src="https:[^"]*"/g, ` src="${svg(500, 750, '#777')}"`);
            await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*,*::before,*::after{box-sizing:border-box}body{margin:0}</style><style>${css}</style></head><body class="single"><div id="main-container"><main id="main" class="site-main">${body.replace('<div class="lunara-entity-body">', '<div class="lunara-entity-body"><section class="lunara-entity-awards">The Oscar Record</section>')}</main></div></body></html>`, { waitUntil: 'load' });
            const d = await page.evaluate(() => {
                const r = s => { const e = document.querySelector(s); if (!e) return null; const b = e.getBoundingClientRect(); return { left: b.left, right: b.right, top: b.top, bottom: b.bottom, width: b.width, height: b.height }; };
                const words = document.createRange();
                words.selectNodeContents(document.querySelector('.lunara-entity-hero-copy'));
                const lines = [...words.getClientRects()].filter(b => b.width);
                const image = document.querySelector('.lunara-entity-still img');
                const hero = getComputedStyle(document.querySelector('.lunara-entity-hero'));
                let asked = 0, over = 0;
                if (image) {
                    image.getAnimations().forEach(zoom => { zoom.pause(); zoom.currentTime = 0; });
                    const a = image.getBoundingClientRect(), b = image.parentNode.getBoundingClientRect();
                    over = Math.min((b.left - a.left) / b.width, (a.right - b.right) / b.width, (b.top - a.top) / b.height, (a.bottom - b.bottom) / b.height);
                    const [, , length] = image.sizes.split(/,\s*(?![^(]*\))/).map(s => s.match(/^(\(.+\)) (.+)$/) || [s, '', s]).find(([, when]) => !when || matchMedia(when).matches);
                    const ruler = document.body.appendChild(document.createElement('span'));
                    ruler.style.cssText = `position:absolute;visibility:hidden;width:${length}`;
                    asked = ruler.getBoundingClientRect().width;
                    ruler.remove();
                }
                return {
                    scroll: document.documentElement.scrollWidth, still: r('.lunara-entity-still'), light: r('.lunara-entity-light'), top: r('.lunara-entity-hero'), poster: r('.lunara-entity-hero-poster'), section: r('.lunara-entity-awards'), title: r('.lunara-entity-title'),
                    wordsLeft: Math.min(...lines.map(b => b.left)), wordsRight: Math.max(...lines.map(b => b.right)), wordsTop: Math.min(...lines.map(b => b.top)),
                    needs: image ? Math.max(image.offsetWidth, image.offsetHeight * 16 / 9) : 0, asked, over, box: [hero.borderTopWidth, hero.backgroundImage, hero.backgroundColor].join(' '),
                };
            });
            if (process.env.SHOW) console.log(label, JSON.stringify({ still: d.still && [d.still.left, d.still.width, d.still.height].map(Math.round), words: [d.wordsLeft, d.wordsRight, d.wordsTop].map(Math.round), asked: Math.round(d.asked), needs: Math.round(d.needs) }));
            assert(d.scroll <= width, `${label}: no document overflow`, d);
            assert(Math.abs((d.poster || { left: d.wordsLeft }).left - d.section.left) <= 1.5, `${label}: the top starts where the sections below start`, d);
            assert(d.box === '0px none rgba(0, 0, 0, 0)', `${label}: no box stands around the top`, d.box);
            if (['bare', 'poster', 'short', 'words'].includes(name)) {
                assert(!d.still && !!d.poster === (name !== 'words') && !!d.light === !!d.poster, `${label}: no still, no frame`, d);
                if (d.light) {
                    assert(d.light.left === 0 && d.light.right === width && d.light.top <= 1 && Math.abs(d.light.bottom - d.top.bottom) <= 1, `${label}: the light of the poster fills the whole top`, d);
                    assert(d.poster.width >= Math.min(300, Math.max(180, width * .2)), `${label}: the poster is large`, d.poster);
                    for (const { name: part, ratio } of await contrast(page, reader)) assert(ratio >= (/title/.test(part) ? 3 : 4.5), `${label}: ${part} is legible beside a white poster`, ratio);
                }
                if (name === 'short') {
                    const link = await page.evaluate(() => document.querySelector('.lunara-entity-meta a').getBoundingClientRect().height);
                    assert(link >= 43.9, `${label}: the link to the person of the portrait is tall enough for a finger`, link);
                }
            } else {
                assert(Math.abs(d.still.right - width) <= 1 && d.still.top <= 1, `${label}: the still reaches the right edge and the top`, d.still);
                assert(d.over >= .005, `${label}: a thin line at the edge of a still stays outside of the frame`, d.over);
                assert(d.asked >= d.needs * .99 && d.asked <= d.needs * 1.36, `${label}: "sizes" names the width that the still needs`, d);
                if (above) {
                    assert(d.still.left === 0 && d.still.height >= Math.min(200, height * .6) && d.still.height <= height * .75, `${label}: the still has the full width above the words`, d.still);
                    assert(d.wordsTop >= d.still.bottom - 1, `${label}: the words stand below the still`, d);
                    assert(!d.poster || (d.poster.right <= width * .46 && d.poster.top >= d.still.top + d.still.height * .35), `${label}: the poster covers only the lower left part of the still`, d);
                    assert(width < 390 || height < 600 || d.title.top < height, `${label}: the first screen also shows the title`, d);
                } else {
                    assert(d.wordsRight <= d.still.left + d.still.width / 2, `${label}: the words leave the middle of the still free`, d);
                    assert(d.still.width >= width * .54 && d.still.height >= 300, `${label}: the still is large`, d.still);
                    assert(height < 900 || d.still.height >= d.still.width * 9 / 16 * .8, `${label}: a still shows most of its height, so a head at its upper edge stays`, d.still);
                    assert(height < 600 || d.top.height <= height * .75, `${label}: the first screen also shows what follows`, d.top);
                }
                for (const { name: part, ratio } of await contrast(page, reader)) assert(ratio >= (/title/.test(part) ? 3 : 4.5), `${label}: ${part} is legible on a white still`, ratio);
            }
            await page.close();
        }
        // The size of headlines from the Customizer is for a wide screen. The longest word of a title has to fit on a phone in one piece.
        for (const [width, title, pieces] of [[390, 'BlacKkKlansman', 1], [320, 'The Ten Commandments', 1], [320, 'Record...Montgomery', 2]]) {
            const page = await browser.newPage({ viewport: { width, height: 660 } });
            await page.setContent(`<style>*{box-sizing:border-box}body{margin:0}${css}${fs.readFileSync(path.join(root, 'assets/css/lunara-granular-tokens.css'), 'utf8')}</style><body class="lunara-has-granular-tokens" style="--lf-headline-size:50px">${pages.bare.replace(/<img[^>]*>/g, '').replace(/(<h1[^>]*>)[^<]*/, `$1${title}`)}</body>`);
            const words = await page.evaluate(() => {
                const text = document.querySelector('.lunara-entity-title').firstChild;
                return [...text.data.matchAll(/\S+/g)].map(word => { const range = document.createRange(); range.setStart(text, word.index); range.setEnd(text, word.index + word[0].length); const lines = [...range.getClientRects()]; return { pieces: lines.length, right: Math.max(...lines.map(b => b.right)) }; });
            });
            assert(words.every(word => word.right <= width - 8 && word.pieces <= pieces), `${title}@${width}: the title ends on the screen, and no word of it is cut without need`, words);
            await page.close();
        }
        // The lists of all films and all people: the letters on the button of the open list are not as gold as its ground.
        const list = await browser.newPage({ viewport: { width: 390, height: 300 } });
        await list.setContent(`<style>${css}</style><body><nav class="lunara-entity-sort"><a class="is-current" href="#">Newest</a><a href="#">A–Z</a></nav></body>`);
        const [open, other] = await list.evaluate(() => [...document.querySelectorAll('.lunara-entity-sort a')].map(link => {
            const css = getComputedStyle(link), numbers = color => color.match(/[\d.]+/g).map(Number);
            const light = color => color.slice(0, 3).map(v => (v /= 255) <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4).reduce((sum, v, k) => sum + v * [.2126, .7152, .0722][k], 0);
            return { ratio: (light(numbers(css.color)) + .05) / (light(numbers(css.backgroundColor)) + .05), ground: css.backgroundImage + css.backgroundColor };
        }));
        assert(open.ratio >= 4.5 && open.ground.startsWith('none') && open.ground !== other.ground, 'The open list is legible, and it differs from the others', [open, other]);
    } finally { await browser.close(); }
    console.log(`Entity still browser: ${checks} checks passed.`);
})().catch(error => { console.error(error); process.exit(1); });
