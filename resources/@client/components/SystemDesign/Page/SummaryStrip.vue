<template>
  <div
    class="grid grid-cols-2 bg-line shadow-sm border border-line rounded-xl overflow-hidden md:[grid-template-columns:repeat(var(--tablet-cols),minmax(0,1fr))] lg:[grid-template-columns:repeat(var(--strip-cols),minmax(0,1fr))]"
    :style="{ '--strip-cols': cellCount, '--tablet-cols': tabletCols }"
    :aria-busy="loading"
  >
    <template v-if="loading">
      <div
        v-for="n in loadingCells"
        :key="n"
        class="flex flex-col gap-2 bg-surface px-3 md:px-4 py-3 min-w-0"
        :class="[
          n === loadingCells ? lastCellSpanClass : '',
          n === loadingCells && isOddCount ? 'max-md:[grid-column:span_2]' : '',
          cellBorders(n - 1),
        ]"
        :style="n === loadingCells ? lastCellSpanStyle : undefined"
      >
        <div class="bg-muted rounded w-24 h-3 animate-pulse" />
        <div class="bg-muted rounded w-16 h-6 animate-pulse" />
        <div class="bg-muted rounded w-20 h-3 animate-pulse" />
      </div>
    </template>

    <template v-else>
      <component
        :is="item.to ? RouterLink : 'div'"
        v-for="(item, index) in shownItems"
        :key="item.key"
        v-bind="item.to ? { to: item.to } : {}"
        class="flex flex-col bg-surface px-3 md:px-4 min-w-0"
        :class="[
          'py-3 gap-1.5 md:py-4 md:gap-2',
          index === shownItems.length - 1 ? lastCellSpanClass : '',
          index === shownItems.length - 1 && isOddCount ? 'max-md:[grid-column:span_2]' : '',
          cellBorders(index),
          item.to
            ? 'hover:bg-subtle transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus/20'
            : '',
        ]"
        :style="index === shownItems.length - 1 ? lastCellSpanStyle : undefined"
      >
        <div class="flex items-center gap-2 min-w-0">
          <span class="rounded-full w-2 h-2 shrink-0" :class="toneBg(item)" aria-hidden="true" />
          <span class="flex-1 min-w-0 text-overline truncate">{{ item.label }}</span>
          <Lucide v-if="item.to" icon="ArrowUpRight" class="w-4 h-4 text-ink-tertiary shrink-0" aria-hidden="true" />
        </div>

        <div class="flex flex-wrap md:flex-nowrap items-baseline gap-x-2 min-w-0">
          <div class="max-md:break-words md:whitespace-nowrap" :class="isPhone ? 'num-lg' : 'num-xl'">
            {{ item.value }}
          </div>

          <div
            v-if="item.caption"
            class="min-w-0 text-caption max-md:break-words md:truncate"
            :class="item.captionTone === 'danger' ? '!text-danger-text' : ''"
          >
            {{ item.caption }}
          </div>
        </div>

        <template v-if="item.segments">
          <div class="flex gap-0.5 h-[10px]" aria-hidden="true">
            <div v-if="segmentsTotal(item) === 0" class="rounded-full w-full h-full" :style="EMPTY_BAR_STYLE" />
            <template v-else>
              <div
                v-for="(segment, index) in visibleSegments(item)"
                :key="segment.label"
                class="h-full"
                :class="TONE_BG_CLASS[segment.tone]"
                :style="{
                  flexGrow: segment.value,
                  flexBasis: 0,
                  borderRadius: segmentRadius(index, visibleSegments(item).length),
                }"
              />
            </template>
          </div>

          <div
            v-if="item.legend !== false"
            class="flex flex-wrap justify-between gap-x-3 gap-y-1 mt-2 md:mt-2.5 text-caption"
          >
            <span v-for="segment in item.segments" :key="segment.label" class="inline-flex items-center gap-2 min-w-0">
              <span class="rounded-full w-2 h-2 shrink-0" :class="TONE_BG_CLASS[segment.tone]" aria-hidden="true" />
              <span class="truncate">{{ segment.value }} {{ segment.label }}</span>
            </span>
          </div>
        </template>
      </component>
    </template>
  </div>
</template>

<script lang="ts">
import type { RouteLocationRaw } from "vue-router";
import { computed } from "vue";
import { RouterLink } from "vue-router";

import Lucide from "@/components/Base/Lucide";
import { useViewport } from "@/composables/useViewport";

export type SummaryStripTone = "neutral" | "primary" | "warning" | "danger" | "info";

export type SummaryStripSegmentTone = SummaryStripTone | "muted";

export interface SummaryStripSegment {
  label: string;
  value: number;
  tone: SummaryStripSegmentTone;
}

export interface SummaryStripItem {
  key: string;
  label: string;
  value: string | number;
  tone?: SummaryStripTone;
  caption?: string;
  captionTone?: "muted" | "danger";
  segments?: SummaryStripSegment[];
  legend?: boolean;
  to?: RouteLocationRaw;
  visible?: boolean;
}

export function ratioSegments(value: number, max: number, tone: SummaryStripTone): SummaryStripSegment[] {
  if (!(max > 0)) return [];
  const filled = Math.min(Math.max(value, 0), max);
  return [
    { label: "terisi", value: filled, tone },
    { label: "sisa", value: max - filled, tone: "muted" },
  ];
}
</script>

<script setup lang="ts">
const TONE_BG_CLASS: Record<SummaryStripSegmentTone, string> = {
  neutral: "bg-ink-tertiary",
  primary: "bg-primary",
  warning: "bg-warning",
  danger: "bg-danger",
  info: "bg-info",
  muted: "bg-muted",
};

const props = withDefaults(defineProps<{ items: SummaryStripItem[]; loading?: boolean; loadingCells?: number }>(), {
  loading: false,
  loadingCells: 4,
});

const shownItems = computed(() => props.items.filter((item) => item.visible !== false));

const cellCount = computed(() => (props.loading ? props.loadingCells : shownItems.value.length));

const { isPhone } = useViewport();

const isOddCount = computed(() => cellCount.value % 2 === 1);

function separatorClass(index: number, cols: number, rightClass: string, bottomClass: string): string {
  const count = cellCount.value;
  const lastRowStart = count - (count % cols === 0 ? cols : count % cols);
  const right = (index + 1) % cols !== 0 && index !== count - 1;
  const bottom = index < lastRowStart;

  return [right ? rightClass : "", bottom ? bottomClass : ""].join(" ");
}

const MAX_TABLET_COLS = 3;

const tabletCols = computed(() => {
  const count = cellCount.value;
  if (count <= MAX_TABLET_COLS) return Math.max(count, 1);
  return count === 4 ? 2 : MAX_TABLET_COLS;
});

// Pemisah digambar dengan border sel (selalu 1 px utuh), bukan gap: gap pecah jadi dua piksel redup di lebar pecahan.
function cellBorders(index: number): string {
  return [
    "border-line",
    separatorClass(index, 2, "max-md:border-r", "max-md:border-b"),
    separatorClass(index, tabletCols.value, "md:max-lg:border-r", "md:max-lg:border-b"),
    index < cellCount.value - 1 ? "lg:border-r" : "",
  ].join(" ");
}

const tabletLastCellSpan = computed(() => {
  const remainder = cellCount.value % tabletCols.value;
  return remainder === 0 ? 1 : tabletCols.value - remainder + 1;
});

const lastCellSpanClass = "md:[grid-column:span_var(--tablet-last-span)] lg:[grid-column:span_1]";

const lastCellSpanStyle = computed(() => ({ "--tablet-last-span": tabletLastCellSpan.value }));

const EMPTY_BAR_STYLE = {
  backgroundColor: "rgb(var(--c-muted))",
  backgroundImage:
    "repeating-linear-gradient(135deg, rgb(var(--c-line-strong)) 0, rgb(var(--c-line-strong)) 1.5px, transparent 1.5px, transparent 6px)",
};

function segmentsTotal(item: SummaryStripItem): number {
  return (item.segments ?? []).reduce((sum, segment) => sum + segment.value, 0);
}

function visibleSegments(item: SummaryStripItem) {
  return (item.segments ?? []).filter((segment) => segment.value > 0);
}

const OUTER_RADIUS = "5px";
const INNER_RADIUS = "2px";

function segmentRadius(index: number, count: number): string {
  const left = index === 0 ? OUTER_RADIUS : INNER_RADIUS;
  const right = index === count - 1 ? OUTER_RADIUS : INNER_RADIUS;
  return `${left} ${right} ${right} ${left}`;
}

function toneBg(item: SummaryStripItem): string {
  return TONE_BG_CLASS[item.tone ?? "neutral"];
}
</script>
