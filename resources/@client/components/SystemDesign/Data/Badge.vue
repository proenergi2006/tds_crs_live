<script setup lang="ts">
type BadgeVariant =
  | "soft-primary"
  | "soft-secondary"
  | "soft-success"
  | "soft-info"
  | "soft-warning"
  | "soft-pending"
  | "soft-danger"
  | "soft-dark"
  | "dark";

type BadgeSize = "md" | "sm";

const props = withDefaults(
  defineProps<{
    variant?: BadgeVariant;
    size?: BadgeSize;
  }>(),
  {
    variant: "soft-secondary",
    size: "md",
  },
);

const SIZE_CLASSES: Record<BadgeSize, string> = {
  md: "px-3 py-1 text-form-label",
  sm: "px-2 py-0.5 text-caption",
};

const VARIANT_CLASSES: Record<BadgeVariant, string> = {
  "soft-primary": "bg-primary-subtle text-primary-text",
  "soft-secondary": "bg-muted text-ink-secondary",
  "soft-success": "bg-success-subtle text-success-text",
  "soft-info": "bg-info-subtle text-info-text",
  "soft-warning": "bg-warning-subtle text-warning-text",
  "soft-pending": "bg-pending-subtle text-pending-text",
  "soft-danger": "bg-danger-subtle text-danger-text",
  "soft-dark": "bg-muted text-ink-secondary",
  dark: "bg-inverse text-ink-inverse",
};
</script>

<template>
  <span class="inline-flex rounded-full" :class="[SIZE_CLASSES[props.size], VARIANT_CLASSES[props.variant]]">
    <slot />
  </span>
</template>
