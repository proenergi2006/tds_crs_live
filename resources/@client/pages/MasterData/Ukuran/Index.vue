<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Master Ukuran" description="Kelola data ukuran produk">
        <template v-if="canManage" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Data Baru
          </Button>
        </template>
      </PageHeader>

      <div>
        <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading"
          :empty="ukurans.length === 0" numbered :colspan="canManage ? 4 : 3" :show-footer="true" :show-toolbar="true" :total="totalRecords"
          :current-page="currentPage" :total-pages="totalPages" :active-filter-count="activeFilterCount"
          search-placeholder="Cari ukuran..." loading-text="Memuat data ukuran..."
          empty-description="Belum ada ukuran untuk ditampilkan." @page-change="goToPage">
          <template #filters="{ close }">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">
                Satuan
              </div>

              <div class="space-y-1">
                <button type="button"
                  class="flex justify-between items-center px-3 py-2 rounded-md w-full text-body text-left transition"
                  :class="filterSatuan === '' ? 'bg-primary-subtle font-semibold text-primary-text' : 'text-ink-secondary hover:bg-subtle'"
                  @click="setFilterSatuan(''); close()">
                  Semua Satuan
                  <Lucide v-if="filterSatuan === ''" icon="Check" class="w-4 h-4" />
                </button>

                <button v-for="satuan in satuanOptions" :key="satuan.id" type="button"
                  class="flex justify-between items-center px-3 py-2 rounded-md w-full text-body text-left transition"
                  :class="filterSatuan === satuan.id ? 'bg-primary-subtle font-semibold text-primary-text' : 'text-ink-secondary hover:bg-subtle'"
                  @click="setFilterSatuan(satuan.id); close()">
                  {{ satuan.name }}
                  <Lucide v-if="filterSatuan === satuan.id" icon="Check" class="w-4 h-4" />
                </button>
              </div>
            </div>
          </template>

          <template #head>
            <Table.Th>Nama Ukuran</Table.Th>
            <Table.Th class="w-36">Satuan</Table.Th>
            <Table.Th v-if="canManage" class="w-36 text-center">Aksi</Table.Th>
          </template>

          <template #body>
            <Table.Tr v-for="(item, idx) in ukurans" :key="item.id_ukuran" class="hover:bg-subtle transition">
              <DataTableNumberCell :index="idx" />
              <Table.Td>
                <span class="line-clamp-2" :title="item.nama_ukuran">{{ item.nama_ukuran }}</span>
              </Table.Td>
              <Table.Td class="text-ink-secondary">
                <span class="line-clamp-2" :title="item.satuan?.nama_satuan || '-'">{{ item.satuan?.nama_satuan || '-' }}</span>
              </Table.Td>
              <Table.Td v-if="canManage" class="text-center">
                <RowActions :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
                  :actions="[{ key: 'delete', label: 'Hapus', icon: 'Trash2', danger: true, onClick: () => confirmDelete(item.id_ukuran) }]" />
              </Table.Td>
            </Table.Tr>
          </template>

          <template #cards>
            <DataCard v-for="item in ukurans" :key="item.id_ukuran" :title="item.nama_ukuran"
              :fields="[{ label: 'Satuan', value: item.satuan?.nama_satuan || '-' }]">
              <template v-if="canManage" #actions>
                <RowActions :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
                  :actions="[{ key: 'delete', label: 'Hapus', icon: 'Trash2', danger: true, onClick: () => confirmDelete(item.id_ukuran) }]" />
              </template>
            </DataCard>
          </template>
        </DataTable>
      </div>

      <UkuranFormModal :open="formModal" :mode="formMode" :item="selectedUkuran" @close="formModal = false"
        @success="handleFormSuccess" />

      <DeleteRecordDialog :open="deleteModal" title="Hapus Ukuran" :loading="deleteLoading" @close="deleteModal = false"
        @confirm="submitDelete" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted, watch } from 'vue'
import { debounce } from 'lodash'

import Button from '@/components/Base/Button'
import Table from '@/components/Base/Table'
import Lucide from '@/components/Base/Lucide'
import DataCard from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import UkuranFormModal from './Form.vue'

import { createResourceApi } from '@/utils/resourceApi.js'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useAuthStore } from '@/stores/auth'

const ukuranApi = createResourceApi('/ukurans')
const auth = useAuthStore()
const { success, error } = useNotification()

const allUkurans = ref<any[]>([])

const searchQuery = ref('')
const filterSatuan = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const loading = ref(false)

const formModal = ref(false)
const formMode = ref<'create' | 'edit'>('create')
const selectedUkuran = ref<any | null>(null)

const deleteModal = ref(false)
const deleteLoading = ref(false)
const deleteTarget = ref<number | null>(null)

const canManage = computed(() => auth.can('master-data.manage'))

onMounted(() => {
  fetchData()
})

watch([searchQuery, filterSatuan], debounce(resetToFirstPage, 300))
watch(perPage, resetToFirstPage)

const satuanOptions = computed(() => {
  const options = new Map<string, string>()

  allUkurans.value.forEach(item => {
    const id = item.satuan?.id_satuan
    const name = item.satuan?.nama_satuan

    if (id && name) {
      options.set(String(id), name)
    }
  })

  return Array.from(options.entries()).map(([id, name]) => ({
    id,
    name,
  }))
})

const activeFilterCount = computed(() => {
  return filterSatuan.value ? 1 : 0
})

const filteredUkurans = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()

  return allUkurans.value.filter(item => {
    const matchesSatuan =
      !filterSatuan.value ||
      String(item.satuan?.id_satuan || '') === filterSatuan.value

    const matchesSearch =
      !query ||
      [
        item.nama_ukuran,
        item.satuan?.nama_satuan,
      ].some(value => String(value || '').toLowerCase().includes(query))

    return matchesSatuan && matchesSearch
  })
})

const totalRecords = computed(() => filteredUkurans.value.length)

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(totalRecords.value / perPage.value))
})

const ukurans = computed(() => {
  const start = (currentPage.value - 1) * perPage.value

  return filteredUkurans.value.slice(start, start + perPage.value)
})

async function fetchData() {
  loading.value = true

  try {
    const { data } = await ukuranApi.getAll({
      as_list: true,
    })

    allUkurans.value = Array.isArray(data) ? data : []
    currentPage.value = 1
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat data')
  } finally {
    loading.value = false
  }
}

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value) return
  currentPage.value = page
}

function resetToFirstPage() {
  currentPage.value = 1
}

function setFilterSatuan(value: string) {
  filterSatuan.value = value
}

function openCreate() {
  formMode.value = 'create'
  selectedUkuran.value = null
  formModal.value = true
}

function openEdit(target: any) {
  formMode.value = 'edit'
  selectedUkuran.value = target
  formModal.value = true
}

function handleFormSuccess(data: any, mode: 'create' | 'edit') {
  syncUkuran(data, mode)
  formModal.value = false
}

function syncUkuran(data: any, mode: 'create' | 'edit') {
  if (mode === 'create') {
    allUkurans.value.unshift(data)
    return
  }

  const index = allUkurans.value.findIndex(
    item => item.id_ukuran === data.id_ukuran,
  )

  if (index !== -1) {
    allUkurans.value[index] = data
  }
}

function confirmDelete(id: number) {
  deleteTarget.value = id
  deleteModal.value = true
}

async function submitDelete() {
  if (!deleteTarget.value) return

  deleteLoading.value = true

  try {
    await ukuranApi.destroy(deleteTarget.value)

    allUkurans.value = allUkurans.value.filter(
      item => item.id_ukuran !== deleteTarget.value,
    )

    if (currentPage.value > totalPages.value) {
      currentPage.value = totalPages.value
    }

    deleteModal.value = false
    success('Berhasil', 'Ukuran berhasil dihapus.')
  } catch (e: any) {
    error(
      'Gagal menghapus',
      e.response?.data?.message ?? 'Terjadi kesalahan saat menghapus data.',
    )
  } finally {
    deleteLoading.value = false
    deleteTarget.value = null
  }
}
</script>
