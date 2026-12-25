'use strict';
// Serves the live pages on http://localhost, with the files of a plugin branch if there is a folder,
// so that a change can be used on the real content before its release. It only reads from the site.
//   node tests/tools/lunara-branch-preview.cjs [folder of the plugin] [port]
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');

const site = 'https://lunarafilm.com';
// Temporary: the new ceremony pages in the live frame, with the files of the branch of the plugin.
const drawn = JSON.parse(require('node:zlib').brotliDecompressSync(fs.readFileSync(path.resolve(__dirname, '../../look/ceremony.json.br'))));
const swap = (page, { main, head }) => {
    const start = page.indexOf('<div class="aat-container aat-hub-page">'), end = page.lastIndexOf('</main>'), files = site + '/wp-content/plugins/academy-awards-table-optimized/assets/';
    if (start < 0 || end < start) throw new Error('This page has another frame.');
    page = page.slice(0, start) + main + page.slice(end);
    const sheet = name => `<link rel="stylesheet" href="${files}css/${name}.css">`;
    for (const id of ['aat-hub-styles', 'lunara-oscars-theme', 'aat-ceremony-dossier', 'aat-hub-polish']) page = page.replace(new RegExp(`<link rel='stylesheet' id='${id}-css'[^>]*>`), '');
    return page.replace(/<link rel='stylesheet' id='aat-styles-css'[^>]*>/, () => sheet('ledger-live') + sheet('ledger-ceremony'))
        .replace(/<script[^>]*ceremony-dossier\.js[^>]*><\/script>/, '')
        .replace(/<script type="speculationrules">[\s\S]*?<\/script>/g, '')
        .replace('</head>', () => `${head}</head>`)
        .replace('</body>', () => `<script defer src="${files}js/ledger-atlas.js"></script><script defer src="${files}js/ledger-ceremony.js"></script></body>`)
        // The live site refuses many pictures at one time, and the image server does not.
        .replace(/https:(\\?\/\\?\/)lunarafilm\.com(\\?\/)(wp-content\\?\/uploads\\?\/[^"' ]+?\?(?:w|resize|fit)=)/g, 'https:$1i0.wp.com$2lunarafilm.com$2$3');
};
const types = { css: 'text/css', js: 'text/javascript', svg: 'image/svg+xml', png: 'image/png', webp: 'image/webp', woff2: 'font/woff2' };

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
                if (request.method !== 'GET') { response.writeHead(405).end(); return; }
                if (files.has(url.href)) { send(response, files.get(url.href)); return; }
                const answer = await fetch(url, { headers: { accept: request.headers.accept || '*/*', 'user-agent': 'Lunara branch preview' }, signal: AbortSignal.timeout(60000) });
                const type = answer.headers.get('content-type') || 'application/octet-stream';
                let body = Buffer.from(await answer.arrayBuffer());
                if (/html/.test(type) && drawn[url.pathname]) body = swap(body.toString('utf8'), drawn[url.pathname]);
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
