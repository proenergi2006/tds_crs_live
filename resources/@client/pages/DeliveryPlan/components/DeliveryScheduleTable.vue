<template>
  <div class="space-y-4">
    <section v-if="showHeader" aria-label="Delivery Plan"
      class="bg-white shadow-sm border border-slate-200 rounded-xl overflow-hidden">
      <div class="flex flex-wrap items-stretch gap-5 px-5 py-4 border-slate-100 border-b">
        <DateBlock :date="header.planned_date" placeholder="Belum dijadwalkan" />

        <div class="flex flex-col flex-1 justify-center gap-1.5 min-w-0 basis-[360px]">
          <div class="flex flex-wrap items-baseline gap-2.5">
            <span class="text-caption">No. SO</span>
            <h2 class="text-card-title">{{ header.number }}</h2>
          </div>
          <div class="text-body-strong">{{ header.customer?.company_name || '-' }}</div>
          <div class="flex flex-wrap gap-x-3.5 gap-y-1.5 text-caption">
            <RouterLink v-if="poCustomerLinkable"
              :to="{ name: 'po-customers.show', params: { id: header.po_customer.id } }"
              class="!text-primary hover:underline">
              PO Customer {{ header.po_customer.customer_po_number }}
            </RouterLink>
            <span v-else>PO Customer {{ header.po_customer.customer_po_number }}</span>
          </div>
        </div>

        <div class="flex flex-col justify-center items-end gap-0.5 text-right">
          <span class="text-caption">Total muatan · {{ header.items.length }} produk</span>
          <span class="!text-primary num-display">{{ formatVolume(totalVolume) }}</span>
        </div>
      </div>

      <div class="flex flex-wrap items-start gap-x-8 gap-y-3 px-5 py-4">
        <div class="flex flex-col flex-1 gap-1.5 basis-[360px] min-w-0">
          <div class="flex items-center gap-2 !text-primary text-overline">
            <Lucide icon="MapPin" class="w-4 h-4" />
            Tujuan
          </div>
          <div class="flex flex-wrap items-center gap-2.5">
            <span class="text-body-strong">{{ header.lcr?.site_name || '-' }}</span>
            <Button v-if="canViewLcr" type="button" variant="outline-secondary" size="sm"
              class="inline-flex items-center gap-1.5" title="Lihat detail LCR" @click="emit('view-lcr')">
              <Lucide icon="Info" class="w-3.5 h-3.5" />
              Info LCR
            </Button>
          </div>
          <div v-if="header.lcr?.address" class="text-caption line-clamp-2" :title="header.lcr.address">
            {{ header.lcr.address }}
          </div>
        </div>

        <div class="flex flex-col gap-1.5 min-w-0">
          <div class="text-overline">Akses</div>
          <div class="flex flex-wrap gap-2">
            <span
              class="inline-flex items-center gap-1.5 bg-slate-100 px-2.5 py-1 rounded-full !text-slate-700 text-caption">
              <Lucide icon="Truck" class="w-3.5 h-3.5" />
              {{ truckCapacityLabel }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-caption"
              :class="vesselChip.class">
              <Lucide icon="Ship" class="w-3.5 h-3.5" />
              {{ vesselChip.label }}
            </span>
          </div>
        </div>
      </div>

      <div v-if="header.notes"
        class="flex items-start gap-2.5 bg-amber-50 px-5 py-3 border-amber-200/70 border-t !text-amber-900 text-caption">
        <Lucide icon="MessageSquare" class="mt-0.5 w-4 h-4 shrink-0" />
        <span><strong class="font-semibold">Catatan Marketing:</strong> {{ header.notes }}</span>
      </div>
    </section>

    <CardSection title="Delivery Order">
      <template v-if="stage !== 'split'" #meta>
        <span class="text-caption">{{ summaryText }}</span>
      </template>

      <template v-if="stage !== 'header'" #action>
        <div class="hidden md:flex flex-wrap items-center gap-x-4 gap-y-1 text-caption">
          <span class="inline-flex items-center gap-1.5">
            <i class="inline-block bg-primary/10 border border-primary/40 rounded-sm w-3 h-3"></i>
            Diisi di tahap ini
          </span>
          <span class="inline-flex items-center gap-1.5">
            <i class="inline-block bg-white border border-slate-300 rounded-sm w-3 h-3"></i>
            Sudah diisi tahap sebelumnya
          </span>
          <span class="inline-flex items-center gap-1.5">
            <i class="inline-block bg-slate-100 border border-slate-300 border-dashed rounded-sm w-3 h-3"></i>
            Belum (tahap berikutnya)
          </span>
        </div>
      </template>

      <slot name="after-header" />

      <div class="border border-slate-200 rounded-lg overflow-x-auto">
        <table class="w-full min-w-[1500px] text-body border-separate border-spacing-0">
          <thead>
            <tr>
              <template v-for="column in COLUMNS" :key="column.key">
                <th v-if="!column.group" scope="col" rowspan="2" :class="headCellClass(column)">
                  <span class="block !text-inherit text-form-label">{{ column.label }}</span>
                </th>
                <th v-else-if="groupSpans[column.key]" scope="colgroup" :colspan="groupSpans[column.key]"
                  :class="[headCellClass(column), 'text-center']">
                  <span class="block !text-inherit text-overline">{{ column.group }}</span>
                </th>
              </template>
            </tr>
            <tr>
              <template v-for="column in COLUMNS" :key="column.key">
                <th v-if="column.group" scope="col" :class="headCellClass(column)">
                  <span class="block !text-inherit text-form-label">{{ column.label }}</span>
                </th>
              </template>
            </tr>
          </thead>

          <tbody v-if="groups.length === 0">
            <tr>
              <td :colspan="COLUMNS.length" class="px-4 py-8 text-body text-center">{{ emptyText }}</td>
            </tr>
          </tbody>

          <tbody v-for="(group, groupIndex) in groups" :key="group.itemId">
            <tr v-for="(row, rowIndex) in group.lines" :key="row?.key ?? `empty:${group.itemId}`">
              <template v-for="column in COLUMNS" :key="column.key">
                <template v-if="column.key === 'product'">
                  <td v-if="rowIndex === 0" :rowspan="group.rowspan" :class="productCellClass(groupIndex > 0)">
                    <div class="flex justify-between items-start gap-2">
                      <div class="text-body-strong">{{ productLabel(group.item.product) }}</div>
                      <span v-if="group.complete" title="Lengkap" class="shrink-0">
                        <Lucide icon="CheckCircle2" class="w-4 h-4 text-success" />
                        <span class="sr-only">Lengkap</span>
                      </span>
                    </div>
                    <div class="mt-1.5">
                      <span class="num-md">{{ formatVolume(group.item.volume) }}</span>
                      <span v-if="group.item.source_branch" class="text-caption"
                        :title="`Dari cabang ${group.item.source_branch.name}`">
                        · {{ group.item.source_branch.name }}
                      </span>
                    </div>
                    <template v-if="!group.complete">
                      <div class="mt-1 text-caption" :class="{
                        '!text-amber-600': group.progressTone === 'warning',
                        '!text-danger': group.progressTone === 'danger',
                      }">{{ group.progressText }}</div>
                    </template>

                    <div v-if="editableVolume" class="flex flex-col items-stretch gap-1.5 mt-3">
                      <Button type="button" variant="outline-secondary" size="sm"
                        class="inline-flex justify-center items-center gap-1.5 !border-dashed"
                        :disabled="disabled || group.remainingCents <= 0" :title="group.addTripHint"
                        @click="emit('add-trip', group.itemId)">
                        <Lucide icon="Plus" class="w-3.5 h-3.5" />
                        Trip
                        <span class="sr-only">untuk {{ productLabel(group.item.product) }}</span>
                      </Button>
                      <Button type="button" variant="outline-secondary" size="sm"
                        class="inline-flex justify-center items-center gap-1.5"
                        :disabled="disabled || group.remainingCents <= 0" :title="group.addTripHint"
                        @click="emit('auto-split', group.itemId)">
                        <Lucide icon="Wand2" class="w-3.5 h-3.5" />
                        Bagi otomatis
                        <span class="sr-only">untuk {{ productLabel(group.item.product) }}</span>
                      </Button>
                    </div>
                  </td>
                </template>

                <template v-else-if="!row">
                  <td v-if="column.key === 'no'" :colspan="COLUMNS.length - 1"
                    :class="[bodyCellClass(column, groupIndex > 0 && rowIndex === 0), 'text-center']">
                    <span class="text-body">{{ group.emptyText }}</span>
                  </td>
                </template>

                <td v-else :class="bodyCellClass(column, groupIndex > 0 && rowIndex === 0)">
                <div v-if="column.key === 'no'" class="flex items-center gap-2">
                  <div>
                    <div v-if="row.saved" class="text-body-strong">{{ row.saved.number }}</div>
                    <div :class="row.saved ? 'text-caption' : 'text-body'">Trip {{ row.tripNo }}</div>
                  </div>
                  <Lucide v-if="row.locked" icon="Lock" class="w-3.5 h-3.5 text-slate-400"
                    title="Delivery Order sudah diproses" />
                  <button v-else-if="editableVolume" type="button"
                    class="disabled:opacity-50 p-0.5 rounded text-slate-400 hover:text-danger"
                    title="Hapus Delivery Order" :disabled="disabled" @click="emit('remove', row.key)">
                    <Lucide icon="Trash2" class="w-4 h-4" />
                    <span class="sr-only">Hapus {{ rowLabel(group, row) }}</span>
                  </button>
                </div>

                <RouterLink
                  v-else-if="column.key === 'po' && poTransporterLinkable && row.saved?.transport.po_transporter && !showsDash(column, row)"
                  :to="{ name: 'po-transporters.show', params: { id: row.saved.transport.po_transporter.id } }"
                  class="!text-primary text-body-strong hover:underline">
                  {{ textOf(row, 'po') }}
                </RouterLink>

                <div v-else-if="column.key === 'volume' && editableVolume && !row.locked"
                  class="flex items-start gap-2">
                  <label class="block">
                    <span class="sr-only">Volume {{ rowLabel(group, row) }}</span>
                    <NumberField :model-value="row.volume" class="w-40" :decimals="2" :min="0"
                      :suffix="VOLUME_UNIT" :error="rowErrors[row.key]" :disabled="disabled"
                      @update:model-value="emit('update:volume', { key: row.key, value: $event })" />
                  </label>
                </div>

                <div v-else-if="column.key === 'location' && row.saved?.stock_allocation && !showsDash(column, row)">
                  <div class="text-body">{{ textOf(row, 'location') }}</div>
                  <div class="flex items-center gap-1.5 text-caption">
                    <RouterLink v-if="canViewStockAllocation && row.saved.stock_allocation.number"
                      :to="{ name: 'stock-allocations.show', params: { id: deliveryPlanId } }"
                      class="!text-primary hover:underline">
                      {{ row.saved.stock_allocation.number }}
                    </RouterLink>
                    <span v-else>{{ row.saved.stock_allocation.number }}</span>
                  </div>
                </div>

                <span v-else-if="showsDash(column, row)" class="text-slate-300">—</span>

                <span v-else :class="STRONG_COLUMNS.includes(column.key) ? 'text-body-strong' : 'text-body'">
                  {{ textOf(row, column.key) }}
                </span>
                </td>
              </template>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="$slots.footer" class="mt-3">
        <slot name="footer" />
      </div>
    </CardSection>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import DateBlock from '@/components/SystemDesign/Data/DateBlock.vue'
import NumberField from '@/components/SystemDesign/Form/NumberField.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { useAuthStore } from '@/stores/auth'
import { deliveryProductLabel } from '@/utils/delivery-product'
import { formatCurrency, formatDateTime, formatNumber, formatVolume, toCents, VOLUME_UNIT } from '@/utils/format'
import type {
  DeliveryProduct,
  DeliverySchedule,
  DeliveryScheduleDraftRow,
  DeliveryScheduleItem,
  DeliveryScheduleRow,
  DeliveryScheduleStage,
} from '@/types'

type ColumnKey =
  | 'no'
  | 'product'
  | 'volume'
  | 'location'
  | 'transporter'
  | 'type'
  | 'po'
  | 'rate'
  | 'unit'
  | 'driver'
  | 'planned_loading'
  | 'loaded_at'
  | 'loaded_volume'
  | 'received_at'
  | 'received_volume'
  | 'shrinkage'

interface ScheduleColumn {
  key: ColumnKey
  group: string
  label: string
  owner: number
}

interface DisplayRow {
  key: string
  id: number | null
  itemId: number
  saved: DeliveryScheduleRow | null
  volume: number | null
  locked: boolean
  tripNo: number
}

interface ProductGroup {
  itemId: number
  item: DeliveryScheduleItem
  lines: (DisplayRow | null)[]
  rowspan: number
  remainingCents: number
  complete: boolean
  progressText: string
  progressTone: 'muted' | 'warning' | 'danger'
  addTripHint: string
  emptyText: string
}

type CellTone = 'mine' | 'done' | 'later'

const props = withDefaults(
  defineProps<{
    schedule: DeliverySchedule
    stage: DeliveryScheduleStage
    deliveryPlanId: number
    draft?: DeliveryScheduleDraftRow[] | null
    rowErrors?: Record<string, string>
    disabled?: boolean
    showHeader?: boolean
    poCustomerLinkable?: boolean
    poTransporterLinkable?: boolean
    emptyText?: string
    revealData?: boolean
  }>(),
  {
    draft: null,
    rowErrors: () => ({}),
    disabled: false,
    showHeader: true,
    poCustomerLinkable: false,
    poTransporterLinkable: false,
    emptyText: 'Belum dibagi menjadi Delivery Order.',
    revealData: false,
  },
)

const emit = defineEmits<{
  (e: 'update:volume', payload: { key: string; value: number }): void
  (e: 'remove', key: string): void
  (e: 'add-trip', itemId: number): void
  (e: 'auto-split', itemId: number): void
  (e: 'view-lcr'): void
}>()

const auth = useAuthStore()

const STAGE_ORDER: Record<DeliveryScheduleStage, number> = {
  header: 99,
  split: 1,
  transport: 3,
  loading: 4,
  pod: 5,
}

const TRANSPORT_TYPE_LABEL = { truck: 'Truk', vessel: 'Kapal' } as const

const COLUMNS: ScheduleColumn[] = [
  { key: 'product', group: '', label: 'Produk', owner: 1 },
  { key: 'no', group: 'Delivery Order', label: 'Delivery Order', owner: 1 },
  { key: 'volume', group: 'Delivery Order', label: 'Volume rencana', owner: 1 },
  { key: 'location', group: 'Stock Allocation', label: 'Supplier', owner: 2 },
  { key: 'transporter', group: 'PO Transporter', label: 'Transportir', owner: 3 },
  { key: 'type', group: 'PO Transporter', label: 'Moda', owner: 3 },
  { key: 'po', group: 'PO Transporter', label: 'No. PO Transporter', owner: 3 },
  { key: 'rate', group: 'PO Transporter', label: 'Tarif', owner: 3 },
  { key: 'unit', group: 'PO Transporter', label: 'Plat', owner: 3 },
  { key: 'driver', group: 'PO Transporter', label: 'Driver', owner: 3 },
  { key: 'planned_loading', group: 'PO Transporter', label: 'Est. loading', owner: 3 },
  { key: 'loaded_at', group: 'Delivery Schedule', label: 'Tgl jam loading', owner: 4 },
  { key: 'loaded_volume', group: 'Delivery Schedule', label: 'Volume loading', owner: 4 },
  { key: 'received_at', group: 'POD', label: 'Tgl terima', owner: 5 },
  { key: 'received_volume', group: 'POD', label: 'Volume terima', owner: 5 },
  { key: 'shrinkage', group: 'POD', label: 'Susut', owner: 5 },
]

const STRONG_COLUMNS: ColumnKey[] = ['no', 'po']

const stageIndex = computed(() => STAGE_ORDER[props.stage])

const canViewStockAllocation = computed(() => auth.can('stock-allocation.view'))

const canViewLcr = computed(() => !!props.schedule.header.lcr?.id && auth.can('logistik.lcr.verify'))

const groupSpans = computed(() => {
  const spans: Partial<Record<ColumnKey, number>> = {}
  let start: ScheduleColumn | null = null
  for (const column of COLUMNS) {
    if (!column.group) {
      start = null
    } else if (start && start.group === column.group) {
      spans[start.key] = (spans[start.key] ?? 1) + 1
    } else {
      start = column
      spans[column.key] = 1
    }
  }
  return spans
})

const header = computed(() => props.schedule.header)

const savedById = computed(() => new Map(props.schedule.rows.map(row => [row.id, row])))

const displayRows = computed<DisplayRow[]>(() => {
  if (props.draft) {
    const lastNo = new Map<number, number>()

    for (const row of props.draft) {
      const kept = row.id !== null ? savedById.value.get(row.id) : undefined
      if (kept) lastNo.set(row.itemId, Math.max(lastNo.get(row.itemId) ?? 0, kept.trip_no))
    }

    return props.draft.map(row => {
      const saved = row.id !== null ? (savedById.value.get(row.id) ?? null) : null
      let tripNo = saved?.trip_no ?? 0

      if (!saved) {
        tripNo = (lastNo.get(row.itemId) ?? 0) + 1
        lastNo.set(row.itemId, tripNo)
      }

      return {
        key: row.key,
        id: row.id,
        itemId: row.itemId,
        tripNo,
        saved,
        volume: row.volume,
        locked: saved?.is_locked ?? false,
      }
    })
  }

  return props.schedule.rows.map(row => ({
    key: `trip:${row.id}`,
    id: row.id,
    itemId: row.delivery_plan_item_id,
    saved: row,
    tripNo: row.trip_no,
    volume: row.planned_volume,
    locked: row.is_locked,
  }))
})

const editableVolume = computed(() => props.stage === 'split' && props.draft !== null)

const groups = computed<ProductGroup[]>(() =>
  header.value.items.map(item => {
    const rows = displayRows.value.filter(row => row.itemId === item.delivery_plan_item_id)
    if (!props.draft) rows.sort((a, b) => a.tripNo - b.tripNo)

    const volumeCents = toCents(item.volume)
    const splitCents = rows.reduce((sum, row) => sum + toCents(row.volume ?? 0), 0)
    const remainingCents = volumeCents - splitCents
    const complete = splitCents > 0 && remainingCents === 0
    let progressText = ''
    let progressTone: ProductGroup['progressTone'] = 'muted'
    if (!complete) {
      if (remainingCents < 0) {
        progressText = `lebih ${formatVolume(-remainingCents / 100)}`
        progressTone = 'danger'
      } else if (splitCents === 0) {
        progressText = 'Belum dibagi'
      } else {
        progressText = `sisa ${formatVolume(remainingCents / 100)}`
        progressTone = 'warning'
      }
    }

    return {
      itemId: item.delivery_plan_item_id,
      item,
      lines: rows.length > 0 ? rows : [null],
      rowspan: Math.max(rows.length, 1),
      remainingCents,
      complete,
      progressText,
      progressTone,
      addTripHint: remainingCents > 0 ? `Volume baru ${formatVolume(remainingCents / 100)}` : 'Nonaktif, tidak ada sisa volume',
      emptyText: editableVolume.value ? 'Belum ada trip. Tekan + Trip untuk menambah.' : props.emptyText,
    }
  }),
)

const totalVolume = computed(() => header.value.items.reduce((sum, item) => sum + toCents(item.volume), 0) / 100)

const truckCapacityLabel = computed(() => {
  const capacity = header.value.lcr?.truck_capacity
  const min = capacity?.min ?? null
  const max = capacity?.max ?? null

  if (min === null && max === null) return 'Kapasitas truk belum disurvei'
  if (min === null || min === max) return `Truk maks. ${formatNumber(max ?? 0)} ${VOLUME_UNIT}`
  if (max === null) return `Truk min. ${formatNumber(min)} ${VOLUME_UNIT}`

  return `Truk ${formatNumber(min)} – ${formatNumber(max)} ${VOLUME_UNIT}`
})

const vesselChip = computed(() => {
  const vessel = header.value.lcr?.supports_vessel_delivery

  if (vessel == null) return { label: 'Akses kapal belum disurvei', class: 'bg-slate-100 text-slate-500' }

  return vessel
    ? { label: 'Bisa kapal', class: 'bg-emerald-50 text-emerald-700' }
    : { label: 'Tanpa akses kapal', class: 'bg-slate-100 text-slate-500' }
})

const summaryText = computed(() => {
  const rows = props.schedule.rows
  if (rows.length === 0) return 'Belum ada Delivery Order'

  const items = header.value.items
  const total = items.reduce((sum, item) => sum + toCents(item.volume), 0)
  const split = items.reduce((sum, item) => sum + toCents(item.split_volume), 0)

  return `${rows.length} Delivery Order · dibagi ${formatVolume(split / 100)} dari ${formatVolume(total / 100)}`
})

function productLabel(product: DeliveryProduct | null): string {
  return deliveryProductLabel(product)
}

function toneOf(column: ScheduleColumn): CellTone {
  if (column.owner === stageIndex.value) return 'mine'

  return column.owner > stageIndex.value ? 'later' : 'done'
}

function headCellClass(column: ScheduleColumn): string {
  const tone = toneOf(column)
  const sticky = column.key === 'product'
  const background = {
    mine: 'from-primary/15 to-primary/15 text-primary',
    later: 'from-slate-100 to-slate-100 text-slate-500',
    done: 'from-slate-100 to-slate-100 text-slate-700',
  }[tone]

  return [
    'whitespace-nowrap border-b border-r border-b-slate-300 border-r-slate-200 px-2.5 py-2 text-left align-bottom',
    sticky ? 'sticky left-0 z-20 bg-white bg-gradient-to-r' : 'bg-gradient-to-r',
    background,
  ].join(' ')
}

function bodyCellClass(column: ScheduleColumn, groupStart = false): string {
  return [
    'whitespace-nowrap border-b border-r border-slate-200 px-2.5 py-2 align-middle last:border-r-0',
    groupStart ? 'border-t-2 border-t-slate-300' : '',
    toneOf(column) === 'mine' ? 'bg-primary/[0.04]' : '',
  ].join(' ')
}

function productCellClass(groupStart: boolean): string {
  const mine = stageIndex.value === 1

  return [
    'sticky left-0 z-10 w-[250px] min-w-[250px] max-w-[250px] border-b border-r border-slate-200 bg-white px-2.5 py-2 align-top',
    groupStart ? 'border-t-2 border-t-slate-300' : '',
    mine ? 'bg-gradient-to-r from-primary/[0.04] to-primary/[0.04]' : '',
  ].join(' ')
}

function rowLabel(group: ProductGroup, row: DisplayRow): string {
  return `Trip ${row.tripNo} ${productLabel(group.item.product)}`
}

function textOf(row: DisplayRow, key: ColumnKey): string | null {
  const saved = row.saved

  switch (key) {
    case 'volume':
      return row.volume !== null ? formatVolume(row.volume) : null
    case 'location':
      return saved?.stock_allocation?.supplier?.name ?? null
    case 'transporter':
      return saved?.transport.transporter?.name ?? null
    case 'type': {
      const type = saved?.transport.transport_type
      return type ? TRANSPORT_TYPE_LABEL[type] : null
    }
    case 'po':
      return saved?.transport.po_transporter?.number ?? null
    case 'rate':
      return saved?.transport.rate != null ? `${formatCurrency(saved.transport.rate)}/${VOLUME_UNIT}` : null
    case 'unit':
      return saved?.transport.unit?.label ?? null
    case 'driver':
      return saved?.transport.driver?.name ?? null
    case 'planned_loading':
      return formatDateTime(saved?.transport.planned_loading_at) ?? null
    case 'loaded_at':
      return formatDateTime(saved?.loading.loaded_at) ?? null
    case 'loaded_volume':
      return saved?.loading.loaded_volume != null ? formatVolume(saved.loading.loaded_volume) : null
    case 'received_at':
      return formatDateTime(saved?.pod.received_at) ?? null
    case 'received_volume':
      return saved?.pod.received_volume != null ? formatVolume(saved.pod.received_volume) : null
    case 'shrinkage':
      return saved?.pod.shrinkage_volume != null ? formatVolume(saved.pod.shrinkage_volume) : null
    default:
      return null
  }
}

function showsDash(column: ScheduleColumn, row: DisplayRow): boolean {
  return textOf(row, column.key) === null || (!props.revealData && toneOf(column) === 'later')
}
</script>
