<template>
  <CardSection title="Produk dan harga">
    <div class="flex flex-col gap-4">
      <QuotationTransportBar :quotation="quotation" />

      <SimpleTable :min-width="tableMinWidth">
        <template #head>
          <tr>
            <th class="text-left">Produk</th>
            <th class="w-28 text-right">Volume</th>
            <th class="w-32 text-right">Harga/m³</th>
            <th class="w-32 text-right">Transport/m³</th>
            <th class="w-32 text-right">Final/m³</th>
            <th class="w-36 text-right">Subtotal</th>
            <th v-if="hasRefund" class="w-36 text-right">Total Refund</th>
          </tr>
        </template>

        <tr v-for="item in items" :key="item.id" class="align-middle">
          <td>
            <div class="min-w-[10rem]">
              <div class="text-body-strong">{{ item.product?.nama_produk || '-' }}</div>
              <CompositionLine
                :size="item.product?.ukuran?.nama_ukuran"
                :unit="item.product?.ukuran?.satuan?.nama_satuan"
                class="mt-0.5"
              />
            </div>
          </td>
          <td class="text-right whitespace-nowrap num-sm">{{ formatNumber(item.quantity) }} {{ VOLUME_UNIT }}</td>
          <td class="text-slate-600 text-right whitespace-nowrap num-sm">
            <span class="inline-flex items-center gap-1">
              <Tippy
                v-if="item.below_ceo_limit === true"
                :content="BELOW_CEO_LIMIT_LABEL"
                as="span"
                class="inline-flex cursor-help"
                :aria-label="BELOW_CEO_LIMIT_LABEL"
              >
                <Lucide icon="AlertCircle" class="w-3.5 h-3.5 text-danger" />
              </Tippy>
              <Tippy
                v-if="hasCostData(item)"
                :content="costBreakdownTooltip(item)"
                :options="{ allowHTML: true }"
                as="span"
                class="inline-flex items-center gap-1 cursor-help"
              >
                <span :class="TOOLTIP_VALUE_CLASS">{{ formatCurrency(item.unit_price) }}</span>
                <Lucide icon="Info" class="w-3.5 h-3.5 text-slate-400" />
              </Tippy>
              <template v-else>{{ formatCurrency(item.unit_price) }}</template>
            </span>
          </td>
          <td class="text-slate-600 text-right whitespace-nowrap num-sm">
            <Tippy
              v-if="hasTransportCostData(item)"
              :content="transportCostBreakdownTooltip(item)"
              :options="{ allowHTML: true }"
              as="span"
              class="inline-flex items-center gap-1 cursor-help"
            >
              <span :class="TOOLTIP_VALUE_CLASS">{{ formatCurrency(item.transport_price) }}</span>
              <Lucide icon="Info" class="w-3.5 h-3.5 text-slate-400" />
            </Tippy>
            <template v-else>{{ formatCurrency(item.transport_price) }}</template>
          </td>
          <td class="text-right whitespace-nowrap">
            <span class="font-semibold num-sm">{{ formatCurrency(item.final_price) }}</span>
          </td>
          <td class="text-right whitespace-nowrap num-sm">{{ formatCurrency(item.final_total) }}</td>
          <td v-if="hasRefund" class="text-right">
            <Tippy
              v-if="item.refund_per_unit > 0"
              :content="refundBreakdownTooltip(item)"
              :options="{ allowHTML: true }"
              as="span"
              class="inline-flex items-center gap-1 whitespace-nowrap num-sm cursor-help"
            >
              {{ formatCurrency(item.refund_total) }}
              <Lucide icon="Info" class="w-3.5 h-3.5 text-slate-400" />
            </Tippy>
            <span v-else class="text-slate-400 num-sm">—</span>
          </td>
        </tr>

        <template #foot>
          <tr>
            <td class="text-body-strong">Total</td>
            <td class="text-right whitespace-nowrap num-md">{{ formatVolume(totalVolume) }}</td>
            <td colspan="3"></td>
            <td class="text-right whitespace-nowrap num-md">{{ formatCurrency(quotation.dpp) }}</td>
            <td v-if="hasRefund" class="text-right whitespace-nowrap num-md">
              {{ formatCurrency(quotation.refund_total) }}
            </td>
          </tr>
        </template>
      </SimpleTable>

      <p class="text-caption">
        Final/m³ = harga material + tarif transport.
      </p>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Lucide from '@/components/Base/Lucide'
import Tippy from '@/components/Base/Tippy'
import SimpleTable from '@/components/SystemDesign/Data/SimpleTable.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { VOLUME_UNIT, formatCurrency, formatNumber, formatVolume } from '@/utils/format'
import type { QuotationDetail, QuotationDetailItem } from '@/types'
import {
  BELOW_CEO_LIMIT_LABEL,
  costBreakdownTooltip,
  refundBreakdownTooltip,
  transportCostBreakdownTooltip,
} from '../status'
import CompositionLine from './CompositionLine.vue'
import QuotationTransportBar from './QuotationTransportBar.vue'

const props = defineProps<{
  quotation: QuotationDetail
}>()

const COLUMN_WIDTHS = { base: 848, refund: 144 }

const items = computed<QuotationDetailItem[]>(() => props.quotation.items ?? [])

const hasRefund = computed<boolean>(() => items.value.some((item) => item.refund_per_unit > 0))

const TOOLTIP_VALUE_CLASS = 'underline decoration-dotted decoration-slate-400 underline-offset-4'

function hasCostData(item: QuotationDetailItem): boolean {
  return 'cogs_material_price' in item
}

function hasTransportCostData(item: QuotationDetailItem): boolean {
  return item.transport_snapshot != null
}

const tableMinWidth = computed<string>(() => `${COLUMN_WIDTHS.base + (hasRefund.value ? COLUMN_WIDTHS.refund : 0)}px`)

const totalVolume = computed<number>(() => items.value.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0))
</script>
