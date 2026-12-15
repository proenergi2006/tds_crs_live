<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Master Customers" description="Kelola data customer yang kamu tangani">
        <template v-if="canManageCustomer" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Customer
          </Button>
        </template>
      </PageHeader>

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" min-width="1150px"
        :empty="customers.length === 0" numbered :colspan="6" :show-footer="true" :show-toolbar="true" :total="totalRecords"
        :current-page="currentPage" :total-pages="totalPages" search-placeholder="Cari nama perusahaan atau email..."
        loading-text="Memuat data customer..." empty-description="Belum ada customer yang ditambahkan."
        @page-change="goToPage">
        <template #head>
          <Table.Th class="w-64">Nama Customer</Table.Th>
          <Table.Th>Alamat</Table.Th>
          <Table.Th class="w-80">Kelengkapan</Table.Th>
          <Table.Th class="w-48">Dipakai di</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in customers" :key="row.id_customer" class="group hover:bg-slate-50 transition">
            <DataTableNumberCell :index="idx" />
            <Table.Td>
              <div class="text-body-strong">
                <span class="line-clamp-2" :title="row.company_name || '-'">{{ row.company_name || '-'
                }}</span>
              </div>
            </Table.Td>
            <Table.Td>
              <div class="text-body">
                <span class="line-clamp-1" :title="getFullAddress(row)">{{ getAddressLine(row) }}</span>
              </div>
            </Table.Td>
            <Table.Td>
              <CompletenessBar :status="row.tab_status" />
            </Table.Td>
            <Table.Td>
              <UsageSummary :quotations="row.quotation_count ?? 0" :po-customers="row.po_customer_count ?? 0" />
            </Table.Td>
            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface text-center">
              <RowActions :primary="{ label: 'Detail', icon: 'Eye', onClick: () => openReview(row.id_customer) }"
                :actions="buildCustomerRowActions(row, { remove: (record) => confirmDelete(record.id_customer) })" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in customers" :key="row.id_customer" :title="row.company_name || '-'"
            :fields="cardFields(row)">
            <div class="flex flex-col gap-1">
              <span class="text-caption">Kelengkapan</span>
              <CompletenessBar :status="row.tab_status" />
            </div>

            <div class="flex flex-col gap-1">
              <span class="text-caption">Dipakai di</span>
              <UsageSummary :quotations="row.quotation_count ?? 0" :po-customers="row.po_customer_count ?? 0" />
            </div>

            <template #actions>
              <RowActions :primary="{ label: 'Detail', icon: 'Eye', onClick: () => openReview(row.id_customer) }"
                :actions="buildCustomerRowActions(row, { remove: (record) => confirmDelete(record.id_customer) })" />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <CustomerCreateModal :open="createModalOpen" @close="createModalOpen = false" @saved="handleCreated" />

      <DeleteRecordDialog :open="deleteModal" title="Hapus Customer" :loading="deleteLoading"
        @close="deleteModal = false" @confirm="submitDelete" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { debounce } from 'lodash'

import Button from '@/components/Base/Button'
import Table from '@/components/Base/Table'
import Lucide from '@/components/Base/Lucide'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useAuthStore } from '@/stores/auth'
import { createResourceApi } from '@/utils/resourceApi.js'
import { buildCustomerRowActions } from './rowActions'
import CompletenessBar from './components/CompletenessBar.vue'
import UsageSummary from "./components/UsageSummary.vue";
import CustomerCreateModal from "./components/CustomerCreateModal.vue";

const customerApi = createResourceApi('/customers')
const { success, error } = useNotification()
const router = useRouter()
const auth = useAuthStore()

const customers = ref<any[]>([])
const loading = ref(false)
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalRecords = ref(0)
const totalPages = ref(1)

const createModalOpen = ref(false);

const deleteModal = ref(false)
const deleteLoading = ref(false)
const deleteTarget = ref<number | null>(null)

const canManageCustomer = computed(() => auth.can('customer.manage'))

onMounted(() => fetchData())

watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))

async function fetchData(page = currentPage.value) {
  loading.value = true
  try {
    const { data } = await customerApi.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
    })
    customers.value = data.data ?? []
    currentPage.value = data.meta?.current_page ?? 1
    totalPages.value = data.meta?.last_page ?? 1
    totalRecords.value = data.meta?.total ?? 0
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat data customer')
  } finally {
    loading.value = false
  }
}

function cardFields(row: any): DataCardField[] {
  return [{ label: 'Alamat', value: getFullAddress(row), wide: true }]
}

function goToPage(page: number) {
  fetchData(page)
}

function openCreate() {
  createModalOpen.value = true;
}

function handleCreated() {
  createModalOpen.value = false;
  fetchData(1);
}

function openReview(idCustomer: number) {
  router.push({ name: 'customer-detail', params: { id: idCustomer } })
}

function confirmDelete(id: number) {
  deleteTarget.value = id
  deleteModal.value = true
}

async function submitDelete() {
  if (!deleteTarget.value) return
  deleteLoading.value = true
  try {
    await customerApi.destroy(deleteTarget.value)
    deleteModal.value = false
    success('Berhasil', 'Customer berhasil dihapus.')
    fetchData(currentPage.value)
  } catch (e: any) {
    error('Gagal menghapus', e.response?.data?.message ?? 'Terjadi kesalahan saat menghapus data.')
    deleteModal.value = false
  } finally {
    deleteLoading.value = false
    deleteTarget.value = null
  }
}

function joinFilled(parts: unknown[]) {
  return parts
    .map((part) => (part == null ? "" : String(part).trim()))
    .filter((part) => part !== "")
    .join(", ");
}

function getAddressLine(item: any) {
  return joinFilled([item.regency, item.province]) || "-";
}

function getFullAddress(item: any) {
  return joinFilled([item.village, item.district, item.regency, item.province, item.postal_code]) || "-";
}
</script>
