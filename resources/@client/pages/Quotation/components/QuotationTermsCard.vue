<template>
  <CardSection title="Ketentuan">
    <FieldGrid :fields="fields" :unfilled="unfilled" />
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import FieldGrid, { type FieldGridItem } from "@/components/SystemDesign/Data/FieldGrid.vue";
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { formatNumber } from '@/utils/format'
import type { QuotationDetail } from '@/types'
import { shrinkageToleranceText } from '../status'

const props = defineProps<{
  quotation: QuotationDetail
}>()

const isProenergi = computed<boolean>(() => props.quotation.brand === 'proenergi')

const downPaymentText = computed<string>(() => {
  const { dp_persen, dp_keterangan } = props.quotation

  if (!(Number(dp_persen) > 0)) return ''

  return [`${formatNumber(Number(dp_persen))}%`, dp_keterangan].filter(Boolean).join(' — ')
})

const repaymentText = computed<string>(() => {
  const { repayment_persen, repayment_hari } = props.quotation

  if (!(Number(repayment_persen) > 0)) return ''

  return `${formatNumber(Number(repayment_persen))}% / ${formatNumber(Number(repayment_hari) || 0)} hari`
})

const fields = computed<FieldGridItem[]>(() => {
  const q = props.quotation
  const optional: FieldGridItem[] = [
    { label: 'Acuan pembayaran', value: (isProenergi.value && q.acuan_pembayaran) || '' },
    { label: 'Down payment', value: downPaymentText.value },
    { label: 'Repayment', value: repaymentText.value },
    { label: 'Metode pemesanan', value: q.order_method || '' },
    { label: 'Abrasi', value: q.abrasi || '' },
  ]

  return [
    { label: 'Tipe pembayaran', value: q.tipe_pembayaran || '-' },
    ...optional.filter((field) => field.value),
    { label: 'Toleransi penyusutan', value: shrinkageToleranceText(q.toleransi_penyusutan) },
  ]
})

const unfilled = computed<string[]>(() => {
  const q = props.quotation

  return [
    { label: 'acuan pembayaran', unfilled: isProenergi.value && !q.acuan_pembayaran },
    { label: 'metode pemesanan', unfilled: isProenergi.value && !q.order_method },
    { label: 'abrasi', unfilled: isProenergi.value && !q.abrasi },
  ]
    .filter((entry) => entry.unfilled)
    .map((entry) => entry.label)
})
</script>
