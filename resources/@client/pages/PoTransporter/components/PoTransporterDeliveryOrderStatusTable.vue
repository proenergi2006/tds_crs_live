<template>
  <div>
    <SimpleTable min-width="640px">
      <template #head>
        <tr class="text-left">
          <th>No. DO</th>
          <th>Produk</th>
          <th class="text-right">Volume</th>
          <th>Jadwal</th>
          <th>Status</th>
          <th v-if="editable" class="w-28"><span class="sr-only">Aksi</span></th>
        </tr>
      </template>

      <tr v-if="deliveryOrderRows.length === 0">
        <td :colspan="columnCount" class="!py-6 text-center">Belum ada Delivery Order.</td>
      </tr>

      <tr v-for="row in deliveryOrderRows" :key="row.deliveryOrder.id" class="align-top">
        <td class="whitespace-nowrap">
          <div>{{ row.deliveryOrder.number }}</div>
          <div class="text-caption">#{{ row.deliveryOrder.trip_no }}</div>
        </td>
        <td>
          <div>{{ deliveryProductLabel(row.deliveryOrder.product) }}</div>
          <div v-if="row.deliveryOrder.supplier" class="text-caption">{{ row.deliveryOrder.supplier.name }}</div>
          <div v-else class="text-caption !text-slate-400">Belum dialokasikan</div>
        </td>
        <td class="text-right whitespace-nowrap">{{ formatVolume(row.deliveryOrder.planned_volume) }}</td>
        <td class="whitespace-nowrap">
          <template v-if="hasSchedule(row.deliveryOrder)">
            <div v-if="row.deliveryOrder.estimated_loading_at">
              <span class="text-caption">Muat</span> {{ formatDateTime(row.deliveryOrder.estimated_loading_at) }}
            </div>
            <div v-if="row.deliveryOrder.estimated_arrival_at">
              <span class="text-caption">Bongkar</span> {{ formatDateTime(row.deliveryOrder.estimated_arrival_at) }}
            </div>
          </template>
          <div v-else class="!text-slate-400">Belum dijadwalkan</div>
          <div v-if="fleetCaption(row)" class="text-caption">{{ fleetCaption(row) }}</div>
        </td>
        <td class="whitespace-nowrap">
          <Badge :variant="deliveryOrderStatusBadgeVariant(row.deliveryOrder.status)">{{ row.deliveryOrder.status_label }}</Badge>
        </td>
        <td v-if="editable" class="text-right whitespace-nowrap">
          <Button v-if="canEdit(row.deliveryOrder)" type="button" variant="outline-secondary" class="!h-8 !px-3"
            @click="emit('edit-delivery-order', row)">
            {{ hasSchedule(row.deliveryOrder) ? 'Ubah' : 'Atur jadwal' }}
          </Button>
        </td>
      </tr>
    </SimpleTable>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Button from '@/components/Base/Button'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import SimpleTable from '@/components/SystemDesign/Data/SimpleTable.vue'
import { deliveryProductLabel } from '@/utils/delivery-product'
import { formatDateTime, formatVolume } from '@/utils/format'
import type { DeliveryOrderStatus, PoTransporterLine, PoTransporterTrip } from '@/types'

import { deliveryOrderStatusBadgeVariant } from '../../DeliveryPlan/deliveryOrderStatus'

interface DeliveryOrderRow {
  line: PoTransporterLine
  deliveryOrder: PoTransporterTrip
}

const props = withDefaults(
  defineProps<{
    lines: PoTransporterLine[]
    editable?: boolean
  }>(),
  { editable: false },
)

const emit = defineEmits<{
  (e: 'edit-delivery-order', payload: { line: PoTransporterLine; deliveryOrder: PoTransporterTrip }): void
}>()

const LOCKED_STATUSES: DeliveryOrderStatus[] = ['in_transit', 'delivered', 'rejected']

const deliveryOrderRows = computed<DeliveryOrderRow[]>(() =>
  props.lines.flatMap(line => line.trips.map(deliveryOrder => ({ line, deliveryOrder }))).sort((a, b) => a.deliveryOrder.trip_no - b.deliveryOrder.trip_no),
)

const columnCount = computed(() => 5 + (props.editable ? 1 : 0))

function hasSchedule(deliveryOrder: PoTransporterTrip): boolean {
  return Boolean(deliveryOrder.estimated_loading_at || deliveryOrder.estimated_arrival_at)
}

function canEdit(deliveryOrder: PoTransporterTrip): boolean {
  return !LOCKED_STATUSES.includes(deliveryOrder.status)
}

function fleetCaption(row: DeliveryOrderRow): string | null {
  const unit = row.deliveryOrder.unit?.label ?? null
  if (row.line.transport_type === 'vessel') return unit

  return [unit, row.deliveryOrder.driver?.name].filter(Boolean).join(' · ') || null
}
</script>
