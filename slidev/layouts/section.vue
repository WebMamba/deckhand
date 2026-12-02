<script setup lang="ts">
// Part opener. Write `# Part 1` (rendered as a handwritten note) then `## Title`.
</script>

<template>
  <div class="slidev-layout section">
    <div class="body"><slot /></div>
  </div>
</template>

<style scoped>
.section { display: flex; flex-direction: column; justify-content: center; height: 100%; position: relative; }
.body { position: relative; z-index: 1; }
.section :deep(h1) {
  font-family: var(--f-hand); font-weight: 700; font-size: 2.6rem; letter-spacing: 0;
  color: var(--accent); margin-bottom: 0.2rem; transform: rotate(-2deg); transform-origin: left;
}
/* A lone `# Title` (no part number) gets the big heading style */
.section :deep(h1:last-child) { font-family: var(--f-head); font-weight: 800; font-size: 3.6rem; color: var(--ink); transform: none; letter-spacing: -0.03em; }
.section :deep(h2) { font-family: var(--f-head); font-weight: 800; font-size: 3.6rem; line-height: 1.05; letter-spacing: -0.03em; color: var(--ink); max-width: 14em; }
</style>
