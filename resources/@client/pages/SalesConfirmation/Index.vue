<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader
        variant="index"
        title="Sales Confirmation"
        description="Daftar Sales Confirmation dan status verifikasinya."
      />

      <SummaryStrip v-if="showStrip" :items="stripItems" :loading="summary === null && loading" :loading-cells="5" />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :min-width="tableMinWidth"
        :empty="salesConfirmations.length === 0"
        numbered
        :colspan="visibleColumnCount"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari nomor PO customer atau customer..."
        loading-text="Memuat data Sales Confirmation..."
        :empty-description="emptyDescription"
        @page-change="goToPage"
      >
        <template #tabs>
          <DataTableTabs v-model="activeQueue" :tabs="queueTabs" />
        </template>

        <template #filters="{ close }">
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Status</div>

              <Listbox
                :model-value="disposisiFilter"
                :options="statusOptions"
                placeholder="Semua status"
                clearable
                @update:model-value="
                  (val) => {
                    disposisiFilter = (val as SalesConfirmationStatus | null) ?? '';
                    close();
                  }
                "
              />
            </div>

            <div class="pt-3 border-line border-t">
              <Button
                type="button"
                variant="outline-secondary"
                class="w-full"
                :disabled="activeFilterCount === 0"
                @click="
                  resetFilters();
                  close();
                "
              >
                Reset filter
              </Button>
            </div>
          </div>
        </template>

        <template #head>
          <Table.Th class="w-44 lg:w-64">No. PO customer</Table.Th>
          <Table.Th>Customer</Table.Th>
          <Table.Th class="col-secondary w-36">Marketing</Table.Th>
          <Table.Th class="col-secondary w-36 text-right">Total Volume</Table.Th>
          <Table.Th class="w-40 lg:w-48 text-right">Total Nilai (DPP)</Table.Th>
          <Table.Th class="w-44 lg:w-48 text-center">Status</Table.Th>
          <Table.Th
            class="table-frozen-edge right-0 z-10 sticky bg-subtle text-center"
            :class="canSubmitUnblock ? 'w-56' : 'w-28'"
          >
            Aksi
          </Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in salesConfirmations" :key="row.id" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td class="whitespace-nowrap">
              <div class="text-body-strong font-mono">{{ row.customer_po_number || "-" }}</div>
              <div class="text-caption">{{ formatDate(row.customer_po_date) }}</div>
            </Table.Td>

            <Table.Td>
              <div class="text-caption font-mono">{{ row.customer?.customer_code || "-" }}</div>
              <div class="text-body">
                <span class="line-clamp-2" :title="row.customer?.company_name || '-'">{{
                  row.customer?.company_name || "-"
                }}</span>
              </div>
            </Table.Td>

            <Table.Td class="col-secondary text-body">
              <span class="line-clamp-2" :title="row.marketing_name || '-'">{{ row.marketing_name || "-" }}</span>
            </Table.Td>

            <Table.Td class="col-secondary text-right whitespace-nowrap num-sm">
              {{ formatNumber(row.total_volume) }} m³
            </Table.Td>

            <Table.Td class="text-right whitespace-nowrap num-sm">
              {{ formatCurrency(row.total_value) }}
            </Table.Td>

            <Table.Td class="text-center">
              <Badge :variant="rowBadgeVariant(row)" size="sm" class="whitespace-nowrap">
                {{ rowBadgeLabel(row) }}
              </Badge>
              <div
                v-if="formatQueueAge(row.disposisi_time)"
                class="mt-1 text-caption"
                :title="formatDateTime(row.disposisi_time)"
              >
                {{ formatQueueAge(row.disposisi_time) }}
              </div>
            </Table.Td>

            <Table.Td
              class="table-frozen-edge right-0 z-10 sticky bg-surface text-center"
              :class="canSubmitUnblock ? 'w-56' : 'w-28'"
            >
              <RowActions :primary="rowPrimaryAction(row)" :actions="rowMenuActions(row)" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="row in salesConfirmations"
            :key="row.id"
            :subtitle="row.customer?.company_name || '-'"
            :fields="cardFields(row)"
            :to="detailRoute(row)"
          >
            <template #title>
              <span class="font-mono">{{ row.customer_po_number || "-" }}</span>
            </template>

            <template #status>
              <div class="flex flex-col items-end gap-1">
                <Badge :variant="rowBadgeVariant(row)" size="sm" class="whitespace-nowrap">
                  {{ rowBadgeLabel(row) }}
                </Badge>
                <span
                  v-if="formatQueueAge(row.disposisi_time)"
                  class="text-caption"
                  :title="formatDateTime(row.disposisi_time)"
                >
                  {{ formatQueueAge(row.disposisi_time) }}
                </span>
              </div>
            </template>

            <template #actions>
              <RowActions :primary="rowPrimaryAction(row)" :actions="rowMenuActions(row)" compact />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <UnblockModal
        :open="unblockModal.open.value"
        :po-customer-id="unblockModal.poCustomerId.value"
        @close="closeUnblockModal"
        @saved="handleUnblockSaved"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from "vue";
import { useRoute, useRouter, type RouteLocationRaw } from "vue-router";
import { debounce } from "lodash";
import axios from "axios";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions, { type RowAction, type RowPrimaryAction } from "@/components/SystemDesign/Data/RowActions.vue";
import Listbox, { type SelectOption } from "@/components/SystemDesign/Form/Listbox.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useViewport } from "@/composables/useViewport";
import { useAuthStore } from "@/stores/auth";
import { formatCurrency, formatDate, formatDateTime, formatNumber } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type {
  ApiPaginatedSummaryResponse,
  SalesConfirmationIndexRow,
  SalesConfirmationQueueSummary,
  SalesConfirmationQueueTab,
  SalesConfirmationStatus,
} from "@/types";

import {
  SALES_CONFIRMATION_STATUS,
  SALES_CONFIRMATION_STATUS_OPTIONS,
  UNBLOCK_ROLE_ADMIN_FINANCE,
  formatQueueAge,
  salesConfirmationBadgeVariant,
  salesConfirmationStatusLabel,
} from "./status";
import UnblockModal from "./components/UnblockModal.vue";

const TABLE_MIN_WIDTH = "1320px";
const COLUMNS_DESKTOP = 8;
const COLUMNS_TABLET_PORTRAIT = 6;

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { error: notifyError } = useNotification();
const { isTabletPortrait } = useViewport();

const initialQueueQuery = parseQueueQuery(route.query.queue);
const initialDisposisiQuery = parseDisposisiQuery(route.query.disposisi);

const activeQueue = ref<SalesConfirmationQueueTab>(
  initialQueueQuery ?? (initialDisposisiQuery !== null ? "all" : "needs_action"),
);
const disposisiFilter = ref<SalesConfirmationStatus | string>(initialDisposisiQuery ?? "");
const salesConfirmations = ref<SalesConfirmationIndexRow[]>([]);
const summary = ref<SalesConfirmationQueueSummary | null>(null);
const defaultTabResolved = ref(initialQueueQuery !== null || initialDisposisiQuery !== null);
const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(true);
const unblockModal = { open: ref(false), poCustomerId: ref<number | null>(null) };

let fetchSequence = 0;
let suppressNextFilterFetch = false;

const tableMinWidth = computed(() => (isTabletPortrait.value ? "0px" : TABLE_MIN_WIDTH));
const visibleColumnCount = computed(() => (isTabletPortrait.value ? COLUMNS_TABLET_PORTRAIT : COLUMNS_DESKTOP));
const statusOptions = computed<SelectOption[]>(() =>
  SALES_CONFIRMATION_STATUS_OPTIONS.filter((opt) => opt.value !== ""),
);
const canSubmitUnblock = computed<boolean>(
  () => auth.hasRole(UNBLOCK_ROLE_ADMIN_FINANCE) && auth.can("sales-confirmation.manage"),
);
const activeFilterCount = computed(() => (disposisiFilter.value ? 1 : 0));
const queueTabs = computed<{ value: SalesConfirmationQueueTab; label: string; count?: number }[]>(() => [
  { value: "needs_action", label: "Perlu tindakan", count: summary.value?.needs_action },
  { value: "all", label: "Semua" },
]);
const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value;
  if (data === null) return [];

  return [
    {
      key: "pending-admin",
      label: "Menunggu Admin Finance",
      value: data.pending_admin,
      tone: "warning",
      to: statusFilterRoute(SALES_CONFIRMATION_STATUS.PendingAdmin),
      visible: data.pending_admin > 0,
    },
    {
      key: "in-approval",
      label: "Menunggu persetujuan",
      value: data.in_approval,
      tone: "info",
      to: statusFilterRoute(SALES_CONFIRMATION_STATUS.InApproval),
      visible: data.in_approval > 0,
    },
    { key: "blocked", label: "Terblokir", value: data.blocked, tone: "danger", visible: data.blocked > 0 },
    {
      key: "confirmed",
      label: "Disetujui",
      value: data.confirmed,
      tone: "primary",
      to: statusFilterRoute(SALES_CONFIRMATION_STATUS.Confirmed),
      visible: data.confirmed > 0,
    },
    {
      key: "rejected",
      label: "Ditolak",
      value: data.rejected,
      tone: "danger",
      to: statusFilterRoute(SALES_CONFIRMATION_STATUS.Rejected),
      visible: data.rejected > 0,
    },
  ];
});
const showStrip = computed(
  () => (summary.value === null && loading.value) || stripItems.value.some((item) => item.visible !== false),
);
const emptyDescription = computed(() => {
  if (disposisiFilter.value || searchQuery.value.trim() !== "") {
    return "Tidak ada Sales Confirmation untuk filter ini.";
  }
  if (activeQueue.value === "needs_action") {
    return "Tidak ada Sales Confirmation yang perlu tindakan Anda.";
  }
  return "Tidak ada Sales Confirmation";
});

watch(
  () => route.query,
  (query) => {
    const queueFromQuery = parseQueueQuery(query.queue);
    const disposisiFromQuery = parseDisposisiQuery(query.disposisi);
    if (queueFromQuery !== null) {
      defaultTabResolved.value = true;
      activeQueue.value = queueFromQuery;
    }
    if (query.disposisi !== undefined) {
      disposisiFilter.value = disposisiFromQuery ?? "";
    } else if (queueFromQuery !== null) {
      disposisiFilter.value = "";
    }
  },
);

watch([activeQueue, disposisiFilter], () => {
  if (suppressNextFilterFetch) {
    suppressNextFilterFetch = false;
    return;
  }
  defaultTabResolved.value = true;
  syncRouteQuery();
  fetchData(1);
});

watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);
watch(perPage, () => fetchData(1));

onMounted(() => fetchData(1));

async function fetchData(page = 1): Promise<void> {
  const requestId = ++fetchSequence;
  loading.value = true;
  try {
    const { data } = await axios.get<
      ApiPaginatedSummaryResponse<SalesConfirmationIndexRow, SalesConfirmationQueueSummary>
    >("/api/sales-confirmations", {
      params: {
        page,
        per_page: perPage.value,
        search: searchQuery.value || undefined,
        disposisi: disposisiFilter.value === "" ? undefined : Number(disposisiFilter.value),
        queue: activeQueue.value,
      },
    });
    if (requestId !== fetchSequence) return;

    const summaryData = data.meta?.summary;
    if (summaryData) summary.value = summaryData;

    if (!defaultTabResolved.value && summaryData) {
      defaultTabResolved.value = true;
      if (summaryData.needs_action === 0 && activeQueue.value === "needs_action") {
        suppressNextFilterFetch = true;
        activeQueue.value = "all";
        await fetchData(1);
        return;
      }
    }

    salesConfirmations.value = data.data ?? [];
    currentPage.value = data.meta.current_page ?? 1;
    totalPages.value = data.meta.last_page ?? 1;
    totalRecords.value = data.meta.total ?? salesConfirmations.value.length;
  } catch (e: any) {
    if (requestId !== fetchSequence) return;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat data Sales Confirmation."));
  } finally {
    if (requestId === fetchSequence) loading.value = false;
  }
}

function statusFilterRoute(status: SalesConfirmationStatus): RouteLocationRaw {
  return { name: "sales-confirmations", query: { queue: "all", disposisi: String(status) } };
}

function syncRouteQuery(): void {
  const currentQueue = parseQueueQuery(route.query.queue);
  const currentDisposisi = parseDisposisiQuery(route.query.disposisi);
  const nextDisposisi = disposisiFilter.value === "" ? null : Number(disposisiFilter.value);

  if (currentQueue === null && currentDisposisi === null) return;
  if (currentQueue === activeQueue.value && currentDisposisi === nextDisposisi) return;

  const nextQuery: Record<string, string> = { queue: activeQueue.value };
  if (nextDisposisi !== null) nextQuery.disposisi = String(nextDisposisi);
  void router.replace({ query: nextQuery });
}

function detailRoute(row: SalesConfirmationIndexRow): RouteLocationRaw {
  return { name: "sales-confirmations-detail", params: { id: row.id } };
}

function cardFields(row: SalesConfirmationIndexRow): DataCardField[] {
  return [
    { label: "Total nilai (DPP)", value: formatCurrency(row.total_value) },
    { label: "Total volume", value: `${formatNumber(row.total_volume)} m³` },
  ];
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;
  fetchData(page);
}

function resetFilters(): void {
  disposisiFilter.value = "";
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
  if (row.sc_process_state === "blocked" && canSubmitUnblock.value) {
    return { label: "Ajukan buka blokir", icon: "Unlock", onClick: () => openUnblockModal(row.id) };
  }

  return { label: "Detail", icon: "Eye", to: detailRoute(row) };
}

function rowMenuActions(row: SalesConfirmationIndexRow): RowAction[] {
  if (!canSubmitUnblock.value) return [];

  return [
    { key: "detail", label: "Detail", icon: "Eye", to: detailRoute(row), visible: row.sc_process_state === "blocked" },
  ];
}

function handleUnblockSaved(): void {
  fetchData(currentPage.value);
}

function rowBadgeLabel(row: SalesConfirmationIndexRow): string {
  return salesConfirmationStatusLabel(row.disposisi, row.sc_process_state);
}

function rowBadgeVariant(row: SalesConfirmationIndexRow): BadgeVariant {
  if (row.sc_process_state === "blocked") return "soft-danger";
  return salesConfirmationBadgeVariant(row.disposisi);
}

function parseQueueQuery(value: unknown): SalesConfirmationQueueTab | null {
  return value === "needs_action" || value === "all" ? value : null;
}

function parseDisposisiQuery(value: unknown): SalesConfirmationStatus | null {
  const numeric = Number(value);
  return SALES_CONFIRMATION_STATUS_OPTIONS.some((opt) => opt.value !== "" && opt.value === numeric)
    ? (numeric as SalesConfirmationStatus)
    : null;
}
</script>
