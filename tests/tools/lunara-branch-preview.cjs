'use strict';
// Serves the live pages on http://localhost, with the files of a plugin branch if there is a folder,
// so that a change can be used on the real content before its release. It only reads from the site.
//   node tests/tools/lunara-branch-preview.cjs [folder of the plugin] [port]
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');

const site = 'https://lunarafilm.com';
// Temporary: the walls of stills in the live pages, with the files of this branch.
const theme = path.resolve(__dirname, '../..');
const drawn = JSON.parse(require('node:zlib').brotliDecompressSync(fs.readFileSync(path.join(theme, 'look/walls.json.br'))));
const whole = (html, at) => {
    const tag = /^<([a-z]+)/.exec(html.slice(at))[1];
    let deep = 0;
    for (const one of html.slice(at).matchAll(new RegExp(`<(/?)${tag}\\b`, 'g'))) if (!(deep += one[1] ? -1 : 1)) return at + one.index + tag.length + 3;
    throw new Error('This page has another frame.');
};
const swap = (page, { part, head, scripts, title, styles }, address) => {
    if (styles) { // The Theme of this branch has small CSS for these pages. The live page still has the wide files.
        const before = page;
        page = page.replace(/<style id=['"]lunara-(?:block-canvas|base|shell)-inline-css['"][^>]*>[\s\S]*?<\/style>\s*/g, '')
            .replace(/<link rel='stylesheet' id='lunara-(?:shell|editorial-cinema)-css'[^>]*>\s*/g, '')
            .replace(/<link rel='stylesheet' id='lunara-style-css'[^>]*>/, () => styles[0])
            .replace(/<style id=['"]lunara-granular-tokens-inline-css['"][^>]*>[\s\S]*?<\/style>/, tag => tag + styles[1])
            .replace(/<link rel='stylesheet' id='lunara-public-guardrails-css'[^>]*>/, () => styles[2]);
        if (!styles.every(tag => page.includes(tag))) throw new Error('This page has other styles: ' + before.length);
    }
    const door = page.search(/<section id="oscars-doors"/), main = /<main id="main"[^>]*>/.exec(page);
    if (!main || (address === '/oscars/' && door < 0)) throw new Error('This page has another frame.');
    const html = address === '/oscars/' ? page.slice(0, whole(page, door)) + part + page.slice(whole(page, door)) : page.slice(0, main.index + main[0].length) + part + page.slice(page.lastIndexOf('</main>'));
    const more = scripts.filter(tag => !page.includes(/lunara-[\w-]+\.js/.exec(tag)[0]));
    return html.replace(/<script type="speculationrules">[\s\S]*?<\/script>/g, '').replace(/<title>[^<]*/, () => '<title>' + title)
        .replace('</head>', () => head.join('\n') + '</head>').replace(/<\/body>(?![\s\S]*<\/body>)/, () => more.join('\n') + '</body>');
};
const types = { css: 'text/css', js: 'text/javascript', svg: 'image/svg+xml', png: 'image/png', webp: 'image/webp', woff2: 'font/woff2', json: 'application/json' };

/** Runs in the page. It asks for small scripts, and sends back what they return. */
function listen() {
    if (window !== top) return;
    let born = performance.timeOrigin, busy = false;
    const things = [];
    const give = value => value instanceof Node ? { thing: things.push(value) - 1 } : value;
    const take = value => value && typeof value === 'object' && 'thing' in value ? things[value.thing] : value;
    const work = async () => {
        for (busy = true; ;) {
            const answer = await fetch('/lunara-job?born=' + born, { cache: 'no-store' }).catch(() => null);
            if (!answer) { await new Promise(done => setTimeout(done, 500)); continue; }
            if (answer.status === 410) { busy = false; return; } // A newer page is open.
            if (answer.status !== 200) continue;
            const job = await answer.json(), report = { id: job.id };
            try { report.value = give(await new Function(job.script).apply(null, job.args.map(take))); } catch (error) { report.error = String(error.message || error); }
            await fetch('/lunara-job', { method: 'POST', body: JSON.stringify(report) }).catch(() => {});
        }
    };
    work();
    // A way back can show this page again as it was. Then it is the newest one.
    addEventListener('pageshow', event => {
        if (!event.persisted) return;
        born = performance.timeOrigin + performance.now();
        if (!busy) work();
    });
}

/** `run(script, ...arguments)` runs a script in the newest open page, for a browser that no driver can reach. */
function switchboard() {
    const calls = new Map();
    let line = [], newest = 0, page = null, count = 0;
    const pass = () => { if (page && line.length) { page.writeHead(200, { 'content-type': 'application/json', 'cache-control': 'no-store' }); page.end(JSON.stringify(line.shift())); page = null; } };
    const hangUp = response => { if (page === response) { page = null; response.writeHead(204).end(); } };
    return {
        run: (script, ...args) => new Promise((done, fail) => {
            const id = ++count;
            const timer = setTimeout(() => { calls.delete(id); line = line.filter(job => job.id !== id); fail(new Error('The page did not answer: ' + script.slice(0, 80))); }, 15000);
            calls.set(id, report => { clearTimeout(timer); calls.delete(id); if ('error' in report) fail(new Error(report.error)); else done(report.value); });
            line.push({ id, script, args });
            pass();
        }),
        async take(request, response, born) {
            if (request.method === 'POST') {
                const report = JSON.parse(Buffer.concat(await request.toArray()).toString('utf8'));
                response.writeHead(204).end();
                if (calls.has(report.id)) calls.get(report.id)(report);
                return;
            }
            if (born < newest) { response.writeHead(410).end(); return; }
            // The page before this one took its last job with it.
            if (born > newest) for (const [id, report] of calls) if (!line.some(job => job.id === id)) report({ id, error: 'The page has changed.' });
            newest = born;
            if (page) hangUp(page);
            page = response;
            response.on('close', () => { if (page === response) page = null; });
            setTimeout(hangUp, 20000, response).unref();
            pass();
        }
    };
}

function preview(plugin, port = 8080) {
    const here = `http://localhost:${port}`;
    const assets = plugin && path.resolve(plugin, 'assets');
    const board = switchboard();
    const files = new Map(); // The site gives each file once, also when a tour opens many pages.
    const send = (response, { status, type, body }) => {
        response.writeHead(status, { 'content-type': type, 'cache-control': /html|json/.test(type) ? 'no-cache' : 'max-age=600' });
        response.end(body);
    };
    return new Promise(ready => {
        const server = http.createServer(async (request, response) => {
            try {
                const url = new URL(request.url, site);
                if (url.pathname === '/lunara-job') { await board.take(request, response, Number(url.searchParams.get('born'))); return; }
                const own = assets && decodeURIComponent(url.pathname).match(/\/plugins\/academy-awards-table-optimized\/assets\/(.+)$/);
                const file = own && path.join(assets, own[1]);
                if (file && file.startsWith(assets + path.sep) && fs.existsSync(file)) {
                    response.writeHead(200, { 'content-type': types[file.split('.').pop()] || 'application/octet-stream', 'cache-control': 'no-store' });
                    response.end(fs.readFileSync(file));
                    return;
                }
                const ours = decodeURIComponent(url.pathname).match(/\/themes\/[^/]+\/(assets\/.+|style\.css)$/), list = url.pathname.match(/\/uploads\/lunara-frames\/([\w.-]+)$/);
                const mine = ours ? path.join(theme, ours[1]) : list ? path.join(theme, 'look/files', list[1]) : '';
                if (mine && mine.startsWith(theme + path.sep) && fs.existsSync(mine)) {
                    send(response, { status: 200, type: types[mine.split('.').pop()] || 'application/octet-stream', body: fs.readFileSync(mine) });
                    return;
                }
                if (request.method !== 'GET') { response.writeHead(405).end(); return; }
                if (files.has(url.href)) { send(response, files.get(url.href)); return; }
                const answer = await fetch(url, { headers: { accept: request.headers.accept || '*/*', 'user-agent': 'Lunara branch preview' }, signal: AbortSignal.timeout(60000) });
                const type = answer.headers.get('content-type') || 'application/octet-stream';
                let body = Buffer.from(await answer.arrayBuffer());
                const wall = drawn[url.pathname + (url.searchParams.has('q') ? '?q=' + url.searchParams.get('q') : '')];
                if (/html/.test(type) && wall) body = swap(body.toString('utf8'), wall, url.pathname);
                if (/html|css|javascript|json/.test(type)) body = body.toString('utf8').replaceAll(site, here).replaceAll(site.replaceAll('/', '\\/'), here.replaceAll('/', '\\/'));
                if (/html/.test(type)) body = body.replace(/<head[^>]*>/, tag => `${tag}<script>(${listen})()</script>`);
                const page = { status: answer.status, type, body };
                if (answer.ok && !/html|json/.test(type)) files.set(url.href, page);
                send(response, page);
            } catch (error) {
                if (!response.headersSent) response.writeHead(502, { 'content-type': 'text/plain' });
                response.end(String(error.message));
            }
        });
        server.listen(port, () => ready({ url: here, run: board.run, close: () => { server.closeAllConnections(); server.close(); } }));
    });
}

module.exports = { preview };
if (require.main === module) preview(process.argv[2], Number(process.argv[3]) || 8080).then(({ url }) => console.log(`${url}/oscars/`));
