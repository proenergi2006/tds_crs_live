<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="PO Customer" description="Daftar PO Customer dan status konfirmasinya.">
        <template v-if="canCreatePoCustomer" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="goToCreate">
            <Lucide icon="PlusCircle" class="w-4 h-4" />
            Tambah PO Customer
          </Button>
        </template>
      </PageHeader>

      <SummaryStrip v-if="summary || loading" :items="stripItems" :loading="summary === null && loading"
        :loading-cells="4" />

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" min-width="1016px"
        :empty="poCustomers.length === 0" :colspan="8" :show-footer="true" :show-toolbar="true" :total="totalRecords"
        :current-page="currentPage" :total-pages="totalPages" :active-filter-count="activeFilterCount"
        search-placeholder="Cari nomor PO / customer" loading-text="Memuat data PO Customer..."
        :empty-description="emptyDescription" @page-change="goToPage">
        <template #tabs>
          <DataTableTabs v-model="filterDisplayStatus" :tabs="[...PO_CUSTOMER_DISPLAY_STATUS_TABS]" />
        </template>

        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">
                Delivery Plan
              </div>

              <FormSelect v-model="filters.planning.value">
                <option v-for="opt in DELIVERY_PLANNING_FILTER_OPTIONS" :key="opt.value" :value="opt.value">
                  {{ opt.label }}
                </option>
              </FormSelect>
            </div>

            <div class="pt-3 border-slate-100 border-t">
              <Button type="button" variant="outline-secondary" class="w-full" :disabled="activeFilterCount === 0"
                @click="resetFilters">
                Reset filter
              </Button>
            </div>
          </div>
        </template>

        <template #head>
          <Table.Th class="w-[48px] text-center whitespace-nowrap">No</Table.Th>
          <DataTableSortTh sort-key="customer_po_number" label="Nomor PO" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-[140px]" @sort="changeSort" />
          <Table.Th class="w-[200px]">Customer</Table.Th>
          <DataTableSortTh sort-key="estimated_delivery_date" label="Est. kirim" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-[112px]" @sort="changeSort" />
          <Table.Th class="w-[116px] text-right">Nilai</Table.Th>
          <Table.Th class="w-[112px]">Status</Table.Th>
          <Table.Th class="w-[156px]">Volume</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-24 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in poCustomers" :key="row.id" class="group hover:bg-slate-50 transition">
            <Table.Td class="text-center whitespace-nowrap">
              {{ (currentPage - 1) * perPage + idx + 1 }}.
            </Table.Td>

            <Table.Td>
              <div class="text-body-strong font-mono break-all line-clamp-2" :title="row.customer_po_number ?? '-'">
                {{ row.customer_po_number ?? "-" }}
              </div>
            </Table.Td>

            <Table.Td>
              <div class="text-body-strong line-clamp-2" :title="row.customer?.company_name || '-'">
                {{ row.customer?.company_name || "-" }}
              </div>
              <div class="text-caption font-mono text-slate-500 truncate" :title="row.quotation?.nomor_penawaran || '-'">
                {{ row.quotation?.nomor_penawaran || "-" }}
              </div>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">
              <div class="text-body">{{ formatDateShort(row.estimated_delivery_date) }}</div>
              <div v-if="(overdueDaysById.get(row.id) ?? 0) > 0" class="text-caption text-rose-600">
                lewat {{ overdueDaysById.get(row.id) }} hari
              </div>
            </Table.Td>

            <Table.Td class="text-right whitespace-nowrap">
              <div class="font-semibold num-sm" :title="formatCurrency(row.total_value)">
                {{ formatCurrency(row.total_value, { format: 'short', empty: 'Rp 0' }) }}
              </div>
              <div class="text-caption text-slate-500">{{ row.payment_type_label || "-" }}</div>
            </Table.Td>

            <Table.Td>
              <PoCustomerStatusCell :row="row" />
            </Table.Td>

            <Table.Td>
              <PoCustomerVolumeCell :row="row" />
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface text-center">
              <RowActions compact
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-customers.show', params: { id: row.id } } }"
                :actions="buildPoCustomerRowActions(row, { remove: confirmDelete })" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in poCustomers" :key="row.id" :title="row.customer_po_number ?? '-'"
            :subtitle="row.customer?.company_name || '-'" :fields="cardFields(row)">
            <template #status>
              <PoCustomerStatusCell :row="row" />
            </template>

            <PoCustomerVolumeCell :row="row" />

            <template #actions>
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-customers.show', params: { id: row.id } } }"
                :actions="buildPoCustomerRowActions(row, { remove: confirmDelete })" />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <DeleteRecordDialog :open="deleteDialog.isOpen.value"
        :title="`Hapus PO Customer ${deleteDialog.target.value?.customer_po_number ?? ''}`"
        description="PO Customer beserta item dan lampirannya akan dihapus." :loading="deleteDialog.isLoading.value"
        @close="deleteDialog.isOpen.value = false" @confirm="submitDelete" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { debounce } from 'lodash'

import Button from '@/components/Base/Button'
import { FormSelect } from '@/components/Base/Form'
import Table from '@/components/Base/Table'
import Lucide from '@/components/Base/Lucide'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableSortTh from '@/components/SystemDesign/Data/DataTableSortTh.vue'
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import SummaryStrip, { ratioSegments, type SummaryStripItem } from '@/components/SystemDesign/Page/SummaryStrip.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useDataTableSort } from '@/composables/useDataTableSort'
import { useAuthStore } from '@/stores/auth'
import { createResourceApi } from '@/utils/resourceApi'
import { formatCurrency, formatDateShort, formatNumber } from '@/utils/format'
import { actionErrorMessage } from '@/utils/http-error-route'
import { manageableBrands } from '@/utils/quotation-brand'
import type {
  ApiPaginatedSummaryResponse,
  ApiResponse,
  DeliveryPlanningFilter,
  PoCustomerDisplayStatus,
  PoCustomerIndexRow,
  PoCustomerIndexSummary,
} from '@/types'

import PoCustomerStatusCell from './components/PoCustomerStatusCell.vue'
import PoCustomerVolumeCell from './components/PoCustomerVolumeCell.vue'
import { DELIVERY_PLANNING_FILTER_OPTIONS, PO_CUSTOMER_DISPLAY_STATUS_TABS, poCustomerOverdueDays } from "./status";
import { buildPoCustomerRowActions, type PoCustomerActionRecord } from './rowActions'

type PoCustomerSortKey = 'customer_po_number' | 'customer_po_date' | 'estimated_delivery_date'

const router = useRouter()
const auth = useAuthStore()
const { success, error: notifyError } = useNotification()
const sort = useDataTableSort<PoCustomerSortKey>()
const poCustomerApi = createResourceApi('/po-customers')

const poCustomers = ref<PoCustomerIndexRow[]>([])
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(false)
const summary = ref<PoCustomerIndexSummary | null>(null)
const filterDisplayStatus = ref<PoCustomerDisplayStatus | "">("");

const deleteDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
  target: ref<PoCustomerActionRecord | null>(null),
}

const filters = {
  planning: ref<DeliveryPlanningFilter | ''>(''),
}

const canCreatePoCustomer = computed<boolean>(() => manageableBrands(auth.can).length > 0)

const activeFilterCount = computed<number>(() => (filters.planning.value ? 1 : 0))

const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value
  if (data === null) return []

  return [
    {
      key: "total-value",
      label: "Estimasi total nilai PO",
      value: formatCurrency(data.total_value, { format: 'short', empty: 'Rp 0' }),
      tone: "primary",
      caption: `${formatNumber(data.total_count)} PO · DPP`,
    },
    {
      key: "unplanned-volume",
      label: "Belum direncanakan",
      value: `${formatNumber(data.unplanned_volume)} m³`,
      tone: "warning",
      caption: `dari ${formatNumber(data.running_volume)} m³`,
      segments: ratioSegments(data.unplanned_volume, data.running_volume, "warning"),
      legend: false,
    },
    {
      key: "overdue",
      label: "Lewat est. kirim",
      value: data.overdue_count,
      tone: "danger",
      caption: "belum direncanakan",
      captionTone: data.overdue_count > 0 ? "danger" : "muted",
    },
    {
      key: "awaiting-sc",
      label: "Menunggu SC",
      value: data.awaiting_sc_count,
      tone: "neutral",
      caption: "Draft / In Review",
    },
  ]
})

const overdueDaysById = computed<Map<number, number>>(
  () => new Map(poCustomers.value.map((row) => [row.id, poCustomerOverdueDays(row)])),
);

const emptyDescription = computed<string>(() =>
  activeFilterCount.value > 0 || filterDisplayStatus.value
    ? "Tidak ada PO Customer untuk filter ini."
    : "Belum ada PO Customer.",
)

watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))
watch([filters.planning, filterDisplayStatus], () => fetchData(1))

onMounted(() => fetchData(1))

async function fetchData(page = 1): Promise<void> {
  loading.value = true
  try {
    const { data }: { data: ApiPaginatedSummaryResponse<PoCustomerIndexRow, PoCustomerIndexSummary> } = await poCustomerApi.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
      planning: filters.planning.value || undefined,
      display_status: filterDisplayStatus.value || undefined,
      ...sort.params.value,
    })
    poCustomers.value = data.data ?? []
    currentPage.value = data.meta.current_page ?? 1
    totalPages.value = data.meta.last_page ?? 1
    totalRecords.value = data.meta.total ?? poCustomers.value.length
    if (data.meta.summary) summary.value = data.meta.summary
  } catch (e: any) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat data PO Customer.'))
  } finally {
    loading.value = false
  }
}

function cardFields(row: PoCustomerIndexRow): DataCardField[] {
  const overdue = overdueDaysById.value.get(row.id) ?? 0
  const delivery = formatDateShort(row.estimated_delivery_date)

  return [
    { label: 'Nilai', value: formatCurrency(row.total_value, { format: 'short', empty: 'Rp 0' }) },
    { label: 'Est. kirim', value: overdue > 0 ? `${delivery} · lewat ${overdue} hari` : delivery },
    { label: 'Pembayaran', value: row.payment_type_label || '-' },
    { label: 'Nomor penawaran', value: row.quotation?.nomor_penawaran || '-', wide: true },
  ]
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}

function changeSort(key: string): void {
  sort.toggle(key as PoCustomerSortKey)
  fetchData(1)
}

function resetFilters(): void {
  filters.planning.value = ''
}

function confirmDelete(row: PoCustomerActionRecord): void {
  deleteDialog.target.value = row
  deleteDialog.isOpen.value = true
}

async function submitDelete(): Promise<void> {
  const target = deleteDialog.target.value
  if (!target) return

  deleteDialog.isLoading.value = true
  try {
    const { data }: { data: ApiResponse<null> } = await poCustomerApi.destroy(target.id)
    deleteDialog.isOpen.value = false
    success('Berhasil', data.message || 'PO Customer berhasil dihapus.')
    const isLastRowOfPage = poCustomers.value.length === 1 && currentPage.value > 1
    await fetchData(isLastRowOfPage ? currentPage.value - 1 : currentPage.value)
  } catch (e: any) {
    deleteDialog.isOpen.value = false
    notifyError('Gagal', actionErrorMessage(e, 'Gagal menghapus PO Customer.'))
  } finally {
    deleteDialog.isLoading.value = false
    deleteDialog.target.value = null
  }
}

function goToCreate(): void {
  router.push({ name: 'po-customers.create' })
}
</script>
