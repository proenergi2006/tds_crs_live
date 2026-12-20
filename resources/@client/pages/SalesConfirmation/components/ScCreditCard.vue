<template>
  <CardSection title="Posisi kredit">
    <template v-if="gateType !== 'cbd_cod'" #action>
      <Badge :variant="remaining < 0 ? 'soft-danger' : 'soft-success'" size="sm">
        {{ remaining < 0 ? "Kelebihan limit" : "Limit cukup" }}
      </Badge>
    </template>

    <div class="text-caption">Sisa limit (setelah order ini)</div>
    <div class="num-lg" :class="remaining < 0 ? '!text-danger-text' : '!text-success-text'">
      {{ formatCurrency(remaining) }}
    </div>

    <div class="relative flex bg-muted mt-2 rounded-full h-2.5 overflow-hidden" role="img" :aria-label="barLabel">
      <span class="bg-primary h-full" :style="{ width: `${share(totalAr)}%` }" />
      <span class="bg-primary/40 h-full" :style="{ width: `${share(orderWithinLimit)}%` }" />
      <span class="sc-overlimit-stripe h-full" :style="{ width: `${share(overLimit)}%` }" />
      <span
        v-if="overLimit > 0"
        class="top-0 bottom-0 absolute bg-ink w-0.5"
        :style="{ left: `${share(creditLimit)}%` }"
        title="Batas limit"
      />
    </div>
    <div class="flex flex-wrap gap-x-3 gap-y-1 mt-1.5 text-caption">
      <span class="inline-flex items-center gap-1.5"
        ><i class="bg-primary rounded-sm w-2.5 h-2.5" />Piutang berjalan</span
      >
      <span class="inline-flex items-center gap-1.5"><i class="bg-primary/40 rounded-sm w-2.5 h-2.5" />Order ini</span>
      <span v-if="overLimit > 0" class="inline-flex items-center gap-1.5">
        <i class="bg-danger rounded-sm w-2.5 h-2.5" />Kelebihan
      </span>
    </div>

    <dl class="mt-3">
      <div
        v-for="row in rows"
        :key="row.label"
        class="flex justify-between gap-3 py-1.5 border-line border-t first:border-t-0 text-body"
      >
        <dt>{{ row.label }}</dt>
        <dd class="num-sm text-right">{{ row.value }}</dd>
      </div>
    </dl>

    <div class="flex items-start gap-2.5 mt-3 p-3 border rounded-lg" :class="gate.box">
      <span class="flex justify-center items-center mt-0.5 rounded-full w-5 h-5 shrink-0" :class="gate.icon">
        <Lucide :icon="gate.lucide" class="w-3 h-3" />
      </span>
      <div class="min-w-0">
        <div class="text-body-strong">{{ gate.title }}</div>
        <div v-if="gate.caption" class="text-caption">{{ gate.caption }}</div>
        <p v-if="gate.reason" class="mt-0.5 text-body break-words">{{ gate.reason }}</p>
      </div>
    </div>

    <details class="group mt-3 border border-line rounded-lg">
      <summary class="flex justify-between items-center gap-2 px-3 py-2 text-body-strong cursor-pointer list-none">
        <span class="flex items-center gap-1.5">
          <Lucide icon="ChevronRight" class="w-4 h-4 text-ink-tertiary group-open:rotate-90 transition-transform" />
          Umur piutang
        </span>
        <span class="text-caption">{{ overdueSummary }}</span>
      </summary>

      <div class="px-3 pb-2.5">
        <div
          v-for="(bucket, index) in AR_BUCKETS"
          :key="bucket.key"
          class="items-center gap-2.5 grid grid-cols-[96px_minmax(0,1fr)_auto] py-1 text-body"
        >
          <span class="text-caption" :class="buckets[bucket.key] > 0 ? bucket.tone : ''">{{ bucket.label }}</span>
          <span class="bg-muted rounded-full overflow-hidden" :class="index === 2 || index === 4 ? 'h-2' : 'h-1.5'">
            <span
              class="block h-full rounded-full"
              :class="barTone(index, buckets[bucket.key])"
              :style="{ width: `${bucketShare(buckets[bucket.key])}%` }"
            />
          </span>
          <span class="num-sm text-right" :class="buckets[bucket.key] > 0 ? bucket.tone : ''">
            {{ formatCurrency(buckets[bucket.key]) }}
          </span>
        </div>

        <div class="flex justify-between gap-3 mt-1 pt-1.5 border-line border-t">
          <span class="text-form-label">Total piutang</span>
          <span class="num-sm">{{ formatCurrency(totalAr) }}</span>
        </div>
      </div>
    </details>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatCurrency, formatDateTime } from "@/utils/format";
import type { ArBucketKey, SalesConfirmationDetail } from "@/types";

import { AR_BUCKETS } from "../credit";

type Credit = SalesConfirmationDetail["credit"];

const props = defineProps<{ credit: Credit; creditLimit: number; buckets: Record<ArBucketKey, number> }>();

const GATE_STYLE = {
  ok: { box: "border-success-border bg-success-subtle", icon: "bg-success-subtle text-success-text" },
  warn: { box: "border-warning-border bg-warning-subtle", icon: "bg-warning-subtle text-warning-text" },
  mute: { box: "border-line bg-subtle", icon: "bg-muted text-ink-secondary" },
} as const;

const gateType = computed<Credit["gate"]["type"]>(() => props.credit.gate?.type ?? "auto");

const remaining = computed<number>(() => Number(props.credit.sisa_limit_setelah_order ?? 0));

const orderValue = computed<number>(() => Number(props.credit.nilai_order_ppn ?? 0));

const totalAr = computed<number>(() => AR_BUCKETS.reduce((sum, bucket) => sum + props.buckets[bucket.key], 0));

const overLimit = computed<number>(() => Math.max(0, totalAr.value + orderValue.value - props.creditLimit));

const orderWithinLimit = computed<number>(() => orderValue.value - overLimit.value);

const barScale = computed<number>(() => Math.max(props.creditLimit, totalAr.value + orderValue.value, 1));

const barLabel = computed<string>(
  () =>
    `Piutang ${formatCurrency(totalAr.value)}, order ini ${formatCurrency(orderValue.value)}, limit ${formatCurrency(props.creditLimit)}` +
    (overLimit.value > 0 ? `, melebihi ${formatCurrency(overLimit.value)}` : ""),
);

const rows = computed(() => [
  { label: "Limit kredit", value: formatCurrency(props.creditLimit) },
  { label: "Piutang berjalan", value: formatCurrency(totalAr.value) },
  { label: "Order ini (termasuk PPN)", value: formatCurrency(orderValue.value) },
  { label: "TOP disetujui", value: props.credit.approved_top != null ? `${props.credit.approved_top} hari` : "-" },
]);

const gate = computed(() => {
  const info = props.credit.gate;

  if (info?.type === "unblock") {
    return {
      ...GATE_STYLE.warn,
      lucide: "AlertTriangle" as const,
      title: "Limit dibuka lewat pengajuan buka blokir",
      caption: [info.unblock?.requested_by_name, formatDateTime(info.unblock?.requested_at)]
        .filter(Boolean)
        .join(" · "),
      reason: info.unblock?.reason ?? "",
    };
  }

  if (info?.type === "cbd_cod") {
    return {
      ...GATE_STYLE.mute,
      lucide: "Info" as const,
      title: "Tanpa pemeriksaan limit",
      caption: "Pembayaran CBD/COD",
      reason: "",
    };
  }

  return {
    ...GATE_STYLE.ok,
    lucide: "Check" as const,
    title: "Limit cukup",
    caption: "Lolos pemeriksaan limit kredit otomatis",
    reason: "",
  };
});

const overdueSummary = computed<string>(() => {
  const overdue = AR_BUCKETS.slice(1).reduce((sum, bucket) => sum + props.buckets[bucket.key], 0);
  return overdue > 0
    ? `lewat jatuh tempo ${formatCurrency(overdue, { format: "short" })}`
    : "tidak ada yang lewat jatuh tempo";
});

const maxBucket = computed<number>(() => Math.max(...AR_BUCKETS.map((bucket) => props.buckets[bucket.key]), 1));

function share(value: number): string {
  return Math.max(0, Math.min(100, (value / barScale.value) * 100)).toFixed(2);
}

function bucketShare(value: number): string {
  return ((value / maxBucket.value) * 100).toFixed(1);
}

function barTone(index: number, value: number): string {
  if (value <= 0 || index === 0) return "bg-ink-tertiary";
  if (index === 1) return "bg-warning/70";
  if (index === 2) return "bg-warning";
  if (index === 3) return "bg-danger/80";
  return "bg-danger";
}
</script>

<style scoped>
.sc-overlimit-stripe {
  background-image: repeating-linear-gradient(
    135deg,
    rgb(var(--color-danger) / 0.85) 0 4px,
    rgb(var(--color-danger) / 0.45) 4px 8px
  );
}
</style>
