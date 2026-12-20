<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Activity Log" description="Riwayat perubahan data dan aktivitas pengguna." />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :per-page-options="PER_PAGE_OPTIONS"
        :loading="loading"
        :empty="rows.length === 0"
        :colspan="6"
        numbered
        show-toolbar
        show-footer
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        min-width="1040px"
        search-placeholder="Cari aktivitas atau nama data"
        loading-text="Memuat activity log..."
        :empty-title="emptyTitle"
        :empty-description="emptyDescription"
        @page-change="goToPage"
      >
        <template #tabs>
          <DataTableTabs :model-value="activeTab" :tabs="TABS" @update:model-value="changeTab" />
        </template>

        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Tanggal</div>
              <DateRangeInline v-model="filters.dateRange.value" :auto-default="false" />
            </div>

            <div>
              <div class="px-3 pb-2 text-overline">Aktivitas</div>
              <FormSelect v-model="filters.event.value">
                <option value="">Semua</option>
                <option v-for="option in eventOptions" :key="option.value" :value="option.value">
                  {{ option.label }}
                </option>
              </FormSelect>
            </div>

            <div v-if="activeTab !== 'auth'">
              <div class="px-3 pb-2 text-overline">Jenis data</div>
              <FormSelect v-model="filters.subjectType.value">
                <option value="">Semua</option>
                <option v-for="option in subjectTypeOptions" :key="option.value" :value="option.value">
                  {{ option.label }}
                </option>
              </FormSelect>
            </div>

            <div>
              <div class="px-3 pb-2 text-overline">Pelaku</div>
              <Combobox
                :model-value="filters.causerId.value"
                :options="causerOptions"
                placeholder="Semua pelaku"
                clearable
                @update:model-value="setCauserFilter"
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

        <template #head>
          <DataTableSortTh
            sort-key="created_at"
            label="Waktu"
            :active-key="sort.sortKey.value"
            :direction="sort.direction.value"
            class="w-40"
            @sort="changeSort"
          />
          <Table.Th class="w-56">Pelaku</Table.Th>
          <DataTableSortTh
            sort-key="event"
            label="Aktivitas"
            :active-key="sort.sortKey.value"
            :direction="sort.direction.value"
            class="w-64"
            @sort="changeSort"
          />
          <Table.Th>Data</Table.Th>
          <Table.Th class="w-28 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr
            v-for="(row, idx) in rows"
            :key="row.id"
            class="hover:bg-subtle transition cursor-pointer"
            @click="openDetail(row)"
          >
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div class="whitespace-nowrap">{{ formatDateShort(row.created_at) }}</div>
              <div class="text-caption">{{ formatTime(row.created_at) }}</div>
            </Table.Td>

            <Table.Td>
              <div class="line-clamp-2" :title="actorName(row)">{{ actorName(row) }}</div>
              <div v-if="row.role" class="text-caption line-clamp-2" :title="row.role.name">{{ row.role.name }}</div>
              <div
                v-if="row.impersonator"
                class="text-caption line-clamp-2"
                :title="`Diimpersonasi oleh ${row.impersonator.name}`"
              >
                Diimpersonasi oleh {{ row.impersonator.name }}
              </div>
            </Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="row.description">{{ row.description }}</span>
            </Table.Td>

            <Table.Td>
              <span class="line-clamp-2" :title="row.subject?.label ?? undefined">{{ row.subject?.label || "—" }}</span>
              <div v-if="row.subject" class="text-caption">{{ row.subject.type_label }}</div>
            </Table.Td>

            <Table.Td class="text-center" @click.stop>
              <RowActions :primary="{ label: 'Detail', icon: 'Eye', onClick: () => openDetail(row) }" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="row in rows"
            :key="row.id"
            :title="row.description"
            :subtitle="actorName(row)"
            :fields="activityFields(row)"
          >
            <template #actions>
              <RowActions :primary="{ label: 'Detail', icon: 'Eye', onClick: () => openDetail(row) }" />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <ActivityLogDetailDialog :open="isDetailOpen" :log-id="selectedLogId" @close="isDetailOpen = false" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";

import axios from "axios";
import { debounce } from "lodash";

import Button from "@/components/Base/Button";
import { FormSelect } from "@/components/Base/Form";
import Table from "@/components/Base/Table";

import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import DataTableSortTh from "@/components/SystemDesign/Data/DataTableSortTh.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import Combobox, { type SelectOption, type SelectOptionValue } from "@/components/SystemDesign/Form/Combobox.vue";
import DateRangeInline from "@/components/SystemDesign/Form/DateRangeInline.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";

import { useDataTableSort } from "@/composables/useDataTableSort";

import { formatDateShort } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import { createResourceApi } from "@/utils/resourceApi";
import type { ActivityLogFilterOptions, ActivityLogItem, ApiPaginatedResponse, ApiResponse } from "@/types";

import ActivityLogDetailDialog from "./components/ActivityLogDetailDialog.vue";

type ActivityLogTab = "all" | "change" | "auth";
type ActivityLogSortKey = "created_at" | "event";

const { error: notifyError } = useNotification();
const activityLogApi = createResourceApi("/activity-logs");
const sort = useDataTableSort<ActivityLogSortKey>();

const TABS: { value: ActivityLogTab; label: string }[] = [
  { value: "all", label: "Semua" },
  { value: "change", label: "Perubahan data" },
  { value: "auth", label: "Autentikasi" },
];
const PER_PAGE_OPTIONS = [10, 25, 50, 100];

const rows = ref<ActivityLogItem[]>([]);
const filterOptions = ref<ActivityLogFilterOptions>({ log_names: [], events: [], subject_types: [], causers: [] });
const activeTab = ref<ActivityLogTab>("all");
const searchQuery = ref("");
const perPage = ref(25);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(true);
const loadFailed = ref(false);
const selectedLogId = ref<number | null>(null);
const isDetailOpen = ref(false);
let latestRequest = 0;

const filters = { dateRange: ref(""), event: ref(""), subjectType: ref(""), causerId: ref<number | "">("") };

const activeFilterCount = computed(() => Object.values(filters).filter((filter) => filter.value !== "").length);

const eventOptions = computed(() =>
  activeTab.value === "all"
    ? filterOptions.value.events
    : filterOptions.value.events.filter((option) => option.log_name === activeTab.value),
);

const subjectTypeOptions = computed(() =>
  [...filterOptions.value.subject_types].sort((a, b) => a.label.localeCompare(b.label, "id")),
);

const causerOptions = computed<SelectOption[]>(() =>
  filterOptions.value.causers.map((causer) => ({ value: causer.id, label: causer.name })),
);

const emptyTitle = computed(() => (loadFailed.value ? "Gagal memuat" : "Data tidak ditemukan"));

const emptyDescription = computed(() => {
  if (loadFailed.value) return "Gagal memuat activity log.";

  return searchQuery.value.trim() || activeFilterCount.value > 0 || activeTab.value !== "all"
    ? "Tidak ada log untuk filter ini."
    : "Belum ada aktivitas yang tercatat.";
});

const debouncedSearch = debounce(() => fetchData(1), 300);

watch(searchQuery, debouncedSearch);
watch([activeTab, perPage, ...Object.values(filters)], () => {
  debouncedSearch.cancel();
  fetchData(1);
});

onMounted(() => {
  fetchFilterOptions();
  fetchData(1);
});

onUnmounted(() => debouncedSearch.cancel());

async function fetchFilterOptions(): Promise<void> {
  try {
    const { data } = await axios.get<ApiResponse<ActivityLogFilterOptions>>("/api/activity-logs/filter-options");
    filterOptions.value = data.data;
  } catch (e) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat pilihan filter."));
  }
}

async function fetchData(page = 1): Promise<void> {
  const requestId = ++latestRequest;
  loading.value = true;

  try {
    const { data }: { data: ApiPaginatedResponse<ActivityLogItem> } = await activityLogApi.getAll(buildQuery(page));
    if (requestId !== latestRequest) return;

    rows.value = data.data;
    currentPage.value = data.meta.current_page;
    totalPages.value = data.meta.last_page;
    totalRecords.value = data.meta.total;
    loadFailed.value = false;
  } catch (e) {
    if (requestId !== latestRequest) return;

    rows.value = [];
    currentPage.value = 1;
    totalPages.value = 1;
    totalRecords.value = 0;
    loadFailed.value = true;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat activity log."));
  } finally {
    if (requestId === latestRequest) loading.value = false;
  }
}

function buildQuery(page: number): Record<string, string | number | undefined> {
  const [dateFrom, dateTo] = filters.dateRange.value.split(" - ");

  return {
    log_name: activeTab.value === "all" ? undefined : activeTab.value,
    search: searchQuery.value.trim().slice(0, 100) || undefined,
    date_from: dateFrom || undefined,
    date_to: dateTo || undefined,
    event: filters.event.value || undefined,
    subject_type: filters.subjectType.value || undefined,
    causer_id: filters.causerId.value || undefined,
    ...sort.params.value,
    per_page: perPage.value,
    page,
  };
}

function changeTab(tab: ActivityLogTab): void {
  activeTab.value = tab;

  if (tab !== "all" && !eventOptions.value.some((option) => option.value === filters.event.value)) {
    filters.event.value = "";
  }

  if (tab === "auth") filters.subjectType.value = "";
}

function changeSort(key: string): void {
  sort.toggle(key as ActivityLogSortKey);
  debouncedSearch.cancel();
  fetchData(1);
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;
  fetchData(page);
}

function resetFilters(): void {
  filters.dateRange.value = "";
  filters.event.value = "";
  filters.subjectType.value = "";
  filters.causerId.value = "";
}

function setCauserFilter(value: SelectOptionValue | SelectOptionValue[] | null): void {
  const id = Number(Array.isArray(value) ? value[0] : value);
  filters.causerId.value = Number.isInteger(id) && id > 0 ? id : "";
}

function openDetail(row: ActivityLogItem): void {
  selectedLogId.value = row.id;
  isDetailOpen.value = true;
}

function actorName(row: ActivityLogItem): string {
  if (row.causer) return row.causer.name;

  return row.event === "auth.login_failed" ? "Tidak dikenal" : "System";
}

function activityFields(row: ActivityLogItem): DataCardField[] {
  const fields: DataCardField[] = [
    { label: "Waktu", value: `${formatDateShort(row.created_at)} ${formatTime(row.created_at)}` },
    { label: "Peran", value: row.role?.name ?? "-" },
    { label: "Data", value: row.subject?.label || "-", wide: true },
    { label: "Jenis data", value: row.subject?.type_label ?? "-" },
  ];

  if (row.impersonator) {
    fields.push({ label: "Diimpersonasi oleh", value: row.impersonator.name, wide: true });
  }

  return fields;
}

function formatTime(value: string): string {
  return new Date(value).toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" });
}
</script>
