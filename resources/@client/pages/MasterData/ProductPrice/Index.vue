<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">

      <PageHeader variant="plain" :title="activeCategoryMeta.title" :description="activeCategoryMeta.description">
        <template #action>
          <Button v-if="isSinglePeriodTab && ((focusPeriode && canCreatePrice) || (!focusPeriode && canManagePeriode))"
            variant="primary" class="inline-flex items-center gap-2" @click="handleAddClick">
            <Lucide icon="Plus" class="w-4 h-4" />
            {{ addButtonLabel }}
          </Button>
        </template>

        <template #body>
          <div class="inline-flex gap-1 bg-surface p-1 border border-line rounded-lg w-fit">
            <button v-for="tab in TABS" :key="tab.value" type="button"
              class="flex items-center gap-1.5 px-3 py-1.5 rounded-md font-medium text-sm transition"
              :class="activeTab === tab.value ? 'bg-primary text-ink-on-solid' : 'text-ink-secondary hover:bg-muted'"
              @click="activeTab = tab.value">
              {{ tab.label }}
              <Lucide v-if="tabNeedsAction[tab.value]" icon="AlertTriangle" class="w-3.5 h-3.5 text-warning-text"
                title="Ada periode yang belum lengkap, perlu tindakan" />
            </button>
          </div>
        </template>
      </PageHeader>
      <template v-if="isSinglePeriodTab">
        <div v-if="!focusPeriode" class="flex flex-col items-center gap-2 px-6 py-12 text-center box">
          <span class="inline-flex justify-center items-center bg-muted rounded-full w-12 h-12 text-ink-tertiary">
            <Lucide icon="CalendarDays" class="w-6 h-6" />
          </span>
          <p class="text-body-strong">{{ emptyStateText.title }}</p>
          <p class="text-body text-ink-tertiary">
            {{ emptyStateText.desc }}
            <template v-if="canManagePeriode"> Buat periode baru untuk mulai mengisi harga.</template>
          </p>
        </div>

        <template v-else>
          <div class="flex flex-col gap-3 p-4 box">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-section-title">{{ focusPeriode.label }}</span>
              <Badge size="sm" :variant="categoryBadgeVariant(focusPeriode.category)" class="whitespace-nowrap">
                {{ TAB_META[focusPeriode.category].label }}
              </Badge>
              <Badge size="sm" :variant="completenessBadgeVariant(focusPeriode.status)" class="whitespace-nowrap">
                {{ focusPeriode.status === 'lengkap' ? 'Lengkap' : 'Belum Lengkap' }}
              </Badge>
              <button v-if="canEditPeriodeNow" type="button" title="Edit Periode"
                class="hover:bg-muted ml-1 p-1 rounded-full text-ink-tertiary hover:text-ink-secondary transition"
                @click="openEditPeriodModal">
                <Lucide icon="Pencil" class="w-4 h-4" />
              </button>
            </div>

            <div class="gap-3 grid grid-cols-1 sm:grid-cols-2">
              <div class="bg-subtle p-3 border border-line rounded-lg">
                <div class="flex items-center gap-1.5 mb-1 text-overline text-ink-tertiary">
                  <Lucide icon="StickyNote" class="w-4 h-4" />
                  Catatan
                </div>
                <p class="text-body text-ink">
                  {{ periodeDetailLoading ? 'Memuat...' : (periodeNotes || '-') }}
                </p>
              </div>
              <div class="bg-subtle p-3 border border-line rounded-lg">
                <div class="flex items-center gap-1.5 mb-1 text-overline text-ink-tertiary">
                  <Lucide icon="Paperclip" class="w-4 h-4" />
                  Lampiran
                </div>
                <div v-if="periodeDetailLoading" class="text-body text-ink-tertiary">Memuat...</div>
                <div v-else-if="periodeAttachments.length === 0" class="text-body text-ink-tertiary">
                  Belum ada lampiran
                </div>
                <ul v-else class="space-y-1">
                  <li v-for="(att, idx) in periodeAttachments" :key="idx">
                    <a :href="`/storage/${att.path}`" target="_blank" rel="noopener"
                      class="flex items-center gap-1.5 text-body text-info-text hover:underline">
                      <Lucide icon="FileText" class="flex-shrink-0 w-3.5 h-3.5" />
                      <span class="flex-1 min-w-0 truncate">{{ att.original_filename }}</span>
                    </a>
                  </li>
                </ul>
              </div>
            </div>
          </div>

          <div v-if="incompleteNotice"
            class="flex items-start gap-2 bg-warning-subtle px-4 py-3 border border-warning-border rounded-lg text-body text-warning-text">
            <Lucide icon="AlertTriangle" class="flex-shrink-0 mt-0.5 w-4 h-4" />
            <div class="flex-1 space-y-1">
              <p v-if="incompleteNotice.unfilled > 0">
                <span class="text-body-strong">{{ incompleteNotice.unfilled }} harga belum diisi</span>
                — nilai yang ditandai merah (Margin, Price List, Approval BM/OM/CEO) masih perlu diisi agar periode
                siap dipakai.
              </p>
              <p v-if="incompleteNotice.pending > 0">
                <span class="text-body-strong">{{ incompleteNotice.pending }} harga menunggu konfirmasi</span>
              </p>
            </div>
            <Button v-if="incompleteNotice.pending > 0" type="button" variant="soft-success"
              class="inline-flex flex-shrink-0 items-center gap-1.5" @click="confirmAllOpen = true">
              <Lucide icon="CheckCircle2" class="w-4 h-4" />
              Konfirmasi semua ({{ incompleteNotice.pending }})
            </Button>
          </div>

          <PeriodPricesPanel :rows="pricesRows" :loading="pricesLoading" :cabangs="filterCabangs" :produks="produks"
            :view="tableView" :can-edit="canEditRowNow" :can-delete="canDeleteRowNow" :can-confirm="canConfirmNow"
            :confirming-id="confirmingRowId" @edit="handleEditRow" @delete="confirmDelete"
            @confirm="handleConfirmRow" />
        </template>
      </template>
      <DataTable v-else min-width="960px" v-model:search="periodeSearch" v-model:per-page="periodePerPage" :loading="periodeLoading"
        :empty="filteredPeriode.length === 0" numbered :colspan="6" :show-footer="true" :show-toolbar="true"
        :total="filteredPeriode.length" :current-page="periodeCurrentPage" :total-pages="periodeTotalPages"
        search-placeholder="Cari periode..." loading-text="Memuat data periode..."
        :empty-description="`Tidak ada periode pada kategori ${activeCategoryMeta.label}.`"
        @page-change="(p) => { periodeCurrentPage = p }">
        <template #head>
          <Table.Th>Periode</Table.Th>
          <Table.Th class="w-44">Status</Table.Th>
          <Table.Th class="w-40 text-right">Jumlah Cabang</Table.Th>
          <Table.Th class="w-40 text-right">Jumlah Data</Table.Th>
          <Table.Th class="w-40">Diupdate</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in paginatedPeriode" :key="row.id"
            class="hover:bg-subtle transition cursor-pointer" @click="openSlideover(row)">
            <DataTableNumberCell :index="idx" />
            <Table.Td>
              <div class="flex items-center gap-2">
                <span
                  class="inline-flex flex-shrink-0 justify-center items-center bg-muted rounded-lg w-8 h-8 text-ink-tertiary">
                  <Lucide icon="CalendarDays" class="w-4 h-4" />
                </span>
                <span class="text-body-strong line-clamp-2" :title="row.label">{{ row.label }}</span>
              </div>
            </Table.Td>

            <Table.Td>
              <div class="flex justify-between items-center gap-2">
                <Badge size="sm" :variant="completenessBadgeVariant(row.status)" class="whitespace-nowrap">
                  {{ row.status === 'lengkap' ? 'Lengkap' : 'Belum Lengkap' }}
                </Badge>
                <span v-if="row.status === 'belum_lengkap'" class="text-caption whitespace-nowrap">
                  ({{ row.jumlah_belum_lengkap }}/{{ row.jumlah_data }})
                </span>
              </div>
            </Table.Td>

            <Table.Td class="num-sm text-right">
              {{ row.jumlah_cabang }}
            </Table.Td>

            <Table.Td class="num-sm text-right">
              {{ row.jumlah_data }}
            </Table.Td>

            <Table.Td class="text-body">
              {{ formatDateTime(row.terakhir_diupdate) }}
            </Table.Td>

            <Table.Td class="text-center" @click.stop>
              <RowActions :primary="{ label: 'Detail', icon: 'Eye', onClick: () => openSlideover(row) }" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in paginatedPeriode" :key="row.id" :title="row.label"
            :subtitle="`Diupdate ${formatDateTime(row.terakhir_diupdate)}`" :fields="periodeFields(row)"
            class="cursor-pointer" @click="openSlideover(row)">
            <template #status>
              <Badge size="sm" :variant="completenessBadgeVariant(row.status)" class="whitespace-nowrap">
                {{ row.status === 'lengkap' ? 'Lengkap' : 'Belum Lengkap' }}
              </Badge>
            </template>

            <template #actions>
              <div @click.stop>
                <RowActions :primary="{ label: 'Detail', icon: 'Eye', onClick: () => openSlideover(row) }" />
              </div>
            </template>
          </DataCard>
        </template>
      </DataTable>
      <Slideover size="xl" :open="slideoverOpen" @close="closeSlideover">
        <Slideover.Panel>
          <a href="#" class="top-0 right-auto left-0 absolute mt-4 -ml-12" @click.prevent="closeSlideover">
            <Lucide icon="X" class="w-8 h-8 text-ink-tertiary" />
          </a>

          <Slideover.Title class="p-5">
            <div class="flex flex-col gap-1 min-w-0">
              <div class="flex items-center gap-2">
                <h2 class="text-section-title truncate">
                  {{ selectedPeriode?.label ?? '' }}
                </h2>
                <Badge v-if="selectedPeriode" size="sm" :variant="categoryBadgeVariant(selectedPeriode.category)"
                  class="flex-shrink-0 whitespace-nowrap">
                  {{ TAB_META[selectedPeriode.category].label }}
                </Badge>
                <Badge v-if="selectedPeriode" size="sm" :variant="completenessBadgeVariant(selectedPeriode.status)"
                  class="flex-shrink-0 whitespace-nowrap">
                  {{ selectedPeriode.status === 'lengkap' ? 'Lengkap' : 'Belum Lengkap' }}
                </Badge>
                <button v-if="canEditPeriodeNow && selectedPeriode" type="button" title="Edit Periode"
                  class="hover:bg-muted ml-1 p-1 rounded-full text-ink-tertiary hover:text-ink-secondary transition"
                  @click="openEditPeriodModal">
                  <Lucide icon="Pencil" class="w-4 h-4" />
                </button>
              </div>
              <p class="text-caption">
                {{ selectedPeriode?.jumlah_data }} data · {{ selectedPeriode?.jumlah_cabang }} cabang
              </p>
            </div>
          </Slideover.Title>

          <Slideover.Description class="p-5">
            <div class="gap-3 grid grid-cols-1 sm:grid-cols-2 mb-4">
              <div class="bg-subtle p-3 border border-line rounded-lg">
                <div class="flex items-center gap-1.5 mb-1 text-overline text-ink-tertiary">
                  <Lucide icon="StickyNote" class="w-4 h-4" />
                  Catatan
                </div>
                <p class="text-body text-ink">
                  {{ periodeDetailLoading ? 'Memuat...' : (periodeNotes || '-') }}
                </p>
              </div>
              <div class="bg-subtle p-3 border border-line rounded-lg">
                <div class="flex items-center gap-1.5 mb-1 text-overline text-ink-tertiary">
                  <Lucide icon="Paperclip" class="w-4 h-4" />
                  Lampiran
                </div>
                <div v-if="periodeDetailLoading" class="text-body text-ink-tertiary">Memuat...</div>
                <div v-else-if="periodeAttachments.length === 0" class="text-body text-ink-tertiary">
                  Belum ada lampiran
                </div>
                <ul v-else class="space-y-1">
                  <li v-for="(att, idx) in periodeAttachments" :key="idx">
                    <a :href="`/storage/${att.path}`" target="_blank" rel="noopener"
                      class="flex items-center gap-1.5 text-body text-info-text hover:underline">
                      <Lucide icon="FileText" class="flex-shrink-0 w-3.5 h-3.5" />
                      <span class="flex-1 min-w-0 truncate">{{ att.original_filename }}</span>
                    </a>
                  </li>
                </ul>
              </div>
            </div>

            <div v-if="incompleteNotice"
              class="flex items-start gap-2 bg-warning-subtle mb-4 px-4 py-3 border border-warning-border rounded-lg text-body text-warning-text">
              <Lucide icon="AlertTriangle" class="flex-shrink-0 mt-0.5 w-4 h-4" />
              <div class="flex-1 space-y-1">
                <p v-if="incompleteNotice.unfilled > 0">
                  <span class="text-body-strong">{{ incompleteNotice.unfilled }} harga belum diisi</span>
                  — nilai yang ditandai merah masih perlu diisi.
                </p>
                <p v-if="incompleteNotice.pending > 0">
                  <span class="text-body-strong">{{ incompleteNotice.pending }} harga menunggu konfirmasi</span>
                </p>
              </div>
              <Button v-if="incompleteNotice.pending > 0" type="button" variant="soft-success"
                class="inline-flex flex-shrink-0 items-center gap-1.5" @click="confirmAllOpen = true">
                <Lucide icon="CheckCircle2" class="w-4 h-4" />
                Konfirmasi semua ({{ incompleteNotice.pending }})
              </Button>
            </div>

            <PeriodPricesPanel :rows="pricesRows" :loading="pricesLoading" :cabangs="filterCabangs" :produks="produks"
              :view="tableView" :can-edit="canEditRowNow" :can-delete="canDeleteRowNow" :can-confirm="canConfirmNow"
              :confirming-id="confirmingRowId" @edit="handleEditRow" @delete="confirmDelete"
              @confirm="handleConfirmRow" />
          </Slideover.Description>
        </Slideover.Panel>
      </Slideover>

      <DeleteRecordDialog :open="deleteModal" title="Hapus Harga Produk" :loading="deleteLoading"
        @close="deleteModal = false" @confirm="submitDelete" />

      <ConfirmDialog :open="confirmAllOpen" variant="success" icon="CheckCircle2"
        icon-class="bg-success-subtle text-success-text" title="Konfirmasi semua harga?" confirm-text="Konfirmasi"
        :description="`${selectedPeriode?.jumlah_perlu_konfirmasi ?? 0} harga di periode ${selectedPeriode?.label ?? ''} akan ditandai sudah dikonfirmasi. Pastikan harga jual sudah Anda tinjau.`"
        :loading="confirmAllLoading" @close="confirmAllOpen = false" @confirm="submitConfirmAll" />

      <PeriodFormModal :open="periodModalOpen" :mode="periodModalMode" :period-id="selectedPeriode?.id ?? null"
        :latest-period="latestPeriod" @close="closePeriodModal" @saved="handlePeriodSaved" />

      <ProductPriceRowModal :open="rowModalOpen" :mode="rowModalMode" :product-price="editingRow"
        :price-period-id="selectedPeriode?.id ?? focusPeriode?.id ?? null"
        :period-label="selectedPeriode?.label ?? focusPeriode?.label" :cabangs="rowModalCabangs" :produks="produks"
        @close="rowModalOpen = false" @saved="handleRowSaved" />

    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import axios from 'axios'

import { Slideover } from '@/components/Base/Headless'
import Button from '@/components/Base/Button'
import Table from '@/components/Base/Table'
import Lucide from '@/components/Base/Lucide'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import type { BadgeVariant } from '@/components/SystemDesign/Data/badge'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useAuthStore } from '@/stores/auth'
import { createResourceApi } from '@/utils/resourceApi'
import type { BranchListOption } from '@/types'
import PeriodPricesPanel from './PeriodPricesPanel.vue'
import PeriodFormModal from './PeriodFormModal.vue'
import ProductPriceRowModal from './ProductPriceRowModal.vue'

type PeriodeCategory = 'active' | 'upcoming' | 'inactive'

type PeriodeRow = {
  id: number
  start_date: string
  end_date: string
  label: string
  category: PeriodeCategory
  masa_aktif: 'aktif' | 'nonaktif'
  status: 'lengkap' | 'belum_lengkap'
  jumlah_data: number
  jumlah_cabang: number
  jumlah_belum_lengkap: number
  jumlah_perlu_konfirmasi: number
  terakhir_diupdate: string | null
}

type PeriodeAttachment = {
  path: string
  original_filename: string
  uploaded_at?: string
}

type ProductPriceRow = {
  id: number
  price_period_id: number
  branch_id: number
  product_id: number
  price_list: string | number | null
  price_list_pe: string | number | null
  bm_price: string | number | null
  cogs_price: string | number | null
  cogs_material_price: string | number | null
  cogs_transport_price: string | number | null
  margin_material_amount: string | number | null
  margin_transport_amount?: string | number | null
  transport_price?: number | null
  om_price: string | number | null
  ceo_price: string | number | null
  cogs_basis: string | null
  notes: string | null
  needs_reverification?: boolean
  branch?: { id: number; name: string }
  product?: {
    id_produk: number
    nama_produk: string
    ukuran?: { nama_ukuran: string; satuan?: { nama_satuan: string } }
  }
}

const TAB_META: Record<PeriodeCategory, { label: string; title: string; description: string }> = {
  active: {
    label: 'Aktif',
    title: 'Periode Harga Aktif',
    description: 'Daftar harga produk yang berlaku hari ini.',
  },
  upcoming: {
    label: 'Akan Datang',
    title: 'Periode Harga Akan Datang',
    description: 'Daftar harga produk untuk periode yang akan mulai berlaku.',
  },
  inactive: {
    label: 'Nonaktif',
    title: 'Periode Harga Nonaktif',
    description: 'Riwayat periode harga yang masa berlakunya sudah berakhir.',
  },
}

const CATEGORY_BADGE_VARIANTS: Record<PeriodeCategory, BadgeVariant> = {
  active: 'soft-success',
  upcoming: 'soft-info',
  inactive: 'soft-secondary',
}

function categoryBadgeVariant(category: PeriodeCategory): BadgeVariant {
  return CATEGORY_BADGE_VARIANTS[category]
}

function completenessBadgeVariant(status: PeriodeRow['status']): BadgeVariant {
  return status === 'lengkap' ? 'soft-success' : 'soft-warning'
}

const TABS = (Object.keys(TAB_META) as PeriodeCategory[]).map(value => ({
  value,
  label: TAB_META[value].label,
}))

const auth = useAuthStore()
const periodeApi = createResourceApi('/price-periods')
const hargaProdukApi = createResourceApi('/product-prices')
const cabangApi = createResourceApi('/cabangs')
const produkApi = createResourceApi('/produks')
const { success, error } = useNotification()

const periodeList = ref<PeriodeRow[]>([])
const periodeLoading = ref(false)
const periodeSearch = ref('')
const periodeCurrentPage = ref(1)
const periodePerPage = ref(10)

const slideoverOpen = ref(false)
const selectedPeriode = ref<PeriodeRow | null>(null)
const periodeNotes = ref<string | null>(null)
const periodeAttachments = ref<PeriodeAttachment[]>([])
const periodeDetailLoading = ref(false)

const pricesRows = ref<ProductPriceRow[]>([])
const pricesLoading = ref(false)

const cabangs = ref<BranchListOption[]>([])
const produks = ref<any[]>([])

const deleteModal = ref(false)
const deleteLoading = ref(false)
const deleteTarget = ref<number | null>(null)

const confirmingRowId = ref<number | null>(null)
const confirmAllOpen = ref(false)
const confirmAllLoading = ref(false)

const periodModalOpen = ref(false)
const periodModalMode = ref<'create' | 'edit'>('create')
const rowModalOpen = ref(false)
const rowModalMode = ref<'create' | 'edit'>('create')
const editingRow = ref<ProductPriceRow | null>(null)

const canManagePeriode = computed(() => auth.can('price-period.manage'))
const canCreatePrice = computed(() => auth.can('product-price.manage'))
const canVerifyPrice = computed(() => auth.can('product-price.verify'))
const canEditRow = computed(() => canCreatePrice.value || canVerifyPrice.value)

const tableView = computed<'procurement' | 'ceo'>(() =>
  canVerifyPrice.value ? 'ceo' : 'procurement',
)

const notInactive = computed(() => selectedPeriode.value?.category !== 'inactive')

const canConfirmNow = computed(() => canVerifyPrice.value && notInactive.value)

const incompleteNotice = computed(() => {
  if (!canVerifyPrice.value) return null
  const p = selectedPeriode.value
  if (!p || p.category === 'inactive') return null

  const pending = p.jumlah_perlu_konfirmasi ?? 0
  const unfilled = pricesRows.value.filter(isUnfilled).length
  if (unfilled <= 0 && pending <= 0) return null

  return { unfilled, pending }
})
const canEditRowNow = computed(() => canEditRow.value && notInactive.value)
const canDeleteRowNow = computed(() => canCreatePrice.value && notInactive.value)
const canEditPeriodeNow = computed(() => canManagePeriode.value && notInactive.value)

const filterCabangs = computed<BranchListOption[]>(() =>
  cabangs.value.map(cabang => (cabang.is_active ? cabang : { ...cabang, nama_cabang: `${cabang.nama_cabang} (nonaktif)` })),
)

const rowModalCabangs = computed<BranchListOption[]>(() =>
  filterCabangs.value.filter(cabang => cabang.is_active || cabang.id_cabang === editingRow.value?.branch_id),
)

const latestPeriod = computed(() => {
  const latest = periodeList.value[0]
  return latest ? { label: latest.label, end_date: latest.end_date } : null
})

const activeTab = ref<PeriodeCategory>('active')
const activeCategoryMeta = computed(() => TAB_META[activeTab.value])

const periodeByCategory = computed<Record<PeriodeCategory, PeriodeRow[]>>(() => ({
  active: periodeList.value.filter(r => r.category === 'active'),
  upcoming: periodeList.value.filter(r => r.category === 'upcoming'),
  inactive: periodeList.value.filter(r => r.category === 'inactive'),
}))

const tabNeedsAction = computed<Record<PeriodeCategory, boolean>>(() => {
  const hasIncomplete = (rows: PeriodeRow[]) =>
    canVerifyPrice.value && rows.some(r => r.status === 'belum_lengkap' && r.jumlah_belum_lengkap > 0)

  return {
    active: hasIncomplete(periodeByCategory.value.active),
    upcoming: hasIncomplete(periodeByCategory.value.upcoming),
    inactive: false,
  }
})

const isSinglePeriodTab = computed(() => activeTab.value !== 'inactive')

const focusPeriode = computed<PeriodeRow | null>(() =>
  isSinglePeriodTab.value ? (periodeByCategory.value[activeTab.value][0] ?? null) : null,
)

const addButtonLabel = computed(() =>
  isSinglePeriodTab.value && focusPeriode.value ? 'Tambah Harga' : 'Buat Periode Harga',
)

const emptyStateText = computed(() =>
  activeTab.value === 'upcoming'
    ? {
      title: 'Belum ada periode harga akan datang',
      desc: 'Belum ada periode yang dijadwalkan mulai berlaku setelah hari ini.',
    }
    : {
      title: 'Belum ada periode harga aktif',
      desc: 'Tidak ada periode yang rentang tanggalnya mencakup hari ini.',
    },
)

const filteredPeriode = computed(() => {
  const base = periodeByCategory.value[activeTab.value]
  const q = periodeSearch.value.trim().toLowerCase()
  if (!q) return base
  return base.filter(r => r.label.toLowerCase().includes(q))
})

const periodeTotalPages = computed(() =>
  Math.max(1, Math.ceil(filteredPeriode.value.length / periodePerPage.value)),
)

const paginatedPeriode = computed(() => {
  const start = (periodeCurrentPage.value - 1) * periodePerPage.value
  return filteredPeriode.value.slice(start, start + periodePerPage.value)
})

onMounted(async () => {
  await Promise.all([
    fetchDropdowns(),
    auth.user ? Promise.resolve() : auth.fetchUser(),
  ])
  await fetchPeriode()
})

watch(periodeSearch, () => { periodeCurrentPage.value = 1 })
watch(activeTab, () => { periodeCurrentPage.value = 1 })

watch([activeTab, focusPeriode], () => {
  if (!isSinglePeriodTab.value) return

  slideoverOpen.value = false

  const target = focusPeriode.value
  if (!target) {
    selectedPeriode.value = null
    pricesRows.value = []
    periodeNotes.value = null
    periodeAttachments.value = []
    return
  }

  if (selectedPeriode.value?.id === target.id) return

  selectedPeriode.value = target
  fetchProductPrices()
  fetchPeriodeDetail()
})

async function fetchDropdowns() {
  try {
    const [cabangRes, produkRes] = await Promise.all([
      cabangApi.getAll({ as_list: 1, include_inactive: 1 }),
      produkApi.getAll({ as_list: true }),
    ])
    cabangs.value = cabangRes.data.data ?? cabangRes.data ?? []
    produks.value = produkRes.data.data ?? produkRes.data ?? []
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat data pilihan')
  }
}

async function fetchPeriode() {
  periodeLoading.value = true
  try {
    const { data } = await periodeApi.getAll()
    periodeList.value = data.data ?? data ?? []
  } catch (e: any) {
    periodeList.value = []
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat data periode')
  } finally {
    periodeLoading.value = false
  }
}

async function fetchProductPrices() {
  if (!selectedPeriode.value) return

  pricesLoading.value = true
  try {
    const { data } = await hargaProdukApi.getAll({
      as_list: true,
      price_period_id: selectedPeriode.value.id,
    })
    pricesRows.value = data.data ?? data ?? []
  } catch (e: any) {
    pricesRows.value = []
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat data harga')
  } finally {
    pricesLoading.value = false
  }
}

async function fetchPeriodeDetail() {
  if (!selectedPeriode.value) return

  periodeDetailLoading.value = true
  try {
    const { data } = await periodeApi.getById(selectedPeriode.value.id)
    const item = data.data ?? data
    periodeNotes.value = item.notes ?? null
    periodeAttachments.value = item.attachments ?? []
  } catch (e: any) {
    periodeNotes.value = null
    periodeAttachments.value = []
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat detail periode')
  } finally {
    periodeDetailLoading.value = false
  }
}

function isUnfilled(row: ProductPriceRow): boolean {
  const num = (v: string | number | null | undefined) => (v === null || v === undefined || v === '' ? 0 : Number(v))
  return num(row.ceo_price) === 0 || num(row.margin_material_amount) === 0 || num(row.price_list) === 0
}

async function refreshSelectedPeriode() {
  await fetchPeriode()

  if (selectedPeriode.value) {
    const fresh = periodeList.value.find(p => p.id === selectedPeriode.value?.id) ?? null
    selectedPeriode.value = fresh
    if (fresh) {
      fetchProductPrices()
      fetchPeriodeDetail()
    }
  }
}

async function handleConfirmRow(id: number) {
  if (!canConfirmNow.value || confirmingRowId.value !== null) return

  confirmingRowId.value = id
  try {
    await axios.post(`/api/product-prices/${id}/confirm`)
    success('Berhasil', 'Harga dikonfirmasi.')
    await refreshSelectedPeriode()
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal mengonfirmasi harga.')
  } finally {
    confirmingRowId.value = null
  }
}

async function submitConfirmAll() {
  const periode = selectedPeriode.value
  if (!periode || !canConfirmNow.value) return

  confirmAllLoading.value = true
  try {
    const { data } = await axios.post(`/api/price-periods/${periode.id}/confirm-prices`)
    confirmAllOpen.value = false
    success('Berhasil', `${data.confirmed_count} harga dikonfirmasi.`)
    await refreshSelectedPeriode()
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal mengonfirmasi harga.')
  } finally {
    confirmAllLoading.value = false
  }
}

function periodeFields(row: PeriodeRow): DataCardField[] {
  const fields: DataCardField[] = [
    { label: 'Jumlah Cabang', value: row.jumlah_cabang },
    { label: 'Jumlah Data', value: row.jumlah_data },
  ]

  if (row.status === 'belum_lengkap') {
    fields.push({ label: 'Belum Lengkap', value: `${row.jumlah_belum_lengkap}/${row.jumlah_data}` })
  }

  return fields
}

function openSlideover(row: PeriodeRow) {
  selectedPeriode.value = row
  periodeNotes.value = null
  periodeAttachments.value = []
  pricesRows.value = []
  slideoverOpen.value = true
  fetchProductPrices()
  fetchPeriodeDetail()
}

function closeSlideover() {
  slideoverOpen.value = false
}

function handleAddClick() {
  if (isSinglePeriodTab.value && focusPeriode.value && canCreatePrice.value) {
    editingRow.value = null
    rowModalMode.value = 'create'
    rowModalOpen.value = true
    return
  }

  if (canManagePeriode.value) {
    openCreatePeriodModal()
  }
}

function handleEditRow(id: number) {
  if (!canEditRowNow.value) return

  const row = pricesRows.value.find(r => r.id === id)
  if (!row) return

  editingRow.value = row
  rowModalMode.value = 'edit'
  rowModalOpen.value = true
}

function openCreatePeriodModal() {
  periodModalMode.value = 'create'
  periodModalOpen.value = true
}

function openEditPeriodModal() {
  if (!selectedPeriode.value) return
  periodModalMode.value = 'edit'
  periodModalOpen.value = true
}

function closePeriodModal() {
  periodModalOpen.value = false
}

async function handlePeriodSaved(savedId: number) {
  await fetchPeriode()
  const updated = periodeList.value.find(p => p.id === savedId)
  if (!updated) return

  activeTab.value = updated.category

  if (selectedPeriode.value?.id === savedId) {
    selectedPeriode.value = updated
    fetchProductPrices()
    fetchPeriodeDetail()
  }
}

async function handleRowSaved() {
  rowModalOpen.value = false
  await fetchPeriode()

  if (selectedPeriode.value) {
    const fresh = periodeList.value.find(p => p.id === selectedPeriode.value?.id) ?? null
    selectedPeriode.value = fresh
    if (fresh) {
      fetchProductPrices()
      fetchPeriodeDetail()
    }
  }
}

function confirmDelete(id: number) {
  if (!canDeleteRowNow.value) return
  deleteTarget.value = id
  deleteModal.value = true
}

async function submitDelete() {
  if (!deleteTarget.value) return

  deleteLoading.value = true
  try {
    await hargaProdukApi.destroy(deleteTarget.value)
    pricesRows.value = pricesRows.value.filter(item => item.id !== deleteTarget.value)
    deleteModal.value = false
    success('Berhasil', 'Harga produk berhasil dihapus.')
    await fetchPeriode()
  } catch (e: any) {
    error('Gagal menghapus', e.response?.data?.message ?? 'Terjadi kesalahan saat menghapus data.')
  } finally {
    deleteLoading.value = false
    deleteTarget.value = null
  }
}

function formatDateTime(dateStr: string | null) {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}
</script>
