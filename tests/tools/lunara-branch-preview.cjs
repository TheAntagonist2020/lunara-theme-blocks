'use strict';
// Serves the live pages on http://localhost with the files of a plugin branch, so that a change
// can be used on the real content before its release. Read only: it passes on GET requests.
//   node tests/tools/lunara-branch-preview.cjs <folder of the plugin> [port]
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');

const site = 'https://lunarafilm.com';
const types = { css: 'text/css', js: 'text/javascript', svg: 'image/svg+xml', png: 'image/png', webp: 'image/webp', woff2: 'font/woff2' };

function preview(plugin, port = 8080) {
    const here = `http://localhost:${port}`;
    const assets = path.resolve(plugin, 'assets');
    return new Promise(ready => {
        const server = http.createServer(async (request, response) => {
            try {
                const url = new URL(request.url, site);
                const own = decodeURIComponent(url.pathname).match(/\/plugins\/academy-awards-table-optimized\/assets\/(.+)$/);
                const file = own && path.join(assets, own[1]);
                if (file && file.startsWith(assets + path.sep) && fs.existsSync(file)) {
                    response.writeHead(200, { 'content-type': types[file.split('.').pop()] || 'application/octet-stream', 'cache-control': 'no-store' });
                    response.end(fs.readFileSync(file));
                    return;
                }
                if (request.method !== 'GET') { response.writeHead(405).end(); return; }
                const answer = await fetch(url, { headers: { accept: request.headers.accept || '*/*', 'user-agent': 'Lunara branch preview' }, signal: AbortSignal.timeout(60000) });
                const type = answer.headers.get('content-type') || 'application/octet-stream';
                let body = Buffer.from(await answer.arrayBuffer());
                if (/html|css|javascript|json/.test(type)) body = body.toString('utf8').replaceAll(site, here).replaceAll(site.replaceAll('/', '\\/'), here.replaceAll('/', '\\/'));
                response.writeHead(answer.status, { 'content-type': type, 'cache-control': 'no-store' });
                response.end(body);
            } catch (error) {
                response.writeHead(502, { 'content-type': 'text/plain' });
                response.end(String(error.message));
            }
        });
        server.listen(port, () => ready({ url: here, close: () => { server.closeAllConnections(); server.close(); } }));
    });
}

module.exports = { preview };
if (require.main === module) preview(process.argv[2], Number(process.argv[3]) || 8080).then(({ url }) => console.log(`${url}/oscars/`));
