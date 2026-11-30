<template>
  <CardSection :title="`Delivery Order · ${trips.length} trip`" flush>
    <div class="max-h-[300px] overflow-y-auto">
      <table class="w-full text-body">
        <thead class="top-0 z-10 sticky">
          <tr class="bg-slate-50 text-caption text-left">
            <th class="px-5 py-2 font-medium">Trip</th>
            <th class="px-5 py-2 font-medium">Nomor DO</th>
            <th class="px-5 py-2 font-medium">Produk</th>
            <th class="px-5 py-2 font-medium text-right">Volume</th>
            <th class="px-5 py-2 font-medium">Status</th>
            <th class="px-5 py-2 font-medium">PO Transporter</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="trip in trips" :key="trip.id" class="border-slate-200 border-t">
            <td class="px-5 py-2 num-sm">{{ trip.trip_no }}</td>
            <td class="px-5 py-2 text-body-strong">{{ trip.number }}</td>
            <td class="px-5 py-2">{{ trip.product?.label ?? '-' }}</td>
            <td class="px-5 py-2 text-right num-sm">{{ formatVolume(Number(trip.planned_volume)) }}</td>
            <td class="px-5 py-2">
              <Badge variant="soft-secondary">{{ trip.status_label }}</Badge>
            </td>
            <td class="px-5 py-2">
              <template v-if="trip.po_transporter">
                <RouterLink
                  v-if="canViewPoTransporter"
                  :to="{ name: 'po-transporters.show', params: { id: trip.po_transporter.id } }"
                  class="!text-primary hover:underline"
                >
                  {{ trip.po_transporter.number }}
                </RouterLink>
                <template v-else>{{ trip.po_transporter.number }}</template>
              </template>
              <template v-else>-</template>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

import Badge from '@/components/SystemDesign/Data/Badge.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { useAuthStore } from '@/stores/auth'
import { formatVolume } from '@/utils/format'
import type { StockAllocationTripRow } from '@/types'

defineProps<{
  trips: StockAllocationTripRow[]
}>()

const auth = useAuthStore()

const canViewPoTransporter = computed<boolean>(() => auth.can('po-transporter.view'))
</script>
