<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader variant="index" title="Verifikasi Supplier PO" description="Supplier PO yang diajukan untuk persetujuan; yang menunggu keputusan Anda tampil paling atas." />

      <DataTable v-model:per-page="perPage" :loading="loading" :empty="rows.length === 0" min-width="1400px" numbered :colspan="9"
        :show-footer="true" :show-toolbar="false" :total="totalRecords" :current-page="currentPage"
        :total-pages="totalPages" loading-text="Memuat antrean Supplier PO..."
        empty-description="Belum ada Supplier PO yang diajukan." @page-change="goToPage">
        <template #head>
          <Table.Th class="w-52">Nomor PO</Table.Th>
          <Table.Th>Supplier</Table.Th>
          <Table.Th class="w-36">Status</Table.Th>
          <Table.Th class="w-44 text-right">Total</Table.Th>
          <Table.Th class="w-44">Diajukan oleh</Table.Th>
          <Table.Th class="w-44">Menunggu sejak</Table.Th>
          <Table.Th class="w-32">Step aktif</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in rows" :key="row.id" class="cursor-pointer transition hover:bg-subtle"
            :class="row.awaiting_my_decision ? 'bg-warning-subtle/60' : ''"
            @click="openDetail(row)">
            <DataTableNumberCell :index="idx" />

            <Table.Td class="whitespace-nowrap">
              <div class="text-body-strong" :class="{ 'font-mono': row.number }">{{ poSupplierNumberLabel(row.number) }}</div>
              <div class="text-ink-secondary">{{ row.items_count }} produk</div>
              <Badge v-if="row.awaiting_my_decision" variant="soft-pending" class="mt-1">Perlu keputusan</Badge>
            </Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="row.supplier?.name ?? '-'">{{ row.supplier?.name ?? '-' }}</span>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">
              <Badge :variant="poSupplierStatusBadgeVariant(row.status)" size="sm">
                {{ row.status_label }}
              </Badge>
            </Table.Td>

            <Table.Td class="num-sm whitespace-nowrap text-right">
              {{ formatCurrency(row.total) }}
            </Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="row.submitted_by?.name ?? '-'">{{ row.submitted_by?.name ?? '-' }}</span>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">
              {{ row.waiting_since ? formatDateTime(row.waiting_since) : '-' }}
            </Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="row.active_step?.step_name ?? '-'">{{ row.active_step?.step_name ?? '-' }}</span>
            </Table.Td>

            <Table.Td class="text-center" @click.stop>
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-suppliers.show', params: { id: row.id } } }"
                :actions="[]" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in rows" :key="row.id" :title="poSupplierNumberLabel(row.number)"
            :subtitle="row.supplier?.name ?? '-'" :fields="cardFields(row)" :class="row.awaiting_my_decision ? '!bg-warning-subtle' : ''">
            <template #status>
              <Badge :variant="poSupplierStatusBadgeVariant(row.status)" size="sm">
                {{ row.status_label }}
              </Badge>
            </template>

            <div v-if="row.awaiting_my_decision">
              <Badge variant="soft-pending">Perlu keputusan</Badge>
            </div>

            <template #actions>
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-suppliers.show', params: { id: row.id } } }"
                :actions="[]" />
            </template>
          </DataCard>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'

import Table from '@/components/Base/Table'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { formatCurrency, formatDateTime } from '@/utils/format'
import { actionErrorMessage } from '@/utils/http-error-route'
import { poSupplierNumberLabel, poSupplierStatusBadgeVariant } from '@/pages/PoSupplier/status'
import type { ApiPaginatedResponse, PoSupplierVerificationRow } from '@/types'

const router = useRouter()
const { error: notifyError } = useNotification()

const rows = ref<PoSupplierVerificationRow[]>([])
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(false)

watch(perPage, () => fetchData(1))

onMounted(() => fetchData(1))

async function fetchData(page = 1): Promise<void> {
  loading.value = true
  try {
    const { data } = await axios.get<ApiPaginatedResponse<PoSupplierVerificationRow>>('/api/po-supplier-verifications', {
      params: { page, per_page: perPage.value },
    })
    rows.value = data.data ?? []
    currentPage.value = data.meta.current_page ?? 1
    totalPages.value = data.meta.last_page ?? 1
    totalRecords.value = data.meta.total ?? rows.value.length
  } catch (e: any) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat antrean Supplier PO.'))
  } finally {
    loading.value = false
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}

function cardFields(row: PoSupplierVerificationRow): DataCardField[] {
  return [
    { label: 'Total', value: formatCurrency(row.total) },
    { label: 'Produk', value: `${row.items_count} produk` },
    { label: 'Diajukan oleh', value: row.submitted_by?.name ?? '-' },
    { label: 'Menunggu sejak', value: row.waiting_since ? (formatDateTime(row.waiting_since) ?? '-') : '-' },
    { label: 'Step aktif', value: row.active_step?.step_name ?? '-', wide: true },
  ]
}

function openDetail(row: PoSupplierVerificationRow): void {
  router.push({ name: 'po-suppliers.show', params: { id: row.id } })
}
</script>
