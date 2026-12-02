<script setup lang="ts">
// Deckhand's bridge: Slidev runs in an iframe of the Symfony page, which hosts the chat.
// It tells the page which slide is shown, goes where the page asks, and hands ⌘K back
// to the page (keys typed in the iframe never reach it otherwise). It also applies the
// deck theme of the headmatter (`themeConfig`), which style.css keys on: a built-in one by
// name, or the speaker's own — its colours become CSS variables, its fonts are loaded.
import { onMounted, onUnmounted, watch, watchEffect } from 'vue'
import { configs, useNav } from '@slidev/client'

const { currentPage, total, go } = useNav()
const parentWindow = window.parent !== window ? window.parent : null

function tell(type: string, payload: object = {}) {
  parentWindow?.postMessage({ source: 'deckhand-slidev', type, ...payload }, '*')
}

function onMessage(event: MessageEvent) {
  if (event.source !== parentWindow || event.data?.source !== 'deckhand-page') return
  if (event.data.type === 'go' && Number.isInteger(event.data.page)) go(event.data.page)
}

function onKeydown(event: KeyboardEvent) {
  if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault()
    tell('toggle-chat')
  }
}

const CUSTOM_VARS = { background: '--night', text: '--ink', muted: '--pencil', accent: '--accent', glow: '--glow' }

watchEffect(() => {
  const theme = configs.themeConfig ?? {}
  const root = document.documentElement
  const custom = theme.colors && typeof theme.colors === 'object'

  // "ocean" was the default before "night": same palette, without the night sky.
  root.dataset.deckTheme = custom ? 'custom' : (!theme.deck || theme.deck === 'ocean' ? 'night' : theme.deck)
  root.toggleAttribute('data-deck-stars', custom && theme.stars === true)
  for (const [key, cssVar] of Object.entries(CUSTOM_VARS)) {
    const value = custom ? theme.colors[key] : undefined
    if (value) root.style.setProperty(cssVar, value)
    else root.style.removeProperty(cssVar)
  }

  const heading = custom ? theme.fonts?.heading : undefined
  const body = custom ? theme.fonts?.body : undefined
  for (const [cssVar, font] of [['--f-head', heading], ['--f-body', body]]) {
    if (font) root.style.setProperty(cssVar, `'${font}', system-ui, sans-serif`)
    else root.style.removeProperty(cssVar)
  }
  loadFonts([heading, body].filter(Boolean))
})

/**
 * The speaker's fonts, from Google Fonts: a stylesheet each. Google refuses the whole
 * request when a family lacks a weight asked for, so a refused one asks for its defaults.
 */
function loadFonts(families: string[]) {
  const wanted = new Set(families)
  document.querySelectorAll<HTMLLinkElement>('link[data-deck-font]').forEach((link) => {
    if (!wanted.delete(link.dataset.deckFont!)) link.remove()
  })
  for (const family of wanted) {
    const name = encodeURIComponent(family).replaceAll('%20', '+')
    const link = Object.assign(document.createElement('link'), { rel: 'stylesheet', href: `https://fonts.googleapis.com/css2?family=${name}:wght@400;700&display=swap` })
    link.dataset.deckFont = family
    link.onerror = () => { link.onerror = null; link.href = `https://fonts.googleapis.com/css2?family=${name}&display=swap` }
    document.head.appendChild(link)
  }
}

watch([currentPage, total], () => tell('page', { page: currentPage.value, total: total.value }))

// Slidev keeps each slide's module by its position. When the deck shrinks, then grows
// again (a new talk starts on an emptied deck, a slide is removed then one added), the
// positions that come back are new to the server, which announces nothing, while this
// page still has the old slides cached at those addresses: it would show them until
// reloaded. So it reloads as soon as the deck shrinks, on the nearest page that exists.
watch(total, (now, before) => {
  if (now >= before) return
  const page = Math.max(1, Math.min(currentPage.value, now))
  location.replace(`${location.pathname.replace(/\/\d+$/, '')}/${page}${location.search}`)
})

onMounted(() => {
  window.addEventListener('message', onMessage)
  window.addEventListener('keydown', onKeydown)
  tell('page', { page: currentPage.value, total: total.value })
})
onUnmounted(() => {
  window.removeEventListener('message', onMessage)
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template><span hidden /></template>
