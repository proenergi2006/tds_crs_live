<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader variant="index" title="Supplier" description="Daftar supplier procurement beserta dokumen legalitasnya.">
        <template v-if="canManage" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Supplier
          </Button>
        </template>
      </PageHeader>

      <DataTable min-width="840px" v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading"
        :empty="suppliers.length === 0" numbered :colspan="6" :show-footer="true" :show-toolbar="true" :total="totalRecords"
        :current-page="currentPage" :total-pages="totalPages" :active-filter-count="activeFilterCount"
        search-placeholder="Cari nama atau kode" loading-text="Memuat data supplier..."
        :empty-description="emptyDescription" @page-change="goToPage">
        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">
                Status
              </div>

              <FormSelect v-model="filters.isActive.value">
                <option value="">Semua</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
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
          <Table.Th>Nama</Table.Th>
          <Table.Th class="w-48">NPWP</Table.Th>
          <Table.Th class="w-28 text-center">Dokumen</Table.Th>
          <Table.Th class="w-28 text-center">Status</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in suppliers" :key="row.id" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div class="text-body-strong line-clamp-2" :title="row.name">{{ row.name }}</div>
              <div class="font-mono text-ink-tertiary">{{ row.code }}</div>
            </Table.Td>

            <Table.Td class="num-sm font-mono whitespace-nowrap">
              {{ row.npwp_number ?? '-' }}
            </Table.Td>

            <Table.Td class="num-sm text-center">
              {{ filledDocumentCount(row) }} / {{ DOCUMENT_TOTAL }}
            </Table.Td>

            <Table.Td class="text-center">
              <Badge size="sm" :variant="supplierStatusBadgeVariant(row.is_active)">
                {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
              </Badge>
            </Table.Td>

            <Table.Td class="text-center">
              <RowActions v-if="row.can_update || row.can_delete" :primary="editPrimary(row)"
                :actions="supplierActions(row)" />
              <span v-else>-</span>
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in suppliers" :key="row.id" :title="row.name" :subtitle="row.code"
            :fields="supplierFields(row)">
            <template #status>
              <Badge size="sm" :variant="supplierStatusBadgeVariant(row.is_active)">
                {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
              </Badge>
            </template>

            <template v-if="row.can_update || row.can_delete" #actions>
              <RowActions :primary="editPrimary(row)" :actions="supplierActions(row)" />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <SupplierFormModal :open="formModal.isOpen.value" :mode="formModal.mode.value" :item="formModal.target.value"
        @close="formModal.isOpen.value = false" @success="handleFormSuccess" />

      <ConfirmDialog :open="activeDialog.isOpen.value"
        :title="activeDialog.target.value?.is_active ? 'Nonaktifkan Supplier' : 'Aktifkan Supplier'"
        :description="activeDialog.target.value?.is_active
          ? `${activeDialog.target.value?.name} tidak akan bisa dipilih di Supplier PO baru. Supplier PO yang sudah ada tidak berubah.`
          : `${activeDialog.target.value?.name} akan bisa dipilih kembali di Supplier PO baru.`"
        :confirm-text="activeDialog.target.value?.is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan'"
        :variant="activeDialog.target.value?.is_active ? 'danger' : 'success'" :loading="activeDialog.isLoading.value"
        @close="cancelActive" @confirm="submitActive" />

      <DeleteRecordDialog :open="deleteDialog.isOpen.value" :title="`Hapus Supplier ${deleteDialog.target.value?.name ?? ''}`"
        description="Supplier yang sudah dipakai PO tidak bisa dihapus, hanya dinonaktifkan."
        :loading="deleteDialog.isLoading.value" @close="deleteDialog.isOpen.value = false" @confirm="submitDelete" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { debounce } from 'lodash'
import axios from 'axios'

import Button from '@/components/Base/Button'
import { FormSelect } from '@/components/Base/Form'
import Table from '@/components/Base/Table'
import Lucide from '@/components/Base/Lucide'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import type { BadgeVariant } from '@/components/SystemDesign/Data/badge'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import RowActions, { type RowAction, type RowPrimaryAction } from '@/components/SystemDesign/Data/RowActions.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useAuthStore } from '@/stores/auth'
import { createResourceApi } from '@/utils/resourceApi'
import { actionErrorMessage } from '@/utils/http-error-route'
import type { ApiPaginatedResponse, ApiResponse, Supplier } from '@/types'

import SupplierFormModal from './Form.vue'

const auth = useAuthStore()
const { success, error: notifyError } = useNotification()
const supplierApi = createResourceApi('/suppliers')

const DOCUMENT_TOTAL = 5

const suppliers = ref<Supplier[]>([])
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(false)

const formModal = {
  isOpen: ref(false),
  mode: ref<'create' | 'edit'>('create'),
  target: ref<Supplier | null>(null),
}

const deleteDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
  target: ref<Supplier | null>(null),
}

const activeDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
  target: ref<Supplier | null>(null),
}

const filters = {
  isActive: ref<'' | '1' | '0'>(''),
}

const canManage = computed<boolean>(() => auth.can('master-data.manage'))

const activeFilterCount = computed<number>(() => (filters.isActive.value ? 1 : 0))

const emptyDescription = computed<string>(() =>
  activeFilterCount.value > 0 || searchQuery.value ? 'Tidak ada supplier untuk filter ini.' : 'Belum ada supplier.',
)

watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))
watch(filters.isActive, () => fetchData(1))

onMounted(() => fetchData(1))

async function fetchData(page = 1): Promise<void> {
  loading.value = true
  try {
    const { data }: { data: ApiPaginatedResponse<Supplier> } = await supplierApi.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
      is_active: filters.isActive.value || undefined,
    })
    suppliers.value = data.data ?? []
    currentPage.value = data.meta.current_page ?? 1
    totalPages.value = data.meta.last_page ?? 1
    totalRecords.value = data.meta.total ?? suppliers.value.length
  } catch (e: unknown) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat data supplier.'))
  } finally {
    loading.value = false
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}

function resetFilters(): void {
  filters.isActive.value = ''
}

function confirmDelete(row: Supplier): void {
  deleteDialog.target.value = row
  deleteDialog.isOpen.value = true
}

async function submitDelete(): Promise<void> {
  const target = deleteDialog.target.value
  if (!target) return

  deleteDialog.isLoading.value = true
  try {
    const { data }: { data: ApiResponse<null> } = await supplierApi.destroy(target.id)
    deleteDialog.isOpen.value = false
    success('Berhasil', data.message || 'Supplier berhasil dihapus.')
    const isLastRowOfPage = suppliers.value.length === 1 && currentPage.value > 1
    await fetchData(isLastRowOfPage ? currentPage.value - 1 : currentPage.value)
  } catch (e: unknown) {
    deleteDialog.isOpen.value = false
    notifyError('Gagal', actionErrorMessage(e, 'Gagal menghapus supplier.'))
  } finally {
    deleteDialog.isLoading.value = false
    deleteDialog.target.value = null
  }
}

function openActiveConfirm(row: Supplier): void {
  activeDialog.target.value = row
  activeDialog.isOpen.value = true
}

function cancelActive(): void {
  activeDialog.isOpen.value = false
  activeDialog.target.value = null
}

async function submitActive(): Promise<void> {
  const target = activeDialog.target.value
  if (!target) return

  activeDialog.isLoading.value = true
  try {
    const { data }: { data: ApiResponse<Supplier> } = await axios.patch(`/api/suppliers/${target.id}/active`, {
      is_active: !target.is_active,
    })
    activeDialog.isOpen.value = false
    activeDialog.target.value = null
    success('Berhasil', data.message)
    await fetchData(currentPage.value)
  } catch (e: unknown) {
    activeDialog.isOpen.value = false
    activeDialog.target.value = null
    notifyError('Gagal', actionErrorMessage(e, 'Gagal mengubah status supplier.'))
  } finally {
    activeDialog.isLoading.value = false
  }
}

function rowActions(row: Supplier): RowAction[] {
  return [
    {
      key: 'toggle-active',
      label: row.is_active ? 'Nonaktifkan' : 'Aktifkan',
      icon: row.is_active ? 'UserX' : 'UserCheck',
      danger: row.is_active,
      onClick: () => openActiveConfirm(row),
    },
    { key: 'delete', label: 'Hapus', icon: 'Trash2', danger: true, visible: row.can_delete, onClick: () => confirmDelete(row) },
  ]
}

function editPrimary(row: Supplier): RowPrimaryAction | undefined {
  if (!row.can_update) return undefined

  return { label: 'Edit', icon: 'Edit', onClick: () => openEdit(row) }
}

function supplierStatusBadgeVariant(isActive: boolean): BadgeVariant {
  return isActive ? 'soft-success' : 'soft-secondary'
}

function supplierActions(row: Supplier): RowAction[] {
  if (row.can_update) return rowActions(row)

  return [{ key: 'delete', label: 'Hapus', icon: 'Trash2', danger: true, onClick: () => confirmDelete(row) }]
}

function supplierFields(row: Supplier): DataCardField[] {
  return [
    { label: 'NPWP', value: row.npwp_number ?? '-' },
    { label: 'Dokumen', value: `${filledDocumentCount(row)} / ${DOCUMENT_TOTAL}` },
  ]
}

function openCreate(): void {
  formModal.mode.value = 'create'
  formModal.target.value = null
  formModal.isOpen.value = true
}

function openEdit(row: Supplier): void {
  formModal.mode.value = 'edit'
  formModal.target.value = row
  formModal.isOpen.value = true
}

async function handleFormSuccess(): Promise<void> {
  formModal.isOpen.value = false
  await fetchData(currentPage.value)
}

function filledDocumentCount(row: Supplier): number {
  return Object.values(row.documents).filter(Boolean).length
}
</script>
