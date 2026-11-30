<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Penawaran" description="Kelola data penawaran ke customer">
        <template v-if="canCreateQuotation" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="PlusCircle" class="w-4 h-4" />
            Tambah Penawaran
          </Button>
        </template>
      </PageHeader>

      <SummaryStrip :items="stripItems" :loading="summary === null && loading" :loading-cells="5" />

      <DataList v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" min-width="1380px"
        :empty="quotations.length === 0" :colspan="dataListColspan" :show-footer="true" :show-toolbar="true"
        :total="totalRecords" :current-page="currentPage" :total-pages="totalPages"
        :active-filter-count="activeFilterCount" search-placeholder="Cari nomor atau customer..."
        loading-text="Memuat data penawaran..." :empty-description="emptyDescription" @page-change="goToPage">
        <template #tabs>
          <DataListTabs v-model="filterStatus" :tabs="STATUS_TABS" />
        </template>

        <template v-if="showBrandFilter" #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">
                Brand
              </div>

              <FormSelect v-model="filterBrand">
                <option v-for="opt in QUOTATION_BRAND_FILTER_OPTIONS" :key="opt.value" :value="opt.value">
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
          <Table.Th class="w-14 text-center">No</Table.Th>
          <DataListSortTh sort-key="nomor_penawaran" label="Nomor Penawaran" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-[232px]" @sort="changeSort" />
          <DataListSortTh sort-key="customer" label="Customer" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-60" @sort="changeSort" />
          <Table.Th>Titik Serah Terima</Table.Th>
          <Table.Th v-if="canViewAnyQuotation" class="w-36">Marketing</Table.Th>
          <DataListSortTh sort-key="created_at" label="Tanggal" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-64" @sort="changeSort" />
          <DataListSortTh sort-key="display_status" label="Status" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-36 text-center" @sort="changeSort" />
          <Table.Th class="right-0 z-10 sticky bg-slate-50 w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(pen, idx) in quotations" :key="pen.id" class="group hover:bg-slate-50 transition">
            <Table.Td class="text-center">
              {{ (currentPage - 1) * perPage + idx + 1 }}.
            </Table.Td>
            <Table.Td class="text-body-medium whitespace-nowrap">
              <span class="hover:underline cursor-pointer" :data-tooltip="`produk-tooltip-${pen.id}`">
                {{ pen.nomor_penawaran }}
              </span>
              <div class="tooltip-content">
                <TippyContent :to="`produk-tooltip-${pen.id}`" :options="{ placement: 'right', interactive: true }">
                  <div class="w-80 max-w-[85vw]">
                    <div class="flex justify-between items-center gap-2 mb-3">
                      <div class="flex items-center gap-2 min-w-0">
                        <span class="bg-primary rounded-full w-2 h-2 shrink-0"></span>
                        <span class="text-form-label text-slate-500 truncate tracking-wide">Daftar Produk
                          Penawaran</span>
                      </div>
                      <span class="bg-slate-100 px-2 py-0.5 rounded-full text-caption text-slate-600 shrink-0">
                        {{ pen.items?.length || 0 }} Item{{ (pen.items?.length || 0) > 1 ? 's' : '' }}
                      </span>
                    </div>

                    <div v-if="!pen.items || pen.items.length === 0" class="text-caption text-slate-500">
                      Belum ada produk.
                    </div>

                    <div v-else class="flex flex-col gap-2 pr-1 max-h-72 overflow-y-auto">
                      <div v-for="it in pen.items" :key="it.id"
                        class="bg-slate-50 p-3 border border-slate-200 rounded-lg">
                        <div class="flex justify-between items-start gap-2">
                          <div class="min-w-0">
                            <div class="text-body-strong truncate">{{ it.product?.nama_produk || '-' }}</div>
                            <div class="text-caption text-primary truncate">{{ it.product?.jenis?.nama || '-' }}</div>
                          </div>
                          <span
                            class="bg-primary/10 px-2 py-0.5 rounded-full text-primary whitespace-nowrap num-micro shrink-0">
                            {{ Number(it.quantity ?? 0).toLocaleString('id-ID') }} m³
                          </span>
                        </div>

                        <div v-if="sizePills(it).length" class="mt-2 text-caption text-slate-600">
                          <span class="text-body-strong text-slate-700 text-xs">Komposisi:</span>
                          Ukuran {{ joinWithAmpersand(sizePills(it)) }}
                        </div>
                      </div>
                    </div>

                    <div v-if="pen.items && pen.items.length > 0"
                      class="flex justify-between items-center mt-3 pt-1 border-slate-100 border-t">
                      <span class="text-caption text-slate-500">Total Volume:</span>
                      <span class="text-body-strong">{{ Number(pen.total_volume ?? 0).toLocaleString('id-ID') }}
                        m³</span>
                    </div>
                  </div>
                </TippyContent>
              </div>
            </Table.Td>
            <Table.Td class="text-body">
              <span class="line-clamp-2" :title="pen.customer?.company_name || '-'">{{ pen.customer?.company_name || '-'
              }}</span>
            </Table.Td>
            <Table.Td class="text-body">
              <span class="line-clamp-2" :title="pen.keterangan || ''">{{ pen.keterangan || '-' }}</span>
            </Table.Td>
            <Table.Td v-if="canViewAnyQuotation" class="text-body">
              <span class="line-clamp-2" :title="pen.marketing?.name || '-'">{{ pen.marketing?.name || '-' }}</span>
            </Table.Td>
            <Table.Td class="whitespace-nowrap">
              <div class="text-caption text-slate-500">Dibuat: {{ formatDate(pen.created_at) }}</div>
              <div class="text-caption text-slate-500">Berlaku hingga: {{ formatDate(pen.sampai_dengan) }}</div>
            </Table.Td>
            <Table.Td class="text-center whitespace-nowrap">
              <div class="inline-flex items-center gap-1.5">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-form-label whitespace-nowrap"
                  :class="quotationDisplayStatusBadgeClass(pen.display_status)">
                  {{ pen.display_status_label }}
                </span>
                <Tippy v-if="pen.display_status === 'draft' && pen.is_period_expired"
                  content="Periode penawaran sudah lewat. Ubah periode ke periode aktif sebelum diajukan." as="span"
                  class="inline-flex cursor-help"
                  aria-label="Periode penawaran sudah lewat. Ubah periode ke periode aktif sebelum diajukan.">
                  <Lucide icon="AlertCircle" class="w-4 h-4 text-danger" />
                </Tippy>
              </div>
            </Table.Td>
            <Table.Td class="right-0 z-10 sticky bg-white w-28 text-center">
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'quotations.show', params: { id: pen.id } } }"
                :actions="buildQuotationRowActions(pen, { remove: confirmDelete })" />
            </Table.Td>
          </Table.Tr>
        </template>
      </DataList>

      <DeleteRecordDialog :open="deleteModal" :title="`Hapus Penawaran ${deleteTarget?.nomor ?? ''}`"
        :loading="deleteLoading" @close="deleteModal = false" @confirm="submitDelete" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import { debounce } from 'lodash'

import Button from '@/components/Base/Button'
import Table from '@/components/Base/Table'
import Lucide from '@/components/Base/Lucide'
import { FormSelect } from '@/components/Base/Form'
import Tippy from '@/components/Base/Tippy'
import TippyContent from '@/components/Base/TippyContent'
import DataList from '@/components/SystemDesign/Data/DataList.vue'
import DataListTabs from '@/components/SystemDesign/Data/DataListTabs.vue'
import DataListSortTh from '@/components/SystemDesign/Data/DataListSortTh.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import SummaryStrip, { type SummaryStripItem } from '@/components/SystemDesign/Page/SummaryStrip.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useDataListSort } from '@/composables/useDataListSort'
import { useAuthStore } from '@/stores/auth'
import { useApprovalBadgeStore } from '@/stores/approvalBadge'
import { formatDate } from '@/utils/format'
import { actionErrorMessage } from '@/utils/http-error-route'
import {
  QUOTATION_BRANDS,
  QUOTATION_BRAND_FILTER_OPTIONS,
  manageableBrands,
  quotationPermission,
  quotationPermissionsForAllBrands,
  viewableBrands,
} from '@/utils/quotation-brand'
import type {
  ApiResponse,
  QuotationBrand,
  QuotationDisplayStatus,
  QuotationIndexRow,
  QuotationIndexSummary,
} from "@/types"
import { QUOTATION_DISPLAY_STATUS_FILTER_OPTIONS, quotationDisplayStatusBadgeClass } from './status'
import { buildQuotationRowActions, type QuotationActionRecord } from './rowActions'

const router = useRouter()
const { success, error } = useNotification()
const auth = useAuthStore()
const approvalBadge = useApprovalBadgeStore()

type QuotationSortKey = 'nomor_penawaran' | 'created_at' | 'customer' | 'display_status'

const sort = useDataListSort<QuotationSortKey>()

const QUOTATION_API_BASE = '/api/quotations'

const quotations = ref<QuotationIndexRow[]>([])
const filterBrand = ref<QuotationBrand | ''>('')
const filterStatus = ref<QuotationDisplayStatus | ''>('')
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(true)
const summary = ref<QuotationIndexSummary | null>(null);

const deleteModal = ref(false)
const deleteLoading = ref(false)
const deleteTarget = ref<{ id: number; nomor: string } | null>(null)

const showBrandFilter = computed(() => viewableBrands(auth.can).length > 1)
const activeFilterCount = computed(() => (filterBrand.value ? 1 : 0))
const canCreateQuotation = computed(() => manageableBrands(auth.can).length > 0)
const canViewAnyQuotation = computed(() =>
  QUOTATION_BRANDS.some((brand) => auth.can(quotationPermission(brand, 'viewAny'))),
)
const canOpenPoCustomerCreate = computed<boolean>(() =>
  quotationPermissionsForAllBrands("manage").some((permission) => auth.can(permission)),
);
const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value
  if (data === null) return []

  const awaitingApproval = approvalBadge.breakdown.penawaran ?? 0

  return [
    {
      key: 'awaiting-approval',
      label: 'Menunggu persetujuan Anda',
      value: awaitingApproval,
      tone: 'warning',
      to: { name: 'verification.quotations.index' },
      visible: awaitingApproval > 0,
    },
    {
      key: 'ready-for-so',
      label: 'Siap jadi PO Customer',
      value: data.ready_for_po_customer,
      tone: 'primary',
      to: { name: 'po-customers.create' },
      visible: data.ready_for_po_customer > 0 && canOpenPoCustomerCreate.value,
    },
    {
      key: 'expiring',
      label: 'Penawaran di periode aktif',
      value: data.active_period_approved + data.active_period_pending,
      tone: 'neutral',
      caption: 'penawaran aktif',
      segments: [
        { label: 'disetujui', value: data.active_period_approved, tone: 'primary' },
        { label: 'draft/review', value: data.active_period_pending, tone: 'warning' },
      ],
    },
    {
      key: 'realization',
      label: 'Realisasi penawaran',
      value: data.converted_to_po_customer,
      tone: 'primary',
      caption: `dari ${data.converted_to_po_customer + data.ready_for_po_customer} penawaran`,
      segments: [
        { label: 'jadi PO Customer', value: data.converted_to_po_customer, tone: 'primary' },
        { label: 'belum', value: data.ready_for_po_customer, tone: 'warning' },
      ],
    },
    {
      key: 'my-waiting',
      label: 'Needs your action',
      value: data.my_draft_active + data.my_rejected,
      tone: 'warning',
      caption: 'perlu tindakan',
      segments: [
        { label: 'draft perlu diajukan', value: data.my_draft_active, tone: 'warning' },
        { label: 'ditolak perlu revisi', value: data.my_rejected, tone: 'danger' },
      ],
      visible: canCreateQuotation.value,
    },
  ]
})
const STATUS_TABS = QUOTATION_DISPLAY_STATUS_FILTER_OPTIONS.map((opt) => ({ value: opt.value, label: opt.label }))
const dataListColspan = computed(() => (canViewAnyQuotation.value ? 8 : 7))
const emptyDescription = computed(() =>
  filterBrand.value || filterStatus.value ? 'Tidak ada penawaran untuk filter ini.' : 'Belum ada penawaran untuk ditampilkan.',
)

watch([filterBrand, filterStatus], () => fetchData(1))
watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))

onMounted(() => fetchData(1))

async function fetchData(page = 1) {
  loading.value = true;
  try {
    const res = await axios.get(QUOTATION_API_BASE, {
      params: {
        page,
        per_page: perPage.value,
        search: searchQuery.value || undefined,
        brand: filterBrand.value || undefined,
        display_status: filterStatus.value || undefined,
        ...sort.params.value,
      },
    });

    quotations.value = res.data.data;
    currentPage.value = res.data.meta.current_page;
    totalPages.value = res.data.meta.last_page;
    totalRecords.value = res.data.meta.total;
    if (res.data.meta.summary) summary.value = res.data.meta.summary;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data");
  } finally {
    loading.value = false;
  }
}

function changeSort(key: string) {
  sort.toggle(key as QuotationSortKey)
  fetchData(1)
}

function goToPage(page: number) {
  fetchData(page)
}

function openCreate() {
  router.push({ name: 'quotations.create' })
}

function resetFilters() {
  filterBrand.value = ''
}

function confirmDelete(record: QuotationActionRecord) {
  deleteTarget.value = { id: record.id, nomor: record.nomor_penawaran ?? '' }
  deleteModal.value = true
}

async function submitDelete() {
  if (!deleteTarget.value) return
  deleteLoading.value = true
  try {
    const { data } = await axios.delete<ApiResponse<null>>(`${QUOTATION_API_BASE}/${deleteTarget.value.id}`)
    deleteModal.value = false
    success('Berhasil', data.message || 'Penawaran berhasil dihapus.')
    fetchData(currentPage.value);
  } catch (e: any) {
    error('Gagal', actionErrorMessage(e, 'Gagal menghapus penawaran.'))
  } finally {
    deleteLoading.value = false
    deleteTarget.value = null
  }
}

function sizePills(item: any): string[] {
  const nama = item?.product?.ukuran?.nama_ukuran
  if (!nama) return []
  return String(nama).split(/,\s+/).map((s: string) => s.trim()).filter(Boolean)
}

function joinWithAmpersand(items: string[]): string {
  if (items.length <= 1) return items[0] || ''
  return `${items.slice(0, -1).join(', ')} & ${items[items.length - 1]}`
}
</script>
