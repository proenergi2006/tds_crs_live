<template>
  <div class="flex flex-col gap-3 md:grid md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] md:items-center">
    <div class="flex flex-col gap-3">
      <div class="text-overline">Asal</div>
      <div v-if="groups.length === 0" class="text-caption">Belum ada Delivery Order</div>
      <div v-for="group in groups" :key="group.key" class="flex flex-col gap-0.5 px-3 py-2.5 border border-slate-200 rounded-lg">
        <div class="text-body-strong">{{ group.supplier }}</div>
        <div v-if="groups.length > 1" class="text-caption">{{ group.orderCount }} DO · {{ formatVolume(group.volume) }}</div>
        <template v-if="group.address !== undefined">
          <div v-if="group.address === null" class="text-caption !text-slate-400">Alamat belum diisi</div>
          <div v-else class="text-caption break-words">{{ group.address }}</div>
        </template>
      </div>
    </div>

    <div class="flex justify-center text-slate-400">
      <Lucide icon="ArrowRight" class="w-5 h-5 rotate-90 md:rotate-0" />
    </div>

    <div class="flex flex-col gap-3">
      <div class="text-overline">Tujuan</div>
      <div class="flex flex-col gap-0.5 px-3 py-2.5 border border-slate-200 rounded-lg">
        <div class="text-body-strong">{{ destination.siteName ?? 'Lokasi belum ditentukan' }}</div>
        <div v-if="destination.customer" class="text-caption">{{ destination.customer }}</div>
        <div v-if="destination.address" class="text-caption break-words">{{ destination.address }}</div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import Lucide from '@/components/Base/Lucide'
import { formatVolume } from '@/utils/format'

interface RouteGroup {
  key: string | number
  supplier: string
  address?: string | null
  orderCount: number
  volume: number
}

interface RouteDestination {
  siteName: string | null
  address: string | null
  customer: string | null
}

defineProps<{
  groups: RouteGroup[]
  destination: RouteDestination
}>()
</script>
