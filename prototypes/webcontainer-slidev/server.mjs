// PROTOTYPE, throw away. Does Slidev run in the visitor's browser with WebContainers,
// and how does it compare with Vivari (../vivari-slidev)?
// Plays Deckhand's server: serves the Slidev template, owns slides.md, and pushes each
// write to the page over SSE, the way an AG-UI state delta would.
// Run: node server.mjs, then open http://localhost:8131
import { createServer } from 'node:http';
import { readFile, readdir, writeFile, stat, appendFile } from 'node:fs/promises';
import { join, extname, relative } from 'node:path';

const here = import.meta.dirname;
const template = join(here, '../../slidev');
const slides = join(here, 'slides.md'); // PROTOTYPE, wipe me
const NOT_COPIED = new Set(['node_modules', 'dist', '.slidev', '.gitignore', 'slides.md', 'themes.json', 'package-lock.json']);
const types = { '.html': 'text/html', '.js': 'text/javascript', '.mjs': 'text/javascript', '.json': 'application/json' };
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

async function deck(withLock) {
    const files = await tree(template);
    if (withLock) {
        // The lockfile spares npm resolving 670 packages one by one, the slow part in a tab.
        // package.json stays as locked (playwright-chromium included); the page skips its download.
        files['package-lock.json'] = { file: { contents: await readFile(join(template, 'package-lock.json'), 'utf8') } };
        files['slides.md'] = { file: { contents: await readFile(slides, 'utf8') } };
        files.setup.directory['main.ts'] = { file: { contents: await readFile(join(here, 'probe.ts'), 'utf8') } };
        return files;
    }
    const pkg = JSON.parse(files['package.json'].file.contents);
    delete pkg.devDependencies['playwright-chromium']; // no Chromium in a tab
    files['package.json'].file.contents = JSON.stringify(pkg, null, 2);
    files['slides.md'] = { file: { contents: await readFile(slides, 'utf8') } };
    // The preview is on a StackBlitz origin: the page can't read it, so the deck tells it
    // what the slide shows.
    files.setup.directory['main.ts'] = { file: { contents: await readFile(join(here, 'probe.ts'), 'utf8') } };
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
            const body = JSON.stringify(await deck(url.searchParams.has('lock')));
            res.writeHead(200, { ...isolation, 'Content-Type': 'application/json' });
            return res.end(body);
        }
        if (url.pathname === '/report' && req.method === 'POST') {
            // The page's log, so a long run can be followed without watching the tab.
            let line = '';
            for await (const chunk of req) line += chunk;
            await appendFile(join(here, 'report.log'), `${new Date().toISOString()} ${line}\n`);
            res.writeHead(204, isolation);
            return res.end();
        }
        if (url.pathname === '/events') {
            res.writeHead(200, { ...isolation, 'Content-Type': 'text/event-stream', 'Cache-Control': 'no-cache' });
            clients.add(res);
            return req.on('close', () => clients.delete(res));
        }
        if (url.pathname === '/edit' && req.method === 'POST') {
            // What a Deckhand tool does: write slides.md, then the page hears about it.
            // Retitles the first slide, the one on screen, so the change shows without navigating.
            const marker = url.searchParams.get('marker');
            const contents = (await readFile(slides, 'utf8')).replace(/^# .*$/m, `# ${marker}`);
            await writeFile(slides, contents);
            const event = `data: ${JSON.stringify({ path: 'slides.md', contents, writtenAt: Date.now() })}\n\n`;
            for (const client of clients) client.write(event);
            res.writeHead(204, isolation);
            return res.end();
        }
        const path = url.pathname === '/' ? '/index.html' : url.pathname;
        const file = join(here, path);
        if (relative(here, file).startsWith('..')) throw new Error('out');
        const body = await readFile(file);
        res.writeHead(200, { ...isolation, 'Content-Type': types[extname(file)] ?? 'application/octet-stream' });
        res.end(body);
    } catch {
        if (!res.headersSent) res.writeHead(404, isolation);
        res.end();
    }
}).listen(8131, () => console.log('http://localhost:8131'));
