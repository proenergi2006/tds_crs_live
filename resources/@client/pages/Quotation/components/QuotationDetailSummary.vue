<template>
  <QuotationPriceSummary :summary="summary">
    <template v-if="'margin_net_total' in quotation" #margin>
      <QuotationMarginBox :quotation="quotation" />
    </template>
  </QuotationPriceSummary>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import type { QuotationDetail, QuotationPriceSummaryData } from '@/types'
import QuotationMarginBox from './QuotationMarginBox.vue'
import QuotationPriceSummary from './QuotationPriceSummary.vue'

const props = defineProps<{
  quotation: QuotationDetail
}>()

const summary = computed<QuotationPriceSummaryData>(() => {
  const q = props.quotation
  const items = q.items ?? []

  return {
    itemCount: items.length,
    totalVolume: items.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0),
    material: Number(q.subtotal_material),
    transport: Number(q.transport_total),
    dpp: Number(q.dpp),
    ppnRate: Number(q.ppn_rate),
    ppn: Number(q.ppn),
    total: Number(q.total),
  }
})
</script>
