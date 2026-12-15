<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader
        variant="index"
        title="Supplier PO"
        description="Daftar PO ke supplier beserta status persetujuan dan realisasi penerimaan."
      >
        <template v-if="canManage" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="goToCreate">
            <Lucide icon="PlusCircle" class="w-4 h-4" />
            Buat Supplier PO
          </Button>
        </template>
      </PageHeader>

      <SummaryStrip :items="stripItems" :loading="summary === null && loading" :loading-cells="3" />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        min-width="1490px"
        :empty="poSuppliers.length === 0"
        numbered
        :colspan="8"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari nomor PO atau supplier"
        loading-text="Memuat data Supplier PO..."
        :empty-description="emptyDescription"
        @page-change="goToPage"
      >
        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Status</div>
              <FormSelect v-model="filters.status.value">
                <option v-for="opt in PO_SUPPLIER_STATUS_OPTIONS" :key="opt.value" :value="opt.value">
                  {{ opt.label }}
                </option>
              </FormSelect>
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

            <div>
              <div class="px-3 pb-2 text-overline">Terminal</div>
              <TomSelect
                :model-value="String(filters.terminalId.value)"
                :options="{ placeholder: 'Cari terminal...', dropdownParent: 'body' }"
                class="w-full !box"
                @update:model-value="setIdFilter(filters.terminalId, $event)"
              >
                <option value="">Semua</option>
                <option v-for="terminal in terminals" :key="terminal.id_terminal" :value="terminal.id_terminal">
                  {{ terminal.nama_terminal }}
                </option>
              </TomSelect>
            </div>

            <div>
              <div class="px-3 pb-2 text-overline">Realisasi</div>
              <FormSelect v-model="filters.realization.value">
                <option v-for="opt in REALIZATION_FILTER_OPTIONS" :key="opt.value" :value="opt.value">
                  {{ opt.label }}
                </option>
              </FormSelect>
            </div>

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
          <Table.Th class="w-64">Nomor PO</Table.Th>
          <Table.Th class="w-44">Tgl PO</Table.Th>
          <Table.Th>Supplier</Table.Th>
          <Table.Th class="w-48 text-right">Total</Table.Th>
          <Table.Th class="w-60 text-center">Status</Table.Th>
          <Table.Th class="w-40">Realisasi</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in poSuppliers" :key="row.id" class="group transition hover:bg-subtle">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div :class="row.number ? 'text-body-strong font-mono' : 'text-ink-tertiary'">
                {{ poSupplierNumberLabel(row.number) }}
              </div>
              <div class="text-ink-tertiary">{{ row.items_count }} produk</div>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">{{ formatDate(row.po_date) }}</Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="row.supplier?.name">{{ row.supplier?.name || "-" }}</span>
            </Table.Td>

            <Table.Td class="num-sm text-right whitespace-nowrap">{{ formatCurrency(row.total) }}</Table.Td>

            <Table.Td class="text-center">
              <Badge :variant="poSupplierStatusBadgeVariant(row.status)" size="sm" class="whitespace-nowrap">
                {{ row.status_label }}
              </Badge>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">
              <template v-if="row.status === 'approved'">
                <div class="flex items-center gap-2">
                  <div class="w-20 h-1.5 rounded-full bg-muted">
                    <div class="h-1.5 rounded-full bg-primary" :style="{ width: `${realizationPercent(row)}%` }"></div>
                  </div>
                  <span class="text-caption">{{ realizationPercent(row) }}%</span>
                </div>
                <div class="mt-1 text-caption text-ink-tertiary">{{ row.realization.status_label }}</div>
              </template>
              <template v-else>—</template>
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface w-36 text-center">
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-suppliers.show', params: { id: row.id } } }"
                :actions="buildPoSupplierRowActions(row, { reopen: openReopenDialog, remove: confirmDelete })"
              />
            </Table.Td>
          </Table.Tr>
        </template>
        <template #cards>
          <DataCard
            v-for="row in poSuppliers"
            :key="row.id"
            :subtitle="row.supplier?.name || '-'"
            :fields="cardFields(row)"
          >
            <template #title>
              <span :class="row.number ? 'font-mono' : 'text-ink-tertiary'">{{
                poSupplierNumberLabel(row.number)
              }}</span>
            </template>

            <template #status>
              <Badge :variant="poSupplierStatusBadgeVariant(row.status)" size="sm" class="whitespace-nowrap">
                {{ row.status_label }}
              </Badge>
            </template>

            <div v-if="row.status === 'approved'">
              <div class="flex items-center gap-2">
                <div class="h-1.5 w-full rounded-full bg-muted">
                  <div class="h-1.5 rounded-full bg-primary" :style="{ width: `${realizationPercent(row)}%` }"></div>
                </div>
                <span class="text-caption">{{ realizationPercent(row) }}%</span>
              </div>
              <div class="mt-1 text-caption text-ink-tertiary">{{ row.realization.status_label }}</div>
            </div>

            <template #actions>
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-suppliers.show', params: { id: row.id } } }"
                :actions="buildPoSupplierRowActions(row, { reopen: openReopenDialog, remove: confirmDelete })"
              />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <DeleteRecordDialog
        :open="deleteDialog.isOpen.value"
        :title="`Hapus Supplier PO ${deleteDialog.target.value?.number ?? '(Belum bernomor)'}`"
        description="Supplier PO beserta item-nya akan dihapus."
        :loading="deleteDialog.isLoading.value"
        @close="deleteDialog.isOpen.value = false"
        @confirm="submitDelete"
      />

      <PoSupplierReopenDialog
        :open="reopenDialog.isOpen.value"
        :po-supplier-id="reopenDialog.targetId.value"
        @close="reopenDialog.isOpen.value = false"
        @changed="fetchData(currentPage, true)"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch, type Ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import axios from "axios";
import { debounce } from "lodash";

import Button from "@/components/Base/Button";
import { FormSelect } from "@/components/Base/Form";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import TomSelect from "@/components/Base/TomSelect";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import { useApprovalBadgeStore } from "@/stores/approvalBadge";
import { createResourceApi } from "@/utils/resourceApi";
import { formatCurrency, formatDate } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type {
  ApiPaginatedSummaryResponse,
  ApiResponse,
  PoSupplierIndexRow,
  PoSupplierIndexSummary,
  PoSupplierStatus,
  SupplierListOption,
  TerminalListOption,
} from "@/types";

import PoSupplierReopenDialog from "./components/PoSupplierReopenDialog.vue";
import {
  PO_SUPPLIER_STATUS_OPTIONS,
  poSupplierNumberLabel,
  poSupplierStatusBadgeVariant,
  REALIZATION_FILTER_OPTIONS,
} from "./status";
import { buildPoSupplierRowActions, type PoSupplierActionRecord } from "./rowActions";

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const approvalBadge = useApprovalBadgeStore();
const { success, error: notifyError } = useNotification();
const poSupplierApi = createResourceApi("/po-suppliers");

const poSuppliers = ref<PoSupplierIndexRow[]>([]);
const suppliers = ref<SupplierListOption[]>([]);
const terminals = ref<TerminalListOption[]>([]);
const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const summary = ref<PoSupplierIndexSummary | null>(null);
const loading = ref(true);

const filters = {
  status: ref<PoSupplierStatus | "">(""),
  supplierId: ref<number | "">(""),
  terminalId: ref<number | "">(""),
  realization: ref<string>(""),
};

const deleteDialog = { isOpen: ref(false), isLoading: ref(false), target: ref<PoSupplierActionRecord | null>(null) };

const reopenDialog = { isOpen: ref(false), targetId: ref<number | null>(null) };

const canManage = computed<boolean>(() => auth.can("po-supplier.manage"));

const canOpenGoodsReceipts = computed<boolean>(() => auth.can("good-receipt.manage"));

const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value;
  if (data === null) return [];

  const awaitingApproval = approvalBadge.breakdown.po_supplier ?? 0;

  return [
    {
      key: "awaiting-approval",
      label: "Supplier PO menunggu",
      value: awaitingApproval,
      tone: "warning",
      to: { name: "verification.po-suppliers.index" },
      visible: awaitingApproval > 0,
    },
    {
      key: "awaiting-gr",
      label: "PO menunggu GR",
      value: data.awaiting_goods_receipt,
      tone: "primary",
      to: { name: "goods-receipts.index" },
      visible: data.awaiting_goods_receipt > 0 && canOpenGoodsReceipts.value,
    },
    {
      key: "oldest-awaiting-gr",
      label: "PO tertua menunggu GR",
      value: data.oldest_awaiting_days !== null ? `${data.oldest_awaiting_days} hari` : "-",
      tone: "neutral",
    },
  ];
});

const activeFilterCount = computed<number>(() => Object.values(filters).filter((filter) => filter.value !== "").length);

const emptyDescription = computed<string>(() =>
  searchQuery.value || activeFilterCount.value > 0
    ? "Tidak ada Supplier PO untuk filter ini."
    : "Belum ada Supplier PO.",
);

applyRouteQuery();

watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);
watch(perPage, () => fetchData(1));
watch(Object.values(filters), () => fetchData(1));

onMounted(() => {
  fetchOptions();
  fetchData(1, true);
});

function applyRouteQuery(): void {
  const query = route.query;
  const single = (key: string): string => {
    const value = query[key];
    return typeof value === "string" ? value : "";
  };

  searchQuery.value = single("search");

  const status = single("status");
  if (PO_SUPPLIER_STATUS_OPTIONS.some((option) => option.value !== "" && option.value === status)) {
    filters.status.value = status as PoSupplierStatus;
  }

  const realization = single("realization");
  if (REALIZATION_FILTER_OPTIONS.some((option) => option.value !== "" && option.value === realization)) {
    filters.realization.value = realization;
  }

  const supplierId = Number(single("supplier_id"));
  if (Number.isInteger(supplierId) && supplierId > 0) filters.supplierId.value = supplierId;

  const terminalId = Number(single("terminal_id"));
  if (Number.isInteger(terminalId) && terminalId > 0) filters.terminalId.value = terminalId;
}

async function fetchOptions(): Promise<void> {
  try {
    const [supplierResponse, terminalResponse] = await Promise.all([
      axios.get<ApiResponse<SupplierListOption[]>>("/api/suppliers", { params: { as_list: 1 } }),
      axios.get<ApiResponse<TerminalListOption[]>>("/api/terminals", { params: { as_list: 1 } }),
    ]);
    suppliers.value = supplierResponse.data.data ?? [];
    terminals.value = terminalResponse.data.data ?? [];
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat pilihan filter."));
  }
}

async function fetchData(page = 1, withSummary = false): Promise<void> {
  loading.value = true;
  try {
    const { data }: { data: ApiPaginatedSummaryResponse<PoSupplierIndexRow, PoSupplierIndexSummary> } =
      await poSupplierApi.getAll({
        page,
        per_page: perPage.value,
        search: searchQuery.value || undefined,
        status: filters.status.value || undefined,
        supplier_id: filters.supplierId.value || undefined,
        terminal_id: filters.terminalId.value || undefined,
        realization: filters.realization.value || undefined,
        with_summary: withSummary ? 1 : undefined,
      });
    poSuppliers.value = data.data ?? [];
    currentPage.value = data.meta.current_page ?? 1;
    totalPages.value = data.meta.last_page ?? 1;
    totalRecords.value = data.meta.total ?? poSuppliers.value.length;
    if (withSummary && data.meta.summary) summary.value = data.meta.summary;
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat data Supplier PO."));
  } finally {
    loading.value = false;
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;
  fetchData(page);
}

function resetFilters(): void {
  filters.status.value = "";
  filters.supplierId.value = "";
  filters.terminalId.value = "";
  filters.realization.value = "";
}

function setIdFilter(target: Ref<number | "">, value: string | string[]): void {
  const id = Number(Array.isArray(value) ? value[0] : value);
  target.value = Number.isInteger(id) && id > 0 ? id : "";
}

function openReopenDialog(row: PoSupplierActionRecord): void {
  reopenDialog.targetId.value = row.id;
  reopenDialog.isOpen.value = true;
}

function confirmDelete(row: PoSupplierActionRecord): void {
  deleteDialog.target.value = row;
  deleteDialog.isOpen.value = true;
}

async function submitDelete(): Promise<void> {
  const target = deleteDialog.target.value;
  if (!target) return;

  deleteDialog.isLoading.value = true;
  try {
    const { data }: { data: ApiResponse<null> } = await poSupplierApi.destroy(target.id);
    deleteDialog.isOpen.value = false;
    success("Berhasil", data.message || "Supplier PO berhasil dihapus.");
    const isLastRowOfPage = poSuppliers.value.length === 1 && currentPage.value > 1;
    await fetchData(isLastRowOfPage ? currentPage.value - 1 : currentPage.value, true);
  } catch (e: any) {
    deleteDialog.isOpen.value = false;
    notifyError("Gagal", actionErrorMessage(e, "Gagal menghapus Supplier PO."));
    if (e?.response?.status === 409) await fetchData(currentPage.value);
  } finally {
    deleteDialog.isLoading.value = false;
    deleteDialog.target.value = null;
  }
}

function goToCreate(): void {
  router.push({ name: "po-suppliers.create" });
}

function cardFields(row: PoSupplierIndexRow): DataCardField[] {
  return [
    { label: "Tgl PO", value: formatDate(row.po_date) },
    { label: "Produk", value: `${row.items_count} produk` },
    { label: "Total", value: formatCurrency(row.total), wide: true },
  ];
}

function realizationPercent(row: PoSupplierIndexRow): number {
  const { ordered, received, closed } = row.realization;
  if (ordered <= 0) return 0;
  return Math.min(100, Math.round(((received + closed) / ordered) * 100));
}
</script>
