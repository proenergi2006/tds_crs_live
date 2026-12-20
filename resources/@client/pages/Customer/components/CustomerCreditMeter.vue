<template>
  <div class="flex flex-col gap-2.5">
    <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
      <div role="img" :aria-label="ariaLabel" class="relative flex-1 basis-[200px] mx-auto max-w-[300px]">
        <svg viewBox="0 0 120 66" class="w-full h-auto" aria-hidden="true">
          <path
            d="M10 60 A50 50 0 0 1 110 60"
            pathLength="100"
            fill="none"
            stroke-width="12"
            stroke-linecap="round"
            class="stroke-muted"
          />
          <path
            v-if="arcPercent > 0"
            d="M10 60 A50 50 0 0 1 110 60"
            pathLength="100"
            fill="none"
            stroke-width="12"
            stroke-linecap="round"
            :stroke-dasharray="`${arcPercent} 100`"
            :class="arcClass"
          />
        </svg>
        <div class="bottom-0 absolute inset-x-0 flex flex-col items-center leading-none">
          <template v-if="position.has_ar_data && usedPercent !== null">
            <span class="num-display" :class="position.is_over_limit ? '!text-danger-text' : '!text-ink'">
              {{ usedPercent }}%
            </span>
            <span class="mt-1.5 text-caption !text-ink-tertiary">terpakai dari</span>
            <span class="mt-0.5 num-sm !text-ink-secondary">{{ formatCurrency(position.limit) }}</span>
          </template>
          <span v-else class="text-caption">Belum ada data</span>
        </div>
      </div>

      <ul class="flex flex-col flex-1 gap-3 basis-[200px]">
        <li v-for="item in legend" :key="item.label" class="flex flex-col gap-0.5">
          <span class="inline-flex items-center gap-2 text-caption !text-ink-secondary">
            <span class="rounded-full w-2 h-2 shrink-0" :class="item.dotClass" aria-hidden="true"></span>
            {{ item.label }}
          </span>
          <span class="num-lg" :class="item.valueClass">{{ formatCurrency(item.value) }}</span>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { formatCurrency } from "@/utils/format";
import type { CustomerCreditPosition } from "@/types";

const props = defineProps<{ position: CustomerCreditPosition }>();

const WARN_PERCENT = 70;
const DANGER_PERCENT = 90;

const usedPercent = computed<number | null>(() => {
  const limit = props.position.limit;
  if (!limit || limit <= 0) return null;
  return Math.round((props.position.ar_total / limit) * 100);
});

const arcPercent = computed(() => {
  if (!props.position.has_ar_data || usedPercent.value === null) return 0;
  return Math.min(100, Math.max(0, usedPercent.value));
});

const tone = computed<"danger" | "warning" | "ok">(() => {
  const percent = usedPercent.value ?? 0;
  if (props.position.is_over_limit || percent >= DANGER_PERCENT) return "danger";
  if (percent >= WARN_PERCENT) return "warning";
  return "ok";
});

const ARC_CLASS = { danger: "stroke-danger", warning: "stroke-warning", ok: "stroke-success" };
const DOT_CLASS = { danger: "bg-danger", warning: "bg-warning", ok: "bg-success" };

const arcClass = computed(() => ARC_CLASS[tone.value]);

const legend = computed(() => {
  const limitRow = {
    label: "Limit kredit",
    dotClass: "bg-ink-disabled",
    valueClass: "!text-ink",
    value: props.position.limit,
  };

  if (!props.position.has_ar_data) return [limitRow];

  const headroom = props.position.headroom ?? 0;

  return [
    {
      label: "Piutang aktif (AR berjalan)",
      dotClass: DOT_CLASS[tone.value],
      valueClass: "!text-ink",
      value: props.position.ar_total,
    },
    props.position.is_over_limit
      ? { label: "Melebihi limit", dotClass: "bg-danger", valueClass: "!text-danger-text", value: Math.abs(headroom) }
      : { label: "Limit tersisa", dotClass: "bg-muted", valueClass: "!text-ink", value: headroom },
  ];
});

const ariaLabel = computed(() => {
  if (!props.position.has_ar_data)
    return `Limit kredit ${formatCurrency(props.position.limit)}, belum ada data piutang`;
  return `Piutang ${formatCurrency(props.position.ar_total)} dari limit ${formatCurrency(props.position.limit)}, terpakai ${usedPercent.value ?? 0}%`;
});
</script>
