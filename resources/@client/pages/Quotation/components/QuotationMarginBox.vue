<template>
  <section>
    <div class="text-overline">Analisa margin</div>

    <dl class="flex flex-col gap-1.5 mt-2.5">
      <div v-if="hasMaterialMargin" class="flex justify-between items-baseline gap-3">
        <dt class="text-body">Margin material</dt>
        <dd v-if="quotation.margin_material_total != null" class="text-right whitespace-nowrap num-sm">
          {{ formatCurrency(quotation.margin_material_total) }}
        </dd>
        <dd v-else class="!text-amber-700 text-caption text-right">Data COGS material tidak lengkap</dd>
      </div>
      <div v-if="hasTransportMargin" class="flex justify-between items-baseline gap-3">
        <dt class="text-body">Margin transport</dt>
        <dd v-if="quotation.margin_transport_total != null" class="text-right whitespace-nowrap num-sm">
          {{ formatCurrency(quotation.margin_transport_total) }}
        </dd>
        <dd v-else class="text-caption text-right">Tidak tercatat (data lama)</dd>
      </div>
      <div class="flex justify-between items-baseline gap-3">
        <dt class="text-body">Total refund</dt>
        <dd class="text-danger text-right whitespace-nowrap num-sm">
          <template v-if="Number(quotation.refund_total) > 0">−</template>{{ formatCurrency(quotation.refund_total) }}
        </dd>
      </div>
      <div class="relative flex items-center mt-1 h-3" aria-hidden="true">
        <div class="border-slate-200 border-t w-full"></div>
        <span
          class="top-1/2 right-0 absolute flex justify-center items-center bg-slate-50 border border-slate-200 rounded-full w-4 h-4 text-slate-500 -translate-y-1/2">
          <Lucide icon="Equal" class="w-2.5 h-2.5" />
        </span>
      </div>
      <div class="flex justify-between items-start gap-3">
        <dt class="text-body">Margin bersih</dt>
        <dd v-if="quotation.margin_net_total != null" class="text-right">
          <div class="text-success whitespace-nowrap num-md">{{ formatCurrency(quotation.margin_net_total) }}</div>
          <div v-if="quotation.margin_net_percent != null" class="text-caption">
            {{ marginPercentText(quotation.margin_net_percent) }} terhadap DPP
          </div>
        </dd>
        <dd v-else class="text-right">
          <div class="num-md">—</div>
          <div class="text-caption">Belum dapat dihitung.</div>
        </dd>
      </div>
    </dl>

    <p v-if="cogsBasisNote" class="mt-2 text-caption italic">{{ cogsBasisNote }}</p>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Lucide from '@/components/Base/Lucide'
import { formatCurrency } from '@/utils/format'
import type { QuotationDetail } from '@/types'
import { marginPercentText, transportBasisLabel } from '../status'

const props = defineProps<{
  quotation: QuotationDetail
}>()

const hasMaterialMargin = computed<boolean>(() => "margin_material_total" in props.quotation);
const hasTransportMargin = computed<boolean>(() => "margin_transport_total" in props.quotation);

const cogsBasisNote = computed<string>(() => {
  const items = props.quotation.items ?? []

  if (items.length !== 1) return ''

  const basis = items[0].cogs_basis

  return basis ? `Harga ${transportBasisLabel(basis)}` : ''
})
</script>
