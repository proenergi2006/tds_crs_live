<template>
  <section aria-label="Ringkasan customer" class="bg-surface shadow-sm border border-line rounded-xl overflow-hidden">
    <div v-if="!hideHeader" class="px-5 py-4">
      <h2 class="min-w-0 text-section-title !text-ink break-words">
        {{ title }}
      </h2>
      <p v-if="subtitle" class="mt-1 text-body-lg !text-ink-secondary">Bagian dari: {{ subtitle }}</p>
    </div>

    <slot name="meta" />

    <slot name="notice" />

    <div class="overflow-x-auto" :class="!hideHeader || $slots.meta || $slots.notice ? 'border-line border-t' : ''">
      <slot name="tabs" />
    </div>
  </section>
</template>

<script setup lang="ts">
withDefaults(defineProps<{ title?: string; subtitle?: string | null; hideHeader?: boolean }>(), {
  title: "",
  subtitle: null,
  hideHeader: false,
});
</script>
