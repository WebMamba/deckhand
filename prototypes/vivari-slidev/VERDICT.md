# PROTOTYPE verdict: Slidev in the visitor's tab, with Vivari

**Question.** Can Deckhand's Slidev project (`@slidev/cli` 53) run entirely in the visitor's
browser with [Vivari](https://github.com/maitrungduc1410/vivari) (`@vivari/core` 1.3.8, MIT),
and follow slides.md as the server writes it?

**Answer: yes, it works.** Edits are faster than with Slidev on the host. The first visit is
the weak point.

Measured on 2026-12-01, local Chrome (the app's browser pane), Apple Silicon:

| Step | Time |
|---|---|
| `Vivari.boot()`, clean storage | 0.2 s |
| `npm install` in the tab (671 packages, pane in background) | ~2 min 35 s |
| `node_modules` snapshot | 110 MB (gzip) |
| Restore that snapshot instead of installing | ~20 s |
| Slidev answering after the restore | +18 s (38 s) |
| First slide on screen | **49 s** |
| Server writes slides.md → change on screen (SSE + `fs.writeFile` + Vite HMR) | **100–150 ms** |
| Browser storage per visitor (VFS + snapshot) | ~600 MB |

Run it: `node server.mjs`, then open http://localhost:8130 (`vivari-prototype` in the root
`launch.json`). "Forget the snapshot" makes it run `npm install` again.

## What it took

- **Self-host two things the npm package doesn't ship.** The preview Service Worker
  (`/sw.js`, from the package) and npm itself (`/vendor/npm-pack.bin`, borrowed here from
  vivari.run/studio). The workers are loaded from `/assets/`.
- **COOP/COEP on the page** (`same-origin` / `require-corp`). Google Fonts loaded fine.
- **A Vivari bug, patched in the served `sw.js`.** The Service Worker lets through to the
  network anything imported by a module served from `/@fs/`, to protect Vivari's own Studio.
  Slidev serves its client from `/@fs/`, so Vue and `App.vue` escaped the VM and 404ed.
  Worth reporting upstream.
- **`routerMode: hash` in the headmatter.** Slidev routes from `location.pathname`, which
  is `/preview/3030/…`. `--base /preview/3030/` with Vivari's keep-prefix mode doubles the
  prefix in dev mode. Hash routing sidesteps both.

## What would stop us

1. **A slow first visit.** 49 s with a warm snapshot, and the snapshot (110 MB) still has
   to be downloaded once. Trimming the dependencies, or snapshotting Vite's optimised deps
   too, would be the next things to try.
2. **Persistent storage that grows.** Vivari keeps its VFS in OPFS. Over a few runs it
   reached 1.2 GB, and the boot slowed from 0.2 s to over 60 s (timeout). Deckhand would
   have to clear or cap it itself.
3. **A young dependency.** Created in July 2026, a single maintainer, the keep-prefix and
   other knobs only on `vivari.internal` (outside semver), and a bug hit within an hour.
4. **Not measured:** the tab's RAM (the API isn't available in the pane), Firefox and
   Safari, the PDF export (needs `window.print()` on Slidev's export page instead of
   Playwright).

## For Deckhand

What goes where: the agent and slides.md stay on the server (ADR 0001). The page receives
each write (an AG-UI state delta or a frontend tool) and writes it into the VM. The server
runs no Slidev at all, so the cost per visitor is static files, which scales.
