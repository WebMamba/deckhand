# slides.md is the source of truth, not the browser's state

In AG-UI the client owns the shared state and sends it with every run. Deckhand drops it:
the stream route reads the deck from `slidev/slides.md`, runs with an input stripped of
its state, and the run's STATE_SNAPSHOT brings the browser up to date.

The speaker can edit slides.md in their IDE between two runs, and Slidev shows the
edit at once; with the browser's state as the truth, the next write would silently undo
it. Reading the file costs a Markdown parser (`SlidevMarkdown`), and slide ids live in each
slide's frontmatter so they survive edits; slides added by hand get one on the next run.

Consequences: one deck per app (one file, one Slidev process), and an edit made in the IDE
*during* a run may be overwritten by the agent's next write: last write wins. The SDK has
no way yet for a route to declare its state server-owned; the route rebuilds the input.
