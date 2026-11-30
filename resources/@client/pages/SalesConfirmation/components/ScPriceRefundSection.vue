<template>
  <CardSection title="Rincian Harga PO">
    <ScTotals :totals="poSummary" />

    <div v-if="refund" class="mt-3 pt-3 border-slate-200 border-t">
      <div class="text-overline">Refund</div>
      <dl class="gap-x-4 gap-y-1 grid grid-cols-[minmax(0,1fr)_auto] mt-1.5 text-body">
        <dt class="!text-slate-600">Refund per m³</dt>
        <dd class="num-sm text-right">{{ formatCurrency(refund.perUnit) }}</dd>

        <dt class="!text-slate-600">Other cost per m³</dt>
        <dd class="num-sm text-right">{{ formatCurrency(refund.otherCost) }}</dd>

        <dt class="!text-slate-600">Total per m³</dt>
        <dd class="num-sm text-right">{{ formatCurrency(refund.totalPerUnit) }}</dd>

        <dt class="text-body-strong">
          Total refund
          <span class="block text-caption">× {{ formatVolume(refund.volume) }} (volume PO)</span>
        </dt>
        <dd class="num-sm text-right">{{ formatCurrency(refund.total) }}</dd>
      </dl>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { formatCurrency, formatVolume } from '@/utils/format'
import { buildRefundDisplay } from '@/pages/Quotation/status'
import type { QuotationRefundDisplay, SalesConfirmationDetail } from '@/types'

import { poTotals, type ScTotals as ScTotalsData } from '../comparison'
import ScTotals from './ScTotals.vue'

const props = defineProps<{
  detail: SalesConfirmationDetail
}>()

const poSummary = computed<ScTotalsData>(() => poTotals(props.detail.po_customer.totals))

const refund = computed<QuotationRefundDisplay | null>(() => buildRefundDisplay(props.detail.quotation))
</script>
