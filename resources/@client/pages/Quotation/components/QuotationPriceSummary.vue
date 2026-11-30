<template>
  <CardSection title="Ringkasan Harga">
    <p class="mb-2 text-caption">
      {{ summary.itemCount }} produk<template v-if="summary.totalVolume !== null"> · {{ formatVolume(summary.totalVolume) }}</template>
    </p>

    <dl class="flex flex-col gap-1.5">
      <div v-if="summary.material !== null" class="flex justify-between items-baseline gap-3">
        <dt class="text-slate-600 text-body">Material</dt>
        <dd class="text-right num-sm">{{ formatCurrency(summary.material) }}</dd>
      </div>
      <div v-if="summary.transport !== null" class="flex justify-between items-baseline gap-3">
        <dt class="text-slate-600 text-body">Transport</dt>
        <dd class="text-right num-sm">{{ formatCurrency(summary.transport) }}</dd>
      </div>
      <div class="flex justify-between items-baseline gap-3 mt-1 pt-2 border-slate-200 border-t">
        <dt class="text-body-strong">DPP</dt>
        <dd class="text-right num-sm">{{ summary.dpp === null ? '-' : formatCurrency(summary.dpp) }}</dd>
      </div>
      <div class="flex justify-between items-baseline gap-3">
        <dt class="text-slate-600 text-body">PPN ({{ formatPercentRate(summary.ppnRate) }})</dt>
        <dd class="text-right num-sm">{{ summary.ppn === null ? '-' : formatCurrency(summary.ppn) }}</dd>
      </div>
    </dl>

    <div class="flex justify-between items-center gap-3 bg-emerald-700 mt-3 px-3.5 py-3 rounded-xl">
      <div class="opacity-90 !text-white text-overline">Total</div>
      <div class="!text-white text-right num-lg">{{ summary.total === null ? '-' : formatCurrency(summary.total) }}</div>
    </div>

    <div v-if="refund !== null" class="bg-slate-50 mt-4 px-3.5 py-3 rounded-xl">
      <div class="text-overline">Refund</div>
      <dl class="flex flex-col gap-1.5 mt-2">
        <div class="flex justify-between items-baseline gap-3">
          <dt class="text-slate-600 text-body">Refund per m³</dt>
          <dd class="text-right num-sm">{{ formatCurrency(refund.refundPerUnit) }}</dd>
        </div>
        <div class="flex justify-between items-baseline gap-3">
          <dt class="text-slate-600 text-body">Other cost per m³</dt>
          <dd class="text-right num-sm">{{ formatCurrency(refund.otherCostPerUnit) }}</dd>
        </div>
        <div class="flex justify-between items-baseline gap-3">
          <dt class="text-slate-600 text-body">Total per m³</dt>
          <dd class="text-right num-sm">{{ formatCurrency(refund.totalPerUnit) }}</dd>
        </div>
        <div class="flex justify-between items-baseline gap-3 mt-1 pt-2 border-slate-200 border-t">
          <dt class="text-body-strong">Total refund</dt>
          <dd class="text-right num-md">{{ formatCurrency(refund.totalRefund) }}</dd>
        </div>
      </dl>
    </div>

    <slot name="note" />

    <div v-if="$slots.actions" class="flex flex-col gap-3 mt-4 pt-4 border-slate-100 border-t">
      <slot name="actions" />
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { formatCurrency, formatPercentRate, formatVolume } from '@/utils/format'
import type { QuotationPriceSummaryData, QuotationRefundSummary } from '@/types'

defineProps<{
  summary: QuotationPriceSummaryData
  refund: QuotationRefundSummary | null
}>()
</script>
