<template>
  <section aria-label="Referensi PO Customer"
    class="bg-white shadow-sm border border-slate-200 rounded-xl overflow-hidden">
    <div class="grid grid-cols-1 sm:[grid-template-columns:repeat(var(--n),minmax(0,1fr))]"
      :style="{ '--n': columnCount }">
    <div class="px-4 py-3.5 min-w-0">
      <div class="text-overline">Customer</div>
      <div class="mt-1.5">
        <RouterLink v-if="poCustomer.customer" class="text-body-strong !text-primary hover:underline"
          :to="{ name: 'customer-detail', params: { id: poCustomer.customer.id_customer } }">
          {{ poCustomer.customer.customer_code || '-' }}
        </RouterLink>
        <div v-else class="text-body-strong">-</div>
      </div>

      <div v-if="contactLine" class="flex items-center gap-2.5 mt-2.5 pt-2.5 border-slate-100 border-t">
        <span class="flex justify-center items-center bg-primary/10 rounded-full w-[34px] h-[34px] text-form-label !text-primary shrink-0">
          {{ contactInitial }}
        </span>
        <div class="min-w-0">
          <div class="text-body-strong">{{ contactLine }}</div>
          <a v-if="contactPhone" :href="`tel:${contactPhone}`" class="text-caption !text-primary hover:underline">
            {{ contactPhone }}
          </a>
        </div>
      </div>
    </div>

    <div v-if="poCustomer.quotation" class="px-4 py-3.5 border-slate-100 border-t sm:border-t-0 sm:border-l min-w-0">
      <div class="flex justify-between items-center gap-2">
        <div class="text-overline">Quotation</div>
        <Button v-if="poCustomer.quotation.can_view" variant="outline-secondary" size="sm"
          class="inline-flex items-center gap-2 shrink-0" :disabled="pdfLoading" title="Lihat PDF Quotation"
          @click="emit('open-quotation-pdf')">
          <Lucide icon="FileText" class="w-4 h-4" />
          PDF
        </Button>
      </div>

      <div class="mt-1.5">
        <RouterLink v-if="poCustomer.quotation.can_view" class="text-body-strong !text-primary hover:underline"
          :to="{ name: 'quotations.show', params: { id: poCustomer.quotation.id } }">
          {{ poCustomer.quotation.nomor_penawaran || '-' }}
        </RouterLink>
        <div v-else class="text-body-strong">{{ poCustomer.quotation.nomor_penawaran || '-' }}</div>
      </div>
      <div v-if="approvedByLine" class="text-caption">Disetujui {{ approvedByLine }}</div>
      <div v-if="quotationValidity" class="text-caption">Berlaku {{ quotationValidity }}</div>
      <span v-if="poCustomer.quotation.price_tier"
        class="inline-flex items-center bg-slate-100 mt-2 px-2.5 py-1 rounded-full text-caption !text-slate-700">
        {{ PRICE_TIER_LABELS[poCustomer.quotation.price_tier] }}
      </span>

      <div v-if="refund" class="mt-2.5 pt-2.5 border-slate-100 border-t">
        <div class="text-overline">Refund</div>
        <dl class="gap-x-3 gap-y-0.5 grid grid-cols-[minmax(0,1fr)_auto] mt-1.5 text-caption">
          <dt>Refund per m³</dt>
          <dd class="num-sm text-right">{{ formatCurrency(refund.perUnit) }}</dd>
          <dt>Other cost per m³</dt>
          <dd class="num-sm text-right">{{ formatCurrency(refund.otherCost) }}</dd>
          <dt>Total per m³</dt>
          <dd class="num-sm text-right">{{ formatCurrency(refund.totalPerUnit) }}</dd>
          <dt class="text-body-strong">Total refund</dt>
          <dd class="num-sm text-right">{{ formatCurrency(refund.total) }}</dd>
        </dl>
        <div class="mt-0.5 text-caption">× {{ formatVolume(refund.volume) }} (volume PO)</div>
      </div>
    </div>

    <div v-if="poCustomer.credit_position" class="px-4 py-3.5 border-slate-100 border-t sm:border-t-0 sm:border-l min-w-0">
      <div class="flex justify-between items-center gap-2">
        <div class="text-overline">Kredit</div>
        <Badge :variant="poCustomer.credit_position.is_over_limit ? 'soft-danger' : 'soft-success'">
          {{ poCustomer.credit_position.is_over_limit ? 'Melebihi limit' : 'Cukup' }}
        </Badge>
      </div>

      <div class="space-y-2.5 mt-1.5">
        <div>
          <div class="text-caption">Sisa limit setelah PO ini</div>
          <div class="num-lg" :class="poCustomer.credit_position.remaining_after_order < 0 ? '!text-danger' : ''">
            {{ formatCurrency(poCustomer.credit_position.remaining_after_order) }}
          </div>
          <div class="text-caption">dari limit {{ formatCurrency(poCustomer.credit_position.limit) }}</div>
        </div>

        <SegmentedBar :total="poCustomer.credit_position.limit" :base="poCustomer.credit_position.ar_outstanding"
          :pending="poCustomer.credit_position.order_value" />

        <div class="flex flex-wrap gap-x-4 gap-y-1 text-caption">
          <span class="inline-flex items-center gap-1.5">
            <i class="bg-primary rounded-sm w-2.5 h-2.5"></i>AR berjalan {{ formatCurrency(poCustomer.credit_position.ar_outstanding, { format: 'short', empty: 'Rp 0' }) }}
          </span>
          <span class="inline-flex items-center gap-1.5">
            <i class="bg-primary/40 rounded-sm w-2.5 h-2.5"></i>PO Customer ini {{ formatCurrency(poCustomer.credit_position.order_value, { format: 'short', empty: 'Rp 0' }) }}
          </span>
        </div>
      </div>
    </div>
    </div>

    <div v-if="$slots.default" class="border-slate-200 border-t">
      <slot />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import { formatCurrency, formatDate, formatVolume } from '@/utils/format'
import type { PoCustomerDetail, QuotationPriceTier, QuotationRefundDisplay } from '@/types'
import { buildRefundDisplay } from '@/pages/Quotation/status'
import SegmentedBar from './SegmentedBar.vue'

const props = defineProps<{
  poCustomer: PoCustomerDetail
  pdfLoading: boolean
}>()

const emit = defineEmits<{
  (e: 'open-quotation-pdf'): void
}>()

const PRICE_TIER_LABELS: Record<QuotationPriceTier, string> = { tier_1: 'Tier I', tier_2: 'Tier II', tier_3: 'Tier III' }

const columnCount = computed<number>(
  () => 1 + (props.poCustomer.quotation ? 1 : 0) + (props.poCustomer.credit_position ? 1 : 0),
)

const contactPhone = computed<string | null>(() => {
  const contact = props.poCustomer.quotation?.customer_contact
  return contact ? (contact.mobile ?? contact.phone ?? null) : null
})

const contactLine = computed<string | null>(() => {
  const contact = props.poCustomer.quotation?.customer_contact
  if (!contact) return null
  return [contact.full_name, contact.position].filter(Boolean).join(' · ') || null
})

const contactInitial = computed<string>(
  () => props.poCustomer.quotation?.customer_contact?.full_name?.trim().charAt(0).toUpperCase() || '?',
)

const quotationValidity = computed<string | null>(() => {
  const quotation = props.poCustomer.quotation
  if (!quotation?.masa_berlaku) return null
  return `${formatDate(quotation.masa_berlaku)} – ${formatDate(quotation.sampai_dengan)}`
})

const approvedByLine = computed<string | null>(() => {
  const approver = props.poCustomer.quotation?.approved_by
  if (!approver) return null
  return [approver.name, approver.role].filter(Boolean).join(' · ')
})

const refund = computed<QuotationRefundDisplay | null>(() => buildRefundDisplay(props.poCustomer.quotation))
</script>
