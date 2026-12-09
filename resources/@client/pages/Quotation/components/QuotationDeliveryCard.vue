<template>
  <CardSection title="Pengiriman dan transport">
    <FieldGrid :fields="fields" />
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import FieldGrid, { type FieldGridItem } from "@/components/SystemDesign/Data/FieldGrid.vue";
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import type { QuotationDetail } from '@/types'

const props = defineProps<{
  quotation: QuotationDetail
}>()

const MISSING_TEXT = 'Belum diisi'

const fields = computed<FieldGridItem[]>(() => {
  const q = props.quotation
  const location = q.lokasi_pengiriman?.trim()
  const handover = q.keterangan?.trim()

  const delivery = [q.type_pengiriman, q.metode].filter(Boolean).join(' - ')

  return [
    { label: 'Pengiriman', value: delivery || '-' },
    { label: 'Lokasi kirim', value: location || MISSING_TEXT, missing: !location },
    { label: 'Titik serah terima', value: handover || MISSING_TEXT, missing: !handover },
  ]
})
</script>
