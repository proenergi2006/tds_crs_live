<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader
        variant="index"
        title="Stock Allocation"
        description="Tentukan supplier sumber stok untuk tiap Delivery Plan sebelum angkutan dipesan."
      />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :min-width="tab === 'completed' ? '1420px' : '1280px'"
        :empty="rows.length === 0"
        numbered
        :colspan="columnCount"
        :show-footer="true"
        :show-toolbar="true"
        :total="meta?.total ?? 0"
        :current-page="currentPage"
        :total-pages="meta?.last_page ?? 1"
        :per-page-options="PER_PAGE_OPTIONS"
        per-page-caption="DP per halaman"
        search-placeholder="Cari DP, DO, SA, PO, customer"
        loading-text="Memuat Stock Allocation..."
        @page-change="goToPage"
      >
        <template #tabs>
          <DataTableTabs :model-value="tab" :tabs="tabs" @update:model-value="changeTab" />
        </template>

        <template #action>
          <div class="flex items-center gap-1.5">
            <DateRangeField
              v-model="dateRange"
              placeholder="Tanggal kirim"
              class="[&_input]:!shadow-none [&_input]:!py-0 w-60 [&_input]:!h-[38px]"
            />

            <Button
              v-if="dateRange"
              type="button"
              variant="outline-secondary"
              class="!p-0 !w-[38px] !h-[38px]"
              title="Hapus rentang tanggal"
              @click="dateRange = ''"
            >
              <Lucide icon="X" class="w-4 h-4" />
            </Button>
          </div>
        </template>

        <template #empty>
          <div v-if="loadError" class="flex flex-col items-center gap-3">
            <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
              <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
            </div>

            <div class="text-body-strong">Gagal memuat Stock Allocation</div>
            <div class="text-body">{{ loadError }}</div>

            <Button
              type="button"
              variant="outline-secondary"
              class="inline-flex items-center gap-2"
              @click="fetchPlans(currentPage)"
            >
              <Lucide icon="RefreshCw" class="w-4 h-4" />
              Coba lagi
            </Button>
          </div>

          <div v-else class="flex flex-col items-center gap-3">
            <div class="flex justify-center items-center rounded-full w-14 h-14">
              <Lucide icon="Inbox" class="w-7 h-7" />
            </div>

            <div class="text-body">{{ emptyMessage }}</div>
          </div>
        </template>

        <template #head>
          <DataTableSortTh
            sort-key="number"
            label="Nomor DP"
            :active-key="sortKey"
            :direction="direction"
            class="w-[170px]"
            @sort="changeSort"
          />

          <DataTableSortTh
            sort-key="planned_date"
            label="Tanggal kirim"
            :active-key="sortKey"
            :direction="direction"
            class="w-[130px] whitespace-nowrap"
            @sort="changeSort"
          />

          <Table.Th class="w-[210px]">Customer / Lokasi</Table.Th>
          <Table.Th class="w-[190px]">Produk</Table.Th>
          <Table.Th class="w-[70px] text-right">Trip</Table.Th>
          <Table.Th class="w-[120px] text-right">Volume</Table.Th>

          <Table.Th v-if="tab === 'completed'" class="w-[220px]">Nomor SA / Supplier</Table.Th>

          <DataTableSortTh
            v-if="tab === 'completed'"
            sort-key="completed_at"
            label="Selesai"
            :active-key="sortKey"
            :direction="direction"
            class="w-[150px] whitespace-nowrap"
            @sort="changeSort"
          />

          <DataTableSortTh
            v-if="tab === 'cancelled'"
            sort-key="cancelled_at"
            label="Dibatalkan"
            :active-key="sortKey"
            :direction="direction"
            class="w-[170px] whitespace-nowrap"
            @sort="changeSort"
          />

          <Table.Th class="right-0 z-10 sticky bg-subtle w-20 text-center table-frozen-edge">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, index) in rows" :key="row.delivery_plan.id">
            <DataTableNumberCell :index="index" class="align-top" />

            <Table.Td class="align-top">
              <RouterLink
                :to="{ name: 'stock-allocations.show', params: { id: row.delivery_plan.id } }"
                class="block text-body-strong font-mono text-primary hover:underline whitespace-nowrap"
              >
                {{ row.delivery_plan.number }}
              </RouterLink>
              <div class="text-caption line-clamp-2" :title="row.po_customer.customer_po_number">
                Nomor PO: <span class="font-mono">{{ row.po_customer.customer_po_number }}</span>
              </div>
            </Table.Td>

            <Table.Td class="align-top whitespace-nowrap">
              <div class="num-sm">{{ formatDateShort(row.delivery_plan.planned_date) }}</div>
              <div
                v-if="tab === 'pending' && dateSignal(row.delivery_plan.planned_date)"
                class="text-caption"
                :class="dateSignal(row.delivery_plan.planned_date)?.className"
              >
                {{ dateSignal(row.delivery_plan.planned_date)?.label }}
              </div>
            </Table.Td>

            <Table.Td class="align-top">
              <div class="text-body-strong line-clamp-2" :title="row.customer.company_name ?? undefined">
                {{ row.customer.company_name ?? "-" }}
              </div>
              <div v-if="row.lcr" class="text-caption line-clamp-2" :title="row.lcr.site_name">
                {{ row.lcr.site_name }}
              </div>
            </Table.Td>

            <Table.Td class="align-top">
              <div class="flex flex-col gap-0.5">
                <span
                  v-for="product in row.products.slice(0, 2)"
                  :key="product.id"
                  class="line-clamp-2"
                  :title="product.label"
                >
                  {{ product.label }}
                </span>
                <span v-if="row.products.length > 2" class="text-caption"> +{{ row.products.length - 2 }} produk </span>
              </div>
            </Table.Td>

            <Table.Td class="num-sm text-right align-top">{{ row.trips_total }}</Table.Td>

            <Table.Td class="text-body-strong text-right align-top num-sm whitespace-nowrap">
              {{ formatVolume(Number(row.volume_total)) }}
            </Table.Td>

            <Table.Td v-if="tab === 'completed'" class="align-top">
              <div class="text-body-strong font-mono">{{ row.allocation?.number ?? "-" }}</div>
              <div
                v-if="row.allocation?.supplier"
                class="text-caption line-clamp-2"
                :title="row.allocation.supplier.name"
              >
                {{ row.allocation.supplier.name }}
              </div>
            </Table.Td>

            <Table.Td v-if="tab === 'completed'" class="align-top whitespace-nowrap">
              <div class="num-sm">{{ formatDateTime(row.allocation?.completed_at) ?? "-" }}</div>
            </Table.Td>

            <Table.Td v-if="tab === 'cancelled'" class="align-top whitespace-nowrap">
              <div class="num-sm">{{ formatDateTime(row.cancelled_at) ?? "-" }}</div>
              <div class="text-caption">{{ row.cancelled_count }}× dibatalkan</div>
            </Table.Td>

            <Table.Td class="right-0 z-10 sticky bg-surface text-center align-top table-frozen-edge">
              <Button
                type="button"
                variant="soft-dark"
                class="!shadow-none !p-0 !w-8 !h-8"
                title="Detail"
                @click="goToDetail(row)"
              >
                <Lucide icon="Eye" class="w-4 h-4" />
              </Button>
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="row in rows"
            :key="row.delivery_plan.id"
            :subtitle="row.customer.company_name ?? '-'"
            :fields="cardFields(row)"
          >
            <template #title>
              <RouterLink
                :to="{ name: 'stock-allocations.show', params: { id: row.delivery_plan.id } }"
                class="font-mono text-primary-text hover:underline"
              >
                {{ row.delivery_plan.number }}
              </RouterLink>
            </template>

            <div
              v-if="tab === 'pending' && dateSignal(row.delivery_plan.planned_date)"
              class="text-caption"
              :class="dateSignal(row.delivery_plan.planned_date)?.className"
            >
              Tanggal kirim {{ dateSignal(row.delivery_plan.planned_date)?.label }}
            </div>

            <template #actions>
              <RowActions
                :primary="{
                  label: 'Detail',
                  icon: 'Eye',
                  to: { name: 'stock-allocations.show', params: { id: row.delivery_plan.id } },
                }"
              />
            </template>
          </DataCard>
        </template>

        <template #footer-summary="{ start, end, total }">
          <span class="num-sm">{{ start }}–{{ end }}</span>
          dari
          <span class="num-sm">{{ total }}</span>
          Delivery Plan
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from "vue";
import { RouterLink, useRouter } from "vue-router";
import { debounce } from "lodash";
import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Table from "@/components/Base/Table";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import DataTableSortTh from "@/components/SystemDesign/Data/DataTableSortTh.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DateRangeField from "@/components/SystemDesign/Form/DateRangeField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import type { SortDirection } from "@/composables/useDataTableSort";
import { formatDateShort, formatDateTime, formatVolume } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, StockAllocationPlanListMeta, StockAllocationPlanRow, StockAllocationPlanTab } from "@/types";

type SortKey = "number" | "planned_date" | "completed_at" | "cancelled_at";
type PlanListResponse = ApiResponse<StockAllocationPlanRow[]> & { meta: StockAllocationPlanListMeta };

const router = useRouter();
const { error: notifyError } = useNotification();

const MS_PER_DAY = 86_400_000;

const DEFAULT_SORT: Record<StockAllocationPlanTab, { key: SortKey; direction: SortDirection }> = {
  pending: { key: "planned_date", direction: "asc" },
  completed: { key: "completed_at", direction: "desc" },
  cancelled: { key: "cancelled_at", direction: "desc" },
};

const SORT_DEFAULT_DIRECTION: Record<SortKey, SortDirection> = {
  number: "asc",
  planned_date: "asc",
  completed_at: "desc",
  cancelled_at: "desc",
};

const PER_PAGE_OPTIONS = [10, 25, 50];

const tab = ref<StockAllocationPlanTab>("pending");
const rows = ref<StockAllocationPlanRow[]>([]);
const meta = ref<StockAllocationPlanListMeta | null>(null);
const sortKey = ref<SortKey>(DEFAULT_SORT.pending.key);
const direction = ref<SortDirection>(DEFAULT_SORT.pending.direction);
const searchQuery = ref("");
const dateRange = ref("");
const currentPage = ref(1);
const perPage = ref(10);
const loading = ref(false);
const loadError = ref("");
let fetchSequence = 0;

const tabs = computed<{ value: StockAllocationPlanTab; label: string }[]>(() => [
  { value: "pending", label: "Perlu Tindakan" },
  { value: "completed", label: "Selesai" },
  { value: "cancelled", label: "Dibatalkan" },
]);

const columnCount = computed<number>(() => {
  if (tab.value === "pending") return 8;

  return tab.value === "completed" ? 10 : 9;
});

const emptyMessage = computed<string>(() => {
  const keyword = searchQuery.value.trim();

  if (keyword) return `Tidak ada Delivery Plan yang cocok dengan “${keyword}” di tab ini.`;
  if (dateRange.value) return "Tidak ada Delivery Plan pada rentang tanggal kirim ini.";
  if (tab.value === "pending") return "Tidak ada Delivery Plan yang menunggu alokasi";
  if (tab.value === "cancelled") return "Belum ada Stock Allocation yang dibatalkan";

  return "Belum ada Stock Allocation yang selesai";
});

watch(
  searchQuery,
  debounce(() => fetchPlans(1), 300),
);
watch([perPage, dateRange], () => fetchPlans(1));

onMounted(() => {
  fetchPlans(1);
});

async function fetchPlans(page = 1): Promise<void> {
  const sequence = ++fetchSequence;
  const [from = "", to = ""] = dateRange.value.split(" - ");

  loading.value = true;
  loadError.value = "";

  try {
    const { data } = await axios.get<PlanListResponse>("/api/stock-allocation-plans", {
      params: {
        tab: tab.value,
        sort: sortKey.value,
        direction: direction.value,
        date_from: from || undefined,
        date_to: to || undefined,
        search: searchQuery.value.trim().slice(0, 150) || undefined,
        per_page: perPage.value,
        page,
      },
    });

    if (sequence !== fetchSequence) return;

    rows.value = data.data ?? [];
    meta.value = data.meta;
    currentPage.value = data.meta.current_page ?? page;

    if (rows.value.length === 0 && page > 1 && data.meta.last_page < page) {
      await fetchPlans(Math.max(1, data.meta.last_page));
    }
  } catch (e: unknown) {
    if (sequence !== fetchSequence) return;

    const errors = axios.isAxiosError(e) && e.response?.status === 422 ? e.response.data?.errors : null;

    if (errors) {
      notifyError("Gagal", Object.values<string[]>(errors)[0]?.[0] ?? "Filter tidak valid.");
      return;
    }

    rows.value = [];
    meta.value = null;
    loadError.value = actionErrorMessage(e, "Gagal memuat Stock Allocation.");
  } finally {
    if (sequence === fetchSequence) loading.value = false;
  }
}

function changeTab(next: StockAllocationPlanTab): void {
  if (next === tab.value) return;

  tab.value = next;
  sortKey.value = DEFAULT_SORT[next].key;
  direction.value = DEFAULT_SORT[next].direction;
  currentPage.value = 1;
  rows.value = [];
  meta.value = null;
  fetchPlans(1);
}

function changeSort(key: string): void {
  const next = key as SortKey;

  if (sortKey.value === next) {
    direction.value = direction.value === "asc" ? "desc" : "asc";
  } else {
    sortKey.value = next;
    direction.value = SORT_DEFAULT_DIRECTION[next];
  }

  fetchPlans(1);
}

function goToPage(page: number): void {
  if (page < 1 || page > (meta.value?.last_page ?? 1)) return;

  fetchPlans(page);
}

function goToDetail(row: StockAllocationPlanRow): void {
  router.push({ name: "stock-allocations.show", params: { id: row.delivery_plan.id } });
}

function cardFields(row: StockAllocationPlanRow): DataCardField[] {
  const fields: DataCardField[] = [
    { label: "Nomor PO", value: row.po_customer.customer_po_number },
    { label: "Tanggal kirim", value: formatDateShort(row.delivery_plan.planned_date) },
  ];

  if (row.lcr) fields.push({ label: "Lokasi", value: row.lcr.site_name, wide: true });

  fields.push(
    { label: "Produk", value: row.products.map((product) => product.label).join(", "), wide: true },
    { label: "Trip", value: row.trips_total },
    { label: "Volume", value: formatVolume(Number(row.volume_total)) },
  );

  if (tab.value === "completed") {
    fields.push(
      { label: "Nomor SA", value: row.allocation?.number ?? "-" },
      { label: "Selesai", value: formatDateTime(row.allocation?.completed_at) ?? "-" },
    );

    if (row.allocation?.supplier) fields.push({ label: "Supplier", value: row.allocation.supplier.name, wide: true });
  }

  if (tab.value === "cancelled") {
    fields.push(
      { label: "Dibatalkan", value: formatDateTime(row.cancelled_at) ?? "-" },
      { label: "Jumlah batal", value: `${row.cancelled_count}× dibatalkan` },
    );
  }

  return fields;
}

function dateSignal(plannedDate: string): { label: string; className: string } | null {
  const [year, month, day] = plannedDate.slice(0, 10).split("-").map(Number);
  const now = new Date();
  const days = Math.round(
    (new Date(year, month - 1, day).getTime() - new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime()) /
      MS_PER_DAY,
  );

  if (days < 0) return { label: `lewat ${-days} hari`, className: "!text-danger-text" };
  if (days === 0) return { label: "hari ini", className: "!text-warning-text" };
  if (days === 1) return { label: "besok", className: "" };

  return null;
}
</script>
