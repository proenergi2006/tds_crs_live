<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader variant="index" title="Verifikasi Customer"
        description="Evaluasi kelayakan customer dan putuskan approve atau reject." />

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" :empty="rows.length === 0"
        min-width="1000px" numbered :colspan="showReviewedColumn ? 6 : 5" :show-footer="true" :show-toolbar="true" :total="totalRecords" :current-page="currentPage"
        :total-pages="totalPages" search-placeholder="Cari nama atau kode customer..."
        loading-text="Memuat antrean Admin Finance..." :empty-description="EMPTY_DESCRIPTIONS[activeTab]"
        @page-change="goToPage">
        <template #tabs>
          <DataTableTabs v-model="activeTab" :tabs="tabs" />
        </template>

        <template #head>
          <Table.Th>Customer</Table.Th>
          <Table.Th class="w-96">Status</Table.Th>
          <Table.Th class="w-48">Diajukan</Table.Th>
          <Table.Th v-if="showReviewedColumn" class="w-48">Direview</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in rows" :key="row.id_verification" class="transition hover:bg-subtle"
            :class="isMixed && row.status === 'in_review' ? NEEDS_ACTION_ROW_CLASS : ''">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div class="text-caption font-mono text-ink-secondary">{{ row.customer?.customer_code || '-' }}</div>
              <div class="text-body-strong">
                <span class="line-clamp-2" :title="row.customer?.company_name || '-'">{{ row.customer?.company_name || '-' }}</span>
              </div>
            </Table.Td>

            <Table.Td>
              <VerificationCycleBadges :status="row.status" :status-label="row.status_label"
                :is-scheduled="row.is_scheduled" :show-reverification="false" />
            </Table.Td>

            <Table.Td>
              <div class="text-body">{{ formatDateTime(row.submitted_at) ?? '-' }}</div>
              <div class="text-caption text-ink-secondary">{{ row.submitted_by?.name ?? '-' }}</div>
            </Table.Td>

            <Table.Td v-if="showReviewedColumn">
              <template v-if="row.reviewed_at">
                <div class="text-body">{{ formatDateTime(row.reviewed_at) }}</div>
                <div class="text-caption text-ink-secondary">{{ row.reviewed_by?.name ?? '-' }}</div>
              </template>
              <template v-else>-</template>
            </Table.Td>

            <Table.Td class="text-center">
              <RowActions :primary="{ label: row.status === 'in_review' ? 'Review' : 'Lihat', icon: 'Eye', to: { name: 'verification.customers.show', params: { id: row.id_verification } } }" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in rows" :key="row.id_verification" :title="row.customer?.company_name || '-'"
            :subtitle="row.customer?.customer_code || '-'" :fields="cardFields(row)">
            <VerificationCycleBadges :status="row.status" :status-label="row.status_label"
              :is-scheduled="row.is_scheduled" :show-reverification="false" />

            <template #actions>
              <RowActions :primary="{ label: row.status === 'in_review' ? 'Review' : 'Lihat', icon: 'Eye', to: { name: 'verification.customers.show', params: { id: row.id_verification } } }" />
            </template>
          </DataCard>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { debounce } from 'lodash'

import Table from '@/components/Base/Table'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import { NEEDS_ACTION_ROW_CLASS, isMixedNeedsAction } from '@/components/SystemDesign/Data/needsActionRow'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

import { createResourceApi } from '@/utils/resourceApi'
import { formatDateTime } from '@/utils/format'

import VerificationCycleBadges from '@/pages/Verification/Customer/components/VerificationCycleBadges.vue'
import type {
  CustomerVerificationQueueResponse,
  CustomerVerificationQueueRow,
  CustomerVerificationQueueSummary,
  CustomerVerificationQueueTab,
} from '@/types'

const { error } = useNotification()
const api = createResourceApi('/customer-verifications')

const TABS: { value: CustomerVerificationQueueTab; label: string }[] = [
  { value: 'needs_action', label: 'Perlu tindakan' },
  { value: 'all', label: 'Semua' },
]

const EMPTY_DESCRIPTIONS: Record<CustomerVerificationQueueTab, string> = {
  needs_action: 'Tidak ada verifikasi menunggu keputusan.',
  all: 'Belum ada customer yang diajukan verifikasi.',
}

const activeTab = ref<CustomerVerificationQueueTab>('needs_action')
const summary = ref<CustomerVerificationQueueSummary>({ needs_action: 0, all: 0 })
const rows = ref<CustomerVerificationQueueRow[]>([])
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(false)

const showReviewedColumn = computed<boolean>(() => activeTab.value === 'all')

const tabs = computed<{ value: CustomerVerificationQueueTab; label: string; count?: number }[]>(() => [
  { ...TABS[0], count: summary.value.needs_action },
  { ...TABS[1] },
])

const isMixed = computed<boolean>(() =>
  isMixedNeedsAction(rows.value.map((row) => ({ needs_action: row.status === 'in_review' }))),
)

watch(activeTab, () => fetchData(1))
watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))

onMounted(() => fetchData(1, true))

async function fetchData(page = 1, withSummary = false): Promise<void> {
  loading.value = true
  try {
    const response = await api.getAll({
      tab: activeTab.value,
      search: searchQuery.value || undefined,
      per_page: perPage.value,
      page,
      with_summary: withSummary ? 1 : undefined,
    })
    const data: CustomerVerificationQueueResponse = response.data

    rows.value = data.data ?? []
    currentPage.value = data.meta?.current_page ?? 1
    totalPages.value = data.meta?.last_page ?? 1
    totalRecords.value = data.meta?.total ?? rows.value.length
    if (data.meta?.summary) summary.value = data.meta.summary
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat antrean Admin Finance.')
  } finally {
    loading.value = false
  }
}

function cardFields(row: CustomerVerificationQueueRow): DataCardField[] {
  const fields: DataCardField[] = [
    { label: 'Diajukan', value: `${formatDateTime(row.submitted_at) ?? '-'} · ${row.submitted_by?.name ?? '-'}`, wide: true },
  ]

  if (showReviewedColumn.value) {
    const reviewed = row.reviewed_at ? `${formatDateTime(row.reviewed_at)} · ${row.reviewed_by?.name ?? '-'}` : '-'
    fields.push({ label: 'Direview', value: reviewed, wide: true })
  }

  return fields
}

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}
</script>
