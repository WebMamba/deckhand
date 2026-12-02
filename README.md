# Deckhand

An agent that builds your conference slides with you.

![Deckhand: the slides in the background, the chat on the right with the plan to approve](docs/images/deckhand.jpg)

Your slides fill the screen, and a chat floats on top of them. Tell the agent what you want
to talk about: it asks a few questions, proposes a plan, then writes the slides while you
watch. The result is a real [Slidev](https://sli.dev) presentation.

## Install

You need PHP 8.4+, [Composer](https://getcomposer.org), Node 20.12+, the
[Symfony CLI](https://symfony.com/download) and an
[Anthropic API key](https://console.anthropic.com). Using the agent is billed to that key.

```bash
git clone https://github.com/WebMamba/deckhand.git
cd deckhand
composer install
npm --prefix slidev install
cp slidev/slides.example.md slidev/slides.md
echo 'ANTHROPIC_API_KEY=your-key' > .env.local
symfony serve
```

Open the address it prints. `symfony serve` also starts Slidev (port 3031, which must be
free) and builds the CSS.

## Use it

1. **Give it a subject.** With no slides yet, Deckhand asks what you want to talk about.
2. **Answer its questions**: audience, length, goal. Click a suggestion or type your own.
3. **Pick a look**, or choose "My own theme": a few more questions, then a preview to keep
   or adjust.
4. **Edit the plan**, then click "Write it".
5. **Watch the slides appear**, and ask for changes: "make it lighter", "on this slide, talk
   about retries instead".
6. **Download the PDF** with the ⬇ button. If the browser it needs is missing:
   `npm --prefix slidev exec playwright install chromium`.

⌘K (or Ctrl+K) shows or hides the chat. 📌 stops the slides from following the agent.

## How it works

```
 You ── chat ──▶ Symfony + agent ── writes ──▶ slidev/slides.md
                                                     │
 You ◀──────── slides, updated live ◀── Slidev ◀─────┘
```

- **One file holds the talk:** `slidev/slides.md`. You can edit it by hand too; the agent
  reads your version the next time you talk to it.
- **The agent acts through tools**, in [`src/Ai/Tool`](src/Ai/Tool): add a slide, change the
  theme, propose a plan… Its instructions are in
  [`config/packages/ai.yaml`](config/packages/ai.yaml).
- **It stops when it needs you.** Questions, the plan and deletions pause the agent until
  you answer. In AG-UI this is called an *interrupt*.
- **It can change the rest of the Slidev project** (components, layouts, styles, config)
  without asking, but its tools cannot touch packages or files outside `slidev/`.
- **The chat and the agent talk over [AG-UI](https://docs.ag-ui.com)**, with
  [ag-ui-php](https://github.com/WebMamba/ag-ui-php) and Symfony AI.

Run Deckhand on your own computer only. It has no login, everyone would share one deck, and
the config files the agent writes run as code on the machine.

## Go further

```bash
php bin/console tailwind:build   # once, if you haven't started the app yet
php bin/phpunit                  # the tests: no API key needed
```

The project's words are in [CONTEXT.md](CONTEXT.md), its decisions in [docs/adr](docs/adr).
Two experiments that run Slidev inside the browser are in [prototypes](prototypes).

Slidev 53 can show old slides when a deck shrinks, then grows again:
`slidev/vite.config.ts` and `slidev/global-top.vue` work around it.
