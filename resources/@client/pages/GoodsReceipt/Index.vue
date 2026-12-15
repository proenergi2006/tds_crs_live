<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader
        variant="index"
        title="Goods Receipt"
        description="Penerimaan volume dari Supplier PO yang disetujui."
      />

      <SidebarLayout width="wide" sidebar-label="PO menunggu GR">
        <DataTable
          v-model:search="searchQuery"
          v-model:per-page="perPage"
          :loading="loading"
          min-width="1200px"
          :empty="rows.length === 0"
          numbered
          :colspan="8"
          :show-footer="true"
          :show-toolbar="true"
          :total="totalRecords"
          :current-page="currentPage"
          :total-pages="totalPages"
          :active-filter-count="activeFilterCount"
          search-placeholder="Cari nomor GR, nomor PO, atau supplier"
          loading-text="Memuat data Goods Receipt..."
          :empty-description="emptyDescription"
          @page-change="goToPage"
        >
          <template #filters>
            <div class="space-y-4 p-1">
              <div>
                <div class="px-3 pt-1 pb-2 text-overline">Tanggal terima</div>
                <DateRangeInline v-model="filters.dateRange.value" :auto-default="false" />
              </div>

              <div>
                <div class="px-3 pb-2 text-overline">Supplier</div>
                <TomSelect
                  :model-value="String(filters.supplierId.value)"
                  :options="{ placeholder: 'Cari supplier...', dropdownParent: 'body' }"
                  class="w-full !box"
                  @update:model-value="setIdFilter(filters.supplierId, $event)"
                >
                  <option value="">Semua</option>
                  <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
                    {{ supplier.name }}
                  </option>
                </TomSelect>
              </div>

              <FormCheck class="px-3">
                <FormCheck.Input
                  id="gr-include-cancelled"
                  v-model="filters.includeCancelled.value"
                  type="checkbox"
                  class="mr-2 border"
                />
                <FormCheck.Label for="gr-include-cancelled">Tampilkan yang dibatalkan</FormCheck.Label>
              </FormCheck>

              <div class="pt-3 border-line border-t">
                <Button
                  type="button"
                  variant="outline-secondary"
                  class="w-full"
                  :disabled="activeFilterCount === 0"
                  @click="resetFilters"
                >
                  Reset filter
                </Button>
              </div>
            </div>
          </template>

          <template #head>
            <Table.Th class="w-48">Nomor GR</Table.Th>
            <Table.Th class="w-40">Tgl terima</Table.Th>
            <Table.Th class="w-64">PO</Table.Th>
            <Table.Th>Terminal</Table.Th>
            <Table.Th class="w-24">Item</Table.Th>
            <Table.Th class="w-28 text-center">Status</Table.Th>
            <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
          </template>

          <template #body>
            <Table.Tr
              v-for="(row, idx) in rows"
              :key="row.id"
              class="group transition cursor-pointer hover:bg-subtle"
              :class="{ 'opacity-60': row.status === 'cancelled' }"
              @click="openDetail(row)"
            >
              <DataTableNumberCell :index="idx" />

              <Table.Td class="text-body-strong font-mono">{{ row.number }}</Table.Td>

              <Table.Td class="whitespace-nowrap">{{ formatDate(row.received_at) }}</Table.Td>

              <Table.Td>
                <div :class="{ 'font-mono': row.po_supplier?.number }">
                  {{ row.po_supplier ? poSupplierNumberLabel(row.po_supplier.number) : "-" }}
                </div>
                <div
                  v-if="row.po_supplier?.supplier"
                  class="line-clamp-2 text-ink-tertiary"
                  :title="row.po_supplier.supplier.name"
                >
                  {{ row.po_supplier.supplier.name }}
                </div>
              </Table.Td>

              <Table.Td>
                <span class="line-clamp-2" :title="row.po_supplier?.terminal?.nama_terminal">{{
                  row.po_supplier?.terminal?.nama_terminal || "-"
                }}</span>
              </Table.Td>

              <Table.Td class="whitespace-nowrap">{{ row.items_count }} produk</Table.Td>

              <Table.Td class="text-center">
                <Badge :variant="goodsReceiptStatusBadgeVariant(row.status)" size="sm" class="whitespace-nowrap">
                  {{ row.status_label }}
                </Badge>
              </Table.Td>

              <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface w-20 text-center" @click.stop>
                <RowActions
                  :primary="{
                    label: 'Detail',
                    icon: 'Eye',
                    to: { name: 'goods-receipts.show', params: { id: row.id } },
                  }"
                />
              </Table.Td>
            </Table.Tr>
          </template>
          <template #cards>
            <DataCard
              v-for="row in rows"
              :key="row.id"
              :class="{ 'opacity-60': row.status === 'cancelled' }"
              :subtitle="row.po_supplier?.supplier?.name"
              :fields="cardFields(row)"
            >
              <template #title>
                <span class="font-mono">{{ row.number }}</span>
              </template>

              <template #status>
                <Badge :variant="goodsReceiptStatusBadgeVariant(row.status)" size="sm" class="whitespace-nowrap">
                  {{ row.status_label }}
                </Badge>
              </template>

              <template #actions>
                <RowActions
                  :primary="{
                    label: 'Detail',
                    icon: 'Eye',
                    to: { name: 'goods-receipts.show', params: { id: row.id } },
                  }"
                />
              </template>
            </DataCard>
          </template>
        </DataTable>

        <template #sidebar>
          <CardSection title="PO menunggu GR">
            <div v-if="pendingPos.loading.value" class="py-4 text-body text-center">Memuat...</div>

            <div v-else-if="pendingPos.error.value" class="py-4 text-body text-center !text-danger-text">
              {{ pendingPos.error.value }}
            </div>

            <div v-else-if="pendingPos.rows.value.length === 0" class="py-4 text-body text-center">
              Tidak ada PO yang menunggu GR.
            </div>

            <div v-else class="-mx-1 divide-y divide-line">
              <button
                v-for="po in pendingPos.rows.value"
                :key="po.id"
                type="button"
                class="flex justify-between items-center gap-3 hover:bg-subtle px-1 py-3 w-full text-left transition"
                @click="openPoSupplier(po.id)"
              >
                <div class="min-w-0">
                  <div class="text-body-strong" :class="{ 'font-mono': po.number }">
                    {{ poSupplierNumberLabel(po.number) }}
                  </div>
                  <div class="text-caption truncate">{{ po.supplier?.name || "-" }}</div>
                </div>
                <div class="text-right shrink-0">
                  <div class="num-sm">{{ formatRemaining(po) }}</div>
                  <div class="text-caption">Sisa</div>
                </div>
              </button>
            </div>

            <div v-if="pendingPos.total.value > 0" class="mt-3 pt-3 border-line border-t">
              <Button
                type="button"
                variant="outline-secondary"
                class="inline-flex justify-center items-center gap-2 w-full"
                @click="seeAllPendingPos"
              >
                Lihat semua ({{ pendingPos.total.value }})
                <Lucide icon="ArrowRight" class="w-4 h-4" />
              </Button>
            </div>
          </CardSection>
        </template>
      </SidebarLayout>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch, type Ref } from "vue";
import { useRouter } from "vue-router";
import axios from "axios";
import { debounce } from "lodash";

import Button from "@/components/Base/Button";
import { FormCheck } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import Table from "@/components/Base/Table";
import TomSelect from "@/components/Base/TomSelect";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DateRangeInline from "@/components/SystemDesign/Form/DateRangeInline.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { poSupplierNumberLabel } from "@/pages/PoSupplier/status";
import { createResourceApi } from "@/utils/resourceApi";
import { formatDate, formatNumber, VOLUME_UNIT } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type {
  ApiPaginatedResponse,
  ApiResponse,
  GoodsReceiptIndexRow,
  PoSupplierIndexRow,
  SupplierListOption,
} from "@/types";

const router = useRouter();
const { error: notifyError } = useNotification();
const goodsReceiptApi = createResourceApi("/goods-receipts");

const PENDING_PO_QUERY = { status: "approved", realization: "none,partial" } as const;

const rows = ref<GoodsReceiptIndexRow[]>([]);
const suppliers = ref<SupplierListOption[]>([]);
const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(false);

const filters = { dateRange: ref(""), supplierId: ref<number | "">(""), includeCancelled: ref(false) };

const pendingPos = { rows: ref<PoSupplierIndexRow[]>([]), total: ref(0), loading: ref(false), error: ref("") };

const activeFilterCount = computed<number>(
  () =>
    (filters.dateRange.value ? 1 : 0) +
    (filters.supplierId.value !== "" ? 1 : 0) +
    (filters.includeCancelled.value ? 1 : 0),
);

const emptyDescription = computed<string>(() =>
  searchQuery.value || activeFilterCount.value > 0
    ? "Tidak ada Goods Receipt untuk filter ini."
    : "Belum ada Goods Receipt.",
);

watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);
watch(perPage, () => fetchData(1));
watch(Object.values(filters), () => fetchData(1));

onMounted(() => {
  fetchSuppliers();
  fetchData(1);
  fetchPendingPos();
});

async function fetchSuppliers(): Promise<void> {
  try {
    const { data } = await axios.get<ApiResponse<SupplierListOption[]>>("/api/suppliers", { params: { as_list: 1 } });
    suppliers.value = data.data ?? [];
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat pilihan supplier."));
  }
}

async function fetchData(page = 1): Promise<void> {
  loading.value = true;
  try {
    const [dateFrom, dateTo] = filters.dateRange.value.split(" - ");
    const { data }: { data: ApiPaginatedResponse<GoodsReceiptIndexRow> } = await goodsReceiptApi.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
      supplier_id: filters.supplierId.value || undefined,
      include_cancelled: filters.includeCancelled.value ? 1 : undefined,
      date_from: dateFrom || undefined,
      date_to: dateTo || undefined,
    });
    rows.value = data.data ?? [];
    currentPage.value = data.meta.current_page ?? 1;
    totalPages.value = data.meta.last_page ?? 1;
    totalRecords.value = data.meta.total ?? rows.value.length;
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat data Goods Receipt."));
  } finally {
    loading.value = false;
  }
}

async function fetchPendingPos(): Promise<void> {
  pendingPos.loading.value = true;
  pendingPos.error.value = "";
  try {
    const { data } = await axios.get<ApiPaginatedResponse<PoSupplierIndexRow>>("/api/po-suppliers", {
      params: { ...PENDING_PO_QUERY, per_page: 5 },
    });
    pendingPos.rows.value = data.data ?? [];
    pendingPos.total.value = data.meta?.total ?? pendingPos.rows.value.length;
  } catch (e: any) {
    pendingPos.rows.value = [];
    pendingPos.total.value = 0;
    pendingPos.error.value = actionErrorMessage(e, "Gagal memuat PO yang menunggu GR.");
  } finally {
    pendingPos.loading.value = false;
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;
  fetchData(page);
}

function resetFilters(): void {
  filters.dateRange.value = "";
  filters.supplierId.value = "";
  filters.includeCancelled.value = false;
}

function setIdFilter(target: Ref<number | "">, value: string | string[]): void {
  const id = Number(Array.isArray(value) ? value[0] : value);
  target.value = Number.isInteger(id) && id > 0 ? id : "";
}

function openDetail(row: GoodsReceiptIndexRow): void {
  router.push({ name: "goods-receipts.show", params: { id: row.id } });
}

function openPoSupplier(id: number): void {
  router.push({ name: "po-suppliers.show", params: { id } });
}

function seeAllPendingPos(): void {
  router.push({ name: "po-suppliers.index", query: PENDING_PO_QUERY });
}

function goodsReceiptStatusBadgeVariant(status: GoodsReceiptIndexRow["status"]): "soft-danger" | "soft-success" {
  return status === "cancelled" ? "soft-danger" : "soft-success";
}

function cardFields(row: GoodsReceiptIndexRow): DataCardField[] {
  return [
    { label: "Tgl terima", value: formatDate(row.received_at) },
    { label: "Item", value: `${row.items_count} produk` },
    { label: "PO", value: row.po_supplier ? poSupplierNumberLabel(row.po_supplier.number) : "-" },
    { label: "Terminal", value: row.po_supplier?.terminal?.nama_terminal || "-" },
  ];
}

function formatRemaining(po: PoSupplierIndexRow): string {
  return `${formatNumber(po.realization.remaining)} ${VOLUME_UNIT}`;
}
</script>
