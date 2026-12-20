<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader
        variant="index"
        title="Delivery Plan"
        description="Rencana kirim dari PO Customer yang sudah disetujui."
      />

      <SummaryStrip
        v-if="summary || loading"
        :items="stripItems"
        :loading="summary === null && loading"
        :loading-cells="3"
      />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        min-width="1008px"
        :empty="plans.length === 0"
        numbered
        :colspan="7"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari No. SO, PO Customer, customer"
        compact-search
        loading-text="Memuat Delivery Plan..."
        @page-change="goToPage"
      >
        <template #tabs>
          <DataTableTabs v-model="filterStatus" :tabs="[...DELIVERY_PLAN_STATUS_TABS]" />
        </template>

        <template #filters="{ close }">
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Lewat tanggal kirim</div>

              <Listbox
                :model-value="filters.overdue.value"
                :options="[...DELIVERY_PLAN_OVERDUE_FILTER_OPTIONS]"
                placeholder="Semua"
                clearable
                @update:model-value="
                  (val) => {
                    filters.overdue.value = (val as '' | '1' | null) ?? '';
                    close();
                  }
                "
              />
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Tanggal kirim</div>

              <DateRangeField v-model="filters.dateRange.value" />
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

        <template #empty>
          <div v-if="loadError" class="flex flex-col items-center gap-3">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-danger-subtle">
              <Lucide icon="AlertTriangle" class="h-7 w-7 text-danger-text" />
            </div>

            <div class="text-body-strong">Gagal memuat Delivery Plan</div>
            <div class="text-body">{{ loadError }}</div>

            <Button
              type="button"
              variant="outline-secondary"
              class="inline-flex items-center gap-2"
              @click="fetchData(currentPage)"
            >
              <Lucide icon="RefreshCw" class="w-4 h-4" />
              Coba lagi
            </Button>
          </div>

          <div v-else class="flex flex-col items-center gap-3">
            <div class="flex h-14 w-14 items-center justify-center rounded-full">
              <Lucide icon="Inbox" class="h-7 w-7" />
            </div>

            <div class="text-body">
              {{ hasActiveCriteria ? "Tidak ada Delivery Plan yang cocok dengan filter." : "Belum ada Delivery Plan." }}
            </div>
          </div>
        </template>

        <template #head>
          <DataTableSortTh
            sort-key="number"
            label="No. SO"
            :active-key="sort.sortKey.value"
            :direction="sort.direction.value"
            class="w-[184px]"
            @sort="changeSort"
          />
          <DataTableSortTh
            sort-key="planned_date"
            label="Tanggal kirim"
            :active-key="sort.sortKey.value"
            :direction="sort.direction.value"
            class="w-[144px] whitespace-nowrap"
            @sort="changeSort"
          />
          <Table.Th class="w-[196px]">Customer</Table.Th>
          <Table.Th class="w-[104px] text-right">Volume</Table.Th>
          <Table.Th class="w-[224px]">Tahap</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in plans" :key="row.id" class="group transition hover:bg-subtle">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div class="text-body-strong font-mono truncate" :title="row.number">{{ row.number }}</div>
              <div
                class="text-caption text-ink-tertiary truncate"
                :title="`PO Customer ${row.po_customer.customer_po_number ?? '-'}`"
              >
                PO <span class="font-mono">{{ row.po_customer.customer_po_number ?? "-" }}</span>
              </div>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">
              <div class="num-sm">{{ formatDateShort(row.planned_date) }}</div>
              <div v-if="row.is_overdue" class="text-caption text-danger-text">lewat {{ row.overdue_days }} hari</div>
              <div
                v-else-if="dueHintLabel(row)"
                class="text-caption"
                :class="dueHintLabel(row) === 'hari ini' ? 'text-warning-text' : 'text-ink-tertiary'"
              >
                {{ dueHintLabel(row) }}
              </div>
            </Table.Td>

            <Table.Td>
              <div class="text-body-strong line-clamp-2" :title="row.customer?.company_name || undefined">
                {{ row.customer?.company_name || "-" }}
              </div>
              <div class="text-caption text-ink-tertiary truncate" :title="row.lcr?.site_name || undefined">
                {{ row.lcr?.site_name || "-" }}
              </div>
            </Table.Td>

            <Table.Td class="text-right whitespace-nowrap">
              <div class="num-sm">{{ formatVolume(row.total_volume) }}</div>
              <div v-if="row.items_count > 1" class="text-caption text-ink-tertiary">{{ row.items_count }} produk</div>
            </Table.Td>

            <Table.Td>
              <DeliveryPlanStageCell
                :status="row.status"
                :status-label="row.status_label"
                :turn="row.turn"
                :total-volume="row.total_volume"
                :progress="row.trip_progress"
                :transport-linkable="canOpenPoTransporter(row)"
                :rejected="row.allocation_rejected"
                @open-po="openPoTransporter(row)"
              />
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface text-center">
              <RowActions
                compact
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'delivery-plans.show', params: { id: row.id } } }"
              />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="row in plans"
            :key="row.id"
            :title="row.number"
            :subtitle="row.customer?.company_name || '-'"
            :fields="cardFields(row)"
          >
            <template #status>
              <Badge size="sm" :variant="deliveryPlanStatusBadgeVariant(row.status)">{{ row.status_label }}</Badge>
            </template>

            <DeliveryPlanStageCell
              :status="row.status"
              :status-label="row.status_label"
              :turn="row.turn"
              :total-volume="row.total_volume"
              :progress="row.trip_progress"
              :transport-linkable="canOpenPoTransporter(row)"
              :rejected="row.allocation_rejected"
              hide-status-label
              @open-po="openPoTransporter(row)"
            />

            <template #actions>
              <RowActions
                :primary="{ label: 'Detail', icon: 'Eye', to: { name: 'delivery-plans.show', params: { id: row.id } } }"
              />
            </template>
          </DataCard>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import { debounce } from "lodash";
import axios from "axios";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import DataTableSortTh from "@/components/SystemDesign/Data/DataTableSortTh.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DateRangeField from "@/components/SystemDesign/Form/DateRangeField.vue";
import Listbox from "@/components/SystemDesign/Form/Listbox.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import { useDataTableSort } from "@/composables/useDataTableSort";
import { useAuthStore } from "@/stores/auth";
import { formatDateShort, formatVolume } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type {
  ApiPaginatedSummaryResponse,
  DeliveryPlanIndexRow,
  DeliveryPlanIndexSummary,
  DeliveryPlanStatus,
} from "@/types";

import {
  DELIVERY_PLAN_OVERDUE_FILTER_OPTIONS,
  DELIVERY_PLAN_STATUS_TABS,
  deliveryPlanDueHint,
  deliveryPlanStatusBadgeVariant,
} from "./status";
import DeliveryPlanStageCell from "./components/DeliveryPlanStageCell.vue";

type DeliveryPlanSortKey = "number" | "planned_date";

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { error: notifyError } = useNotification();
const sort = useDataTableSort<DeliveryPlanSortKey>();

const plans = ref<DeliveryPlanIndexRow[]>([]);
const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(false);
const loadError = ref("");
const summary = ref<DeliveryPlanIndexSummary | null>(null);
const filterStatus = ref<DeliveryPlanStatus | "">("");
let fetchSequence = 0;

const filters = { overdue: ref<"" | "1">(""), dateRange: ref("") };

const poCustomerIdFilter = readPoCustomerIdQuery();

const canManagePo = computed<boolean>(() => auth.can("po-transporter.manage"));

const activeFilterCount = computed<number>(
  () => (filters.overdue.value !== "" ? 1 : 0) + (filters.dateRange.value ? 1 : 0),
);
const hasActiveCriteria = computed<boolean>(
  () => searchQuery.value.trim() !== "" || activeFilterCount.value > 0 || filterStatus.value !== "",
);

const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value;
  if (data === null) return [];

  return [
    {
      key: "created-volume",
      label: "Volume DP bulan ini",
      value: formatVolume(data.created_volume_month),
      tone: "primary",
      caption: volumeTrendCaption(data.created_volume_month, data.created_volume_prev_month),
      captionTone: data.created_volume_month < data.created_volume_prev_month ? "danger" : "muted",
    },
    {
      key: "due-week",
      label: "Kirim 7 hari ke depan",
      value: data.due_week_count,
      tone: "warning",
      caption: `${data.due_week_not_ready_count} belum Siap`,
    },
    {
      key: "turn-split",
      label: "Bagian Logistik vs Procurement",
      value: data.logistics_count + data.procurement_count,
      tone: "neutral",
      caption: "DP belum berangkat",
      segments: [
        { label: "Logistik", value: data.logistics_count, tone: "warning" },
        { label: "Procurement", value: data.procurement_count, tone: "info" },
      ],
    },
  ];
});

function volumeTrendCaption(current: number, previous: number): string {
  if (previous <= 0) return current > 0 ? "bulan lalu belum ada" : "belum ada DP";

  const pct = Math.round(((current - previous) / previous) * 100);
  if (pct === 0) return "sama dengan bulan lalu";
  return `${pct > 0 ? "+" : "−"}${Math.abs(pct)}% vs bulan lalu`;
}

watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);
watch(perPage, () => fetchData(1));
watch([filterStatus, filters.overdue, filters.dateRange], () => fetchData(1));

onMounted(() => fetchData(1));

async function fetchData(page = 1): Promise<void> {
  const sequence = ++fetchSequence;
  loading.value = true;
  loadError.value = "";
  try {
    const { data } = await axios.get<ApiPaginatedSummaryResponse<DeliveryPlanIndexRow, DeliveryPlanIndexSummary>>(
      "/api/delivery-plans",
      {
        params: {
          page,
          per_page: perPage.value,
          search: searchQuery.value.trim().slice(0, 150) || undefined,
          status: filterStatus.value || undefined,
          overdue: filters.overdue.value || undefined,
          po_customer_id: poCustomerIdFilter ?? undefined,
          ...sort.params.value,
          ...dateRangeParams(),
        },
      },
    );
    if (sequence !== fetchSequence) return;

    plans.value = data.data ?? [];
    currentPage.value = data.meta.current_page ?? 1;
    totalPages.value = data.meta.last_page ?? 1;
    totalRecords.value = data.meta.total ?? plans.value.length;
    if (data.meta.summary) summary.value = data.meta.summary;
  } catch (e: any) {
    if (sequence !== fetchSequence) return;

    if (e?.response?.status === 422) {
      const firstError = Object.values<string[]>(e.response.data?.errors ?? {})[0]?.[0];
      notifyError("Gagal", firstError ?? actionErrorMessage(e, "Filter tidak valid."));
      return;
    }

    plans.value = [];
    loadError.value = actionErrorMessage(e, "Gagal memuat Delivery Plan.");
  } finally {
    if (sequence === fetchSequence) loading.value = false;
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;
  fetchData(page);
}

function resetFilters(): void {
  filters.overdue.value = "";
  filters.dateRange.value = "";
}

function changeSort(key: string): void {
  sort.toggle(key as DeliveryPlanSortKey);
  fetchData(1);
}

function canOpenPoTransporter(row: DeliveryPlanIndexRow): boolean {
  const po = row.po_transporter;
  if (!po || !canManagePo.value) return false;
  return (po.state === "draft" && po.id !== null) || po.state === "none";
}

function openPoTransporter(row: DeliveryPlanIndexRow): void {
  const po = row.po_transporter;
  if (!canOpenPoTransporter(row) || !po) return;

  if (po.state === "draft") {
    void router.push({ name: "po-transporters.edit", params: { id: po.id ?? 0 } });
  } else {
    void router.push({ name: "po-transporters.create", params: { id: row.id } });
  }
}

function cardFields(row: DeliveryPlanIndexRow): DataCardField[] {
  const dueHint = dueHintLabel(row);
  const plannedDate = formatDateShort(row.planned_date);
  const dateValue = row.is_overdue
    ? `${plannedDate} · lewat ${row.overdue_days} hari`
    : dueHint
      ? `${plannedDate} · ${dueHint}`
      : plannedDate;

  return [
    { label: "Tanggal kirim", value: dateValue },
    { label: "Volume", value: formatVolume(row.total_volume) },
    { label: "PO Customer", value: row.po_customer.customer_po_number ?? "-" },
    { label: "Tujuan", value: row.lcr?.site_name || "-" },
  ];
}

function dueHintLabel(row: DeliveryPlanIndexRow): string | null {
  if (row.status === "returned") return null;

  const hint = deliveryPlanDueHint(row.planned_date);
  if (hint === "today") return "hari ini";
  if (hint === "tomorrow") return "besok";
  return null;
}

function readPoCustomerIdQuery(): number | null {
  const raw = route.query.po_customer_id;
  const id = Number(Array.isArray(raw) ? raw[0] : raw);
  return Number.isInteger(id) && id > 0 ? id : null;
}

function dateRangeParams(): { date_from?: string; date_to?: string } {
  const [from = "", to = ""] = filters.dateRange.value.split(" - ");
  return { ...(from ? { date_from: from } : {}), ...(to ? { date_to: to } : {}) };
}
</script>
