<template>
  <CardSection title="Riwayat pembatalan" flush>
    <div
      v-for="entry in history"
      :key="entry.id"
      class="flex flex-wrap items-start gap-4 px-5 py-4 border-slate-200 border-t first:border-t-0"
    >
      <div class="flex-1 basis-[260px] min-w-0">
        <div class="flex flex-wrap items-center gap-2.5">
          <span class="text-body-strong font-mono">{{ entry.number }}</span>
          <Badge variant="soft-danger">Dibatalkan</Badge>
        </div>

        <div class="mt-1 text-body">{{ entry.supplier?.name ?? '-' }}</div>

        <div class="mt-1 text-caption">
          dibatalkan
          <template v-if="entry.cancelled_at">{{ formatDateTime(entry.cancelled_at) }}</template>
          oleh {{ entry.canceller?.name ?? '-' }}
        </div>

        <div v-if="entry.cancel_reason" class="mt-1 text-caption whitespace-pre-line">
          Alasan: “{{ entry.cancel_reason }}”
        </div>
      </div>

      <div class="text-right">
        <div class="num-md">{{ formatVolume(entryVolume(entry)) }}</div>
        <div class="text-caption">{{ entry.lines.length }} produk</div>
      </div>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { formatDateTime, formatVolume, toCents } from '@/utils/format'
import type { StockAllocationHistoryEntry } from '@/types'

defineProps<{
  history: StockAllocationHistoryEntry[]
}>()

function entryVolume(entry: StockAllocationHistoryEntry): number {
  return entry.lines.reduce((sum, line) => sum + toCents(Number(line.volume)), 0) / 100
}
</script>
