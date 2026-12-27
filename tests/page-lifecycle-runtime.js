'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright-core');
const source = fs.readFileSync(path.join(__dirname, '../assets/js/lunara-page-lifecycle.js'), 'utf8');
const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', '/usr/bin/chromium', '/usr/bin/google-chrome'].find(fs.existsSync);
(async () => {
    const browser = await chromium.launch({ headless: true, executablePath });
    try {
        const page = await browser.newPage();
        await page.setContent('<main id="main"><h1>First document</h1></main>');
        await page.addScriptTag({ content: source });
        const result = await page.evaluate(async () => {
            let checks = 0;
            function assert(value, message) { checks++; if (!value) throw Error(message); }
            const tick = () => new Promise(resolve => setTimeout(resolve, 35));
            const app = window.LunaraApp;
            const first = document.querySelector('#main');
            let mounts = 0, disposals = 0, clicks = 0, timers = 0, observations = 0, signals = [];
            const unregister = app.register('resources', (root, context) => {
                mounts++; signals.push(context.signal);
                assert(root === app.current.root, 'Mount sees the current root');
                context.on(window, 'fixture-click', () => clicks++);
                context.timeout(() => timers++, 20);
                context.interval(() => timers++, 20);
                context.frame(() => timers++);
                context.observe({ disconnect() { observations++; } });
                context.cleanup(() => disposals++);
            });
            await app.mount(first); await Promise.resolve();
            assert(mounts === 1, 'Late registration mounts once on the existing document');
            app.register('resources', () => { throw Error('duplicate must not execute'); });
            await app.mount(first);
            assert(mounts === 1, 'Duplicate asset/duplicate mount does not duplicate resources');
            window.dispatchEvent(new Event('fixture-click'));
            assert(clicks === 1, 'Current component receives events');
            await app.destroy('test'); await tick();
            window.dispatchEvent(new Event('fixture-click'));
            assert(signals[0].aborted && clicks === 1, 'Teardown aborts and removes listeners');
            assert(timers === 0, 'Timeout, interval and frame callbacks are canceled');
            assert(observations === 1 && disposals === 1, 'Observer and disposal run once');
            await app.destroy('again');
            assert(disposals === 1, 'Repeated teardown is harmless');
            unregister();

            let resolveMount, asyncCleanup = 0, lateContext, errors = 0;
            window.addEventListener('lunara:page:error', () => errors++);
            const unasync = app.register('async', (_root, context) => {
                lateContext = context;
                return new Promise(resolve => { resolveMount = resolve; });
            });
            const pending = app.mount(first);
            await Promise.resolve();
            await app.destroy();
            resolveMount(async () => { await Promise.resolve(); asyncCleanup++; });
            await pending;
            assert(lateContext.signal.aborted && asyncCleanup === 1, 'A pending asynchronous mount cleans up when it resolves after teardown');
            lateContext.cleanup(async () => { throw Error('expected cleanup failure'); });
            await tick();
            assert(errors === 1, 'Late async cleanup rejection is contained and reported');
            unasync();

            let finishCleanup;
            const stop = app.register('concurrent', () => () => new Promise(resolve => { finishCleanup = resolve; }));
            await app.mount(first);
            const second = document.createElement('main'), third = document.createElement('main');
            const replaceSecond = app.mount(second);
            await Promise.resolve();
            const replaceThird = app.mount(third);
            await replaceThird;
            finishCleanup(); await replaceSecond;
            assert(app.current.root === third, 'A stale asynchronous teardown cannot replace a newer root');
            stop();

            // The way back. A page goes, and an iPhone brings it back at its start.
            const come = () => { window.dispatchEvent(new Event('pageshow')); return window.scrollY; };
            document.body.append(Object.assign(document.createElement('div'), { style: 'height:5000px' }));
            window.scrollTo(0, 300);
            assert(come() === 300, 'A page that shows for the first time stays where it is');
            window.scrollTo(0, 1200);
            window.dispatchEvent(new Event('pagehide'));
            window.scrollTo(0, 0);
            assert(come() === 1200, 'A page that comes back is at the place of the reader before the browser draws it');
            window.scrollTo(0, 0);
            window.dispatchEvent(new Event('pagereveal'));
            assert(window.scrollY === 1200, 'It is there when the change between the pages starts');
            return { checks, asyncCleanup, errors };
        });

        // Lost pictures: a line that brings nothing, and a reader who left while the pictures were still on their way.
        const image = '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="20"/>';
        const markup = '<main id="main"><img src="https://pictures.test/plain.svg">'
            + '<img sizes="100vw" srcset="https://pictures.test/wide.svg 2000w" src="https://pictures.test/small.svg">'
            + '<picture><source media="(min-width: 1px)" srcset="https://pictures.test/phone.svg"><img src="https://pictures.test/large.svg"></picture>'
            + '<img src="https://pictures.test/there.svg"></main>';
        const names = ['plain.svg', 'wide.svg', 'phone.svg', 'there.svg'];
        const lostPictures = async (line, back) => {
            const lost = await browser.newPage();
            let come = false;
            const asked = [];
            await lost.route('https://pictures.test/**', route => {
                const name = route.request().url().split('/').pop();
                asked.push(name);
                if (come || name === 'there.svg') return route.fulfill({ contentType: 'image/svg+xml', body: image });
                return line === 'fails' ? route.abort() : undefined; // An answer that never comes.
            });
            await lost.setContent(markup, { waitUntil: 'commit' });
            await lost.addScriptTag({ content: source });
            const there = () => lost.evaluate(() => Array.from(document.images, img => (img.naturalWidth ? img.currentSrc.split('/').pop() : '')));
            await lost.waitForFunction(fails => document.images[3].naturalWidth && (!fails || Array.from(document.images).every(img => img.complete)), line === 'fails');
            assert.deepEqual(await there(), ['', '', '', 'there.svg'], `A line that ${line}`);
            if (line !== 'fails') await lost.evaluate(() => window.stop()); // What Safari does when the reader leaves.
            const before = asked.length, page = await lost.innerHTML('#main');
            await lost.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: false })));
            assert.equal(asked.length, before, 'A page that shows for the first time asks for nothing');
            come = true;
            await lost.evaluate(back);
            await lost.waitForFunction(() => Array.from(document.images).every(img => img.naturalWidth));
            assert.deepEqual(await there(), names, `Each picture comes back in its right size: ${back}`);
            assert.equal(await lost.innerHTML('#main'), page, 'The page is the same as before');
            assert.equal(asked.filter(name => name === 'there.svg').length, 1, 'A picture that is there is not asked for again');
            await lost.close();
        };
        await lostPictures('fails', () => window.dispatchEvent(new Event('online')));
        await lostPictures('fails', () => document.dispatchEvent(new Event('visibilitychange')));
        await lostPictures('is slow', () => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));
        console.log(JSON.stringify({ test: 'page-lifecycle-runtime', ...result }));
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
