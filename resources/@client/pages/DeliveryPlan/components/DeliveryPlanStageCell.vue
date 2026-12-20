<template>
  <div role="group" :aria-label="ariaLabel">
    <div
      v-if="!hideStatusLabel || isProcurementTurn || rejected"
      class="flex flex-wrap items-baseline gap-1.5 whitespace-nowrap"
    >
      <span v-if="!hideStatusLabel" class="text-body-strong">{{ statusLabel }}</span>
      <span v-if="isProcurementTurn" class="text-caption text-info-text"
        >{{ hideStatusLabel ? "" : "· " }}Procurement</span
      >
      <span v-if="rejected" class="text-caption !text-danger-text"
        >{{ hideStatusLabel && !isProcurementTurn ? "" : "· " }}Ditolak Procurement</span
      >
    </div>

    <div class="gap-[3px] grid grid-cols-4 my-1.5">
      <span
        v-for="segment in segments"
        :key="segment.name"
        class="rounded-full w-full h-1.5"
        :style="{ background: segment.background }"
        :title="segment.title"
      ></span>
    </div>

    <div class="text-ink-tertiary truncate text-caption" :title="caption || undefined">
      <button v-if="isTransportLink" type="button" class="text-primary hover:underline" @click="emit('open-po')">
        {{ caption }} ›
      </button>
      <template v-else>{{ caption }}</template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { formatNumber } from "@/utils/format";
import type { DeliveryPlanIndexTripProgress, DeliveryPlanStatus, DeliveryPlanTurn } from "@/types";

const props = withDefaults(
  defineProps<{
    status: DeliveryPlanStatus;
    statusLabel: string;
    turn: DeliveryPlanTurn | null;
    totalVolume: number;
    progress?: DeliveryPlanIndexTripProgress | null;
    transportLinkable?: boolean;
    rejected?: boolean;
    hideStatusLabel?: boolean;
  }>(),
  { hideStatusLabel: false },
);

const emit = defineEmits<{ (e: "open-po"): void }>();

type SegmentKind = "done" | "current" | "todo";

interface SegmentState {
  kind: SegmentKind;
  percent: number;
}

const STAGE_NAMES = ["Bagi", "Alokasi", "Angkutan", "Siap"];
const ACTIVE_INDEX: Partial<Record<DeliveryPlanStatus, number>> = {
  waiting_split: 0,
  waiting_allocation: 1,
  waiting_transport: 2,
};
const COLOR_DONE = "rgb(var(--color-success))";
const COLOR_TODO = "rgb(var(--c-line))";
const COLOR_LOGISTICS = "rgb(var(--color-warning))";
const COLOR_PROCUREMENT = "rgb(var(--color-info))";

const isProcurementTurn = computed<boolean>(() => props.turn === "procurement");
const currentColor = computed<string>(() => (isProcurementTurn.value ? COLOR_PROCUREMENT : COLOR_LOGISTICS));

const segmentStates = computed<SegmentState[] | null>(() => {
  const counts = props.progress;
  if (!counts) return null;

  const done: SegmentState = { kind: "done", percent: 100 };
  const todo: SegmentState = { kind: "todo", percent: 0 };
  const current = (percent: number): SegmentState => ({ kind: "current", percent });

  if (props.status === "ready") return STAGE_NAMES.map(() => done);

  const activeIndex = ACTIVE_INDEX[props.status];
  if (activeIndex === undefined) return null;

  let activePercent = 0;
  if (props.status === "waiting_split") activePercent = toPercent(counts.split_volume ?? 0, props.totalVolume);
  else if (props.status === "waiting_transport") activePercent = toPercent(counts.with_issued_po ?? 0, counts.trips);

  return STAGE_NAMES.map((_, index) => {
    if (index < activeIndex) return done;
    if (index === activeIndex) return current(activePercent);
    return todo;
  });
});

const segments = computed(() =>
  STAGE_NAMES.map((name, index) => {
    const state = segmentStates.value?.[index];
    const percent = state ? (state.kind === "done" ? 100 : state.percent) : 0;

    return { name, background: segmentBackground(state), title: state ? `${name} · ${percent}%` : name };
  }),
);

const caption = computed<string>(() => {
  if (props.status === "returned") return "Seluruh volume dikembalikan";

  const counts = props.progress;
  if (!counts) return "";

  const trips = counts.trips;
  const draft = counts.with_draft_po ?? 0;
  const issued = counts.with_issued_po ?? 0;

  switch (props.status) {
    case "waiting_split": {
      const split = counts.split_volume ?? 0;
      if (props.totalVolume > 0 && split >= props.totalVolume) return "Sudah dibagi, belum diajukan";
      return split > 0
        ? `${formatNumber(split)} / ${formatNumber(props.totalVolume)} m³ sudah dibagi`
        : "Belum dibagi ke Delivery Order";
    }
    case "waiting_allocation":
      return "Menunggu alokasi stok";
    case "waiting_transport":
      return draft > 0
        ? `PO draf belum terbit · ${draft} Delivery Order`
        : `${trips - issued - draft} dari ${trips} Delivery Order belum ada PO`;
    case "ready":
      return `${trips} Delivery Order siap berangkat`;
    default:
      return "";
  }
});

const isTransportLink = computed<boolean>(
  () => props.status === "waiting_transport" && props.transportLinkable === true && caption.value !== "",
);

const ariaLabel = computed<string>(() => {
  const turnText =
    props.turn === "procurement" ? "giliran Procurement" : props.turn === "logistics" ? "giliran Logistik" : "";

  const rejectionText = props.rejected ? "ditolak Procurement" : "";

  return [`Tahap ${props.statusLabel}`, turnText, rejectionText, caption.value].filter(Boolean).join(", ");
});

function toPercent(part: number, whole: number): number {
  if (!(whole > 0)) return 0;
  return Math.min(100, Math.max(0, Math.round((part / whole) * 100)));
}

function segmentBackground(state: SegmentState | undefined): string {
  if (!state) return COLOR_TODO;
  if (state.kind === "done") return COLOR_DONE;

  const rest = state.kind === "current" ? currentColor.value : COLOR_TODO;
  if (state.percent <= 0) return rest;

  return `linear-gradient(90deg, ${COLOR_DONE} ${state.percent}%, ${rest} ${state.percent}%)`;
}
</script>
