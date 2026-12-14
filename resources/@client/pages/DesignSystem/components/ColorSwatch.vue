<script setup lang="ts">
import { computed } from "vue";
import type { Rgb } from "../tokenColors";

const props = defineProps<{ rgb: Rgb | null; hex: string; alpha?: string | null }>();

const fill = computed(() => {
  if (!props.rgb) return undefined;

  const [red, green, blue] = props.rgb;
  return props.alpha ? `rgb(${red} ${green} ${blue} / ${props.alpha})` : `rgb(${red} ${green} ${blue})`;
});
</script>

<template>
  <div class="min-w-0">
    <div class="h-10 rounded-md border border-line" :style="{ backgroundColor: fill }" />
    <p class="mt-1 truncate font-mono text-caption">
      {{ hex }}<template v-if="alpha"> / {{ alpha }}</template>
    </p>
  </div>
</template>
