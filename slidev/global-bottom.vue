<script setup lang="ts">
// The progress bar: a track at the bottom of every slide, with a traveller moving right as
// the talk advances (first slide → last slide). Deckhand sets it in the headmatter
// (`themeConfig.progress`): the track — a line, a dot per slide, or none — and the
// traveller — a dot, or an emoji, mirrored when it faces left.
import { computed } from 'vue'
import { configs, useNav } from '@slidev/client'

const { currentPage, total } = useNav()
const progress = computed(() => (total.value > 1 ? (currentPage.value - 1) / (total.value - 1) : 0))

// Decks written before the line and the dot may still say "waves" or "boat".
const FORMER: Record<string, string> = { waves: 'line', boat: 'dot' }
const TRACKS = ['line', 'dots', 'none']
const settings = computed(() => configs.themeConfig?.progress ?? {})
const track = computed(() => {
  const value = FORMER[settings.value.track] ?? settings.value.track
  return TRACKS.includes(value) ? value : 'line'
})
const traveller = computed(() => {
  const value = typeof settings.value.traveller === 'string' && settings.value.traveller !== '' ? settings.value.traveller : 'dot'
  return FORMER[value] ?? value
})
const flip = computed(() => settings.value.flip === true)
</script>

<template>
  <div v-if="track !== 'none'" class="progress" :class="`track-${track}`">
    <div v-if="track === 'line'" class="line">
      <div class="line-done" :style="{ width: `${progress * 100}%` }" />
    </div>

    <div v-else class="dots">
      <span
        v-for="page in total" :key="page" class="dot" :class="{ done: page <= currentPage }"
        :style="{ left: `${3 + (total > 1 ? (page - 1) / (total - 1) : 0) * 94}%` }"
      />
    </div>

    <div class="traveller" :style="{ left: `${3 + progress * 94}%` }">
      <span v-if="traveller === 'dot'" class="marker" />
      <span v-else class="emoji" :class="{ flip }">{{ traveller }}</span>
    </div>
  </div>
</template>

<style scoped>
.progress { position: absolute; left: 0; right: 0; bottom: 0; height: 52px; pointer-events: none; z-index: 10; }

.line { position: absolute; left: 3%; width: 94%; bottom: 18px; height: 3px; border-radius: 3px; background: var(--line); }
.line-done { height: 100%; border-radius: 3px; background: var(--accent); transition: width 0.9s ease; }

.dots { position: absolute; inset: auto 0 15px 0; height: 7px; }
.dot { position: absolute; width: 7px; height: 7px; border-radius: 999px; border: 1.5px solid var(--pencil); opacity: 0.7; transform: translateX(-50%); transition: background 0.4s, border-color 0.4s; }
.dot.done { background: var(--accent); border-color: var(--accent); opacity: 1; }

.traveller {
  position: absolute; bottom: 22px; width: 40px; height: 35px;
  display: grid; place-items: end center;
  transform: translateX(-50%);
  transition: left 0.9s ease;
}
.marker {
  width: 13px; height: 13px; margin-bottom: -9px; border-radius: 999px;
  background: var(--accent); box-shadow: 0 0 0 4px var(--accent-soft);
}
.emoji { font-size: 26px; line-height: 1; transform-origin: 50% 90%; animation: bob 3.2s ease-in-out infinite; }
.emoji.flip { animation-name: bob-flipped; }
@keyframes bob {
  0%, 100% { transform: rotate(-3deg) translateY(0); }
  50% { transform: rotate(3deg) translateY(-2px); }
}
@keyframes bob-flipped {
  0%, 100% { transform: scaleX(-1) rotate(-3deg) translateY(0); }
  50% { transform: scaleX(-1) rotate(3deg) translateY(-2px); }
}
@media (prefers-reduced-motion: reduce) {
  .traveller, .line-done { transition: none; }
  .emoji { animation: none; }
  .emoji.flip { transform: scaleX(-1); }
}
</style>
