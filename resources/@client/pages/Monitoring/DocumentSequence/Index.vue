<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Document Numbering" description="Posisi nomor urut setiap jenis dokumen." />

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :per-page-options="PER_PAGE_OPTIONS"
        :loading="loading" :empty="rows.length === 0" :colspan="7" numbered show-toolbar show-footer :total="totalRecords"
        :current-page="currentPage" :total-pages="totalPages" :active-filter-count="activeFilterCount"
        min-width="1080px" search-placeholder="Cari jenis dokumen, cabang, atau supplier" loading-text="Memuat penomoran dokumen..."
        :empty-title="emptyTitle" :empty-description="emptyDescription" @page-change="goToPage">
        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Jenis dokumen</div>
              <FormSelect v-model="filters.documentType.value">
                <option value="">Semua</option>
                <option v-for="option in filterOptions.document_types" :key="option.value" :value="option.value">
                  {{ option.label }}
                </option>
              </FormSelect>
            </div>

            <div>
              <div class="px-3 pb-2 text-overline">Tahun</div>
              <FormSelect v-model="filters.year.value">
                <option v-for="year in filterOptions.years" :key="year" :value="year">{{ year }}</option>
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
          <Table.Th class="w-52">Jenis Dokumen</Table.Th>
          <Table.Th>Cakupan</Table.Th>
          <Table.Th class="w-24">Tahun</Table.Th>
          <Table.Th class="w-40 text-right">Nomor Terakhir</Table.Th>
          <Table.Th class="w-40 text-right">Nomor Berikutnya</Table.Th>
          <Table.Th class="w-44">Terakhir Berubah</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in rows" :key="row.id" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <span class="line-clamp-2" :title="row.document_type_label">{{ row.document_type_label }}</span>
            </Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="row.scope_label">{{ row.scope_label }}</span>
            </Table.Td>

            <Table.Td class="num-sm">{{ row.year }}</Table.Td>

            <Table.Td class="text-right num-sm">{{ row.last_number }}</Table.Td>

            <Table.Td class="text-right num-sm">{{ row.next_number }}</Table.Td>

            <Table.Td>{{ formatDateTime(row.updated_at) ?? '-' }}</Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in rows" :key="row.id" :title="row.document_type_label" :subtitle="row.scope_label"
            :fields="sequenceFields(row)" />
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'

import axios from 'axios'
import { debounce } from 'lodash'

import Button from '@/components/Base/Button'
import { FormSelect } from '@/components/Base/Form'
import Table from '@/components/Base/Table'

import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

import { formatDateTime } from '@/utils/format'
import { actionErrorMessage } from '@/utils/http-error-route'
import { createResourceApi } from '@/utils/resourceApi'
import type { ApiPaginatedResponse, ApiResponse, DocumentType } from '@/types'

interface DocumentSequenceRow {
  id: number
  document_type: DocumentType
  document_type_label: string
  scope_key: string
  scope_label: string
  year: number
  last_number: number
  next_number: number
  updated_at: string | null
}

interface DocumentSequenceFilterOptions {
  document_types: { value: DocumentType; label: string }[]
  years: number[]
}

const { error: notifyError } = useNotification()
const documentSequenceApi = createResourceApi('/document-sequences')

const PER_PAGE_OPTIONS = [10, 25, 50, 100]
const CURRENT_YEAR = new Date().getFullYear()

const rows = ref<DocumentSequenceRow[]>([])
const filterOptions = ref<DocumentSequenceFilterOptions>({ document_types: [], years: [CURRENT_YEAR] })
const searchQuery = ref('')
const perPage = ref(25)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(true)
const loadFailed = ref(false)
let latestRequest = 0

const filters = {
  documentType: ref<DocumentType | ''>(''),
  year: ref(CURRENT_YEAR),
}

const activeFilterCount = computed(
  () => (filters.documentType.value !== '' ? 1 : 0) + (Number(filters.year.value) !== CURRENT_YEAR ? 1 : 0),
)

const emptyTitle = computed(() => (loadFailed.value ? 'Gagal memuat' : 'Data tidak ditemukan'))

const emptyDescription = computed(() => {
  if (loadFailed.value) return 'Gagal memuat penomoran dokumen.'

  return searchQuery.value.trim() || activeFilterCount.value > 0
    ? 'Tidak ada penomoran dokumen untuk filter ini.'
    : `Belum ada nomor dokumen yang terbit pada tahun ${CURRENT_YEAR}.`
})

const debouncedSearch = debounce(() => fetchData(1), 300)

watch(searchQuery, debouncedSearch)
watch([perPage, ...Object.values(filters)], () => {
  debouncedSearch.cancel()
  fetchData(1)
})

onMounted(() => {
  fetchFilterOptions()
  fetchData(1)
})

onUnmounted(() => debouncedSearch.cancel())

async function fetchFilterOptions(): Promise<void> {
  try {
    const { data } = await axios.get<ApiResponse<DocumentSequenceFilterOptions>>(
      '/api/document-sequences/filter-options',
    )
    filterOptions.value = data.data
  } catch (e) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat pilihan filter.'))
  }
}

async function fetchData(page = 1): Promise<void> {
  const requestId = ++latestRequest
  loading.value = true

  try {
    const { data }: { data: ApiPaginatedResponse<DocumentSequenceRow> } = await documentSequenceApi.getAll({
      document_type: filters.documentType.value || undefined,
      year: Number(filters.year.value),
      search: searchQuery.value.trim().slice(0, 100) || undefined,
      per_page: perPage.value,
      page,
    })
    if (requestId !== latestRequest) return

    rows.value = data.data
    currentPage.value = data.meta.current_page
    totalPages.value = data.meta.last_page
    totalRecords.value = data.meta.total
    loadFailed.value = false
  } catch (e) {
    if (requestId !== latestRequest) return

    rows.value = []
    currentPage.value = 1
    totalPages.value = 1
    totalRecords.value = 0
    loadFailed.value = true
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat penomoran dokumen.'))
  } finally {
    if (requestId === latestRequest) loading.value = false
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}

function sequenceFields(row: DocumentSequenceRow): DataCardField[] {
  return [
    { label: 'Tahun', value: row.year },
    { label: 'Terakhir berubah', value: formatDateTime(row.updated_at) ?? '-' },
    { label: 'Nomor terakhir', value: row.last_number },
    { label: 'Nomor berikutnya', value: row.next_number },
  ]
}

function resetFilters(): void {
  filters.documentType.value = ''
  filters.year.value = CURRENT_YEAR
}
</script>
