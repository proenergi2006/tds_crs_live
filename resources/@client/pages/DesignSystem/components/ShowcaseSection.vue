<script setup lang="ts">
withDefaults(defineProps<{ id: string; title: string; source: string; usage?: number }>(), { usage: undefined });
</script>

<template>
  <section
    :id="id"
    class="mb-5 scroll-mt-20 rounded-lg border border-slate-200 bg-white shadow-sm dark:border-darkmode-400 dark:bg-darkmode-600"
  >
    <header class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-4 py-3.5 dark:border-darkmode-400">
      <h2 class="text-section-title text-primary dark:text-slate-200">{{ title }}</h2>
      <span
        class="rounded border border-slate-200 px-1.5 py-0.5 font-mono text-caption text-slate-500 dark:border-darkmode-400"
      >
        {{ source }}
      </span>
      <span
        v-if="usage !== undefined"
        class="rounded border border-slate-200 px-1.5 py-0.5 text-caption text-slate-500 dark:border-darkmode-400"
      >
        {{ usage }} pemakai
      </span>
    </header>

    <div class="p-4">
      <slot />

      <details v-if="$slots.props" class="mt-3">
        <summary class="cursor-pointer text-caption text-primary dark:text-slate-300">Props</summary>
        <div class="mt-2">
          <slot name="props" />
        </div>
      </details>
    </div>
  </section>
</template>
