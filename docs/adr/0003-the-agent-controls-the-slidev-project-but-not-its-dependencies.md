# The agent controls the Slidev project, but not its dependencies

Deckhand's agent can list, read, write, edit and delete any file of the Slidev project,
the `slidev/` folder that Symfony writes and Slidev serves, so it can shape more than
slides: components, layouts, styles, the `setup/` files, `vite.config.ts`,
`uno.config.ts`, anything Slidev reads by convention. It does so without asking first,
and nothing outside the folder is reachable: every path is resolved, symlinks included,
and refused if it leads out.

Two kinds of file stay out of the file tools' hands. The dependencies (`node_modules/`,
`package.json`, `package-lock.json`): the agent has no shell to install anything, so
adding a package stays the speaker's gesture. And the deck's own files (`slides.md`,
`themes.json`), readable but written only by the deck tools, because those turn each
change into a STATE_DELTA the chat follows (ADR 0001); a file write would leave the
browser behind until the next run. Slidev's generated folders (`.slidev/`, `dist/`) are
out of reach too.

## Considered Options

- **A confirmation before each write, or before deletions.** Rejected: the speaker sees
  every change live, can undo it in their IDE, and a question per file would drown the
  conversation.
- **A shell in the folder.** Not needed for files, and it would reach beyond the folder.

## Consequences

- `vite.config.ts`, `setup/vite-plugins.ts`, `setup/preparser.ts` and `uno.config.ts` run
  in Node, on the speaker's machine: the agent can run code there. Acceptable while
  Deckhand runs locally for the speaker who drives it (ADR 0002); going public reopens it.
- Some files need Slidev restarted to take effect (`setup/preparser.ts` at least), which
  the agent cannot do: it says so.
- Nothing is versioned: an unwanted change is undone by hand.
