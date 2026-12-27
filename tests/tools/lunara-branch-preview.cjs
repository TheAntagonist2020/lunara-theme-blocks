'use strict';
// Serves the live pages on http://localhost, with the files of a plugin branch if there is a folder,
// so that a change can be used on the real content before its release. It only reads from the site.
//   node tests/tools/lunara-branch-preview.cjs [folder of the plugin] [port]
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');

const site = 'https://lunarafilm.com';
// Temporary: the new pages of films and people, with their files.
const drawn = JSON.parse(require('node:zlib').brotliDecompressSync(fs.readFileSync(path.resolve(__dirname, '../../look/pages.json.br'))));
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
        window.lunaraKept = (window.lunaraKept || 0) + 1;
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
                const themed = url.pathname.match(/\/themes\/[^/]+\/(assets\/js\/lunara-page-lifecycle\.js)$/);
                if (themed) { line.themed = (line.themed || 0) + 1; response.writeHead(200, { 'content-type': 'text/javascript', 'cache-control': 'no-store' }); response.end(fs.readFileSync(path.resolve(__dirname, '../..', themed[1]))); return; }
                const mine = decodeURIComponent(url.pathname).match(/\/plugins\/academy-awards-table-optimized\/assets\/(.+)$/);
                if (mine && drawn.files[mine[1]]) { send(response, { status: 200, type: types[mine[1].split('.').pop()], body: drawn.files[mine[1]] }); return; }
                if (url.pathname.startsWith('/late/') && drawn.pages[url.pathname.slice(5)]) {
                    const near = `http://localhost:${port + 1}/`;
                    const body = drawn.pages[url.pathname.slice(5)].replaceAll('https://image.tmdb.org/', near + 'image.tmdb.org/').replaceAll('https:\\/\\/image.tmdb.org\\/', near + 'image.tmdb.org/').replaceAll('https://i0.wp.com/', near + 'i0.wp.com/').replaceAll('https:\\/\\/i0.wp.com\\/', near + 'i0.wp.com/')
                        .replaceAll(site, here).replaceAll(site.replaceAll('/', '\\/'), here.replaceAll('/', '\\/'));
                    send(response, { status: 200, type: 'text/html; charset=UTF-8', body: body.replace(/<head[^>]*>/, tag => `${tag}<script>(${listen})()</script>`) });
                    return;
                }
                if (url.pathname.startsWith('/late/')) {
                    const near = `http://localhost:${port + 1}/`, answer = await fetch(new URL(url.pathname.slice(5), site), { headers: { accept: 'text/html', 'user-agent': 'Lunara branch preview' }, signal: AbortSignal.timeout(60000) });
                    const body = (await answer.text()).replaceAll('https://image.tmdb.org/', near + 'image.tmdb.org/').replaceAll('https://i0.wp.com/', near + 'i0.wp.com/').replaceAll(site + '/wp-content/uploads/', near + 'lunarafilm.com/wp-content/uploads/')
                        .replaceAll(site, here).replaceAll(site.replaceAll('/', '\\/'), here.replaceAll('/', '\\/'));
                    send(response, { status: answer.status, type: 'text/html; charset=UTF-8', body: body.replace(/<head[^>]*>/, tag => `${tag}<script>(${listen})()</script>`) });
                    return;
                }
                if (drawn.pages[url.pathname]) {
                    const body = drawn.pages[url.pathname].replaceAll(site, here).replaceAll(site.replaceAll('/', '\\/'), here.replaceAll('/', '\\/'));
                    send(response, { status: 200, type: 'text/html; charset=UTF-8', body: body.replace(/<head[^>]*>/, tag => `${tag}<script>(${listen})()</script>`) });
                    return;
                }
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
        const line = { hold: '', pass: '', waiting: [], asked: [], go: () => { line.hold = ''; line.waiting.splice(0).forEach(go => go()); } };
        const second = http.createServer(async (request, response) => {
            try {
                const real = 'https:/' + request.url;
                line.asked.push(request.url);
                if (line.hold && ![].concat(line.pass || []).some(one => request.url.includes(one))) {
                    if (line.hold === 'cut') { request.socket.destroy(); return; }
                    await new Promise(go => line.waiting.push(go));
                }
                const answer = await fetch(real, { signal: AbortSignal.timeout(60000) });
                response.writeHead(answer.status, { 'content-type': answer.headers.get('content-type') || 'image/jpeg', 'cache-control': 'no-store' });
                response.end(Buffer.from(await answer.arrayBuffer()));
            } catch (error) { if (!response.headersSent) response.writeHead(502); response.end(); }
        });
        second.listen(port + 1, () => server.listen(port, () => ready({ url: here, line, run: board.run, close: () => { second.closeAllConnections(); second.close(); server.closeAllConnections(); server.close(); } })));
    });
}

module.exports = { preview };
if (require.main === module) preview(process.argv[2], Number(process.argv[3]) || 8080).then(({ url }) => console.log(`${url}/oscars/`));
