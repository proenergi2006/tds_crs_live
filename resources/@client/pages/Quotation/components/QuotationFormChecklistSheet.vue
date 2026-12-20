<template>
  <Dialog :open="open" @close="emit('close')">
    <Dialog.Panel
      class="fixed inset-x-0 bottom-0 mx-0 rounded-t-xl rounded-b-none w-full sm:w-full max-h-[85vh] overflow-y-auto pb-[env(safe-area-inset-bottom)]">
      <Dialog.Title class="justify-between gap-3 px-4 py-2">
        <h2 class="text-card-title">Kelengkapan</h2>
        <button type="button" aria-label="Tutup"
          class="hover:bg-muted p-2.5 rounded-lg text-ink-tertiary hover:text-ink-secondary transition"
          @click="emit('close')">
          <Lucide icon="X" class="w-5 h-5" />
        </button>
      </Dialog.Title>

      <Dialog.Description class="px-4 py-3">
        <QuotationFormChecklistList :items="items" @select="emit('select', $event)" />
      </Dialog.Description>
    </Dialog.Panel>
  </Dialog>
</template>

<script setup lang="ts">
import Lucide from '@/components/Base/Lucide'
import { Dialog } from '@/components/Base/Headless'
import type { QuotationFormChecklistItem } from '@/types'
import QuotationFormChecklistList from './QuotationFormChecklistList.vue'

defineProps<{
  open: boolean
  items: QuotationFormChecklistItem[]
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'select', anchor: string): void
}>()
</script>
