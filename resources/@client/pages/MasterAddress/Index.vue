<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader variant="index" title="Master Address"
        description="Jelajahi data referensi provinsi, kabupaten/kota, kecamatan, desa/kelurahan.">
      </PageHeader>

      <CardSection title="Jelajahi Wilayah" description="Klik baris untuk melihat data di bawahnya.">
        <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading"
          :min-width="`${(ancestors.length + 1) * 200 + 128}px`"
          :empty="paginatedRows.length === 0 && currentLevel === 'province'" :colspan="ancestors.length + 2"
          :show-footer="true" :show-toolbar="true" :total="totalRecords" :current-page="currentPage"
          :total-pages="totalPages" :search-placeholder="levelLabels[currentLevel].search"
          loading-text="Memuat data wilayah..." :empty-description="levelLabels[currentLevel].empty"
          @page-change="goToPage">
          <template #head>
            <Table.Th v-for="ancestor in ancestors" :key="ancestor.level">
              {{ levelLabels[ancestor.level].title }}
            </Table.Th>
            <Table.Th :class="{ 'column-enter': columnEntering }">{{ levelLabels[currentLevel].title }}</Table.Th>
            <Table.Th v-if="currentLevel === 'village'" class="w-32" :class="{ 'column-enter': columnEntering }">Kode Pos</Table.Th>
            <Table.Th v-else class="w-12" />
          </template>

          <template #body>
            <Table.Tr v-if="paginatedRows.length === 0">
              <Table.Td v-for="ancestor in ancestors" :key="ancestor.level" class="cursor-pointer bg-primary/5 align-top"
                :title="`Kembali ke daftar ${levelLabels[ancestor.level].title}`" @click.stop="ancestor.back">
                <button type="button"
                  class="flex w-full items-center justify-between gap-2 text-left text-body-strong text-primary"
                  :aria-label="`Kembali ke daftar ${levelLabels[ancestor.level].title}`">
                  <span class="line-clamp-2" :title="ancestor.name">{{ ancestor.name }}</span>
                  <Lucide icon="X" class="h-3.5 w-3.5 shrink-0" />
                </button>
              </Table.Td>
              <Table.Td colspan="2" class="py-14 text-center text-body" :class="{ 'column-enter': columnEntering }">
                {{ levelLabels[currentLevel].empty }}
              </Table.Td>
            </Table.Tr>

            <Table.Tr v-for="(item, idx) in paginatedRows" :key="item.id"
              :class="[currentLevel !== 'village' ? 'cursor-pointer transition hover:bg-subtle' : '', item.id === pendingRowId ? '[&>td]:!bg-primary/10' : '']"
              @click="handleRowClick(item)">
              <template v-if="idx === 0">
                <Table.Td v-for="ancestor in ancestors" :key="ancestor.level" :rowspan="bodyRowspan"
                  class="cursor-pointer bg-primary/5 align-top"
                  :title="`Kembali ke daftar ${levelLabels[ancestor.level].title}`" @click.stop="ancestor.back">
                  <button type="button"
                    class="flex w-full items-center justify-between gap-2 text-left text-body-strong text-primary"
                    :aria-label="`Kembali ke daftar ${levelLabels[ancestor.level].title}`">
                    <span class="line-clamp-2" :title="ancestor.name">{{ ancestor.name }}</span>
                    <Lucide icon="X" class="h-3.5 w-3.5 shrink-0" />
                  </button>
                </Table.Td>
              </template>
              <Table.Td :class="{ 'column-enter': columnEntering }">
                {{ item.name }}
              </Table.Td>
              <Table.Td v-if="currentLevel === 'village'" class="text-ink-secondary"
                :class="{ 'column-enter': columnEntering }">
                {{ item.postal_code || '-' }}
              </Table.Td>
              <Table.Td v-else class="text-center">
                <Lucide icon="ChevronRight" class="inline h-4 w-4 text-ink-tertiary" />
              </Table.Td>
            </Table.Tr>
          </template>

          <template #cards>
            <div v-if="ancestors.length" class="col-span-full flex flex-wrap gap-2">
              <button v-for="ancestor in ancestors" :key="ancestor.level" type="button"
                class="inline-flex min-w-0 max-w-full items-center gap-2 rounded-full border border-primary-border bg-primary-subtle px-3 py-1 text-left text-caption text-primary-text"
                :title="`Kembali ke daftar ${levelLabels[ancestor.level].title}`"
                :aria-label="`Kembali ke daftar ${levelLabels[ancestor.level].title}`" @click="ancestor.back">
                <span class="min-w-0 break-words">{{ levelLabels[ancestor.level].title }}: {{ ancestor.name }}</span>
                <Lucide icon="X" class="h-3.5 w-3.5 shrink-0" />
              </button>
            </div>

            <div v-if="paginatedRows.length === 0" class="col-span-full px-4 py-10 text-center text-body">
              {{ levelLabels[currentLevel].empty }}
            </div>

            <template v-for="item in paginatedRows" :key="item.id">
              <button v-if="currentLevel !== 'village'" type="button"
                class="block w-full min-w-0 text-left transition"
                :class="item.id === pendingRowId ? '[&>article]:bg-primary-subtle' : '[&>article]:hover:bg-subtle'"
                @click="handleRowClick(item)">
                <DataCard :title="item.name">
                  <template #status>
                    <Lucide icon="ChevronRight" class="h-4 w-4 text-ink-tertiary" />
                  </template>
                </DataCard>
              </button>

              <DataCard v-else :title="item.name" :fields="[{ label: 'Kode Pos', value: item.postal_code || '-' }]" />
            </template>
          </template>
        </DataTable>
      </CardSection>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { debounce } from 'lodash'

import Table from '@/components/Base/Table'
import Lucide from '@/components/Base/Lucide'
import DataCard from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'

import { createResourceApi } from '@/utils/resourceApi.js'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

interface RegionRow {
  id: number | string
  name: string
  postal_code?: string | null
  [key: string]: any
}

type RegionLevel = 'province' | 'regency' | 'district' | 'village'

interface RegionSelection {
  province: RegionRow | null
  regency: RegionRow | null
  district: RegionRow | null
}

const { error } = useNotification()

const selectedProvince = ref<RegionRow | null>(null)
const selectedRegency = ref<RegionRow | null>(null)
const selectedDistrict = ref<RegionRow | null>(null)

const allRows = ref<RegionRow[]>([])
const searchQuery = ref('')
const perPage = ref(50)
const currentPage = ref(1)
const loading = ref(false)
const columnEntering = ref(false)
let columnEnterTimer: ReturnType<typeof setTimeout> | undefined
const pendingRowId = ref<RegionRow['id'] | null>(null)
let latestRequest = 0

const currentLevel = computed<RegionLevel>(() => {
  if (selectedDistrict.value) return 'village'
  if (selectedRegency.value) return 'district'
  if (selectedProvince.value) return 'regency'
  return 'province'
})

const levelLabels: Record<RegionLevel, { title: string; empty: string; search: string }> = {
  province: {
    title: 'Provinsi',
    empty: 'Belum ada data provinsi untuk ditampilkan.',
    search: 'Cari provinsi...',
  },
  regency: {
    title: 'Kabupaten/Kota',
    empty: 'Provinsi ini belum memiliki data kabupaten/kota.',
    search: 'Cari kabupaten/kota...',
  },
  district: {
    title: 'Kecamatan',
    empty: 'Kabupaten/kota ini belum memiliki data kecamatan.',
    search: 'Cari kecamatan...',
  },
  village: {
    title: 'Desa/Kelurahan',
    empty: 'Kecamatan ini belum memiliki data desa/kelurahan.',
    search: 'Cari desa/kelurahan...',
  },
}

const ancestors = computed(() => {
  const list: { level: RegionLevel; name: string; back: () => void }[] = []

  if (selectedProvince.value) {
    list.push({ level: 'province', name: selectedProvince.value.name, back: goToRoot })
  }

  if (selectedRegency.value) {
    list.push({ level: 'regency', name: selectedRegency.value.name, back: goToProvince })
  }

  if (selectedDistrict.value) {
    list.push({ level: 'district', name: selectedDistrict.value.name, back: goToRegency })
  }

  return list
})

const filteredRows = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()

  if (!query) return allRows.value

  return allRows.value.filter((row) =>
    String(row.name || '').toLowerCase().includes(query),
  )
})

const totalRecords = computed(() => filteredRows.value.length)

const totalPages = computed(() => Math.max(1, Math.ceil(totalRecords.value / perPage.value)))

const paginatedRows = computed(() => {
  const start = (currentPage.value - 1) * perPage.value
  return filteredRows.value.slice(start, start + perPage.value)
})

const bodyRowspan = computed(() => Math.max(1, paginatedRows.value.length))

onMounted(() => {
  navigate({ province: null, regency: null, district: null }, { animate: false })
})

watch(searchQuery, debounce(resetToFirstPage, 300))
watch(perPage, resetToFirstPage)

async function navigate(next: RegionSelection, options: { animate?: boolean; pendingRowId?: RegionRow['id'] } = {}) {
  const request = ++latestRequest
  pendingRowId.value = options.pendingRowId ?? null
  loading.value = true

  try {
    const { data } = await createResourceApi(buildEndpoint(next)).getAll()

    if (request !== latestRequest) return

    selectedProvince.value = next.province
    selectedRegency.value = next.regency
    selectedDistrict.value = next.district
    allRows.value = Array.isArray(data?.data) ? data.data : []
    resetListState()

    if (options.animate ?? true) playColumnEnter()
  } catch (e: any) {
    if (request !== latestRequest) return

    error('Gagal memuat data', e.response?.data?.message ?? 'Terjadi kesalahan saat memuat data wilayah.')
  } finally {
    if (request === latestRequest) {
      loading.value = false
      pendingRowId.value = null
    }
  }
}

function playColumnEnter() {
  clearTimeout(columnEnterTimer)
  columnEntering.value = true
  columnEnterTimer = setTimeout(() => (columnEntering.value = false), 300)
}

function buildEndpoint(selection: RegionSelection): string {
  if (selection.district) return `/districts/${selection.district.id}/villages`
  if (selection.regency) return `/regencies/${selection.regency.id}/districts`
  if (selection.province) return `/provinces/${selection.province.id}/regencies`
  return '/provinces'
}

function resetToFirstPage() {
  currentPage.value = 1
}

function resetListState() {
  searchQuery.value = ''
  currentPage.value = 1
}

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value) return
  currentPage.value = page
}

function selectProvince(row: RegionRow) {
  navigate({ province: row, regency: null, district: null }, { pendingRowId: row.id })
}

function selectRegency(row: RegionRow) {
  navigate({ province: selectedProvince.value, regency: row, district: null }, { pendingRowId: row.id })
}

function selectDistrict(row: RegionRow) {
  navigate({ province: selectedProvince.value, regency: selectedRegency.value, district: row }, { pendingRowId: row.id })
}

function goToRoot() {
  navigate({ province: null, regency: null, district: null })
}

function goToProvince() {
  navigate({ province: selectedProvince.value, regency: null, district: null })
}

function goToRegency() {
  navigate({ province: selectedProvince.value, regency: selectedRegency.value, district: null })
}

function handleRowClick(row: RegionRow) {
  if (currentLevel.value === 'province') return selectProvince(row)
  if (currentLevel.value === 'regency') return selectRegency(row)
  if (currentLevel.value === 'district') return selectDistrict(row)
}
</script>

<style scoped>
@keyframes column-enter {
  from {
    opacity: 0;
    transform: translateX(-12px);
  }

  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.column-enter {
  animation: column-enter 220ms ease-out both;
}

@media (prefers-reduced-motion: reduce) {
  .column-enter {
    animation: none;
  }
}
</style>
