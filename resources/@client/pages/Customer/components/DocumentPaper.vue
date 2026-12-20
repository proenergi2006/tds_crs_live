<template>
  <CardSection :title="title" class="min-w-0">
    <template #action>
      <span
        :class="
          twMerge(
            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-caption font-medium',
            status === 'draft' ? 'bg-warning-subtle text-warning-text' : 'bg-muted text-ink-secondary',
          )
        "
      >
        <span :class="twMerge('h-1.5 w-1.5 rounded-full', status === 'draft' ? 'bg-warning' : 'bg-success')" />
        {{ status === "draft" ? "Draft · belum tersimpan" : "Sesuai data tersimpan" }}
      </span>
    </template>

    <div ref="containerRef" class="min-w-0 overflow-x-auto rounded-lg bg-muted p-3">
      <div class="mx-auto" :style="{ width: `${PAPER_WIDTH * scale}px`, height: `${contentHeight * scale}px` }">
        <div
          ref="sheetRef"
          :class="twMerge('bg-surface shadow-sm', showRing && 'ring-2 ring-warning/70')"
          :style="{ width: `${PAPER_WIDTH}px`, transform: `scale(${scale})`, transformOrigin: 'top left' }"
        >
          <div v-if="loading" class="h-[1123px] animate-pulse bg-muted" />
          <slot v-else />
        </div>
      </div>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from "vue";

import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { twMerge } from "@/utils/tw-merge";

const props = withDefaults(defineProps<{ status: "saved" | "draft"; loading?: boolean; title?: string }>(), {
  loading: false,
  title: "Preview Dokumen",
});

const PAPER_WIDTH = 794;
const MAX_SCALE = 1;

const containerRef = ref<HTMLElement | null>(null);
const sheetRef = ref<HTMLElement | null>(null);
const containerWidth = ref(0);
const contentHeight = ref(0);

let containerObserver: ResizeObserver | null = null;
let sheetObserver: ResizeObserver | null = null;

const scale = computed(() => {
  if (containerWidth.value <= 0) return 1;
  return Math.min(containerWidth.value / PAPER_WIDTH, MAX_SCALE);
});

const showRing = computed(() => props.status === "draft");

onMounted(() => {
  if (containerRef.value) {
    containerObserver = new ResizeObserver((entries) => {
      const element = entries[0]?.target as HTMLElement | undefined;
      if (!element) return;
      const style = getComputedStyle(element);
      const padding = parseFloat(style.paddingLeft) + parseFloat(style.paddingRight);
      containerWidth.value = element.clientWidth - padding;
    });
    containerObserver.observe(containerRef.value);
  }

  if (sheetRef.value) {
    sheetObserver = new ResizeObserver((entries) => {
      contentHeight.value = (entries[0]?.target as HTMLElement | undefined)?.offsetHeight ?? 0;
    });
    sheetObserver.observe(sheetRef.value);
  }
});

onBeforeUnmount(() => {
  containerObserver?.disconnect();
  sheetObserver?.disconnect();
});
</script>
