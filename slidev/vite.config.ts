import { defineConfig } from 'vite'

/**
 * Slidev 53 only refreshes the slides up to the deck's previous length when slides.md
 * changes. A position that disappears, then comes back (a new talk written on an emptied
 * deck, a slide removed then one added), keeps the module it had before: the server shows
 * the old slide there until it restarts. After Slidev's own handling, every slide module
 * is invalidated, so the next request for one reads slides.md again.
 * global-top.vue does the same for an open page, which reloads when the deck shrinks.
 */
export default defineConfig({
  plugins: [{
    name: 'deckhand:slides-that-come-back',
    enforce: 'post',
    handleHotUpdate({ file, server }) {
      if (!file.endsWith('/slides.md')) return
      for (const module of server.moduleGraph.idToModuleMap.values()) {
        if (/slides\.md__slidev_\d+\.(md|frontmatter)$/.test(module.id ?? '')) server.moduleGraph.invalidateModule(module)
      }
    },
  }],
})
