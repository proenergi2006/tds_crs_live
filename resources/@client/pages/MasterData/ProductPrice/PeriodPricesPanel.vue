<template>
  <DataTable :min-width="view === 'ceo' ? '1500px' : '1050px'" v-model:search="search" :loading="loading"
    :empty="filteredRows.length === 0" :colspan="view === 'ceo' ? 10 : 7" :show-footer="true" :paginated="false"
    :show-toolbar="true" :total="filteredRows.length" :active-filter-count="activeFilterCount"
    search-placeholder="Cari produk / cabang..." loading-text="Memuat data harga..."
    empty-description="Tidak ada data harga untuk filter ini.">
    <template #filters>
      <div class="space-y-4 p-1">
        <div>
          <div class="px-3 pt-1 pb-2 text-overline">Cabang</div>
          <FormSelect v-model="filterCabang">
            <option value="">Semua Cabang</option>
            <option v-for="cabang in cabangs" :key="cabang.id_cabang" :value="cabang.id_cabang">
              {{ cabang.nama_cabang }}
            </option>
          </FormSelect>
        </div>
        <div>
          <div class="px-3 pb-2 text-overline">Produk</div>
          <FormSelect v-model="filterProduk">
            <option value="">Semua Produk</option>
            <option v-for="produk in produks" :key="produk.id_produk" :value="produk.id_produk">
              {{ produk.nama_produk }}
              <template v-if="produk.ukuran">
                ({{ produk.ukuran.nama_ukuran }} {{ produk.ukuran.satuan?.nama_satuan }})
              </template>
            </option>
          </FormSelect>
        </div>
        <div class="pt-3 border-line border-t">
          <Button type="button" variant="outline-secondary" class="w-full" :disabled="activeFilterCount === 0"
            @click="filterCabang = ''; filterProduk = ''">
            Clear Filter
          </Button>
        </div>
      </div>
    </template>

    <template #head-group>
      <Table.Th rowspan="2" class="w-36 align-middle">Cabang</Table.Th>
      <Table.Th rowspan="2" class="align-middle">Produk</Table.Th>
      <Table.Th rowspan="2" class="w-24 text-center align-middle">Basis Jual</Table.Th>
      <Table.Th rowspan="2" class="w-[150px] text-right align-middle">COGS Material</Table.Th>
      <Table.Th colspan="2" class="w-[300px] text-center">Price List</Table.Th>
      <Table.Th v-if="view === 'ceo'" colspan="3" class="w-[450px] text-center">Approval Tier</Table.Th>
      <Table.Th rowspan="2" class="w-36 text-center align-middle">Aksi</Table.Th>
    </template>

    <template #head>
      <Table.Th class="text-right">TDS</Table.Th>
      <Table.Th class="text-right">PE</Table.Th>
      <template v-if="view === 'ceo'">
        <Table.Th class="text-right">Tier I · BM</Table.Th>
        <Table.Th class="text-right">Tier II · OM</Table.Th>
        <Table.Th class="text-right">Tier III · CEO</Table.Th>
      </template>
    </template>

    <template #body>
      <template v-for="group in groupedRows" :key="group.branchId">
        <Table.Tr v-for="(item, idx) in group.items" :key="item.id" class="hover:bg-subtle transition">
          <Table.Td v-if="idx === 0" :rowspan="group.items.length" class="bg-surface text-body-strong align-top">
            <span class="line-clamp-2" :title="group.name">{{ group.name }}</span>
          </Table.Td>

          <Table.Td class="text-body">
            <div class="flex flex-wrap items-start gap-x-2 gap-y-1">
              <span class="text-body-strong">{{ item.product?.nama_produk ?? '-' }}</span>
              <Badge v-if="item.needs_reverification" size="sm" variant="soft-warning" class="whitespace-nowrap">
                Perlu konfirmasi
              </Badge>
            </div>
            <div v-if="ukuranText(item)" class="mt-0.5 text-caption">Komposisi: {{ ukuranText(item) }}</div>
          </Table.Td>

          <Table.Td class="text-body text-center capitalize">
            {{ item.cogs_basis || '-' }}
          </Table.Td>

          <Table.Td class="w-36 text-body-strong text-right num-sm" :class="zeroClass(item.cogs_material_price)">
            {{ formatCurrency(item.cogs_material_price) }}
          </Table.Td>

          <Table.Td class="text-body-strong text-right whitespace-nowrap num-sm" :class="zeroClass(item.price_list)">
            {{ formatCurrency(item.price_list) }}
          </Table.Td>

          <Table.Td class="text-body-strong text-right whitespace-nowrap num-sm" :class="zeroClass(item.price_list_pe)">
            {{ formatCurrency(item.price_list_pe) }}
          </Table.Td>

          <template v-if="view === 'ceo'">
            <Table.Td class="text-body-strong text-right whitespace-nowrap num-sm" :class="zeroClass(item.bm_price)">
              {{ formatCurrency(item.bm_price) }}
            </Table.Td>

            <Table.Td class="text-body-strong text-right whitespace-nowrap num-sm" :class="zeroClass(item.om_price)">
              {{ formatCurrency(item.om_price) }}
            </Table.Td>

            <Table.Td class="text-body-strong text-right whitespace-nowrap num-sm" :class="zeroClass(item.ceo_price)">
              {{ formatCurrency(item.ceo_price) }}
            </Table.Td>
          </template>

          <Table.Td class="text-center">
            <RowActions v-if="canEdit" :primary="{ label: 'Edit', icon: 'Edit', onClick: () => emit('edit', item.id) }"
              :actions="rowActions(item)" />
          </Table.Td>
        </Table.Tr>
      </template>
    </template>

    <template #cards>
      <DataCard v-for="item in flatRows" :key="item.id" :title="item.product?.nama_produk ?? '-'"
        :subtitle="item.branch?.name ?? '-'" :fields="priceFields(item)">
        <dl class="grid grid-cols-2 gap-x-4 gap-y-2">
          <div v-for="price in priceValues(item)" :key="price.label" class="min-w-0">
            <dt class="text-caption">{{ price.label }}</dt>
            <dd class="num-sm" :class="zeroClass(price.raw)">{{ formatCurrency(price.raw) }}</dd>
          </div>
        </dl>

        <template v-if="item.needs_reverification" #status>
          <Badge size="sm" variant="soft-warning" class="whitespace-nowrap">Perlu konfirmasi</Badge>
        </template>

        <template v-if="canEdit" #actions>
          <RowActions :primary="{ label: 'Edit', icon: 'Edit', onClick: () => emit('edit', item.id) }"
            :actions="rowActions(item)" />
        </template>
      </DataCard>
    </template>
  </DataTable>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'

import Button from '@/components/Base/Button'
import Table from '@/components/Base/Table'
import { FormSelect } from '@/components/Base/Form'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import RowActions, { type RowAction } from '@/components/SystemDesign/Data/RowActions.vue'
import { formatCurrency } from '@/utils/format'

type ProductPriceRow = {
  id: number
  branch_id: number
  product_id: number
  cogs_basis: string | null
  price_list: string | number | null
  price_list_pe: string | number | null
  bm_price: string | number | null
  om_price: string | number | null
  ceo_price: string | number | null
  cogs_material_price: string | number | null
  margin_material_amount: string | number | null
  notes: string | null
  needs_reverification?: boolean
  branch?: { id: number; name: string }
  product?: {
    id_produk: number
    nama_produk: string
    ukuran?: { nama_ukuran: string; satuan?: { nama_satuan: string } }
  }
}

const props = defineProps<{
  rows: ProductPriceRow[]
  loading: boolean
  cabangs: any[]
  produks: any[]
  canEdit: boolean
  canDelete: boolean
  view: 'procurement' | 'ceo'
  canConfirm?: boolean
  confirmingId?: number | null
}>()

const emit = defineEmits<{
  (e: 'delete', id: number): void
  (e: 'edit', id: number): void
  (e: 'confirm', id: number): void
}>()

const search = ref('')
const filterCabang = ref<string | number>('')
const filterProduk = ref<string | number>('')

const activeFilterCount = computed(() =>
  [filterCabang.value, filterProduk.value].filter(Boolean).length,
)

const filteredRows = computed(() => {
  let rows = props.rows

  const q = search.value.trim().toLowerCase()
  if (q) {
    rows = rows.filter(r =>
      (r.product?.nama_produk ?? '').toLowerCase().includes(q) ||
      (r.branch?.name ?? '').toLowerCase().includes(q),
    )
  }

  if (filterCabang.value) {
    rows = rows.filter(r => r.branch_id === Number(filterCabang.value))
  }

  if (filterProduk.value) {
    rows = rows.filter(r => r.product_id === Number(filterProduk.value))
  }

  return rows
})

const groupedRows = computed(() => {
  const groups = new Map<number, { branchId: number; name: string; items: ProductPriceRow[] }>()

  filteredRows.value.forEach((row) => {
    const group = groups.get(row.branch_id) ?? {
      branchId: row.branch_id,
      name: row.branch?.name ?? '-',
      items: [],
    }

    group.items.push(row)
    groups.set(row.branch_id, group)
  })

  return Array.from(groups.values())
})

const flatRows = computed(() => groupedRows.value.flatMap((group) => group.items))

function priceFields(item: ProductPriceRow): DataCardField[] {
  const fields: DataCardField[] = [
    { label: 'Basis Jual', value: item.cogs_basis || '-' },
  ]

  const composition = ukuranText(item)
  if (composition) fields.push({ label: 'Komposisi', value: composition, wide: true })

  return fields
}

function priceValues(item: ProductPriceRow) {
  const values = [
    { label: 'COGS Material', raw: item.cogs_material_price },
    { label: 'Price List TDS', raw: item.price_list },
    { label: 'Price List PE', raw: item.price_list_pe },
  ]

  if (props.view === 'ceo') {
    values.push(
      { label: 'Tier I · BM', raw: item.bm_price },
      { label: 'Tier II · OM', raw: item.om_price },
      { label: 'Tier III · CEO', raw: item.ceo_price },
    )
  }

  return values
}

function rowActions(item: ProductPriceRow): RowAction[] {
  const actions: RowAction[] = []

  if (props.canConfirm) {
    actions.push({
      key: 'confirm',
      label: 'Konfirmasi harga',
      icon: 'CheckCircle2',
      visible: !!item.needs_reverification,
      loading: props.confirmingId === item.id,
      onClick: () => emit('confirm', item.id),
    })
  }

  if (props.canDelete) {
    actions.push({ key: 'delete', label: 'Hapus', icon: 'Trash2', danger: true, onClick: () => emit('delete', item.id) })
  }

  return actions
}

function zeroClass(value: string | number | null | undefined) {
  if (value === null || value === undefined || value === '') return ''
  return Number(value) === 0 ? 'text-danger' : ''
}

function ukuranText(row: ProductPriceRow) {
  const ukuran = row.product?.ukuran?.nama_ukuran?.trim() ?? ''
  if (ukuran === '' || ukuran === '.') return ''
  const satuan = row.product?.ukuran?.satuan?.nama_satuan ?? ''
  return `${ukuran} ${satuan}`.trim()
}
</script>
