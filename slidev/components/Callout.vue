<template>
  <div class="callout">
    <div v-if="title" class="callout-title">{{ title }}</div>
    <div class="callout-body"><slot /></div>
  </div>
</template>

<script setup lang="ts">
defineProps<{ title?: string }>()
</script>

<style scoped>
.callout {
  border-left: 4px solid var(--accent);
  background: var(--accent-soft);
  border-radius: 0 8px 8px 0;
  padding: 0.9rem 1.25rem;
  margin: 0.75rem 0;
}

.callout-title {
  font-family: var(--f-head, inherit);
  font-weight: 700;
  color: var(--accent);
  font-size: 0.95rem;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  margin-bottom: 0.5rem;
}

.callout-body {
  color: var(--ink);
  font-size: 0.95rem;
  line-height: 1.6;
}

.callout-body :deep(strong),
.callout-body :deep(b) {
  color: var(--accent);
}

.callout-body :deep(code) {
  background: color-mix(in srgb, var(--accent) 18%, transparent);
  color: var(--accent-ink);
  padding: 0.1em 0.35em;
  border-radius: 4px;
  font-size: 0.88em;
}
</style>
