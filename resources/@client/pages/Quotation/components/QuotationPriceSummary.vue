<template>
  <CardSection title="Ringkasan Harga">
    <dl class="flex flex-col gap-1.5">
      <div v-if="summary.material !== null" class="flex justify-between items-baseline gap-3">
        <dt class="text-ink-secondary text-body">Material</dt>
        <dd class="text-right num-sm">{{ formatCurrency(summary.material) }}</dd>
      </div>
      <div v-if="summary.transport !== null" class="flex justify-between items-baseline gap-3">
        <dt class="text-ink-secondary text-body">Transport</dt>
        <dd class="text-right num-sm">{{ formatCurrency(summary.transport) }}</dd>
      </div>
      <div class="relative flex items-center mt-1 h-3" aria-hidden="true">
        <div class="border-line border-t w-full"></div>
        <span
          class="top-1/2 right-0 absolute flex justify-center items-center bg-surface border border-line rounded-full w-4 h-4 text-ink-tertiary -translate-y-1/2"
        >
          <Lucide icon="Plus" class="w-2.5 h-2.5" />
        </span>
      </div>
      <div class="flex justify-between items-baseline gap-3">
        <dt class="text-body-strong">DPP</dt>
        <dd class="text-right num-sm">{{ summary.dpp === null ? "-" : formatCurrency(summary.dpp) }}</dd>
      </div>
      <div class="flex justify-between items-baseline gap-3">
        <dt class="text-ink-secondary text-body">PPN ({{ formatPercentRate(summary.ppnRate) }})</dt>
        <dd class="text-right num-sm">{{ summary.ppn === null ? "-" : formatCurrency(summary.ppn) }}</dd>
      </div>
    </dl>

    <div class="flex justify-between items-center gap-3 bg-primary mt-3 px-3.5 py-3 rounded-xl">
      <div class="opacity-90 !text-ink-on-solid text-overline">Total</div>
      <div class="!text-ink-on-solid text-right num-lg">
        {{ summary.total === null ? "-" : formatCurrency(summary.total) }}
      </div>
    </div>

    <RefundLines
      v-if="refund"
      :lines="refund.lines"
      :total="refund.total"
      :animate-total="animateRefundTotal"
      :total-label="refundTotalLabel"
      class="bg-subtle mt-4 px-3.5 py-3 rounded-xl"
    />

    <slot name="note" />

    <template v-if="$slots.margin" #footer>
      <slot name="margin" />
    </template>
  </CardSection>
</template>

<script setup lang="ts">
import Lucide from "@/components/Base/Lucide";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatCurrency, formatPercentRate } from "@/utils/format";
import type { QuotationPriceSummaryData, QuotationRefundSummary } from "@/types";
import RefundLines from "./RefundLines.vue";

withDefaults(
  defineProps<{
    summary: QuotationPriceSummaryData;
    refund?: QuotationRefundSummary;
    animateRefundTotal?: boolean;
    refundTotalLabel?: string;
  }>(),
  { refund: undefined, animateRefundTotal: false, refundTotalLabel: undefined },
);
</script>
