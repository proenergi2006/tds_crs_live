<template>
  <div
    class="my-[9px] h-[38px] max-md:h-12 w-fit min-w-0 max-w-full rounded-full border border-line bg-muted p-[3px]">
    <div ref="scroller"
      class="flex h-full items-center gap-1 overflow-x-auto scrollbar-hidden [scrollbar-width:none]"
      :style="fadeStyle" @scroll.passive="updateFade">
      <button v-for="tab in tabs" :key="tab.value" type="button" :aria-pressed="tab.value === modelValue"
        :class="tabClass(tab.value === modelValue)" @click="$emit('update:modelValue', tab.value)">
        <span :data-label="tab.label"
          class="inline-flex flex-col items-center after:invisible after:h-0 after:overflow-hidden after:font-semibold after:content-[attr(data-label)]">{{ tab.label }}</span>
        <span v-if="tab.count !== undefined" :class="badgeClass(tab.value === modelValue)">{{ tab.count }}</span>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts" generic="T extends string">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";

import { twMerge } from "@/utils/tw-merge";

const props = defineProps<{
  modelValue: T;
  tabs: { value: T; label: string; count?: number }[];
}>();

defineEmits<{
  (e: "update:modelValue", value: T): void;
}>();

const FADE_WIDTH = "20px";
const EDGE_TOLERANCE = 1;

const scroller = ref<HTMLElement | null>(null);
const canScrollStart = ref(false);
const canScrollEnd = ref(false);

let resizeObserver: ResizeObserver | null = null;

const fadeStyle = computed(() => {
  if (!canScrollStart.value && !canScrollEnd.value) return undefined;

  const start = canScrollStart.value ? FADE_WIDTH : "0px";
  const end = canScrollEnd.value ? FADE_WIDTH : "0px";
  const mask = `linear-gradient(to right, transparent 0, black ${start}, black calc(100% - ${end}), transparent 100%)`;

  return { maskImage: mask, WebkitMaskImage: mask };
});

function updateFade() {
  const el = scroller.value;
  if (!el) return;

  canScrollStart.value = el.scrollLeft > EDGE_TOLERANCE;
  canScrollEnd.value = el.scrollLeft + el.clientWidth < el.scrollWidth - EDGE_TOLERANCE;
}

function scrollActiveTabIntoView() {
  const el = scroller.value;
  const active = el?.querySelector<HTMLElement>('[aria-pressed="true"]');
  if (!el || !active) return;

  const target = active.offsetLeft - (el.clientWidth - active.offsetWidth) / 2;
  const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  el.scrollTo({ left: Math.max(target, 0), behavior: prefersReducedMotion ? "auto" : "smooth" });
}

watch(
  [() => props.modelValue, () => props.tabs.length],
  async () => {
    await nextTick();
    scrollActiveTabIntoView();
    updateFade();
  },
);

onMounted(() => {
  scrollActiveTabIntoView();
  updateFade();

  if (scroller.value && typeof ResizeObserver !== "undefined") {
    resizeObserver = new ResizeObserver(updateFade);
    resizeObserver.observe(scroller.value);
  }
});

onBeforeUnmount(() => resizeObserver?.disconnect());

function tabClass(isActive: boolean): string {
  return twMerge(
    "inline-flex h-[30px] max-md:h-10 shrink-0 items-center gap-2 whitespace-nowrap rounded-full px-4 normal-case transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus/30",
    isActive
      ? "bg-primary text-caption font-semibold !text-ink-on-solid"
      : "text-caption text-ink-tertiary hover:bg-surface/70 hover:text-ink-secondary",
  );
}

function badgeClass(isActive: boolean): string {
  return twMerge(
    "num-micro inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5",
    isActive ? "bg-ink-on-solid/20 !text-ink-on-solid" : "bg-line/70 !text-ink-tertiary",
  );
}
</script>
