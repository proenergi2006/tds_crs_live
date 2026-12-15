<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Review LCR — Logistik"
        description="Verifikasi hasil survei site customer dan putuskan approve atau reject." />

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" :empty="rows.length === 0"
        min-width="840px" numbered :colspan="6" :show-footer="true" :show-toolbar="true" :total="totalRecords" :current-page="currentPage"
        :total-pages="totalPages" search-placeholder="Cari nama site, alamat, atau customer..."
        loading-text="Memuat antrean review LCR..." empty-description="Tidak ada data LCR untuk filter ini."
        @page-change="goToPage">
        <template #tabs>
          <DataTableTabs v-model="activeStatusTab" :tabs="statusTabs" />
        </template>

        <template #head>
          <Table.Th>Customer</Table.Th>
          <Table.Th class="w-48">Nama Site</Table.Th>
          <Table.Th class="w-32">Tgl Survey</Table.Th>
          <Table.Th class="w-36">Status</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in rows" :key="row.id_lcr" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div class="text-body-strong">
                <span class="line-clamp-2" :title="row.customer?.nama_perusahaan || ('#' + row.id_customer)">{{ row.customer?.nama_perusahaan || ('#' + row.id_customer) }}</span>
              </div>
            </Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="row.site_name || '-'">{{ row.site_name || '-' }}</span>
            </Table.Td>

            <Table.Td>{{ formatDate(row.survey_date) }}</Table.Td>

            <Table.Td>
              <Badge :variant="approvalBadgeVariant(row.approval?.status)" size="sm">
                {{ approvalBadgeLabel(row) }}
              </Badge>
            </Table.Td>

            <Table.Td class="text-center">
              <RowActions :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'verification.lcr.show', params: { id: row.id_lcr } } }" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in rows" :key="row.id_lcr" :title="customerName(row)" :fields="cardFields(row)">
            <template #status>
              <Badge :variant="approvalBadgeVariant(row.approval?.status)" size="sm">
                {{ approvalBadgeLabel(row) }}
              </Badge>
            </template>

            <template #actions>
              <RowActions :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'verification.lcr.show', params: { id: row.id_lcr } } }" />
            </template>
          </DataCard>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from "vue";
import { debounce } from 'lodash'
import axios from 'axios'

import Table from '@/components/Base/Table'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

import { formatDate } from '@/utils/format'

const { error: notifyError } = useNotification()

type LcrStatusTab = 'pending' | 'disetujui' | 'ditolak' | 'all'

const STATUS_TABS: { value: LcrStatusTab; label: string }[] = [
  { value: 'pending', label: 'Menunggu' },
  { value: 'disetujui', label: 'Disetujui' },
  { value: 'ditolak', label: 'Ditolak' },
  { value: 'all', label: 'Semua' },
]

const activeStatusTab = ref<LcrStatusTab>('pending')
const stats = ref<{ pending: number; disetujui: number; ditolak: number }>({ pending: 0, disetujui: 0, ditolak: 0 })
const rows = ref<any[]>([])
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(false)

const statusTabs = computed<{ value: LcrStatusTab; label: string; count?: number }[]>(() =>
  STATUS_TABS.map((tab) => (tab.value === "all" ? tab : { ...tab, count: stats.value[tab.value] })),
);

watch(activeStatusTab, () => fetchData(1))
watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))

onMounted(async () => {
  await Promise.all([fetchStats(), fetchData(1)])
})

async function fetchStats(): Promise<void> {
  try {
    const { data } = await axios.get('/api/review/lcr-sites/stats')
    stats.value = data
  } catch { }
}

async function fetchData(page = 1): Promise<void> {
  loading.value = true
  try {
    const { data } = await axios.get('/api/review/lcr-sites', {
      params: {
        page,
        per_page: perPage.value,
        q: searchQuery.value || undefined,
        status: activeStatusTab.value,
      },
    })

    rows.value = data.data ?? []
    currentPage.value = data.current_page ?? 1
    totalPages.value = data.last_page ?? 1
    totalRecords.value = data.total ?? rows.value.length
  } catch (e: any) {
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal memuat antrean review LCR.')
    rows.value = []
  } finally {
    loading.value = false
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}

function customerName(row: any): string {
  return row.customer?.nama_perusahaan || `#${row.id_customer}`
}

function cardFields(row: any): DataCardField[] {
  return [
    { label: 'Nama Site', value: row.site_name || '-', wide: true },
    { label: 'Tgl Survey', value: formatDate(row.survey_date) },
  ]
}

function approvalBadgeVariant(status?: string | null): 'soft-pending' | 'soft-success' | 'soft-danger' | 'soft-dark' {
  if (status === 'in_progress') return 'soft-pending'
  if (status === 'approved') return 'soft-success'
  if (status === 'rejected') return 'soft-danger'
  return 'soft-dark'
}

function approvalBadgeLabel(row: any): string {
  return row.approval?.status_label ?? 'Belum ada approval'
}
</script>
