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

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" min-width="1380px"
        :empty="quotations.length === 0" :colspan="7" :show-footer="true" :show-toolbar="true" :total="totalRecords"
        :current-page="currentPage" :total-pages="totalPages" :active-filter-count="activeFilterCount"
        search-placeholder="Cari nomor atau customer..." loading-text="Memuat data penawaran..."
        :empty-description="emptyDescription" @page-change="goToPage">
        <template #tabs>
          <DataTableTabs v-model="filterStatus" :tabs="STATUS_TABS" />
        </template>

        <template #filters>
          <div class="space-y-4 p-1">
            <div v-if="showBrandFilter">
              <div class="px-3 pt-1 pb-2 text-overline">
                Brand
              </div>

              <FormSelect v-model="filterBrand">
                <option v-for="opt in QUOTATION_BRAND_FILTER_OPTIONS" :key="opt.value" :value="opt.value">
                  {{ opt.label }}
                </option>
              </FormSelect>
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">
                Masa berlaku
              </div>

              <FormSelect v-model="filterPeriodStatus">
                <option v-for="opt in QUOTATION_PERIOD_STATUS_FILTER_OPTIONS" :key="opt.value" :value="opt.value">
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
          <DataTableSortTh sort-key="nomor_penawaran" label="Nomor Penawaran" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-64" @sort="changeSort" />
          <DataTableSortTh sort-key="customer" label="Customer" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-64" @sort="changeSort" />
          <Table.Th class="min-w-64">Titik Serah Terima</Table.Th>
          <DataTableSortTh sort-key="created_at" label="Tanggal" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-64" @sort="changeSort" />
          <DataTableSortTh sort-key="display_status" label="Status" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-48 text-center" @sort="changeSort" />
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(pen, idx) in quotations" :key="pen.id" class="group hover:bg-slate-50 transition">
            <Table.Td class="text-center">
              {{ (currentPage - 1) * perPage + idx + 1 }}.
            </Table.Td>
            <Table.Td class="text-body-strong whitespace-nowrap">
              <span class="font-mono hover:underline cursor-pointer" :data-tooltip="`produk-tooltip-${pen.id}`">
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
                      <Badge variant="soft-secondary" size="sm" class="shrink-0">
                        {{ pen.items?.length || 0 }} Item{{ (pen.items?.length || 0) > 1 ? 's' : '' }}
                      </Badge>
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
            <Table.Td class="whitespace-nowrap">
              <div class="text-caption text-slate-500">Dibuat: {{ formatDate(pen.created_at) }}</div>
              <div class="text-caption text-slate-500">Berlaku hingga: {{ formatDate(pen.sampai_dengan) }}</div>
            </Table.Td>
            <Table.Td class="text-center whitespace-nowrap">
              <div class="inline-flex items-center gap-1.5">
                <Badge :variant="quotationDisplayStatusBadgeVariant(pen.display_status)" size="sm"
                  class="whitespace-nowrap">
                  {{ pen.display_status_label }}
                </Badge>
                <Badge v-if="pen.period_status === 'expired'" :variant="QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT"
                  size="sm" class="whitespace-nowrap" :title="expiredBadgeHint(pen)">
                  {{ QUOTATION_PERIOD_EXPIRED_LABEL }}
                </Badge>
              </div>
            </Table.Td>
            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface w-28 text-center">
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'quotations.show', params: { id: pen.id } } }" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="pen in quotations" :key="pen.id" :title="pen.nomor_penawaran ?? '-'"
            :subtitle="pen.customer?.company_name || '-'" :fields="cardFields(pen)">
            <template #status>
              <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                <Badge :variant="quotationDisplayStatusBadgeVariant(pen.display_status)" size="sm"
                  class="whitespace-nowrap">
                  {{ pen.display_status_label }}
                </Badge>
                <Badge v-if="pen.period_status === 'expired'" :variant="QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT"
                  size="sm" class="whitespace-nowrap" :title="expiredBadgeHint(pen)">
                  {{ QUOTATION_PERIOD_EXPIRED_LABEL }}
                </Badge>
              </div>
            </template>

            <template #actions>
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'quotations.show', params: { id: pen.id } } }" />
            </template>
          </DataCard>
        </template>
      </DataTable>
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
import TippyContent from '@/components/Base/TippyContent'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableTabs from '@/components/SystemDesign/Data/DataTableTabs.vue'
import DataTableSortTh from '@/components/SystemDesign/Data/DataTableSortTh.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import SummaryStrip, { type SummaryStripItem } from '@/components/SystemDesign/Page/SummaryStrip.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useDataTableSort } from '@/composables/useDataTableSort'
import { useAuthStore } from '@/stores/auth'
import { useApprovalBadgeStore } from '@/stores/approvalBadge'
import { formatDate } from '@/utils/format'
import {
  QUOTATION_BRAND_FILTER_OPTIONS,
  manageableBrands,
  quotationPermissionsForAllBrands,
  viewableBrands,
} from '@/utils/quotation-brand'
import type {
  QuotationBrand,
  QuotationDisplayStatus,
  QuotationIndexRow,
  QuotationIndexSummary,
  QuotationPeriodStatus,
} from "@/types"
import {
  QUOTATION_DISPLAY_STATUS_FILTER_OPTIONS,
  QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT,
  QUOTATION_PERIOD_EXPIRED_LABEL,
  QUOTATION_PERIOD_STATUS_FILTER_OPTIONS,
  quotationDisplayStatusBadgeVariant,
} from './status'

const router = useRouter()
const { error } = useNotification()
const auth = useAuthStore()
const approvalBadge = useApprovalBadgeStore()

type QuotationSortKey = 'nomor_penawaran' | 'created_at' | 'customer' | 'display_status'

const sort = useDataTableSort<QuotationSortKey>()

const QUOTATION_API_BASE = '/api/quotations'

const quotations = ref<QuotationIndexRow[]>([])
const filterBrand = ref<QuotationBrand | ''>('')
const filterStatus = ref<QuotationDisplayStatus | ''>('')
const filterPeriodStatus = ref<QuotationPeriodStatus | ''>('')
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(true)
const summary = ref<QuotationIndexSummary | null>(null);


const showBrandFilter = computed(() => viewableBrands(auth.can).length > 1)
const activeFilterCount = computed(() => Number(!!filterBrand.value) + Number(!!filterPeriodStatus.value))
const canCreateQuotation = computed(() => manageableBrands(auth.can).length > 0)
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
const emptyDescription = computed(() =>
  filterBrand.value || filterStatus.value || filterPeriodStatus.value ? 'Tidak ada penawaran untuk filter ini.' : 'Belum ada penawaran untuk ditampilkan.',
)

watch([filterBrand, filterStatus, filterPeriodStatus], () => fetchData(1))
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
        period_status: filterPeriodStatus.value || undefined,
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

function cardFields(row: QuotationIndexRow): DataCardField[] {
  return [
    { label: 'Dibuat', value: formatDate(row.created_at) },
    { label: 'Berlaku hingga', value: formatDate(row.sampai_dengan) },
    { label: 'Total volume', value: `${Number(row.total_volume ?? 0).toLocaleString('id-ID')} m³` },
    { label: 'Titik serah terima', value: row.keterangan || '-', wide: true },
  ]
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
  filterPeriodStatus.value = ''
}

function expiredBadgeHint(record: QuotationIndexRow): string | undefined {
  return record.display_status === 'draft'
    ? 'Periode penawaran sudah lewat. Ubah periode ke periode aktif sebelum diajukan.'
    : undefined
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
