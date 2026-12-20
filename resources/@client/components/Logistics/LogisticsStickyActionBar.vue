<template>
  <div
    role="region"
    :aria-label="ariaLabel"
    class="sticky bottom-0 z-header flex flex-col gap-2.5 rounded-xl border border-line bg-surface px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-md"
  >
    <slot name="top" />

    <slot>
      <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div v-if="$slots.summary || summary || caption" class="min-w-0 flex-1">
          <slot name="summary">
            <div v-if="summary" class="text-body-strong" aria-live="polite">{{ summary }}</div>
            <div v-if="caption" class="text-caption">{{ caption }}</div>
          </slot>
        </div>

        <div
          v-if="$slots.actions"
          class="flex flex-wrap items-center gap-2"
          :class="!$slots.summary && !summary && !caption ? 'w-full justify-end' : 'ml-auto shrink-0'"
        >
          <slot name="actions" />
        </div>
      </div>
    </slot>
  </div>
</template>

<script setup lang="ts">
import { useHideBottomBar } from "@/stores/mobileNav";

useHideBottomBar();

withDefaults(
  defineProps<{
    ariaLabel?: string;
    summary?: string;
    caption?: string;
  }>(),
  {
    ariaLabel: "Aksi",
    summary: "",
    caption: "",
  },
);
</script>
