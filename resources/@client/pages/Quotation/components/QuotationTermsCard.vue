<template>
  <CardSection title="Ketentuan" description="Pembayaran serta pengiriman dan mutu">
    <div class="gap-4 grid grid-cols-12">
      <div v-for="group in groups" :key="group.title" class="col-span-12 md:col-span-6">
        <div class="space-y-3 p-4 border border-slate-200 rounded-xl h-full">
          <h4 class="text-overline">{{ group.title }}</h4>
          <dl class="flex flex-col gap-4">
            <div v-for="field in group.fields" :key="field.label" class="min-w-0">
              <dt class="text-form-label">{{ field.label }}</dt>
              <dd class="mt-0.5 text-body-strong whitespace-pre-line">{{ field.value }}</dd>
            </div>
          </dl>
        </div>
      </div>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import type { QuotationDetail } from '@/types'
import { shrinkageToleranceText } from '../status'

interface TermField {
  label: string
  value: string
}

interface TermGroup {
  title: string
  fields: TermField[]
}

const props = defineProps<{
  quotation: QuotationDetail
}>()

const groups = computed<TermGroup[]>(() => {
  const q = props.quotation
  const payment: TermField[] = []
  const delivery: TermField[] = []

  if (q.tipe_pembayaran) payment.push({ label: 'Tipe Pembayaran', value: q.tipe_pembayaran })
  if (q.brand === 'proenergi' && q.acuan_pembayaran) {
    payment.push({ label: 'Acuan Pembayaran', value: q.acuan_pembayaran })
  }
  if (Number(q.dp_persen) > 0) {
    payment.push({
      label: 'Down Payment',
      value: `${q.dp_persen}%${q.dp_keterangan ? ` — ${q.dp_keterangan}` : ''}`,
    })
  }
  if (Number(q.repayment_persen) > 0) {
    payment.push({ label: 'Repayment', value: `${q.repayment_persen}% / ${q.repayment_hari || 0} hari` })
  }

  if (q.order_method) delivery.push({ label: 'Metode Pemesanan', value: q.order_method })
  delivery.push({
    label: 'Toleransi Penyusutan',
    value: shrinkageToleranceText(q.toleransi_penyusutan),
  })
  if (q.abrasi) delivery.push({ label: 'Abrasi', value: q.abrasi })

  return [
    { title: 'Pembayaran', fields: payment },
    { title: 'Pengiriman & mutu', fields: delivery },
  ].filter((group) => group.fields.length > 0)
})
</script>
