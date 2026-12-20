<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader
        variant="index"
        title="PO Transporter"
        description="Pesanan angkutan ke transportir. PO dibuat dari jadwal pengiriman di Delivery Plan."
      />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        min-width="1100px"
        :empty="rows.length === 0"
        :colspan="7"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari nomor PO Transporter, DP, PO Customer, atau customer"
        loading-text="Memuat PO Transporter..."
        @page-change="goToPage"
      >
        <template #tabs>
          <DataTableTabs v-model="statusFilter" :tabs="tabs" />
        </template>

        <template #filters="{ close }">
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Tanggal kirim</div>

              <DateRangeField v-model="dateRange" />
            </div>

            <div v-if="transporterOptions.length > 0">
              <div class="px-3 pt-1 pb-2 text-overline">Transportir</div>

              <Combobox
                :model-value="transporterId"
                :options="transporterSelectOptions"
                placeholder="Semua transportir"
                clearable
                @update:model-value="
                  (val) => {
                    setTransporter(val);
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
                @click="resetFilters"
              >
                Reset filter
              </Button>
            </div>
          </div>
        </template>

        <template #empty>
          <div v-if="loadError" class="flex flex-col items-center gap-3">
            <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
              <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
            </div>

            <div class="text-body-strong">Gagal memuat PO Transporter</div>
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
            <div class="flex justify-center items-center rounded-full w-14 h-14">
              <Lucide icon="Inbox" class="w-7 h-7" />
            </div>

            <div class="text-body-strong">{{ emptyTitle }}</div>

            <Button v-if="activeFilterCount > 0" type="button" variant="outline-secondary" @click="resetFilters">
              Reset filter
            </Button>
          </div>
        </template>

        <template #head>
          <Table.Th class="w-32">Tanggal kirim</Table.Th>
          <Table.Th class="w-32 text-center">Status</Table.Th>
          <Table.Th>Nomor</Table.Th>
          <Table.Th class="w-36">Asal</Table.Th>
          <Table.Th class="w-44">Tujuan</Table.Th>
          <Table.Th class="w-40">Referensi</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="row in rows" :key="row.key" class="group hover:bg-subtle transition">
            <Table.Td>
              <div class="text-body whitespace-nowrap">{{ formatDateShort(row.planned_date) }}</div>
            </Table.Td>

            <Table.Td class="text-center">
              <PoTransporterStatusBadge :status="row.status" :label="row.status_label" />
            </Table.Td>

            <Table.Td>
              <RouterLink
                v-if="row.kind === 'po' && row.number !== null"
                :to="{ name: 'po-transporters.show', params: { id: row.id } }"
                class="block text-body-strong font-mono text-primary hover:underline whitespace-nowrap"
              >
                {{ row.number }}
              </RouterLink>
              <div v-else class="text-body-strong font-mono whitespace-nowrap">{{ row.number ?? "-" }}</div>

              <div v-if="row.kind === 'po'" class="text-caption">
                {{ row.transporter?.name ?? "-" }} · {{ transportTypeLabel(row.transport_type) }}
              </div>
            </Table.Td>

            <Table.Td>
              <div :title="originSummary(row).all || undefined">
                <div class="text-body line-clamp-2">{{ originSummary(row).first }}</div>
                <div v-if="originSummary(row).extra > 0" class="text-caption">
                  +{{ originSummary(row).extra }} lainnya
                </div>
              </div>
            </Table.Td>

            <Table.Td>
              <div class="text-body line-clamp-2" :title="row.destination.customer || undefined">
                {{ row.destination.customer ?? "-" }}
              </div>
              <div v-if="row.destination.site_name" class="text-caption">{{ row.destination.site_name }}</div>
            </Table.Td>

            <Table.Td>
              <div class="text-body font-mono whitespace-nowrap">{{ row.delivery_plan.number }}</div>
              <div class="text-caption">{{ deliveryOrderCount(row) }} Delivery Order</div>
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface text-center">
              <Button
                v-if="row.kind === 'candidate'"
                type="button"
                variant="primary"
                size="sm"
                class="inline-flex items-center gap-2 whitespace-nowrap"
                @click="openCreatePage(row)"
              >
                <Lucide icon="FilePlus2" class="w-4 h-4" />
                Buat PO
              </Button>
              <RowActions v-else :primary="rowPrimary(row)" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in rows" :key="row.key" :subtitle="cardSubtitle(row)" :fields="cardFields(row)">
            <template #title>
              <span class="inline-flex flex-wrap items-center gap-1.5">
                <span class="font-mono">{{
                  row.kind === "candidate" ? row.delivery_plan.number : (row.number ?? "-")
                }}</span>
                <Badge v-if="row.kind === 'candidate'" size="sm" variant="soft-secondary">Kandidat</Badge>
              </span>
            </template>

            <template #status>
              <PoTransporterStatusBadge :status="row.status" :label="row.status_label" />
            </template>

            <template #actions>
              <Button
                v-if="row.kind === 'candidate'"
                type="button"
                variant="primary"
                size="sm"
                class="inline-flex items-center gap-2 whitespace-nowrap"
                @click="openCreatePage(row)"
              >
                <Lucide icon="FilePlus2" class="w-4 h-4" />
                Buat PO
              </Button>
              <RowActions v-else :primary="rowPrimary(row)" />
            </template>
          </DataCard>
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
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import type { RowPrimaryAction } from "@/components/SystemDesign/Data/RowActions.vue";
import Combobox, { type SelectOption, type SelectOptionValue } from "@/components/SystemDesign/Form/Combobox.vue";
import DateRangeField from "@/components/SystemDesign/Form/DateRangeField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { formatDateShort } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { PoTransporterFilter, PoTransporterWorklistResponse, PoTransporterWorklistRow } from "@/types";
import PoTransporterStatusBadge from "./components/PoTransporterStatusBadge.vue";
import { PO_TRANSPORTER_FILTER_TABS } from "./status";
import { transportTypeLabel } from "./transportType";

const { error: notifyError } = useNotification();
const router = useRouter();

const rows = ref<PoTransporterWorklistRow[]>([]);
const needsActionCount = ref<number | undefined>(undefined);
const searchQuery = ref("");
const perPage = ref(25);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(false);
const loadError = ref("");
const statusFilter = ref<PoTransporterFilter>("all");
const dateRange = ref("");
const transporterId = ref<number | "">("");
const transporterOptions = ref<{ id: number; company_name: string }[]>([]);
const transporterSelectOptions = computed<SelectOption[]>(() =>
  transporterOptions.value.map((option) => ({ value: option.id, label: option.company_name })),
);
let fetchSequence = 0;

const tabs = computed<{ value: PoTransporterFilter; label: string; count?: number }[]>(() =>
  PO_TRANSPORTER_FILTER_TABS.map((tab) =>
    tab.value === "needs_action" ? { ...tab, count: needsActionCount.value } : tab,
  ),
);
const activeFilterCount = computed<number>(() => (dateRange.value ? 1 : 0) + (transporterId.value !== "" ? 1 : 0));
const hasActiveCriteria = computed<boolean>(() => searchQuery.value.trim() !== "" || activeFilterCount.value > 0);
const emptyTitle = computed<string>(() => {
  if (hasActiveCriteria.value) return "Tidak ada yang cocok dengan filter.";
  return statusFilter.value === "all" || statusFilter.value === "needs_action"
    ? "Belum ada pekerjaan PO Transporter."
    : "Belum ada PO Transporter pada tab ini.";
});

watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);
watch(perPage, () => fetchData(1));
watch([statusFilter, dateRange, transporterId], () => fetchData(1));

onMounted(() => {
  loadTransporterOptions();
  fetchData(1);
});

async function fetchData(page = 1): Promise<void> {
  const sequence = ++fetchSequence;
  loading.value = true;
  loadError.value = "";
  try {
    const { data } = await axios.get<PoTransporterWorklistResponse>("/api/po-transporters", {
      params: {
        tab: statusFilter.value,
        search: searchQuery.value.trim().slice(0, 150) || undefined,
        transporter_id: transporterId.value === "" ? undefined : transporterId.value,
        ...dateRangeParams(),
        page,
        per_page: perPage.value,
      },
    });
    if (sequence !== fetchSequence) return;

    rows.value = data.data ?? [];
    currentPage.value = data.meta.current_page ?? 1;
    totalPages.value = data.meta.last_page ?? 1;
    totalRecords.value = data.meta.total ?? rows.value.length;
    needsActionCount.value = data.meta.needs_action_count;
  } catch (e: any) {
    if (sequence !== fetchSequence) return;

    if (e?.response?.status === 422) {
      const firstError = Object.values<string[]>(e.response.data?.errors ?? {})[0]?.[0];
      notifyError("Gagal", firstError ?? actionErrorMessage(e, "Filter tidak valid."));
      return;
    }

    rows.value = [];
    loadError.value = actionErrorMessage(e, "Gagal memuat PO Transporter.");
  } finally {
    if (sequence === fetchSequence) loading.value = false;
  }
}

async function loadTransporterOptions(): Promise<void> {
  try {
    const { data } = await axios.get<{ data: { id: number; company_name: string }[] }>("/api/transporters", {
      params: { as_list: true },
    });
    transporterOptions.value = (data.data ?? []).map(({ id, company_name }) => ({ id, company_name }));
  } catch {
    transporterOptions.value = [];
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;
  fetchData(page);
}

function setTransporter(value: SelectOptionValue | SelectOptionValue[] | null): void {
  const single = Array.isArray(value) ? value[0] : value;
  transporterId.value = single === null || single === undefined || single === "" ? "" : Number(single);
}

function resetFilters(): void {
  dateRange.value = "";
  transporterId.value = "";
}

function dateRangeParams(): { date_from?: string; date_to?: string } {
  const [from = "", to = ""] = dateRange.value.split(" - ");
  return { ...(from ? { date_from: from } : {}), ...(to ? { date_to: to } : {}) };
}

function openCreatePage(row: PoTransporterWorklistRow): void {
  void router.push({ name: "po-transporters.create", params: { id: row.id } });
}

function rowPrimary(row: PoTransporterWorklistRow): RowPrimaryAction {
  return { label: "Detail", icon: "Eye", to: { name: "po-transporters.show", params: { id: row.id } } };
}

function deliveryOrderCount(row: PoTransporterWorklistRow): number {
  return row.kind === "candidate" ? (row.pending_trips_count ?? 0) : row.trips_count;
}

function cardSubtitle(row: PoTransporterWorklistRow): string | undefined {
  if (row.kind !== "po") return undefined;
  return `${row.transporter?.name ?? "-"} · ${transportTypeLabel(row.transport_type)}`;
}

function cardFields(row: PoTransporterWorklistRow): DataCardField[] {
  const origin = originSummary(row);

  return [
    { label: "Tanggal kirim", value: formatDateShort(row.planned_date) },
    { label: "Referensi", value: `${row.delivery_plan.number} · ${deliveryOrderCount(row)} DO` },
    { label: "Asal", value: origin.extra > 0 ? `${origin.first} +${origin.extra} lainnya` : origin.first, wide: true },
    {
      label: "Tujuan",
      value: [row.destination.customer ?? "-", row.destination.site_name].filter(Boolean).join(" · "),
      wide: true,
    },
  ];
}

function originSummary(row: PoTransporterWorklistRow): { first: string; extra: number; all: string } {
  const names = row.origins.map((origin) => origin.name);
  return { first: names[0] ?? "-", extra: Math.max(names.length - 1, 0), all: names.join(", ") };
}
</script>
