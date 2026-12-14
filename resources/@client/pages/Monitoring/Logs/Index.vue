<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">

      <PageHeader variant="index" title="Application Logs" description="Log terbaru dari aplikasi">
        <template #action>
          <div class="flex items-center gap-2">
            <TomSelect :model-value="selectedFile" @update:model-value="(val) => selectedFile = val as string"
              :options="{ placeholder: 'Cari file log...', dropdownParent: 'body' }"
              class="!box w-full min-w-[16rem] [&_.ts-control]:!min-h-[36px] [&_.ts-control]:!py-0">
              <option v-for="file in logFiles" :key="file.filename" :value="file.filename">
                {{ file.filename }}
              </option>
            </TomSelect>
            <Button variant="outline-secondary" class="inline-flex items-center gap-2" :disabled="loading"
              @click="fetchData">
              <Lucide icon="RefreshCw" class="h-4 w-4" :class="loading ? 'animate-spin' : ''" />
              Refresh
            </Button>
          </div>
        </template>
      </PageHeader>

      <div>
        <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading"
          :empty="paginatedLogs.length === 0" :colspan="5" :show-footer="true" :show-toolbar="true"
          :total="totalRecords" :current-page="currentPage" :total-pages="totalPages"
          search-placeholder="Cari pesan atau keyword..." loading-text="Memuat log aplikasi..."
          empty-description="Tidak ada log yang sesuai dengan filter." @page-change="goToPage">
          <template #tabs>
            <DataTableTabs v-model="filterLevel" :tabs="levelTabs" />
          </template>

          <template #head>
            <Table.Th class="w-16 text-center">No</Table.Th>
            <Table.Th class="w-44">Waktu</Table.Th>
            <Table.Th class="w-36">Level</Table.Th>
            <Table.Th class="w-24">Env</Table.Th>
            <Table.Th>Pesan</Table.Th>
          </template>

          <template #body>
            <template v-for="(log, idx) in paginatedLogs" :key="log.id">

              <Table.Tr class="transition hover:bg-slate-50" :class="log.trace ? 'cursor-pointer' : ''"
                @click="log.trace ? openTraceModal(log) : undefined">
                <Table.Td class="text-center text-slate-400">
                  {{ (currentPage - 1) * perPage + idx + 1 }}.
                </Table.Td>
                <Table.Td class="text-caption whitespace-nowrap text-slate-500">
                  {{ log.timestamp ?? '-' }}
                </Table.Td>
                <Table.Td>
                  <span class="inline-block rounded px-2 py-0.5 text-xs font-semibold uppercase tracking-wide"
                    :class="levelClass(log.level)">
                    {{ log.level ?? '-' }}
                  </span>
                </Table.Td>
                <Table.Td class="text-caption text-slate-400">
                  {{ log.environment ?? '-' }}
                </Table.Td>
                <Table.Td>
                  <div class="flex items-start justify-between gap-2">
                    <span class="text-body line-clamp-2 min-w-0" :title="log.message || '-'">{{ log.message || '-' }}</span>
                    <Lucide v-if="log.trace" icon="FileSearch" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                  </div>
                </Table.Td>
              </Table.Tr>

            </template>
          </template>
        </DataTable>
      </div>

    </div>

    <Dialog :open="traceModalOpen" size="xl" @close="closeTraceModal">
      <Dialog.Panel>
        <div class="p-6">
          <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div>
              <h3 class="text-section-title">Stacktrace</h3>
              <p class="text-caption mt-1 text-slate-500">
                {{ activeTraceLog?.timestamp ?? '-' }}
                <span class="mx-1">&middot;</span>
                {{ activeTraceLog?.level ?? '-' }}
              </p>
              <p class="text-body mt-2 break-words">{{ activeTraceLog?.message }}</p>
            </div>
          </div>

          <pre
            class="mt-4 max-h-[60vh] overflow-x-auto whitespace-pre-wrap break-all rounded bg-slate-50 px-4 py-3 text-caption text-xs leading-relaxed text-slate-600">{{ activeTraceLog?.trace }}</pre>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
          <Button variant="outline-secondary" @click="closeTraceModal">Tutup</Button>
        </div>
      </Dialog.Panel>
    </Dialog>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted, watch } from 'vue'
import { debounce } from 'lodash'
import axios from 'axios'

import Button from '@/components/Base/Button'
import Table from '@/components/Base/Table'
import Lucide from '@/components/Base/Lucide'
import TomSelect from '@/components/Base/TomSelect'
import { Dialog } from '@/components/Base/Headless'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableTabs from '@/components/SystemDesign/Data/DataTableTabs.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

interface LogEntry {
  id: string
  timestamp: string | null
  environment: string | null
  level: string | null
  message: string
  trace: string
  raw: string
}

interface LogFile {
  filename: string
  size: number
  modified_at: string
}

const { error } = useNotification()

const allLogs = ref<LogEntry[]>([])
const searchQuery = ref('')
const filterLevel = ref('')
const perPage = ref(25)
const currentPage = ref(1)
const loading = ref(false)

const logFiles = ref<LogFile[]>([])
const selectedFile = ref('')

const traceModalOpen = ref(false)
const activeTraceLog = ref<LogEntry | null>(null)

const levelOptions = computed(() => {
  const seen = new Set<string>()
  allLogs.value.forEach(log => { if (log.level) seen.add(log.level) })
  return Array.from(seen).sort()
})

const levelTabs = computed(() => [
  { value: '', label: 'Semua' },
  ...levelOptions.value.map(level => ({ value: level, label: level })),
])

const filteredLogs = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()
  return allLogs.value.filter(log => {
    const matchesLevel = !filterLevel.value || log.level === filterLevel.value
    const matchesSearch =
      !query ||
      log.message.toLowerCase().includes(query) ||
      log.raw.toLowerCase().includes(query)
    return matchesLevel && matchesSearch
  })
})

const totalRecords = computed(() => filteredLogs.value.length)
const totalPages = computed(() => Math.max(1, Math.ceil(totalRecords.value / perPage.value)))

const paginatedLogs = computed(() => {
  const start = (currentPage.value - 1) * perPage.value
  return filteredLogs.value.slice(start, start + perPage.value)
})

let isInitialLoad = true

onMounted(async () => {
  await fetchFileList()
  await fetchData()
  isInitialLoad = false
})
watch(searchQuery, debounce(resetToFirstPage, 300))
watch([filterLevel, perPage], resetToFirstPage)
watch(selectedFile, () => {
  if (isInitialLoad) return
  resetToFirstPage()
  fetchData()
})

async function fetchFileList() {
  try {
    const { data } = await axios.get('/api/logs/files')
    logFiles.value = Array.isArray(data.data) ? data.data : []
    if (!selectedFile.value) {
      selectedFile.value = logFiles.value[0]?.filename ?? ''
    }
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat daftar file log')
  }
}

async function fetchData() {
  loading.value = true

  try {
    const { data } = await axios.get('/api/logs', { params: { file: selectedFile.value } })
    allLogs.value = Array.isArray(data.data) ? [...data.data].reverse() : []
    if (!levelOptions.value.includes(filterLevel.value)) filterLevel.value = ''
    currentPage.value = 1
  } catch (e: any) {
    error('Gagal', e.response?.data?.message ?? 'Gagal memuat log aplikasi')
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

function openTraceModal(log: LogEntry) {
  activeTraceLog.value = log
  traceModalOpen.value = true
}

function closeTraceModal() {
  traceModalOpen.value = false
}

function levelClass(level: string | null): string {
  switch (level) {
    case 'EMERGENCY':
    case 'ALERT':
    case 'CRITICAL':
    case 'ERROR':
      return 'bg-red-100 text-red-700'
    case 'WARNING':
      return 'bg-amber-100 text-amber-700'
    case 'NOTICE':
    case 'INFO':
      return 'bg-blue-100 text-blue-700'
    case 'DEBUG':
      return 'bg-slate-100 text-slate-500'
    default:
      return 'bg-slate-100 text-slate-500'
  }
}
</script>
