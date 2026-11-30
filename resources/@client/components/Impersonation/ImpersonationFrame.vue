<template>
  <div ref="rootRef" class="pointer-events-none absolute inset-0 z-[52] hidden md:block" aria-hidden="true">
    <svg class="h-full w-full overflow-visible" :viewBox="`0 0 ${size.width} ${size.height}`">
      <path
        v-for="(path, index) in paths"
        :key="index"
        data-identity-frame-path
        :d="path"
        pathLength="1"
        fill="none"
        class="stroke-amber-500"
        stroke-width="3"
        stroke-linecap="round"
      />
    </svg>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from "vue";

const STROKE_INSET = 1.5;
const FALLBACK_RADIUS = 12;

const rootRef = ref<HTMLElement | null>(null);
const size = ref({ width: 0, height: 0, radius: FALLBACK_RADIUS });

let resizeObserver: ResizeObserver | null = null;

const paths = computed(() => {
  const { width, height, radius } = size.value;
  if (width <= radius * 2 || height <= radius * 2) return ["", ""];

  const near = STROKE_INSET;
  const right = width - STROKE_INSET;
  const bottom = height - STROKE_INSET;
  const innerRadius = radius - STROKE_INSET;
  const corner = (sweep: 0 | 1, x: number, y: number) => `A${innerRadius} ${innerRadius} 0 0 ${sweep} ${x} ${y}`;
  const start = `M${width - radius} ${near}`;
  const end = `${near} ${height - radius}`;

  return [
    `${start} ${corner(1, right, radius)} L${right} ${height - radius} ${corner(1, width - radius, bottom)} L${radius} ${bottom} ${corner(1, near, height - radius)}`,
    `${start} L${radius} ${near} ${corner(0, near, radius)} L${end}`,
  ];
});

const measure = () => {
  const root = rootRef.value;
  if (!root) return;

  const panelRadius = root.parentElement ? parseFloat(getComputedStyle(root.parentElement).borderTopLeftRadius) : 0;

  size.value = { width: root.offsetWidth, height: root.offsetHeight, radius: panelRadius || FALLBACK_RADIUS };
};

onMounted(() => {
  measure();

  resizeObserver = new ResizeObserver(measure);
  if (rootRef.value) resizeObserver.observe(rootRef.value);
});

onBeforeUnmount(() => {
  resizeObserver?.disconnect();
});
</script>
