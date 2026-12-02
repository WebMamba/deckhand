# PROTOTYPE verdict: Slidev in the visitor's tab, with WebContainers

**Question.** The same as [../vivari-slidev](../vivari-slidev/VERDICT.md), with StackBlitz's
WebContainers (`@webcontainer/api` 1.6.4) instead of Vivari: can Deckhand's Slidev project
run in the tab, and how does it compare?

**Answer: not reached.** The container works, but the deck's `npm install` never finished,
so the first slide and the edit latency were not measured.

Measured on 2026-12-01, the app's browser pane (Chromium), partly hidden during the runs:

| Step | WebContainers | Vivari |
|---|---|---|
| Boot | 0.6–1.2 s (4 s the very first time, runtime download) | 0.2 s |
| `node`, `npm -v`, registry fetch | all fine | fine |
| `npm install vue`, empty folder | 13 s | — |
| `npm install @slidev/cli@53`, empty folder | **3 min 28 s** | — |
| `npm install` of the deck (`@slidev/cli` + `@slidev/theme-default`) | **never finished** (killed after 8 min 30, twice; also stuck after 4 min and 2 min) | 2 min 35 s |
| First slide, edit latency | not reached | 49 s, 100–150 ms |

With `--loglevel silly`, npm stops after `logfile done cleaning log files`, before resolving
a single package, and prints nothing more. Not found: why the deck's folder blocks it while
an empty folder doesn't. Leads, untried: install with `--prefix` elsewhere and link; pnpm;
StackBlitz's own Slidev starter (sli.dev/new) to see what it does differently.

Run it: `node server.mjs`, then http://localhost:8131 (`webcontainer-prototype` in the root
`launch.json`); `?diagnose` runs the small checks instead of the install.

## What it taught anyway

- **Integration is simpler than Vivari's.** No Service Worker or npm build to host, the
  preview is served from StackBlitz's own origin. The flip side: the page cannot read the
  preview, so the prototype mounts a probe (`setup/main.ts`) that reports the slide's text
  with `postMessage`. Deckhand's `global-top.vue` bridge already works that way.
- **The code runs on StackBlitz's infrastructure as much as in the tab** (runtime and
  preview origin are theirs), under a licence that is free only for non-commercial use.
- **npm is slower than in Vivari** on the one comparable measure (`@slidev/cli` alone,
  3 min 28 s, against 2 min 35 s for the whole deck in Vivari).

## Verdict between the two

Vivari is the only one that showed the deck in the tab. WebContainers brings no speed gain
on what could be measured, and blocked on the deck's install. Either way, the first visit
is dominated by Slidev's 600+ packages: the next lever is the size and preparation of the
snapshot, whatever the runtime.
