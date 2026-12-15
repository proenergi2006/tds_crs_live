<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader variant="index" title="PO Customer Closure"
        description="Pengajuan penutupan sisa PO Customer yang menunggu keputusan Anda." />

      <DataTable v-model:per-page="perPage" :loading="loading" :empty="closures.length === 0" min-width="1280px" numbered :colspan="8"
        :show-footer="true" :show-toolbar="false" :total="totalRecords" :current-page="currentPage"
        :total-pages="totalPages" loading-text="Memuat antrean penutupan..."
        empty-description="Tidak ada pengajuan penutupan yang menunggu keputusan Anda." @page-change="goToPage">
        <template #head>
          <Table.Th class="w-44">No. PO customer</Table.Th>
          <Table.Th class="w-64">Customer</Table.Th>
          <Table.Th class="w-32">Brand</Table.Th>
          <Table.Th>Alasan</Table.Th>
          <Table.Th class="w-48">Diajukan</Table.Th>
          <Table.Th class="w-32">Step aktif</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in closures" :key="row.id" class="transition hover:bg-subtle">
            <DataTableNumberCell :index="idx" />

            <Table.Td class="whitespace-nowrap text-body-strong font-mono">
              {{ row.po_customer?.customer_po_number || '-' }}
            </Table.Td>

            <Table.Td>
              <div class="text-body-strong font-mono">{{ row.po_customer?.customer?.customer_code || '-' }}</div>
              <div class="text-ink-secondary">
                <span class="line-clamp-2" :title="row.po_customer?.customer?.company_name || '-'">{{ row.po_customer?.customer?.company_name || '-' }}</span>
              </div>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">
              {{ brandLabel(row.po_customer?.brand) }}
            </Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="row.reason">{{ row.reason }}</span>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">
              <div>{{ row.creator?.name ?? '-' }}</div>
              <div class="text-ink-secondary">{{ formatDateTime(row.created_at) ?? '-' }}</div>
            </Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="activeStepName(row)">{{ activeStepName(row) }}</span>
            </Table.Td>

            <Table.Td class="text-center">
              <RowActions :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-customers.show', params: { id: row.po_customer_id } } }"
                :actions="[]" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in closures" :key="row.id" :title="row.po_customer?.customer_po_number || '-'"
            :subtitle="row.po_customer?.customer?.company_name || '-'" :fields="cardFields(row)">
            <template #actions>
              <RowActions :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-customers.show', params: { id: row.po_customer_id } } }"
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
import axios from 'axios'

import Table from '@/components/Base/Table'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { formatDateTime } from '@/utils/format'
import { actionErrorMessage } from '@/utils/http-error-route'
import { brandLabel } from '@/utils/quotation-brand'
import type { ApiPaginatedResponse, PoCustomerClosure } from '@/types'

const { error: notifyError } = useNotification()

const closures = ref<PoCustomerClosure[]>([])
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
    const { data } = await axios.get<ApiPaginatedResponse<PoCustomerClosure>>('/api/po-customer-closures', {
      params: { page, per_page: perPage.value },
    })
    closures.value = data.data ?? []
    currentPage.value = data.meta.current_page ?? 1
    totalPages.value = data.meta.last_page ?? 1
    totalRecords.value = data.meta.total ?? closures.value.length
  } catch (e: any) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat antrean penutupan PO Customer.'))
  } finally {
    loading.value = false
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}

function cardFields(row: PoCustomerClosure): DataCardField[] {
  return [
    { label: 'Kode customer', value: row.po_customer?.customer?.customer_code || '-' },
    { label: 'Brand', value: brandLabel(row.po_customer?.brand) },
    { label: 'Diajukan', value: `${row.creator?.name ?? '-'} · ${formatDateTime(row.created_at) ?? '-'}`, wide: true },
    { label: 'Step aktif', value: activeStepName(row), wide: true },
    { label: 'Alasan', value: row.reason, wide: true },
  ]
}

function activeStepName(row: PoCustomerClosure): string {
  return row.approval_steps.find(step => step.status === 'pending')?.step_name ?? '-'
}
</script>
