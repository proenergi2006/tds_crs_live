<template>
  <section aria-label="Ringkasan customer" class="bg-white shadow-sm border border-slate-200 rounded-xl overflow-hidden">
    <div class="px-5 py-4">
      <h1 class="min-w-0 text-screen-title !text-slate-800 break-words">
        {{ title }}
      </h1>
      <p v-if="subtitle" class="mt-1 text-body-lg !text-slate-500">
        Part of: {{ subtitle }}
      </p>
    </div>

    <slot name="meta" />

    <slot name="notice" />

    <div class="border-slate-200 border-t overflow-x-auto">
      <slot name="tabs" />
    </div>
  </section>
</template>

<script setup lang="ts">
defineProps<{
  title: string
  subtitle?: string | null
}>()
</script>
