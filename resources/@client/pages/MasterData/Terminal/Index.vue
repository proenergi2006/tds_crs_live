<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader variant="index" title="Master Terminal" description="Kelola data terminal (jetty dan stockpile).">
        <template v-if="canManage" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="PlusCircle" class="w-4 h-4" />
            Tambah Terminal
          </Button>
        </template>
      </PageHeader>

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading"
        :empty="terminals.length === 0" :colspan="8" :show-footer="true" :show-toolbar="true" :total="totalRecords"
        :current-page="currentPage" :total-pages="totalPages" :active-filter-count="activeFilterCount"
        search-placeholder="Cari nama atau inisial" loading-text="Memuat data terminal..."
        :empty-description="emptyDescription" @page-change="goToPage">
        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Cabang</div>
              <FormSelect v-model="filters.branchId.value">
                <option value="">Semua</option>
                <option v-for="branch in branches" :key="branch.id_cabang" :value="branch.id_cabang">
                  {{ branch.nama_cabang }}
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
          <Table.Th class="w-12">No</Table.Th>
          <Table.Th>Nama Terminal</Table.Th>
          <Table.Th>Cabang</Table.Th>
          <Table.Th>Kategori</Table.Th>
          <Table.Th class="min-w-[100px]">Inisial</Table.Th>
          <Table.Th>Lokasi</Table.Th>
          <Table.Th>Telepon</Table.Th>
          <Table.Th class="text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(item, idx) in terminals" :key="item.id_terminal" class="hover:bg-slate-50 transition">
            <Table.Td class="text-center">
              {{ (currentPage - 1) * perPage + idx + 1 }}.
            </Table.Td>
            <Table.Td>
              <span class="text-body-strong">{{ item.nama_terminal }}</span>
              <p v-if="item.alamat" class="text-body">{{ item.alamat }}</p>
            </Table.Td>
            <Table.Td>{{ item.cabang?.nama_cabang || '-' }}</Table.Td>
            <Table.Td>{{ item.kategori_terminal || '-' }}</Table.Td>
            <Table.Td>{{ item.inisial || '-' }}</Table.Td>
            <Table.Td>{{ item.lokasi || '-' }}</Table.Td>
            <Table.Td>{{ item.telp_terminal || '-' }}</Table.Td>
            <Table.Td class="text-center">
              <div class="inline-flex justify-center items-center gap-2">
                <Button v-if="item.can_update" variant="soft-warning" rounded class="!shadow-none !p-0 !w-8 !h-8"
                  title="Edit" @click.prevent="openEdit(item)">
                  <Lucide icon="Edit" class="w-4 h-4" />
                </Button>
                <Button v-if="item.can_delete" variant="soft-danger" rounded class="!shadow-none !p-0 !w-8 !h-8"
                  title="Hapus" @click="confirmDelete(item)">
                  <Lucide icon="Trash2" class="w-4 h-4" />
                </Button>
              </div>
            </Table.Td>
          </Table.Tr>
        </template>
      </DataTable>

      <TerminalFormModal :open="formModal.isOpen.value" :mode="formModal.mode.value" :item="formModal.target.value"
        @close="formModal.isOpen.value = false" @success="handleFormSuccess" />

      <DeleteRecordDialog :open="deleteDialog.isOpen.value"
        :title="`Hapus Terminal ${deleteDialog.target.value?.nama_terminal ?? ''}`"
        :description="deleteDialog.error.value ?? 'Anda yakin ingin menghapus terminal ini?'"
        :loading="deleteDialog.isLoading.value" @close="closeDeleteDialog" @confirm="submitDelete" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { debounce } from 'lodash'

import Button from '@/components/Base/Button'
import { FormSelect } from '@/components/Base/Form'
import Lucide from '@/components/Base/Lucide'
import Table from '@/components/Base/Table'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useAuthStore } from '@/stores/auth'
import { createResourceApi } from '@/utils/resourceApi'
import { actionErrorMessage } from '@/utils/http-error-route'
import type { ApiPaginatedResponse, ApiResponse, BranchListOption, Terminal } from '@/types'

import TerminalFormModal from './Form.vue'

const auth = useAuthStore()
const { success, error: notifyError } = useNotification()
const terminalApi = createResourceApi('/terminals')
const branchApi = createResourceApi('/cabangs')

const terminals = ref<Terminal[]>([])
const branches = ref<BranchListOption[]>([])
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(false)

const formModal = {
  isOpen: ref(false),
  mode: ref<'create' | 'edit'>('create'),
  target: ref<Terminal | null>(null),
}

const deleteDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
  target: ref<Terminal | null>(null),
  error: ref<string | null>(null),
}

const filters = {
  branchId: ref<number | ''>(''),
}

const canManage = computed<boolean>(() => auth.can('master-data.manage'))

const activeFilterCount = computed<number>(() => (filters.branchId.value !== '' ? 1 : 0))

const emptyDescription = computed<string>(() =>
  activeFilterCount.value > 0 || searchQuery.value
    ? 'Tidak ada terminal untuk filter ini.'
    : 'Belum ada terminal untuk ditampilkan.',
)

watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))
watch(filters.branchId, () => fetchData(1))

onMounted(async () => {
  await Promise.all([fetchBranches(), fetchData(1)])
})

async function fetchBranches(): Promise<void> {
  try {
    const { data }: { data: ApiResponse<BranchListOption[]> } = await branchApi.getAll({ as_list: 1 })
    branches.value = Array.isArray(data?.data) ? data.data : []
  } catch {
    branches.value = []
  }
}

async function fetchData(page = 1): Promise<void> {
  loading.value = true
  try {
    const { data }: { data: ApiPaginatedResponse<Terminal> } = await terminalApi.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
      id_cabang: filters.branchId.value || undefined,
    })
    terminals.value = data.data ?? []
    currentPage.value = data.meta.current_page ?? 1
    totalPages.value = data.meta.last_page ?? 1
    totalRecords.value = data.meta.total ?? terminals.value.length
  } catch (e: unknown) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat data terminal.'))
  } finally {
    loading.value = false
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}

function resetFilters(): void {
  filters.branchId.value = ''
}

function openCreate(): void {
  formModal.mode.value = 'create'
  formModal.target.value = null
  formModal.isOpen.value = true
}

function openEdit(row: Terminal): void {
  formModal.mode.value = 'edit'
  formModal.target.value = row
  formModal.isOpen.value = true
}

async function handleFormSuccess(): Promise<void> {
  formModal.isOpen.value = false
  await fetchData(currentPage.value)
}

function confirmDelete(row: Terminal): void {
  deleteDialog.target.value = row
  deleteDialog.error.value = null
  deleteDialog.isOpen.value = true
}

function closeDeleteDialog(): void {
  deleteDialog.isOpen.value = false
  deleteDialog.target.value = null
  deleteDialog.error.value = null
}

async function submitDelete(): Promise<void> {
  const target = deleteDialog.target.value
  if (!target) return

  deleteDialog.isLoading.value = true
  deleteDialog.error.value = null
  try {
    const { data }: { data: ApiResponse<null> } = await terminalApi.destroy(target.id_terminal)
    closeDeleteDialog()
    success('Berhasil', data.message || 'Terminal berhasil dihapus.')
    const isLastRowOfPage = terminals.value.length === 1 && currentPage.value > 1
    await fetchData(isLastRowOfPage ? currentPage.value - 1 : currentPage.value)
  } catch (e: unknown) {
    deleteDialog.error.value = actionErrorMessage(e, 'Gagal menghapus terminal.')
  } finally {
    deleteDialog.isLoading.value = false
  }
}
</script>
