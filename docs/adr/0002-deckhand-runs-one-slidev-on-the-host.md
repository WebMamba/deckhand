# Deckhand runs one Slidev, on the host

Deckhand keeps a single Slidev dev server, started by `symfony serve`, serving the one
deck in `slidev/slides.md` (ADR 0001). Giving each visitor their own isolated Slidev was
built and measured on 2026-12-01, three ways, and set aside: each one either cost
infrastructure the project doesn't need yet, or made the first slide too slow to show.

A Slidev project is code the server runs (`vite.config.ts`, setup files, addons), so the
question was how to let the agent write more than `slides.md` safely once strangers drive
it. For now the agent doesn't: its tools write `slides.md` only, the speaker runs Deckhand
on their own machine, and nothing here is fit for a public site.

## Considered Options

- **A Docker container per visitor**, the workspace bind-mounted, Slidev and the PDF export
  inside. It worked: edits reloaded live, the container saw nothing of the host. Set aside
  for its weight: an image to build, a daemon, containers to reap and route, 10 to 15 s
  before the first slide (Vite preparing its dependencies in each new container), and a
  long-running Node process per visitor on the server.
- **Slidev in the visitor's tab, with Vivari** (MIT, `@vivari/core` 1.3.8). It worked, and
  costs the server nothing: an edit written by the server showed in 100 to 150 ms. Set
  aside for the first visit: 49 s to the first slide even with a 110 MB `node_modules`
  snapshot, browser storage that grows to gigabytes, and a dependency created in July 2026
  that needed a patched Service Worker to run Slidev at all.
- **Slidev in the visitor's tab, with WebContainers** (StackBlitz, free for non-commercial
  use only). The container ran Node and npm, but installing the deck's dependencies took
  minutes without finishing in our runs, so no slide was shown.

The prototypes and their measurements stay in `prototypes/vivari-slidev` and
`prototypes/webcontainer-slidev` (each with a `VERDICT.md`).

## Consequences

- One deck per app, as ADR 0001 says, and Deckhand stays a local demo.
- Going public, or letting the agent write the rest of the Slidev project, reopens this
  ADR. The leads, in order: Vivari with a smaller, prepared snapshot; WebContainers with a
  lockfile (`npm ci`), untested; a container per visitor with Vite's dependencies prepared
  in the image.
