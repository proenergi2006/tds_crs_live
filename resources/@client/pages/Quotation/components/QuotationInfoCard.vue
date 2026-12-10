<template>
  <CardSection title="Informasi penawaran">
    <dl class="gap-4 grid grid-cols-1 sm:grid-cols-3">
      <div class="min-w-0">
        <dt class="text-form-label">Dibuat oleh</dt>
        <dd class="mt-0.5 break-words text-body-strong">{{ quotation.created_by_name || '-' }}</dd>
      </div>

      <div class="min-w-0">
        <dt class="text-form-label">Cabang dan masa berlaku</dt>
        <dd class="mt-0.5">
          <div class="break-words text-body-strong">{{ quotation.branch?.nama_cabang || '-' }}</div>
          <div class="text-caption">{{ periodText }}</div>
        </dd>
      </div>

      <div class="min-w-0">
        <dt class="text-form-label">Kontak tujuan</dt>
        <dd class="mt-0.5">
          <template v-if="contact?.full_name">
            <div class="break-words text-body-strong">{{ contact.full_name }}</div>
            <div v-if="contact.position" class="text-caption">{{ contact.position }}</div>
            <div v-if="contact.mobile" class="text-caption">{{ contact.mobile }}</div>
          </template>
          <span v-else class="text-body-strong">-</span>
        </dd>
      </div>
    </dl>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { formatDateShort } from '@/utils/format'
import type { QuotationDetail } from '@/types'

const props = defineProps<{
  quotation: QuotationDetail
}>()

const contact = computed(() => props.quotation.customer_contact)

const periodText = computed<string>(() => {
  const { masa_berlaku, sampai_dengan } = props.quotation

  if (!masa_berlaku) return '-'

  return sampai_dengan
    ? `${formatDateShort(masa_berlaku)} – ${formatDateShort(sampai_dengan)}`
    : formatDateShort(masa_berlaku)
})
</script>
