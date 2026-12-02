# Deckhand — glossary

- **Deck**: the talk being written. The AG-UI shared state, and the content of `slidev/slides.md`.
- **Slide**: one page of the deck: an `id` (`s4`), a Slidev **layout**, and its Markdown.
- **Page**: a slide's position in Slidev, from 1. Ids are stable, pages are not.
- **Headmatter**: the deck's settings (theme, title, fonts), in the first slide's frontmatter.
- **Speaker**: the person writing the talk with Deckhand.
- **Outline**: the plan of a new talk, proposed before any slide is written (an interrupt). The speaker may edit it in its card (title, length, parts) before accepting it.
- **New talk**: the way into an empty deck: Deckhand asks what the talk is about, then a few **questions** (audience, length, goal) in cards with suggested answers, lets the speaker **pick a look** among the themes, or design their own (a few more questions, then a preview to keep), and shows the outline; accepting it writes the slides.
- **Following**: Slidev showing each slide the agent touches during a run; **pinned** turns it off.
- **Pill**: the chat folded while the agent writes, saying what it is doing.
- **Theme**: the deck's look. A built-in one (night, paper, dawn, terminal, minimal) or one the speaker made.
- **Custom theme**: four colours (background, text, muted, accent), an optional glow, two Google Fonts, stars or not; kept in the **theme library** (`slidev/themes.json`) for the next decks.
- **Progress bar**: the bar at the bottom of every slide: a **track** (line, dots, none) and a **traveller** (a dot, or an emoji) moving right as the talk advances. Kept in `themeConfig.progress`, so it outlives a change of theme.
- **Slidev project**: the `slidev/` folder Symfony writes and Slidev serves: the deck's `slides.md` and everything Slidev reads around it (components, layouts, styles, `setup/` files, config). The agent's file tools can change all of it but its dependencies (`node_modules/`, `package.json`, lockfile) and the deck's own files (`slides.md`, `themes.json`), which only the deck tools write. _Avoid_: workspace, sandbox, folder.
