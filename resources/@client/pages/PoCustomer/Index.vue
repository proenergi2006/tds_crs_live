<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="PO Customer" description="Daftar PO Customer dan status konfirmasinya.">
        <template v-if="canCreatePoCustomer" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="goToCreate">
            <Lucide icon="PlusCircle" class="w-4 h-4" />
            Tambah PO Customer
          </Button>
        </template>
      </PageHeader>

      <SummaryStrip
        v-if="summary || loading"
        :items="stripItems"
        :loading="summary === null && loading"
        :loading-cells="4"
      />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :min-width="tableMinWidth"
        :empty="poCustomers.length === 0"
        :colspan="visibleColumnCount"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari nomor PO / customer"
        loading-text="Memuat data PO Customer..."
        :empty-description="emptyDescription"
        @page-change="goToPage"
      >
        <template #tabs>
          <DataTableTabs v-model="activeTab" :tabs="queueTabs" />
        </template>

        <template #filters="{ close }">
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Delivery Plan</div>

              <Listbox
                :model-value="filters.planning.value"
                :options="[...DELIVERY_PLANNING_FILTER_OPTIONS]"
                placeholder="Semua"
                clearable
                @update:model-value="
                  (val) => {
                    filters.planning.value = (val as DeliveryPlanningFilter | null) ?? '';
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
          <Table.Th class="w-14 text-center whitespace-nowrap">No</Table.Th>
          <DataTableSortTh
            sort-key="customer_po_number"
            label="Nomor PO"
            :active-key="sort.sortKey.value"
            :direction="sort.direction.value"
            class="w-36"
            @sort="changeSort"
          />
          <Table.Th class="min-w-[12rem]">Customer</Table.Th>
          <DataTableSortTh
            sort-key="estimated_delivery_date"
            label="Est. kirim"
            :active-key="sort.sortKey.value"
            :direction="sort.direction.value"
            class="col-secondary w-28"
            @sort="changeSort"
          />
          <Table.Th class="w-32 text-right">Nilai (DPP)</Table.Th>
          <Table.Th class="w-32">Status</Table.Th>
          <Table.Th class="col-secondary w-40">Volume</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-28 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in poCustomers" :key="row.id" class="group hover:bg-subtle transition">
            <Table.Td class="num-sm text-center whitespace-nowrap">
              {{ (currentPage - 1) * perPage + idx + 1 }}.
            </Table.Td>

            <Table.Td>
              <div class="text-body-strong font-mono break-all line-clamp-2" :title="row.customer_po_number ?? '-'">
                {{ row.customer_po_number ?? "-" }}
              </div>
            </Table.Td>

            <Table.Td>
              <div class="text-body-strong line-clamp-2" :title="row.customer?.company_name || '-'">
                {{ row.customer?.company_name || "-" }}
              </div>
              <div class="text-caption font-mono truncate" :title="row.quotation?.nomor_penawaran || '-'">
                {{ row.quotation?.nomor_penawaran || "-" }}
              </div>
            </Table.Td>

            <Table.Td class="col-secondary whitespace-nowrap">
              <div class="text-body">{{ formatDateShort(row.estimated_delivery_date) }}</div>
              <div v-if="(overdueDaysById.get(row.id) ?? 0) > 0" class="text-caption !text-danger-text">
                lewat {{ overdueDaysById.get(row.id) }} hari
              </div>
            </Table.Td>

            <Table.Td class="text-right whitespace-nowrap">
              <div class="font-semibold num-sm" :title="formatCurrency(row.total_value)">
                {{ formatCurrency(row.total_value, { format: "short", empty: "Rp 0" }) }}
              </div>
              <div class="text-caption">{{ row.payment_type_label || "-" }}</div>
            </Table.Td>

            <Table.Td>
              <PoCustomerStatusCell :row="row" />
            </Table.Td>

            <Table.Td class="col-secondary">
              <PoCustomerVolumeCell :row="row" />
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface text-center">
              <RowActions
                compact
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-customers.show', params: { id: row.id } } }"
                :actions="buildPoCustomerRowActions(row, { remove: confirmDelete })"
              />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="row in poCustomers"
            :key="row.id"
            :subtitle="row.customer?.company_name || '-'"
            :fields="cardFields(row)"
            :to="{ name: 'po-customers.show', params: { id: row.id } }"
          >
            <template #title>
              <span class="font-mono">{{ row.customer_po_number ?? "-" }}</span>
            </template>

            <template #status>
              <PoCustomerStatusCell :row="row" />
            </template>

            <PoCustomerVolumeCell :row="row" />

            <template #actions>
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'po-customers.show', params: { id: row.id } } }"
                :actions="buildPoCustomerRowActions(row, { remove: confirmDelete })"
              />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <DeleteRecordDialog
        :open="deleteDialog.isOpen.value"
        :title="`Hapus PO Customer ${deleteDialog.target.value?.customer_po_number ?? ''}`"
        description="PO Customer beserta item dan lampirannya akan dihapus."
        :loading="deleteDialog.isLoading.value"
        @close="deleteDialog.isOpen.value = false"
        @confirm="submitDelete"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from "vue";
import { useRoute, useRouter, type LocationQueryRaw } from "vue-router";
import { debounce } from "lodash";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableSortTh from "@/components/SystemDesign/Data/DataTableSortTh.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import Listbox from "@/components/SystemDesign/Form/Listbox.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { ratioSegments, type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useDataTableSort } from "@/composables/useDataTableSort";
import { useViewport } from "@/composables/useViewport";
import { useAuthStore } from "@/stores/auth";
import { createResourceApi } from "@/utils/resourceApi";
import { formatCurrency, formatDateShort, formatNumber } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import { manageableBrands } from "@/utils/quotation-brand";
import type {
  ApiPaginatedSummaryResponse,
  ApiResponse,
  DeliveryPlanningFilter,
  PoCustomerDisplayStatus,
  PoCustomerIndexRow,
  PoCustomerIndexSummary,
  PoCustomerQueueTab,
} from "@/types";

import PoCustomerStatusCell from "./components/PoCustomerStatusCell.vue";
import PoCustomerVolumeCell from "./components/PoCustomerVolumeCell.vue";
import { DELIVERY_PLANNING_FILTER_OPTIONS, PO_CUSTOMER_DISPLAY_STATUS_TABS, poCustomerOverdueDays } from "./status";
import { buildPoCustomerRowActions, type PoCustomerActionRecord } from "./rowActions";

type PoCustomerSortKey = "customer_po_number" | "customer_po_date" | "estimated_delivery_date";
type PoCustomerIndexTab = PoCustomerQueueTab | PoCustomerDisplayStatus;

const TABLE_MIN_WIDTH = "1016px";
const COLUMNS_DESKTOP = 8;
const COLUMNS_TABLET_PORTRAIT = 6;

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { success, error: notifyError } = useNotification();
const sort = useDataTableSort<PoCustomerSortKey>();
const { isTabletPortrait } = useViewport();
const poCustomerApi = createResourceApi("/po-customers");

const initialQueueQuery = parseQueueQuery(route.query.queue);
const initialDisplayStatusQuery = parseDisplayStatusQuery(route.query.display_status);

const poCustomers = ref<PoCustomerIndexRow[]>([]);
const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(true);
const summary = ref<PoCustomerIndexSummary | null>(null);
const activeTab = ref<PoCustomerIndexTab>(initialDisplayStatusQuery ?? initialQueueQuery ?? "needs_action");
const defaultTabResolved = ref(initialQueueQuery !== null || initialDisplayStatusQuery !== null);

const deleteDialog = { isOpen: ref(false), isLoading: ref(false), target: ref<PoCustomerActionRecord | null>(null) };

const filters = { planning: ref<DeliveryPlanningFilter | "">("") };

let fetchSequence = 0;
let suppressNextFilterFetch = false;
let suppressNextRouteSync = false;

const tableMinWidth = computed(() => (isTabletPortrait.value ? "0px" : TABLE_MIN_WIDTH));
const visibleColumnCount = computed(() => (isTabletPortrait.value ? COLUMNS_TABLET_PORTRAIT : COLUMNS_DESKTOP));

const canCreatePoCustomer = computed<boolean>(() => manageableBrands(auth.can).length > 0);

const activeFilterCount = computed<number>(() => (filters.planning.value ? 1 : 0));

const queueTabs = computed<{ value: PoCustomerIndexTab; label: string; count?: number }[]>(() => [
  { value: "needs_action", label: "Perlu tindakan", count: summary.value?.needs_action },
  { value: "all", label: "Semua" },
  ...PO_CUSTOMER_DISPLAY_STATUS_TABS,
]);

const activeQueueParam = computed<PoCustomerQueueTab>(() =>
  activeTab.value === "needs_action" ? "needs_action" : "all",
);

const activeDisplayStatusParam = computed<PoCustomerDisplayStatus | undefined>(() =>
  isDisplayStatusTab(activeTab.value) ? activeTab.value : undefined,
);

const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value;
  if (data === null) return [];

  return [
    {
      key: "total-value",
      label: "Estimasi total nilai PO",
      value: formatCurrency(data.total_value, { format: "short", empty: "Rp 0" }),
      tone: "primary",
      caption: `${formatNumber(data.total_count)} PO · DPP`,
    },
    {
      key: "unplanned-volume",
      label: "Belum direncanakan",
      value: `${formatNumber(data.unplanned_volume)} m³`,
      tone: "warning",
      caption: `dari ${formatNumber(data.running_volume)} m³`,
      segments: ratioSegments(data.unplanned_volume, data.running_volume, "warning"),
      legend: false,
    },
    {
      key: "overdue",
      label: "Lewat est. kirim",
      value: data.overdue_count,
      tone: "danger",
      caption: "belum direncanakan",
      captionTone: data.overdue_count > 0 ? "danger" : "muted",
    },
    {
      key: "awaiting-sc",
      label: "Menunggu SC",
      value: data.awaiting_sc_count,
      tone: "neutral",
      caption: "Belum diproses / Diproses SC",
    },
  ];
});

const overdueDaysById = computed<Map<number, number>>(
  () => new Map(poCustomers.value.map((row) => [row.id, poCustomerOverdueDays(row)])),
);

const emptyDescription = computed<string>(() => {
  if (activeFilterCount.value > 0 || searchQuery.value.trim() !== "") {
    return "Tidak ada PO Customer untuk filter ini.";
  }
  if (activeTab.value === "needs_action") {
    return "Tidak ada PO Customer yang perlu tindakan Anda.";
  }
  return activeTab.value !== "all" ? "Tidak ada PO Customer untuk filter ini." : "Belum ada PO Customer.";
});

watch(
  () => route.query,
  (query) => {
    if (route.name !== "po-customers.index") return;

    const queueFromQuery = parseQueueQuery(query.queue);
    const displayStatusFromQuery = parseDisplayStatusQuery(query.display_status);
    if (displayStatusFromQuery !== null) {
      defaultTabResolved.value = true;
      if (activeTab.value !== displayStatusFromQuery) {
        suppressNextRouteSync = true;
        activeTab.value = displayStatusFromQuery;
      }
      return;
    }
    if (queueFromQuery !== null) {
      defaultTabResolved.value = true;
      if (activeTab.value !== queueFromQuery) {
        suppressNextRouteSync = true;
        activeTab.value = queueFromQuery;
      }
      return;
    }

    const fallbackTab: PoCustomerIndexTab =
      summary.value !== null && summary.value.needs_action === 0 ? "all" : "needs_action";
    if (summary.value === null) defaultTabResolved.value = false;
    if (activeTab.value !== fallbackTab) {
      suppressNextRouteSync = true;
      activeTab.value = fallbackTab;
    }
  },
);
watch(activeTab, () => {
  if (suppressNextFilterFetch) {
    suppressNextFilterFetch = false;
    return;
  }
  defaultTabResolved.value = true;
  if (suppressNextRouteSync) {
    suppressNextRouteSync = false;
  } else {
    syncRouteQuery();
  }
  fetchData(1);
});
watch(filters.planning, () => fetchData(1));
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
    const { data }: { data: ApiPaginatedSummaryResponse<PoCustomerIndexRow, PoCustomerIndexSummary> } =
      await poCustomerApi.getAll({
        page,
        per_page: perPage.value,
        search: searchQuery.value || undefined,
        planning: filters.planning.value || undefined,
        display_status: activeDisplayStatusParam.value,
        queue: activeQueueParam.value,
        ...sort.params.value,
      });
    if (requestId !== fetchSequence) return;

    const summaryData = data.meta?.summary;
    if (summaryData) summary.value = summaryData;

    if (!defaultTabResolved.value && summaryData) {
      defaultTabResolved.value = true;
      if (summaryData.needs_action === 0 && activeTab.value === "needs_action") {
        suppressNextFilterFetch = true;
        activeTab.value = "all";
        await fetchData(1);
        return;
      }
    }

    poCustomers.value = data.data ?? [];
    currentPage.value = data.meta.current_page ?? 1;
    totalPages.value = data.meta.last_page ?? 1;
    totalRecords.value = data.meta.total ?? poCustomers.value.length;
  } catch (e: any) {
    if (requestId !== fetchSequence) return;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat data PO Customer."));
  } finally {
    if (requestId === fetchSequence) loading.value = false;
  }
}

function syncRouteQuery(): void {
  const currentQueue = parseQueueQuery(route.query.queue);
  const currentDisplayStatus = parseDisplayStatusQuery(route.query.display_status);
  const nextQueue = activeQueueParam.value;
  const nextDisplayStatus = activeDisplayStatusParam.value ?? null;

  if (currentQueue === nextQueue && currentDisplayStatus === nextDisplayStatus) return;

  const nextQuery: LocationQueryRaw = { ...route.query, queue: nextQueue };
  if (nextDisplayStatus !== null) {
    nextQuery.display_status = nextDisplayStatus;
  } else {
    delete nextQuery.display_status;
  }
  void router.replace({ query: nextQuery });
}

function cardFields(row: PoCustomerIndexRow): DataCardField[] {
  const overdue = overdueDaysById.value.get(row.id) ?? 0;
  const delivery = formatDateShort(row.estimated_delivery_date);

  return [
    { label: "Nilai (DPP)", value: formatCurrency(row.total_value, { format: "short", empty: "Rp 0" }) },
    { label: "Est. kirim", value: overdue > 0 ? `${delivery} · lewat ${overdue} hari` : delivery },
    { label: "Pembayaran", value: row.payment_type_label || "-" },
    { label: "Nomor penawaran", value: row.quotation?.nomor_penawaran || "-", wide: true },
  ];
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;
  fetchData(page);
}

function changeSort(key: string): void {
  sort.toggle(key as PoCustomerSortKey);
  fetchData(1);
}

function resetFilters(): void {
  filters.planning.value = "";
}

function confirmDelete(row: PoCustomerActionRecord): void {
  deleteDialog.target.value = row;
  deleteDialog.isOpen.value = true;
}

async function submitDelete(): Promise<void> {
  const target = deleteDialog.target.value;
  if (!target) return;

  deleteDialog.isLoading.value = true;
  try {
    const { data }: { data: ApiResponse<null> } = await poCustomerApi.destroy(target.id);
    deleteDialog.isOpen.value = false;
    success("Berhasil", data.message || "PO Customer berhasil dihapus.");
    const isLastRowOfPage = poCustomers.value.length === 1 && currentPage.value > 1;
    await fetchData(isLastRowOfPage ? currentPage.value - 1 : currentPage.value);
  } catch (e: any) {
    deleteDialog.isOpen.value = false;
    notifyError("Gagal", actionErrorMessage(e, "Gagal menghapus PO Customer."));
  } finally {
    deleteDialog.isLoading.value = false;
    deleteDialog.target.value = null;
  }
}

function goToCreate(): void {
  router.push({ name: "po-customers.create" });
}

function isDisplayStatusTab(tab: PoCustomerIndexTab): tab is PoCustomerDisplayStatus {
  return tab !== "needs_action" && tab !== "all";
}

function parseQueueQuery(value: unknown): PoCustomerQueueTab | null {
  return value === "needs_action" || value === "all" ? value : null;
}

function parseDisplayStatusQuery(value: unknown): PoCustomerDisplayStatus | null {
  return PO_CUSTOMER_DISPLAY_STATUS_TABS.some((tab) => tab.value === value) ? (value as PoCustomerDisplayStatus) : null;
}
</script>
