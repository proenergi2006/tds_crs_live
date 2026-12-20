<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" :title="QUOTATION_VERIFICATION_INDEX.title"
        :description="QUOTATION_VERIFICATION_INDEX.description" />

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" :min-width="tableMinWidth"
        :empty="quotations.length === 0" numbered :colspan="visibleColumnCount" :show-footer="true" :show-toolbar="true"
        :total="totalRecords" :current-page="currentPage" :total-pages="totalPages"
        :active-filter-count="activeFilterCount" search-placeholder="Cari nomor, customer, atau titik serah terima"
        loading-text="Memuat data penawaran..." :empty-description="emptyDescription" @page-change="goToPage">
        <template #tabs>
          <DataTableTabs v-model="scope" :tabs="SCOPE_TABS" />
        </template>

        <template v-if="showBrandFilter" #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Brand</div>

              <FormSelect v-model="filterBrand">
                <option v-for="opt in QUOTATION_BRAND_FILTER_OPTIONS" :key="opt.value" :value="opt.value">
                  {{ opt.label }}
                </option>
              </FormSelect>
            </div>

            <div class="pt-3 border-line border-t">
              <Button type="button" variant="outline-secondary" class="w-full" :disabled="activeFilterCount === 0"
                @click="resetFilters">
                Reset filter
              </Button>
            </div>
          </div>
        </template>

        <template #head>
          <Table.Th class="w-64">Penawaran</Table.Th>
          <Table.Th class="col-secondary">Customer dan Titik Serah Terima</Table.Th>
          <Table.Th class="hidden min-[1400px]:table-cell">Produk dan Volume</Table.Th>
          <Table.Th class="w-48 text-right">DPP</Table.Th>
          <Table.Th class="hidden min-[1400px]:table-cell w-36">Berlaku s/d</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(pen, idx) in quotations" :key="pen.id" class="group hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div class="font-mono text-body-strong truncate" :title="pen.nomor_penawaran ?? ''">
                {{ pen.nomor_penawaran || "-" }}
              </div>
              <QuotationIndexStatus :row="pen" class="mt-1" />
              <div class="flex items-center gap-1.5 mt-1 text-ink-secondary">
                <Lucide icon="User" class="size-icon-sm shrink-0" aria-hidden="true" />
                <span class="text-caption truncate" :title="marketingName(pen)">{{ marketingName(pen) }}</span>
              </div>
              <QuotationIndexCustomer :row="pen" class="hidden md:max-lg:block mt-2" />
            </Table.Td>

            <Table.Td class="col-secondary">
              <QuotationIndexCustomer :row="pen" />
              <div class="hidden min-[1400px]:hidden lg:block mt-2">
                <div class="text-body line-clamp-2" :title="productTitle(pen)">{{ productSummary(pen) }}</div>
                <div class="text-ink-secondary whitespace-nowrap num-sm">{{ volumeText(pen) }}</div>
              </div>
            </Table.Td>

            <Table.Td class="hidden min-[1400px]:table-cell">
              <div class="text-body line-clamp-2" :title="productTitle(pen)">{{ productSummary(pen) }}</div>
              <div class="mt-1 text-ink-secondary whitespace-nowrap num-sm">{{ volumeText(pen) }}</div>
            </Table.Td>

            <Table.Td class="text-right">
              <div class="whitespace-nowrap num-sm">{{ formatCurrency(pen.dpp) }}</div>
              <div class="hidden md:max-lg:block text-caption whitespace-nowrap">{{ volumeText(pen) }}</div>
              <div class="min-[1400px]:hidden mt-1 text-caption whitespace-nowrap">
                <div>s/d {{ formatDateShort(pen.sampai_dengan) }}</div>
                <div :class="pen.period_status === 'expired' ? '!text-danger-text' : ''">{{ remainingText(pen) }}</div>
              </div>
            </Table.Td>

            <Table.Td class="hidden min-[1400px]:table-cell">
              <div class="text-body whitespace-nowrap">{{ formatDateShort(pen.sampai_dengan) }}</div>
              <div class="text-caption whitespace-nowrap"
                :class="pen.period_status === 'expired' ? '!text-danger-text' : ''">
                {{ remainingText(pen) }}
              </div>
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface w-36 text-center">
              <RowActions :primary="primaryAction(pen)" compact />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="pen in quotations" :key="pen.id" :title="pen.nomor_penawaran || '-'"
            :subtitle="pen.customer?.company_name || '-'" :fields="cardFields(pen)" :to="detailRoute(pen)">
            <template #status>
              <QuotationIndexStatus :row="pen" compact class="justify-end" />
            </template>

            <template #actions>
              <RowActions :primary="primaryAction(pen)" compact />
            </template>
          </DataCard>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { debounce } from 'lodash'
import type { RouteLocationRaw } from 'vue-router'

import Button from '@/components/Base/Button'
import { FormSelect } from '@/components/Base/Form'
import Lucide from '@/components/Base/Lucide'
import Table from '@/components/Base/Table'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import DataTableTabs from '@/components/SystemDesign/Data/DataTableTabs.vue'
import RowActions, { type RowPrimaryAction } from '@/components/SystemDesign/Data/RowActions.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

import { useViewport } from '@/composables/useViewport'
import QuotationIndexCustomer from '@/pages/Quotation/components/QuotationIndexCustomer.vue'
import QuotationIndexStatus from '@/pages/Quotation/components/QuotationIndexStatus.vue'
import { buildQuotationCardFields, productSummary, productTitle, remainingText, volumeText } from '@/pages/Quotation/indexRow'
import { useAuthStore } from '@/stores/auth'
import { formatCurrency, formatDateShort } from '@/utils/format'
import { QUOTATION_BRAND_FILTER_OPTIONS, verifiableBrands } from '@/utils/quotation-brand'
import { createResourceApi } from '@/utils/resourceApi.js'
import type { ApiPaginatedResponse, QuotationBrand, QuotationIndexRow } from '@/types'

import { QUOTATION_VERIFICATION_INDEX } from './config'

type QueueScope = 'awaiting' | 'all'

const ADMINISTRATOR_ROLE_ID = 1
const TABLE_MIN_WIDTH = '1040px'
const WIDE_TABLE_QUERY = '(min-width: 1400px)'
const COLUMNS_WIDE = 7
const COLUMNS_MID = 5
const COLUMNS_NARROW = 4

const auth = useAuthStore()
const { error } = useNotification()
const { isTabletPortrait } = useViewport()

const quotations = ref<QuotationIndexRow[]>([])
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(false)
const filterBrand = ref<QuotationBrand | ''>('')
const scope = ref<QueueScope>(auth.hasRole(ADMINISTRATOR_ROLE_ID) ? 'all' : 'awaiting')

const SCOPE_TABS: { value: QueueScope; label: string }[] = [
  { value: 'awaiting', label: 'Perlu keputusan saya' },
  { value: 'all', label: 'Semua' },
]

const isWideTable = ref(false)
const tableMinWidth = computed(() => (isWideTable.value ? TABLE_MIN_WIDTH : '0px'))
const visibleColumnCount = computed(() => {
  if (isWideTable.value) return COLUMNS_WIDE

  return isTabletPortrait.value ? COLUMNS_NARROW : COLUMNS_MID
})
const showBrandFilter = computed(() => verifiableBrands(auth.can).length > 1)
const activeFilterCount = computed(() => (filterBrand.value ? 1 : 0))
const emptyDescription = computed(() => {
  if (filterBrand.value) return 'Tidak ada penawaran untuk filter ini.'
  if (scope.value === 'awaiting') return 'Tidak ada penawaran yang menunggu keputusan Anda.'
  return 'Belum ada penawaran yang sesuai dengan filter pencarian.'
})

watch([filterBrand, scope], () => fetchData(1))
watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))

let wideTableQuery: MediaQueryList | null = null

function syncWideTable(event: { matches: boolean }) {
  isWideTable.value = event.matches
}

onMounted(() => {
  wideTableQuery = window.matchMedia(WIDE_TABLE_QUERY)
  syncWideTable(wideTableQuery)
  wideTableQuery.addEventListener('change', syncWideTable)
  fetchData(1)
})

onBeforeUnmount(() => wideTableQuery?.removeEventListener('change', syncWideTable))

async function fetchData(page = 1) {
  loading.value = true

  try {
    const api = createResourceApi(QUOTATION_VERIFICATION_INDEX.endpoint)
    const { data }: { data: ApiPaginatedResponse<QuotationIndexRow> } = await api.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
      brand: filterBrand.value || undefined,
      scope: scope.value,
    })

    quotations.value = data.data ?? []
    currentPage.value = data.meta.current_page ?? 1
    totalPages.value = data.meta.last_page ?? 1
    totalRecords.value = data.meta.total ?? quotations.value.length
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat data penawaran.')
  } finally {
    loading.value = false
  }
}

function marketingName(pen: QuotationIndexRow): string {
  return pen.marketing?.name || '-'
}

function cardFields(pen: QuotationIndexRow): DataCardField[] {
  return buildQuotationCardFields(pen, [{ label: 'Marketing', value: marketingName(pen), wide: true }])
}

function detailRoute(pen: QuotationIndexRow): RouteLocationRaw {
  return { name: QUOTATION_VERIFICATION_INDEX.detailRouteName, params: { id: pen.id } }
}

function primaryAction(pen: QuotationIndexRow): RowPrimaryAction {
  if (pen.can_verify) return { label: 'Tinjau', icon: 'ClipboardCheck', to: detailRoute(pen) }

  return { label: 'Detail', icon: 'Eye', to: detailRoute(pen) }
}

function resetFilters() {
  filterBrand.value = ''
}

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}
</script>
