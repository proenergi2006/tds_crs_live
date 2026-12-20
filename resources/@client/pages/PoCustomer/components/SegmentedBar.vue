<template>
  <div class="flex w-full overflow-hidden rounded-full bg-muted" :class="size === 'sm' ? 'h-1.5' : 'h-2.5'">
    <div
      class="h-full transition-[width] duration-200"
      :class="SOLID_CLASS[tone]"
      :style="{ width: `${baseWidth}%` }"
    ></div>
    <div
      class="h-full transition-[width] duration-200"
      :class="FADED_CLASS[tone]"
      :style="{ width: `${pendingWidth}%` }"
    ></div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

const props = withDefaults(defineProps<{ total: number; base: number; pending?: number; size?: "sm" | "md" }>(), {
  pending: 0,
  size: "md",
});

const EPSILON = 0.005;

const baseWidth = computed(() => (props.total > 0 ? Math.min(100, (props.base / props.total) * 100) : 0));
const pendingWidth = computed(() =>
  props.total > 0 ? Math.max(0, Math.min(100 - baseWidth.value, (props.pending / props.total) * 100)) : 0,
);

const tone = computed<"primary" | "success" | "warning">(() => {
  const used = props.base + props.pending;
  if (props.total > 0 && used > props.total + EPSILON) return "warning";
  if (props.total > 0 && Math.abs(used - props.total) <= EPSILON) return "success";
  return "primary";
});

const SOLID_CLASS = { primary: "bg-primary", success: "bg-success", warning: "bg-warning" };
const FADED_CLASS = { primary: "bg-primary/40", success: "bg-success/40", warning: "bg-warning/40" };
</script>
