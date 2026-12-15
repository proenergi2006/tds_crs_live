<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" :title="QUOTATION_VERIFICATION_INDEX.title"
        :description="QUOTATION_VERIFICATION_INDEX.description" />

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" min-width="1290px"
        :empty="quotations.length === 0" numbered :colspan="8" :show-footer="true" :show-toolbar="true" :total="totalRecords"
        :current-page="currentPage" :total-pages="totalPages" :active-filter-count="activeFilterCount"
        search-placeholder="Cari nomor atau customer..." loading-text="Memuat data penawaran..."
        :empty-description="emptyDescription" @page-change="goToPage">
        <template #tabs>
          <DataTableTabs v-model="scope" :tabs="SCOPE_TABS" />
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

            <div class="pt-3 border-line border-t">
              <Button type="button" variant="outline-secondary" class="w-full" :disabled="activeFilterCount === 0"
                @click="resetFilters">
                Reset filter
              </Button>
            </div>
          </div>
        </template>

        <template #head>
          <Table.Th class="w-64">Nomor Penawaran</Table.Th>
          <Table.Th>Customer</Table.Th>
          <Table.Th class="w-48">Marketing</Table.Th>
          <Table.Th class="w-64">Tanggal</Table.Th>
          <Table.Th class="w-48 text-center">Status</Table.Th>
          <Table.Th class="w-44 text-center">Verifikator</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(pen, idx) in quotations" :key="pen.id" class="group hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td class="whitespace-nowrap">
              <div class="font-mono text-body-strong">{{ pen.nomor_penawaran || '-' }}</div>
            </Table.Td>

            <Table.Td class="text-body">
              <span class="line-clamp-2" :title="pen.customer?.company_name || '-'">{{ pen.customer?.company_name || '-' }}</span>
            </Table.Td>

            <Table.Td class="text-body">
              <span class="line-clamp-2" :title="pen.marketing?.name || '-'">{{ pen.marketing?.name || '-' }}</span>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">
              <div class="text-caption text-ink-secondary">Dibuat: {{ formatDate(pen.created_at) }}</div>
              <div class="text-caption text-ink-secondary">Berlaku hingga: {{ formatDate(pen.sampai_dengan) }}</div>
            </Table.Td>

            <Table.Td class="text-center">
              <div class="inline-flex items-center gap-1.5">
                <Badge :variant="quotationDisplayStatusBadgeVariant(pen.display_status)" size="sm" class="whitespace-nowrap">
                  {{ pen.display_status_label }}
                </Badge>
                <Badge v-if="pen.period_status === 'expired'" :variant="QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT" size="sm"
                  class="whitespace-nowrap">
                  {{ QUOTATION_PERIOD_EXPIRED_LABEL }}
                </Badge>
              </div>
            </Table.Td>

            <Table.Td class="text-center">
              <span v-if="pen.display_status === 'waiting_verification'" class="text-body">{{ pen.verifier_role || '-' }}</span>
              <span v-else class="text-ink-tertiary">-</span>
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface w-36 text-center">
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: QUOTATION_VERIFICATION_INDEX.detailRouteName, params: { id: pen.id } } }" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="pen in quotations" :key="pen.id" :title="pen.nomor_penawaran || '-'"
            :subtitle="pen.customer?.company_name || '-'" :fields="cardFields(pen)">
            <template #status>
              <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                <Badge :variant="quotationDisplayStatusBadgeVariant(pen.display_status)" size="sm" class="whitespace-nowrap">
                  {{ pen.display_status_label }}
                </Badge>
                <Badge v-if="pen.period_status === 'expired'" :variant="QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT" size="sm"
                  class="whitespace-nowrap">
                  {{ QUOTATION_PERIOD_EXPIRED_LABEL }}
                </Badge>
              </div>
            </template>

            <template #actions>
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: QUOTATION_VERIFICATION_INDEX.detailRouteName, params: { id: pen.id } } }" />
            </template>
          </DataCard>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { debounce } from 'lodash'

import Button from '@/components/Base/Button'
import { FormSelect } from '@/components/Base/Form'
import Table from '@/components/Base/Table'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import DataTableTabs from '@/components/SystemDesign/Data/DataTableTabs.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

import { useAuthStore } from '@/stores/auth'
import { createResourceApi } from '@/utils/resourceApi.js'
import {
  QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT,
  QUOTATION_PERIOD_EXPIRED_LABEL,
  quotationDisplayStatusBadgeVariant,
} from '@/pages/Quotation/status'
import { formatDate } from '@/utils/format'
import { QUOTATION_BRAND_FILTER_OPTIONS, verifiableBrands } from '@/utils/quotation-brand'
import type { ApiPaginatedResponse, QuotationBrand, QuotationQueueRow } from '@/types'

import { QUOTATION_VERIFICATION_INDEX } from './config'

type QueueScope = 'awaiting' | 'all'

const ADMINISTRATOR_ROLE_ID = 1

const auth = useAuthStore()
const { error } = useNotification()

const quotations = ref<QuotationQueueRow[]>([])
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(false)
const filterBrand = ref<QuotationBrand | ''>('')
const scope = ref<QueueScope>(auth.hasRole(ADMINISTRATOR_ROLE_ID) ? 'all' : 'awaiting')

const SCOPE_TABS: { value: QueueScope; label: string }[] = [
  { value: 'awaiting', label: 'Perlu keputusan saya' },
  { value: 'all', label: 'Semua' },
]

const showBrandFilter = computed(() => verifiableBrands(auth.can).length > 1)
const activeFilterCount = computed(() => (filterBrand.value ? 1 : 0))
const emptyDescription = computed(() => {
  if (filterBrand.value) return 'Tidak ada penawaran untuk filter ini.'
  if (scope.value === 'awaiting') return 'Tidak ada penawaran yang menunggu keputusan Anda.'
  return 'Belum ada penawaran yang sesuai dengan filter pencarian.'
})

watch([filterBrand, scope], () => fetchData(1))
watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))

onMounted(() => fetchData(1))

async function fetchData(page = 1) {
  loading.value = true

  try {
    const api = createResourceApi(QUOTATION_VERIFICATION_INDEX.endpoint)
    const { data }: { data: ApiPaginatedResponse<QuotationQueueRow> } = await api.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
      brand: filterBrand.value || undefined,
      scope: scope.value,
    })

    quotations.value = data.data ?? []
    currentPage.value = data.meta.current_page ?? 1
    totalPages.value = data.meta.last_page ?? 1
    totalRecords.value = data.meta.total ?? quotations.value.length
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat data penawaran.')
  } finally {
    loading.value = false
  }
}

function cardFields(pen: QuotationQueueRow): DataCardField[] {
  const fields: DataCardField[] = [
    { label: 'Marketing', value: pen.marketing?.name || '-' },
    { label: 'Dibuat', value: formatDate(pen.created_at) },
    { label: 'Berlaku hingga', value: formatDate(pen.sampai_dengan) },
  ]

  if (pen.display_status === 'waiting_verification') {
    fields.push({ label: 'Verifikator', value: pen.verifier_role || '-' })
  }

  return fields
}

function resetFilters() {
  filterBrand.value = ''
}

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}
</script>
