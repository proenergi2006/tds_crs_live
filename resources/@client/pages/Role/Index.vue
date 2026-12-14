<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Role Management" description="Kelola data role dan akses pengguna dalam sistem.">
        <template #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Role
          </Button>
        </template>
      </PageHeader>

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" :empty="roles.length === 0"
        min-width="760px" :colspan="5" :show-footer="true" :show-toolbar="true" :total="totalRecords" :current-page="currentPage"
        :total-pages="totalPages" search-placeholder="Cari role..." loading-text="Memuat data role..."
        empty-description="Belum ada role untuk ditampilkan." @page-change="goToPage">
        <template #action>
          <ActionMenu variant="labeled" hide-when-empty :actions="toolbarActions" />
        </template>

        <template #head>
          <Table.Th class="w-16 text-center">No</Table.Th>
          <Table.Th class="w-60">Nama Role</Table.Th>
          <Table.Th>Deskripsi</Table.Th>
          <Table.Th class="w-28 text-center">Status</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(item, idx) in roles" :key="item.id" class="hover:bg-slate-50 transition">
            <Table.Td class="text-center">
              {{ (currentPage - 1) * perPage + idx + 1 }}.
            </Table.Td>
            <Table.Td>
              <span class="line-clamp-2" :title="item.name">{{ item.name }}</span>
            </Table.Td>
            <Table.Td class="text-slate-600">
              <span class="line-clamp-2" :title="item.role_desc || '-'">{{ item.role_desc || '-' }}</span>
            </Table.Td>
            <Table.Td class="text-center">
              <span class="inline-flex px-3 py-1 rounded-full text-form-label"
                :class="item.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                {{ item.is_active ? 'Active' : 'Inactive' }}
              </span>
            </Table.Td>
            <Table.Td class="text-center">
              <RowActions :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
                :actions="[{ key: 'deactivate', label: 'Nonaktifkan', icon: 'Trash2', danger: true, onClick: () => confirmDelete(item.id) }]" />
            </Table.Td>
          </Table.Tr>
        </template>
      </DataTable>

      <RoleFormModal :open="formModal" :mode="formMode" :item="selectedRole" @close="formModal = false"
        @success="handleFormSuccess" />

      <DeleteRecordDialog :open="deleteModal" title="Nonaktifkan Role?"
        description="Role ini akan dinonaktifkan (bukan dihapus permanen) dan tidak dapat digunakan untuk login."
        confirm-text="Nonaktifkan" :loading="deleteLoading" @close="deleteModal = false" @confirm="submitDelete" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted, watch } from 'vue'
import { debounce } from 'lodash'

import Button from '@/components/Base/Button'
import Table from '@/components/Base/Table'
import Lucide from '@/components/Base/Lucide'
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import RoleFormModal from './Form.vue'

import { createResourceApi } from '@/utils/resourceApi.js'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

const roleApi = createResourceApi('/roles')
const { success, error } = useNotification()

const toolbarActions: RowAction[] = [
  { key: "manage-permission", label: "Kelola Permission", icon: "ShieldCheck", to: { name: "permissions.index" } },
];

const allRoles = ref<any[]>([])

const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const loading = ref(false)

const formModal = ref(false)
const formMode = ref<'create' | 'edit'>('create')
const selectedRole = ref<any | null>(null)

const deleteModal = ref(false)
const deleteLoading = ref(false)
const deleteTarget = ref<number | null>(null)

onMounted(() => {
  fetchData()
})

watch(searchQuery, debounce(resetToFirstPage, 300))
watch(perPage, resetToFirstPage)

const filteredRoles = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()

  if (!query) return allRoles.value

  return allRoles.value.filter(item => {
    return [
      item.name,
      item.role_desc,
      item.is_active ? 'active' : 'inactive',
    ].some(value => String(value || '').toLowerCase().includes(query))
  })
})

const totalRecords = computed(() => filteredRoles.value.length)

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(totalRecords.value / perPage.value))
})

const roles = computed(() => {
  const start = (currentPage.value - 1) * perPage.value

  return filteredRoles.value.slice(start, start + perPage.value)
})

async function fetchData() {
  loading.value = true

  try {
    const { data } = await roleApi.getAll({
      as_list: true,
    })

    allRoles.value = Array.isArray(data) ? data : []
    currentPage.value = 1
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat data role')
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

function openCreate() {
  formMode.value = 'create'
  selectedRole.value = null
  formModal.value = true
}

function openEdit(target: any) {
  formMode.value = 'edit'
  selectedRole.value = target
  formModal.value = true
}

function handleFormSuccess(data: any, mode: 'create' | 'edit') {
  syncRole(data, mode)
  formModal.value = false
}

function syncRole(data: any, mode: 'create' | 'edit') {
  if (mode === 'create') {
    allRoles.value.unshift(data)
    return
  }

  const index = allRoles.value.findIndex(
    item => item.id === data.id,
  )

  if (index !== -1) {
    allRoles.value[index] = data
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
    await roleApi.destroy(deleteTarget.value)

    const index = allRoles.value.findIndex(
      item => item.id === deleteTarget.value,
    )

    if (index !== -1) {
      allRoles.value[index].is_active = false
    }

    deleteModal.value = false
    success('Berhasil', 'Role berhasil dinonaktifkan.')
  } catch (e: any) {
    error(
      'Gagal menonaktifkan',
      e.response?.data?.message ?? 'Terjadi kesalahan saat menonaktifkan role.',
    )
  } finally {
    deleteLoading.value = false
    deleteTarget.value = null
  }
}
</script>
