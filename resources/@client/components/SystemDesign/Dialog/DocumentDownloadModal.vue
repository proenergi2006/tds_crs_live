<template>
  <Dialog :open="open" size="xl" @close="$emit('close')">
    <Dialog.Panel :class="PHONE_FULL_PANEL">
      <div class="flex justify-between items-start gap-3 px-6 py-4 border-line border-b" :class="PHONE_FULL_HEADER">
        <div class="flex items-start gap-3 min-w-0">
          <div class="flex justify-center items-center bg-primary-subtle rounded-full w-10 h-10 text-primary-text shrink-0">
            <Lucide icon="Printer" class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <h3 class="text-section-title">Download / Cetak Dokumen Customer</h3>
            <p v-if="customerName" class="text-caption text-ink-tertiary truncate">{{ customerName }}</p>
          </div>
        </div>
        <button type="button" aria-label="Tutup" class="text-ink-tertiary hover:text-ink-secondary"
          :class="PHONE_CLOSE_BUTTON" :disabled="loading" @click="$emit('close')">
          <Lucide icon="X" class="w-5 h-5" />
        </button>
      </div>

      <div class="space-y-4 p-6 max-md:min-h-0 max-md:flex-1 max-md:overflow-y-auto">
        <div class="flex sm:flex-row flex-col sm:items-center gap-4 bg-primary-subtle p-4 border border-primary-border rounded-lg">
          <div class="flex justify-center items-center bg-primary-subtle rounded-full w-10 h-10 text-primary-text shrink-0">
            <Lucide icon="Layers" class="w-5 h-5" />
          </div>
          <div class="flex-1 min-w-0">
            <div class="text-body-strong text-ink">Cetak Semua Dokumen</div>
            <p class="text-caption text-ink-tertiary">
              Unduh seluruh dokumen ({{ documentCards.length }} file) dalam satu paket PDF gabungan
            </p>
          </div>
          <Button variant="primary" class="shrink-0" :disabled="loading" @click="choose('bulk', 'download')">
            <Lucide v-if="isBusy('bulk', 'download', loading)" icon="Loader2" class="mr-2 w-4 h-4 animate-spin" />
            <Lucide v-else icon="Download" class="mr-2 w-4 h-4" />
            Download Semua
          </Button>
        </div>

        <div class="text-overline text-ink-tertiary">Pilih Dokumen Individual</div>

        <div class="gap-3 grid grid-cols-1 sm:grid-cols-2">
          <div v-for="card in documentCards" :key="card.key"
            class="flex flex-col gap-3 p-4 border border-line rounded-lg">
            <div class="flex items-start gap-3">
              <Lucide icon="FileText" class="mt-0.5 w-5 h-5 text-ink-tertiary shrink-0" />
              <div class="min-w-0">
                <div class="text-body-strong text-ink">{{ card.label }}</div>
                <p class="text-caption text-ink-tertiary">{{ card.description }}</p>
              </div>
            </div>
            <div class="flex gap-2 mt-auto">
              <Button variant="outline-secondary" class="flex-1" :disabled="loading" @click="choose(card.key, 'preview')">
                <Lucide v-if="isBusy(card.key, 'preview', loading)" icon="Loader2" class="mr-2 w-4 h-4 animate-spin" />
                <Lucide v-else icon="Eye" class="mr-2 w-4 h-4" />
                Preview
              </Button>
              <Button variant="outline-primary" class="flex-1" :disabled="loading" @click="choose(card.key, 'download')">
                <Lucide v-if="isBusy(card.key, 'download', loading)" icon="Loader2" class="mr-2 w-4 h-4 animate-spin" />
                <Lucide v-else icon="Download" class="mr-2 w-4 h-4" />
                Download
              </Button>
            </div>
          </div>
        </div>
      </div>

      <div class="flex justify-end px-6 py-4 border-line border-t" :class="PHONE_FULL_FOOTER">
        <Button variant="outline-secondary" class="max-md:w-full max-md:min-h-10" :disabled="loading" @click="$emit('close')">Tutup</Button>
      </div>
    </Dialog.Panel>
  </Dialog>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import { Dialog } from '@/components/Base/Headless'
import {
  PHONE_CLOSE_BUTTON,
  PHONE_FULL_FOOTER,
  PHONE_FULL_HEADER,
  PHONE_FULL_PANEL,
} from '@/components/SystemDesign/Dialog/phoneFullScreen'

export type DownloadableDocument = 'data-customer' | 'sales-review' | 'credit-application' | 'lcr' | 'bulk'
export type DocumentAction = 'preview' | 'download'

const props = withDefaults(
  defineProps<{
    open: boolean
    loading?: boolean
    customerName?: string | null
    closeAfterAction?: boolean
  }>(),
  {
    loading: false,
    customerName: null,
    closeAfterAction: false,
  },
)

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'select', document: DownloadableDocument, action: DocumentAction): void
}>()

const documentCards: { key: DownloadableDocument; label: string; description: string }[] = [
  { key: 'data-customer', label: 'Data Customer', description: 'Formulir aplikasi & data utama customer' },
  { key: 'sales-review', label: 'Sales Review', description: 'Hasil review & evaluasi sales' },
  { key: 'credit-application', label: 'Credit Application', description: 'Pengajuan limit kredit & termin pembayaran' },
  { key: 'lcr', label: 'LCR', description: 'Data site / lokasi pengiriman customer' },
]

const lastClicked = ref<{ document: DownloadableDocument; action: DocumentAction } | null>(null)

watch(
  () => props.loading,
  (now, before) => {
    if (before && !now && props.closeAfterAction && props.open) emit('close')
  },
)

function choose(document: DownloadableDocument, action: DocumentAction): void {
  lastClicked.value = { document, action }
  emit('select', document, action)
}

function isBusy(document: DownloadableDocument, action: DocumentAction, loading: boolean): boolean {
  return loading && lastClicked.value?.document === document && lastClicked.value?.action === action
}
</script>
