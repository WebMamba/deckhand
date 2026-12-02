<script setup lang="ts">
// Title slide: the talk's title and a line about it, large, on the left.
</script>

<template>
  <div class="slidev-layout cover">
    <div class="text"><slot /></div>
  </div>
</template>

<style scoped>
.cover { display: flex; flex-direction: column; justify-content: center; height: 100%; }
.text { max-width: 70%; }
</style>
