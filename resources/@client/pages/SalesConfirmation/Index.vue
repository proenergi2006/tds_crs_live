<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Sales Confirmation"
        description="Daftar Sales Confirmation dan status verifikasinya." />

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" min-width="1320px"
        :empty="salesConfirmations.length === 0" numbered :colspan="8" :show-footer="true" :show-toolbar="true"
        :total="totalRecords" :current-page="currentPage" :total-pages="totalPages"
        :active-filter-count="activeFilterCount" search-placeholder="Cari nomor PO customer atau customer..."
        loading-text="Memuat data Sales Confirmation..." :empty-description="emptyDescription" @page-change="goToPage">
        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">
                Status
              </div>

              <FormSelect v-model="disposisiFilter">
                <option v-for="opt in SALES_CONFIRMATION_STATUS_OPTIONS" :key="opt.value" :value="opt.value">
                  {{ opt.label }}
                </option>
              </FormSelect>
            </div>

            <div class="pt-3 border-slate-100 border-t">
              <Button type="button" variant="outline-secondary" class="w-full" :disabled="activeFilterCount === 0"
                @click="resetFilters">
                Reset filter
              </Button>
            </div>
          </div>
        </template>

        <template #head>
          <Table.Th class="w-72">No. PO customer</Table.Th>
          <Table.Th>Customer</Table.Th>
          <Table.Th class="w-36">Marketing</Table.Th>
          <Table.Th class="w-36 text-right">Total Volume</Table.Th>
          <Table.Th class="w-48 text-right">Total Nilai (DPP)</Table.Th>
          <Table.Th class="w-48 text-center">Disposisi</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in salesConfirmations" :key="row.id" class="hover:bg-slate-50 transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td class="whitespace-nowrap">
              <div class="text-body-strong font-mono">{{ row.customer_po_number || "-" }}</div>
              <div class="text-caption">{{ formatDate(row.customer_po_date) }}</div>
            </Table.Td>

            <Table.Td>
              <div class="text-caption font-mono">{{ row.customer?.customer_code || '-' }}</div>
              <div class="text-body">
                <span class="line-clamp-2" :title="row.customer?.company_name || '-'">{{ row.customer?.company_name ||
                  '-' }}</span>
              </div>
            </Table.Td>

            <Table.Td class="text-body">
              <span class="line-clamp-2" :title="row.marketing_name || '-'">{{ row.marketing_name || '-' }}</span>
            </Table.Td>

            <Table.Td class="text-right whitespace-nowrap tabular-nums text-body">
              {{ formatNumber(row.total_volume) }} m³
            </Table.Td>

            <Table.Td class="text-right whitespace-nowrap tabular-nums text-body">
              {{ formatCurrency(row.total_value) }}
            </Table.Td>

            <Table.Td class="text-center">
              <Badge :variant="rowBadgeVariant(row)" size="sm" class="whitespace-nowrap">
                {{ rowBadgeLabel(row) }}
              </Badge>
            </Table.Td>

            <Table.Td class="text-center">
              <RowActions :primary="rowPrimaryAction(row)" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in salesConfirmations" :key="row.id" :title="row.customer_po_number || '-'"
            :subtitle="row.customer?.company_name || '-'" :fields="cardFields(row)">
            <template #status>
              <Badge :variant="rowBadgeVariant(row)" size="sm" class="whitespace-nowrap">
                {{ rowBadgeLabel(row) }}
              </Badge>
            </template>

            <template #actions>
              <RowActions :primary="rowPrimaryAction(row)" />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <UnblockModal :open="unblockModal.open.value" :po-customer-id="unblockModal.poCustomerId.value"
        @close="closeUnblockModal" @saved="handleUnblockSaved" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { debounce } from 'lodash'
import axios from 'axios'

import Button from '@/components/Base/Button'
import { FormSelect } from '@/components/Base/Form'
import Table from '@/components/Base/Table'
import DataCard, { type DataCardField } from '@/components/SystemDesign/Data/DataCard.vue'
import DataTable from '@/components/SystemDesign/Data/DataTable.vue'
import DataTableNumberCell from '@/components/SystemDesign/Data/DataTableNumberCell.vue'
import RowActions, { type RowPrimaryAction } from '@/components/SystemDesign/Data/RowActions.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useAuthStore } from '@/stores/auth'
import { formatCurrency, formatDate, formatNumber } from '@/utils/format'
import { actionErrorMessage } from '@/utils/http-error-route'
import type { ApiPaginatedResponse, SalesConfirmationIndexRow, SalesConfirmationStatus } from '@/types'

import Badge from '@/components/SystemDesign/Data/Badge.vue'
import type { BadgeVariant } from '@/components/SystemDesign/Data/badge'
import { SALES_CONFIRMATION_STATUS_OPTIONS, salesConfirmationBadgeVariant } from './status'
import UnblockModal from "./components/UnblockModal.vue";

const auth = useAuthStore()
const { error: notifyError, info } = useNotification()

const ROLE_ADMIN_FINANCE = 9

const disposisiFilter = ref<SalesConfirmationStatus | string>('')
const salesConfirmations = ref<SalesConfirmationIndexRow[]>([])
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)
const totalPages = ref(1)
const totalRecords = ref(0)
const loading = ref(false)
const unblockModal = { open: ref(false), poCustomerId: ref<number | null>(null) };

const activeFilterCount = computed(() => (disposisiFilter.value ? 1 : 0))
const emptyDescription = computed(() =>
  disposisiFilter.value ? 'Tidak ada Sales Confirmation untuk filter ini.' : 'Tidak ada Sales Confirmation',
)

watch(disposisiFilter, () => fetchData(1))
watch(searchQuery, debounce(() => fetchData(1), 300))
watch(perPage, () => fetchData(1))

onMounted(() => fetchData(1))

async function fetchData(page = 1): Promise<void> {
  loading.value = true
  try {
    const { data } = await axios.get<ApiPaginatedResponse<SalesConfirmationIndexRow>>('/api/sales-confirmations', {
      params: {
        page,
        per_page: perPage.value,
        search: searchQuery.value || undefined,
        disposisi: disposisiFilter.value === '' ? undefined : Number(disposisiFilter.value),
      },
    })
    salesConfirmations.value = data.data ?? []
    currentPage.value = data.meta.current_page ?? 1
    totalPages.value = data.meta.last_page ?? 1
    totalRecords.value = data.meta.total ?? salesConfirmations.value.length
  } catch (e: any) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat data Sales Confirmation.'))
  } finally {
    loading.value = false
  }
}

function cardFields(row: SalesConfirmationIndexRow): DataCardField[] {
  return [
    { label: 'Tanggal PO', value: formatDate(row.customer_po_date) },
    { label: 'Kode customer', value: row.customer?.customer_code || '-' },
    { label: 'Marketing', value: row.marketing_name || '-' },
    { label: 'Total volume', value: `${formatNumber(row.total_volume)} m³` },
    { label: 'Total nilai (DPP)', value: formatCurrency(row.total_value), wide: true },
  ]
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return
  fetchData(page)
}

function resetFilters(): void {
  disposisiFilter.value = ''
}

function openUnblockModal(poCustomerId: number): void {
  unblockModal.poCustomerId.value = poCustomerId;
  unblockModal.open.value = true;
}

function closeUnblockModal(): void {
  unblockModal.open.value = false;
  unblockModal.poCustomerId.value = null;
}

function rowPrimaryAction(row: SalesConfirmationIndexRow): RowPrimaryAction {
  if (row.sc_process_state !== "blocked") {
    return { label: 'Detail', icon: 'Eye', to: { name: 'sales-confirmations-detail', params: { id: row.id } } };
  }
  return {
    label: canSubmitUnblock.value ? 'Unblock' : 'Detail',
    icon: 'Eye',
    onClick: () => handleBlockedRowAction(row),
  };
}

const canSubmitUnblock = computed<boolean>(
  () => auth.hasRole(ROLE_ADMIN_FINANCE) && auth.can("sales-confirmation.manage"),
);

function handleBlockedRowAction(row: SalesConfirmationIndexRow): void {
  if (canSubmitUnblock.value) {
    openUnblockModal(row.id);
    return;
  }

  info("Blocked", "Kredit customer tidak mencukupi. Menunggu Admin Finance mengajukan Unblock.");
}

function handleUnblockSaved(): void {
  fetchData(currentPage.value);
}

function rowBadgeLabel(row: SalesConfirmationIndexRow): string {
  if (row.sc_process_state === "blocked") return "Blocked";
  return row.disposisi_text ?? "-";
}

function rowBadgeVariant(row: SalesConfirmationIndexRow): BadgeVariant {
  if (row.sc_process_state === "blocked") return "soft-danger";
  return salesConfirmationBadgeVariant(row.disposisi);
}
</script>
