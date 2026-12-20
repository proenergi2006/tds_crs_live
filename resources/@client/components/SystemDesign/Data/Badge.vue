<script setup lang="ts">
import { computed } from "vue";

import Lucide, { type Icon } from "@/components/Base/Lucide/Lucide.vue";
import type { BadgeSize, BadgeVariant } from "./badge";

const props = withDefaults(defineProps<{ variant?: BadgeVariant; size?: BadgeSize; icon?: Icon; dot?: boolean }>(), {
  variant: "soft-secondary",
  size: "md",
});

const SIZE_CLASSES: Record<BadgeSize, string> = { md: "px-3 py-1 text-form-label", sm: "px-2 py-0.5 text-caption" };

const MARKER_CONTAINER_CLASSES: Record<BadgeSize, string> = { md: "items-center gap-1.5", sm: "items-center gap-1" };

const VARIANT_CLASSES: Record<BadgeVariant, string> = {
  "soft-primary": "bg-primary-subtle text-primary-text ring-primary-border",
  "soft-secondary": "bg-muted text-ink-secondary ring-line",
  "soft-success": "bg-success-subtle text-success-text ring-success-border",
  "soft-info": "bg-info-subtle text-info-text ring-info-border",
  "soft-warning": "bg-warning-subtle text-warning-text ring-warning-border",
  "soft-pending": "bg-pending-subtle text-pending-text ring-pending-border",
  "soft-danger": "bg-danger-subtle text-danger-text ring-danger-border",
  "soft-dark": "bg-muted text-ink-secondary ring-line",
  dark: "bg-inverse text-ink-inverse ring-transparent",
};

const hasMarker = computed(() => Boolean(props.icon) || props.dot);
</script>

<template>
  <span
    class="inline-flex rounded-full ring-1 ring-inset"
    :class="[
      SIZE_CLASSES[props.size],
      VARIANT_CLASSES[props.variant],
      hasMarker && MARKER_CONTAINER_CLASSES[props.size],
    ]"
  >
    <Lucide
      v-if="props.icon"
      :icon="props.icon"
      class="w-3 h-3 shrink-0"
      aria-hidden="true"
    />
    <span v-else-if="props.dot" class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
    <span v-if="hasMarker" class="translate-y-px"><slot /></span>
    <slot v-else />
  </span>
</template>
