<script setup lang="ts">
defineProps<{ name: string; swatchClass: string; note?: string }>();
</script>

<template>
  <div class="min-w-0">
    <div :class="['h-12 rounded-md border border-slate-200 dark:border-darkmode-400', swatchClass]" />
    <p class="mt-1 truncate font-mono text-caption">{{ name }}</p>
    <p v-if="note" class="text-caption">{{ note }}</p>
  </div>
</template>
