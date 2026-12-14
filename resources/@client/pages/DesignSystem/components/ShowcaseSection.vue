<script setup lang="ts">
withDefaults(defineProps<{ id: string; title: string; source: string; usage?: number }>(), { usage: undefined });
</script>

<template>
  <section :id="id" class="mb-5 scroll-mt-20 rounded-lg border border-line bg-surface shadow-sm">
    <header class="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3.5">
      <h2 class="text-section-title text-primary-text">{{ title }}</h2>
      <span class="rounded border border-line px-1.5 py-0.5 font-mono text-caption">
        {{ source }}
      </span>
      <span v-if="usage !== undefined" class="rounded border border-line px-1.5 py-0.5 text-caption">
        {{ usage }} pemakai
      </span>
    </header>

    <div class="p-4">
      <slot />

      <details v-if="$slots.props" class="mt-3">
        <summary class="cursor-pointer text-caption text-primary-text">Props</summary>
        <div class="mt-2">
          <slot name="props" />
        </div>
      </details>
    </div>
  </section>
</template>
