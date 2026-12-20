<template>
  <ActionCard class="max-md:hidden" variant="soft-secondary" icon="ClipboardCheck" :overline="overline" title="Simpan penawaran"
    description="Setelah disimpan, nomor diberikan dan kamu bisa mengajukan dari halaman detail.">
    <QuotationFormChecklistList :items="items" @select="emit('select', $event)" />

    <Button type="submit" variant="primary" class="inline-flex justify-center items-center gap-2 w-full"
      :disabled="loading || submitDisabled">
      <Lucide v-if="loading" icon="Loader2" class="w-4 h-4 animate-spin" />
      <Lucide v-else icon="Save" class="w-4 h-4" />
      {{ submitLabel }}
    </Button>
    <Button type="button" variant="outline-secondary" class="inline-flex justify-center items-center gap-2 w-full"
      :disabled="loading" @click="emit('cancel')">
      <Lucide icon="ArrowLeft" class="w-4 h-4" />
      Batal
    </Button>
  </ActionCard>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import ActionCard from '@/components/SystemDesign/Page/ActionCard.vue'
import type { QuotationFormChecklistItem } from '@/types'
import QuotationFormChecklistList from './QuotationFormChecklistList.vue'

const props = withDefaults(
  defineProps<{
    items: QuotationFormChecklistItem[]
    missingCount: number
    loading?: boolean
    submitDisabled?: boolean
    submitLabel: string
  }>(),
  { loading: false, submitDisabled: false },
)

const emit = defineEmits<{
  (e: 'cancel'): void
  (e: 'select', anchor: string): void
}>()

const overline = computed<string>(() => (props.missingCount > 0 ? `${props.missingCount} isian wajib kurang` : 'Siap disimpan'))
</script>
