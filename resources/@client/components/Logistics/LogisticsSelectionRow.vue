<template>
  <button
    type="button"
    role="checkbox"
    :aria-checked="selected"
    :aria-label="ariaLabel || resolvedLabel"
    :disabled="disabled"
    :title="title"
    class="flex w-full min-h-11 rounded-md border text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus/20 disabled:cursor-not-allowed"
    :class="[
      $slots.default ? 'items-start gap-3 p-3.5' : 'items-center justify-between gap-3 px-3 py-2',
      disabled
        ? 'border-line bg-subtle text-ink-disabled opacity-75'
        : selected
          ? 'border-primary-border bg-primary-subtle text-primary-text'
          : 'border-line bg-subtle text-ink hover:bg-muted/60',
    ]"
    @click="emit('toggle')"
  >
    <template v-if="$slots.default">
      <span
        aria-hidden="true"
        class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-sm border transition-colors"
        :class="
          selected
            ? 'border-primary bg-primary text-ink-on-solid'
            : 'border-line-input bg-surface text-transparent'
        "
      >
        <Lucide v-if="selected" icon="Check" class="h-3.5 w-3.5" />
      </span>

      <span class="block min-w-0 flex-1">
        <slot />
      </span>
    </template>

    <template v-else>
      <span class="flex min-w-0 flex-1 items-center gap-2.5">
        <span
          aria-hidden="true"
          class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-sm border transition-colors"
          :class="
            selected
              ? 'border-primary bg-primary text-ink-on-solid'
              : 'border-line-input bg-surface text-transparent'
          "
        >
          <Lucide v-if="selected" icon="Check" class="h-3.5 w-3.5" />
        </span>
        <span class="truncate text-body-strong" :class="selected && !disabled ? '!text-primary-text' : ''">
          {{ resolvedLabel }}
        </span>
      </span>

      <span
        v-if="caption"
        class="shrink-0 font-mono text-caption"
        :class="selected && !disabled ? '!text-primary-text' : ''"
      >
        {{ caption }}
      </span>
    </template>
  </button>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";

const props = withDefaults(
  defineProps<{
    selected: boolean;
    label?: string;
    selectedLabel?: string;
    caption?: string;
    disabled?: boolean;
    title?: string;
    ariaLabel?: string;
  }>(),
  {
    label: "",
    selectedLabel: "",
    caption: "",
    disabled: false,
    title: undefined,
    ariaLabel: undefined,
  },
);

const emit = defineEmits<{ (e: "toggle"): void }>();

const resolvedLabel = computed(() =>
  props.selected && props.selectedLabel ? props.selectedLabel : props.label,
);
</script>
