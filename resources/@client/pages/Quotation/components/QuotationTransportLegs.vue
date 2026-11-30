<template>
  <div v-if="mode === 'pickup'" class="bg-slate-50 px-4 py-3 border border-slate-200 rounded-xl">
    <div class="text-overline">Referensi transport</div>
    <div class="mt-1 text-body">Tanpa biaya transport</div>
  </div>

  <div v-else-if="transports.length > 0" class="bg-slate-50 px-4 py-3 border border-slate-200 rounded-xl">
    <div class="text-overline">Referensi transport</div>
    <div class="flex flex-col gap-3 mt-2">
      <div v-for="leg in transports" :key="leg.id" class="bg-white px-4 py-3 border border-slate-200 rounded-lg">
        <div class="flex justify-between items-baseline gap-3">
          <span class="text-body-strong">{{ transportLegLabel(leg.transport_type) }}</span>
          <span class="num-sm">
            <span class="text-body-strong">{{ formatCurrency(leg.price) }}</span>
            <span class="text-caption"> / m³</span>
          </span>
        </div>
        <dl class="gap-x-3 gap-y-1 grid grid-cols-[6.5rem_1fr] mt-2 text-body">
          <dt class="text-caption">Transportir</dt>
          <dd class="min-w-0">{{ leg.transporter?.company_name ?? '-' }}</dd>
          <dt class="text-caption">Wilayah angkut</dt>
          <dd class="min-w-0">{{ areaLabel(leg.transport_area) ?? '-' }}</dd>
          <dt class="text-caption">Volume</dt>
          <dd class="num-sm">{{ leg.volume ? `${formatNumber(leg.volume.volume)} ${VOLUME_UNIT}` : '-' }}</dd>
        </dl>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { VOLUME_UNIT, formatCurrency, formatNumber } from '@/utils/format'
import type { QuotationTransport, TransportMode } from '@/types'
import { transportLegLabel } from '../status'

defineProps<{
  mode: TransportMode | null
  transports: QuotationTransport[]
}>()

function areaLabel(area: QuotationTransport['transport_area']): string | null {
  if (!area) return null

  const parts = [
    area.province?.name || area.provinsi?.nama_provinsi,
    area.regency?.name || area.kabupaten?.nama_kabupaten,
    area.name,
  ].filter(Boolean)

  return parts.length ? parts.join(' - ') : null
}
</script>
