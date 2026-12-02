// PROTOTYPE, throw away. Does Slidev run in the visitor's browser with Vivari?
// Plays Deckhand's server: serves the Slidev template, owns slides.md, and pushes each
// write to the page over SSE, the way an AG-UI state delta would.
// Run: node server.mjs, then open http://localhost:8130
import { createServer } from 'node:http';
import { readFile, readdir, writeFile, stat } from 'node:fs/promises';
import { join, extname, relative } from 'node:path';

const here = import.meta.dirname;
const template = join(here, '../../slidev');
const slides = join(here, 'slides.md'); // PROTOTYPE, wipe me
const NOT_COPIED = new Set(['node_modules', 'dist', '.slidev', '.gitignore', 'slides.md', 'themes.json', 'package-lock.json']);
const types = { '.html': 'text/html', '.js': 'text/javascript', '.mjs': 'text/javascript', '.wasm': 'application/wasm', '.json': 'application/json' };
const clients = new Set();

async function tree(dir) {
    const out = {};
    for (const name of await readdir(dir)) {
        if (dir === template && NOT_COPIED.has(name)) continue;
        const path = join(dir, name);
        out[name] = (await stat(path)).isDirectory()
            ? { directory: await tree(path) }
            : { file: { contents: await readFile(path, 'utf8') } };
    }
    return out;
}

async function deck() {
    const files = await tree(template);
    const pkg = JSON.parse(files['package.json'].file.contents);
    delete pkg.devDependencies['playwright-chromium']; // no Chromium in a tab
    files['package.json'].file.contents = JSON.stringify(pkg, null, 2);
    files['slides.md'] = { file: { contents: await readFile(slides, 'utf8') } };
    return files;
}

const isolation = {
    'Cross-Origin-Opener-Policy': 'same-origin',
    'Cross-Origin-Embedder-Policy': 'require-corp',
    'Cross-Origin-Resource-Policy': 'same-origin',
};

createServer(async (req, res) => {
    const url = new URL(req.url, 'http://x');
    res.on('finish', () => console.log(res.statusCode, req.method, url.pathname));
    try {
        if (url.pathname === '/deck.json') {
            res.writeHead(200, { ...isolation, 'Content-Type': 'application/json' });
            return res.end(JSON.stringify(await deck()));
        }
        if (url.pathname === '/events') {
            res.writeHead(200, { ...isolation, 'Content-Type': 'text/event-stream', 'Cache-Control': 'no-cache' });
            clients.add(res);
            return req.on('close', () => clients.delete(res));
        }
        if (url.pathname === '/edit' && req.method === 'POST') {
            // What a Deckhand tool does: write slides.md, then the page hears about it.
            const marker = url.searchParams.get('marker');
            // Retitles the first slide, the one on screen, so the change shows without navigating.
            const contents = (await readFile(slides, 'utf8')).replace(/^# .*$/m, `# ${marker}`);
            await writeFile(slides, contents);
            const event = `data: ${JSON.stringify({ path: 'slides.md', contents, writtenAt: Date.now() })}\n\n`;
            for (const client of clients) client.write(event);
            res.writeHead(204, isolation);
            return res.end();
        }
        if (url.pathname.startsWith('/vendor/')) {
            // The npm/pnpm builds Vivari runs in-VM aren't in the npm package: borrowed
            // from Vivari's own Studio, served same-origin as COEP demands.
            const upstream = await fetch('https://vivari.run/studio' + url.pathname);
            console.log('vendor', url.pathname, upstream.status, upstream.headers.get('content-type'));
            if (!upstream.ok) throw new Error('no vendor file');
            const body = Buffer.from(await upstream.arrayBuffer());
            res.writeHead(200, { ...isolation, 'Content-Type': 'application/octet-stream' });
            return res.end(body);
        }
        let path = url.pathname === '/' ? '/index.html' : url.pathname;
        if (path === '/sw.js') path = '/node_modules/@vivari/core/dist/assets/sw.js';
        // The SDK loads its workers from the site's root.
        if (path.startsWith('/assets/')) path = '/node_modules/@vivari/core/dist' + path;
        const file = join(here, path);
        if (relative(here, file).startsWith('..')) throw new Error('out');
        let body = await readFile(file);
        if (path.endsWith('/sw.js')) {
            // Vivari bug: modules imported from /@fs/ are let through to the network, to
            // protect Vivari's own Studio. Slidev serves its client from /@fs/, so Vue and
            // App.vue escaped the VM. No Studio here: the rule is turned off.
            body = body.toString().replace('function referrerIsOwnDevModule(referrer) {', 'function referrerIsOwnDevModule(referrer) {\n  return false;');
        }
        res.writeHead(200, { ...isolation, 'Content-Type': types[extname(file)] ?? 'application/octet-stream', 'Service-Worker-Allowed': '/' });
        res.end(body);
    } catch {
        if (!res.headersSent) res.writeHead(404, isolation);
        res.end();
    }
}).listen(8130, () => console.log('http://localhost:8130'));
