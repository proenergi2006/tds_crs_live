<template>
  <ActionCard variant="soft-secondary" icon="ClipboardCheck" overline="Simpan" title="Simpan penawaran"
    description="Setelah disimpan, nomor diberikan dan kamu bisa mengajukan dari halaman detail.">
    <ul class="flex flex-col gap-1.5">
      <li v-for="item in items" :key="item.key" class="flex items-start gap-2">
        <Lucide :icon="item.complete ? 'CheckCircle2' : 'AlertCircle'" class="mt-0.5 w-4 h-4 shrink-0"
          :class="item.complete ? 'text-success' : 'text-amber-600'" />
        <div class="min-w-0">
          <a :href="`#${item.anchor}`" class="text-body-strong hover:underline" @click.prevent="scrollToSection(item.anchor)">
            {{ item.label }}
          </a>
          <div v-if="item.detail" class="text-caption" :class="item.complete ? '' : '!text-amber-700'">{{ item.detail }}</div>
        </div>
      </li>
    </ul>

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
import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import ActionCard from '@/components/SystemDesign/Page/ActionCard.vue'
import type { QuotationFormChecklistItem } from '@/types'

withDefaults(
  defineProps<{
    items: QuotationFormChecklistItem[]
    loading?: boolean
    submitDisabled?: boolean
    submitLabel: string
  }>(),
  { loading: false, submitDisabled: false },
)

const emit = defineEmits<{
  (e: 'cancel'): void
}>()

function scrollToSection(anchor: string): void {
  document.getElementById(anchor)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
</script>
