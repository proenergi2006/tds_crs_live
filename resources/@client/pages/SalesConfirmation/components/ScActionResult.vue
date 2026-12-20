<template>
  <section
    class="space-y-1 p-4 border rounded-lg"
    aria-live="polite"
    :class="tone === 'danger' ? 'border-danger-border bg-danger-subtle' : 'border-success-border bg-success-subtle'"
  >
    <div class="text-overline" :class="tone === 'danger' ? '!text-danger-text' : '!text-success-text'">{{ title }}</div>
    <div class="text-body-strong">{{ message }}</div>
    <div v-if="detail" class="text-caption">{{ detail }}</div>
  </section>
</template>

<script setup lang="ts">
defineProps<{ tone: "success" | "danger"; title: string; message: string; detail?: string }>();
</script>
