<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader
        variant="index"
        title="Delivery Schedule"
        description="Jadwal kirim per Delivery Order dari PO Transporter yang sudah terbit."
      />

      <div
        v-if="!isCompactViewport && selectedIds.length > 0"
        class="flex flex-wrap items-center gap-3 bg-primary/5 px-4 py-2.5 border border-primary/20 rounded-lg"
      >
        <span class="text-body-strong" aria-live="polite">{{ selectedIds.length }} dipilih</span>
        <Button type="button" variant="primary" size="sm" class="inline-flex items-center gap-2" @click="printSelected">
          <Lucide icon="Printer" class="w-4 h-4" />
          Cetak Surat Jalan
        </Button>
        <Button type="button" variant="outline-secondary" size="sm" @click="clearSelection">Batal pilih</Button>
      </div>

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        class="[&_td]:!px-3 [&_th]:!px-3"
        :loading="loading"
        :view="isCompactViewport ? 'grid' : 'list'"
        min-width="1100px"
        :empty="rows.length === 0"
        :colspan="9"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari nomor DO, PO Transporter, DP, PO Customer, atau customer"
        loading-text="Memuat Delivery Schedule..."
        @page-change="goToPage"
      >
        <template #tabs>
          <DataTableTabs v-model="activeTab" :tabs="tabs" />
        </template>

        <template #filters="{ close }">
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Jadwal muat</div>
              <DateRangeField v-model="dateRange" />
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Cabang</div>
              <Combobox
                :model-value="branchId"
                :options="branchSelectOptions"
                placeholder="Semua cabang"
                clearable
                @update:model-value="
                  (val) => {
                    setBranch(val);
                    close();
                  }
                "
              />
            </div>

            <div>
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

            <div class="text-body-strong">Gagal memuat Delivery Schedule</div>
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

            <Button v-if="hasActiveCriteria" type="button" variant="outline-secondary" @click="resetCriteria">
              Reset pencarian dan filter
            </Button>
          </div>
        </template>

        <template #head>
          <Table.Th class="w-10 text-center">
            <input
              type="checkbox"
              class="border-line-input rounded w-4 h-4 cursor-pointer disabled:cursor-not-allowed"
              :checked="isPageSelected"
              :indeterminate="isPagePartiallySelected"
              :disabled="printableIds.length === 0"
              aria-label="Pilih semua Delivery Order yang bisa dicetak di halaman ini"
              @change="togglePage"
            />
          </Table.Th>
          <Table.Th class="w-28 2xl:w-[150px]">{{ MOMENT_COLUMN_TITLE[loadedTab] }}</Table.Th>
          <Table.Th class="w-36">No. DO</Table.Th>
          <Table.Th class="w-24">Cabang</Table.Th>
          <Table.Th>Tujuan</Table.Th>
          <Table.Th class="w-36 2xl:w-[200px]">Muatan</Table.Th>
          <Table.Th class="w-36 2xl:w-[190px]">Angkutan</Table.Th>
          <Table.Th class="w-32">Status</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-48 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="row in rows" :key="row.id" class="group hover:bg-subtle align-top transition">
            <Table.Td class="text-center">
              <input
                v-if="row.abilities.print_delivery_order"
                type="checkbox"
                class="border-line-input rounded w-4 h-4 cursor-pointer disabled:cursor-not-allowed"
                :checked="selectedIds.includes(row.id)"
                :disabled="isSelectionBlocked(row.id)"
                :title="
                  isSelectionBlocked(row.id) ? `Maksimal ${MAX_PRINT_ORDERS} Delivery Order sekali cetak` : undefined
                "
                :aria-label="`Pilih ${row.number}`"
                @change="toggleRow(row.id)"
              />
            </Table.Td>

            <Table.Td>
              <template v-if="momentOf(row)">
                <div class="text-body-strong">{{ formatDateShort(momentOf(row)) }}</div>
                <div class="text-caption">{{ timeLabel(momentOf(row)) }}</div>
              </template>
              <div v-else class="text-body">-</div>
              <div v-if="showsArrival && row.transport.planned_arrival_at" class="text-caption whitespace-nowrap">
                tiba {{ formatDateShort(row.transport.planned_arrival_at) }}
              </div>
            </Table.Td>

            <Table.Td>
              <div class="text-body-strong font-mono">{{ row.number }}</div>
              <div class="text-caption font-mono">{{ row.delivery_plan.number }}</div>
            </Table.Td>

            <Table.Td>
              <div class="text-body line-clamp-2" :title="row.branch?.name">{{ row.branch?.name ?? "-" }}</div>
            </Table.Td>

            <Table.Td>
              <div class="text-body line-clamp-2" :title="row.customer?.company_name ?? undefined">
                {{ row.customer?.company_name ?? "-" }}
              </div>
              <div
                v-if="row.destination?.site_name"
                class="text-caption line-clamp-2"
                :title="row.destination.address ?? row.destination.site_name"
              >
                {{ row.destination.site_name }}
              </div>
            </Table.Td>

            <Table.Td>
              <div class="text-body line-clamp-2" :title="deliveryProductLabel(row.product)">
                {{ deliveryProductLabel(row.product) }}
              </div>
              <div class="num-sm">{{ formatVolume(row.planned_volume) }}</div>
              <template v-if="loadedTab === 'done'">
                <div v-if="row.pod.received_volume !== null" class="text-caption">
                  terima {{ formatVolume(row.pod.received_volume) }}
                </div>
                <div v-if="row.pod.shrinkage_volume !== null" class="text-caption">
                  susut {{ formatVolume(row.pod.shrinkage_volume) }}
                </div>
              </template>
              <div
                v-else-if="row.stock_allocation?.supplier"
                class="text-caption line-clamp-2"
                :title="row.stock_allocation.supplier.name"
              >
                asal: {{ row.stock_allocation.supplier.name }}
              </div>
              <div v-if="row.stock_allocation?.supplier?.address_missing" class="text-caption !text-danger-text">
                Alamat supplier belum diisi
              </div>
            </Table.Td>

            <Table.Td>
              <div class="text-body line-clamp-2" :title="row.transport.transporter?.name ?? undefined">
                {{ row.transport.transporter?.name ?? "-" }}
              </div>
              <div v-if="row.transport.po_transporter?.number" class="text-caption font-mono">
                {{ row.transport.po_transporter.number }}
              </div>
              <div v-if="fleetCaption(row)" class="text-caption">{{ fleetCaption(row) }}</div>
            </Table.Td>

            <Table.Td>
              <Badge size="sm" :variant="deliveryOrderStatusBadgeVariant(row.status)">{{ row.status_label }}</Badge>
              <div v-if="proofState(row) === 'draft'" class="mt-1 text-caption !text-warning-text">Draft POD</div>
              <div v-if="isShrinkageOverTolerance(row)" class="mt-1 text-caption !text-warning-text">
                Di atas toleransi {{ row.pod.shrinkage_tolerance_percent }}%
              </div>
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface">
              <div class="flex justify-end items-center gap-1.5">
                <RowActions v-if="primaryAction(row)" :primary="primaryAction(row)" compact />
                <Button
                  v-if="row.abilities.print_delivery_order"
                  type="button"
                  variant="soft-secondary"
                  class="!shadow-none !p-0 !w-8 !h-8"
                  title="Cetak Surat Jalan"
                  aria-label="Cetak Surat Jalan"
                  @click="printOne(row)"
                >
                  <Lucide icon="Printer" class="w-4 h-4" />
                </Button>
                <span v-else class="inline-block w-8 h-8" aria-hidden="true"></span>
                <ActionMenu :actions="menuActions(row)" />
              </div>
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <article
            v-for="row in rows"
            :key="row.id"
            class="flex min-w-0 flex-col gap-2.5 rounded-lg border bg-surface p-4 shadow-xs transition-colors"
            :class="selectedIds.includes(row.id) ? 'border-primary-border ring-1 ring-primary-border' : 'border-line'"
          >
            <header class="flex items-start justify-between gap-2">
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                  <span class="inline-flex items-center gap-1 text-body-strong !text-primary-text">
                    <Lucide icon="Clock" class="h-3.5 w-3.5 shrink-0" />
                    {{ momentOf(row) ? `${formatDateShort(momentOf(row))} · ${timeLabel(momentOf(row))}` : "-" }}
                  </span>
                  <span
                    v-if="showsArrival && row.transport.planned_arrival_at"
                    class="text-caption whitespace-nowrap"
                  >
                    · tiba {{ formatDateShort(row.transport.planned_arrival_at) }}
                  </span>
                </div>

                <div class="mt-1 line-clamp-2 break-words text-body-strong">
                  {{ destinationLabel(row) }}
                </div>

                <div class="mt-0.5 break-words text-caption">
                  <span class="font-mono">{{ row.number }}</span>
                  ·
                  <span class="font-mono">{{ row.delivery_plan.number }}</span>
                  <template v-if="row.branch?.name"> · {{ row.branch.name }}</template>
                </div>
              </div>

              <Badge size="sm" class="shrink-0" :variant="deliveryOrderStatusBadgeVariant(row.status)">
                {{ row.status_label }}
              </Badge>
            </header>

            <div class="flex flex-col gap-1.5 border-t border-line pt-2.5">
              <div class="flex items-baseline justify-between gap-3">
                <span class="min-w-0 text-body-strong num-sm">
                  {{ deliveryProductLabel(row.product) }} · {{ formatVolume(row.planned_volume) }}
                </span>
                <span v-if="cargoSecondaryLabel(row)" class="min-w-0 text-right text-caption">
                  {{ cargoSecondaryLabel(row) }}
                </span>
              </div>

              <div class="flex items-baseline justify-between gap-3">
                <span class="min-w-0 line-clamp-2 text-caption">
                  {{ fleetSummary(row) }}
                </span>
                <span v-if="row.transport.po_transporter?.number" class="shrink-0 font-mono text-caption">
                  {{ row.transport.po_transporter.number }}
                </span>
              </div>
            </div>

            <div
              v-if="
                row.stock_allocation?.supplier?.address_missing ||
                proofState(row) === 'draft' ||
                isShrinkageOverTolerance(row)
              "
              class="flex flex-col gap-1"
            >
              <div
                v-if="row.stock_allocation?.supplier?.address_missing"
                class="flex items-center gap-1 text-caption !text-danger-text"
              >
                <Lucide icon="AlertTriangle" class="h-3.5 w-3.5 shrink-0" />
                <span>Alamat supplier belum diisi</span>
              </div>
              <div v-if="proofState(row) === 'draft'" class="flex items-center gap-1 text-caption !text-warning-text">
                <Lucide icon="AlertTriangle" class="h-3.5 w-3.5 shrink-0" />
                <span>Draft POD</span>
              </div>
              <div
                v-if="isShrinkageOverTolerance(row)"
                class="flex items-center gap-1 text-caption !text-warning-text"
              >
                <Lucide icon="AlertTriangle" class="h-3.5 w-3.5 shrink-0" />
                <span>Di atas toleransi {{ row.pod.shrinkage_tolerance_percent }}%</span>
              </div>
            </div>

            <LogisticsSelectionRow
              v-if="row.abilities.print_delivery_order"
              :selected="selectedIds.includes(row.id)"
              :disabled="isSelectionBlocked(row.id)"
              :title="isSelectionBlocked(row.id) ? `Maksimal ${MAX_PRINT_ORDERS} Delivery Order sekali cetak` : undefined"
              label="Pilih untuk cetak Surat Jalan"
              selected-label="Dipilih untuk Surat Jalan"
              :caption="row.number"
              :aria-label="`Pilih ${row.number}`"
              @toggle="toggleRow(row.id)"
            />

            <footer
              class="mt-auto flex items-center justify-end gap-2 border-t border-line pt-2.5 max-lg:[&_button]:!min-h-11 max-lg:[&_button]:!min-w-11 max-lg:[&_a]:!min-h-11 max-lg:[&_a]:!min-w-11"
            >
              <div
                v-if="primaryAction(row)"
                class="min-w-0 flex-1 [&>div]:w-full [&>div>button]:w-full [&>div>a]:w-full"
              >
                <RowActions :primary="primaryAction(row)" />
              </div>
              <Button
                v-if="row.abilities.print_delivery_order"
                type="button"
                variant="soft-secondary"
                class="!shadow-none !p-0 !w-11 !h-11 shrink-0"
                title="Cetak Surat Jalan"
                aria-label="Cetak Surat Jalan"
                @click="printOne(row)"
              >
                <Lucide icon="Printer" class="w-4 h-4" />
              </Button>
              <ActionMenu :actions="menuActions(row)" />
            </footer>
          </article>
        </template>
      </DataTable>

      <LogisticsStickyActionBar v-if="isCompactViewport && selectedIds.length > 0" aria-label="Cetak Surat Jalan">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="hidden sm:inline text-body-strong whitespace-nowrap" aria-live="polite">
            {{ selectedIds.length }} dipilih
          </span>
          <div class="flex flex-1 sm:flex-initial items-center gap-2 sm:ml-auto">
            <Button type="button" variant="outline-secondary" class="min-h-11 px-4 shrink-0" @click="clearSelection">
              Batal
            </Button>
            <Button
              type="button"
              variant="primary"
              class="inline-flex flex-1 sm:flex-initial min-h-11 items-center justify-center gap-2 px-4"
              @click="printSelected"
            >
              <Lucide icon="Printer" class="w-4 h-4" />
              Cetak Surat Jalan ({{ selectedIds.length }})
            </Button>
          </div>
        </div>
      </LogisticsStickyActionBar>
    </div>

    <DeliveryOrderDispatchDialog
      :key="dispatchDialog.row.value?.id ?? 0"
      :open="dispatchDialog.isOpen.value"
      :row="dispatchDialog.row.value"
      @close="dispatchDialog.isOpen.value = false"
      @done="reload"
      @stale="reload"
    />

    <CancelDispatchDialog
      :key="cancelDialog.row.value?.id ?? 0"
      :open="cancelDialog.isOpen.value"
      :row="cancelDialog.row.value"
      @close="cancelDialog.isOpen.value = false"
      @done="reload"
      @stale="reload"
    />

    <ProofOfDeliveryDialog
      :key="proofDialog.row.value?.id ?? 0"
      :open="proofDialog.isOpen.value"
      :row="proofDialog.row.value"
      @close="proofDialog.isOpen.value = false"
      @done="reload"
      @stale="reload"
    />

    <VerifyProofDialog
      :key="verifyDialog.row.value?.id ?? 0"
      :open="verifyDialog.isOpen.value"
      :row="verifyDialog.row.value"
      @close="verifyDialog.isOpen.value = false"
      @done="reload"
      @stale="reload"
    />

    <DeliveryOrderTransportDialog
      v-if="transportTarget"
      :key="transportTarget.deliveryOrder.id"
      :open="transportDialog.isOpen.value"
      :delivery-order="transportTarget.deliveryOrder"
      :transport-type="transportTarget.transportType"
      :transporter-id="transportTarget.transporterId"
      @close="transportDialog.isOpen.value = false"
      @saved="reload"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { debounce } from "lodash";
import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Table from "@/components/Base/Table";
import LogisticsSelectionRow from "@/components/Logistics/LogisticsSelectionRow.vue";
import LogisticsStickyActionBar from "@/components/Logistics/LogisticsStickyActionBar.vue";
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import type { RowAction, RowPrimaryAction } from "@/components/SystemDesign/Data/RowActions.vue";
import Combobox, { type SelectOption, type SelectOptionValue } from "@/components/SystemDesign/Form/Combobox.vue";
import DateRangeField from "@/components/SystemDesign/Form/DateRangeField.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useViewport } from "@/composables/useViewport";
import { useAuthStore } from "@/stores/auth";
import { deliveryProductLabel } from "@/utils/delivery-product";
import { formatDateShort, formatVolume } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import { openPrivateFile } from "@/utils/privateFile";
import type {
  DeliveryScheduleListMeta,
  DeliveryScheduleListResponse,
  DeliveryScheduleListRow,
  DeliveryScheduleTab,
  DeliveryTransportType,
  PoTransporterTrip,
} from "@/types";

import { deliveryOrderStatusBadgeVariant } from "../DeliveryPlan/deliveryOrderStatus";
import DeliveryOrderTransportDialog from "../PoTransporter/components/DeliveryOrderTransportDialog.vue";
import { splitDateTime } from "../PoTransporter/payload";
import { TRANSPORT_TYPE_LABEL } from "../PoTransporter/transportType";
import CancelDispatchDialog from "./components/CancelDispatchDialog.vue";
import DeliveryOrderDispatchDialog from "./components/DeliveryOrderDispatchDialog.vue";
import ProofOfDeliveryDialog from "./components/ProofOfDeliveryDialog.vue";
import VerifyProofDialog from "./components/VerifyProofDialog.vue";
import { isOverTolerance, proofState } from "./delivery";

interface TransportTarget {
  deliveryOrder: PoTransporterTrip;
  transportType: DeliveryTransportType;
  transporterId: number;
}

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { isPhone, isTabletPortrait } = useViewport();

const isCompactViewport = computed(() => isPhone.value || isTabletPortrait.value);

const MAX_PRINT_ORDERS = 50;
const SEARCH_MAX_LENGTH = 150;

const TAB_LABELS: { value: DeliveryScheduleTab; label: string }[] = [
  { value: "ready", label: "Siap Kirim" },
  { value: "in_transit", label: "Dalam Perjalanan" },
  { value: "done", label: "Selesai" },
  { value: "all", label: "Semua" },
];

const MOMENT_COLUMN_TITLE: Record<DeliveryScheduleTab, string> = {
  ready: "Jadwal muat",
  in_transit: "Berangkat",
  done: "Diterima",
  all: "Jadwal muat",
};

const EMPTY_TITLE: Record<DeliveryScheduleTab, string> = {
  ready: "Tidak ada Delivery Order yang siap dikirim.",
  in_transit: "Tidak ada Delivery Order dalam perjalanan.",
  done: "Belum ada Delivery Order yang selesai.",
  all: "Belum ada Delivery Order di jadwal kirim.",
};

const initialTab = TAB_LABELS.find((tab) => tab.value === route.query.tab)?.value ?? "ready";
const initialSearch = typeof route.query.search === "string" ? route.query.search.slice(0, SEARCH_MAX_LENGTH) : "";

const rows = ref<DeliveryScheduleListRow[]>([]);
const activeTab = ref<DeliveryScheduleTab>(initialTab);
const loadedTab = ref<DeliveryScheduleTab>(initialTab);
const counts = ref<DeliveryScheduleListMeta["counts"] | null>(null);
const transporterOptions = ref<DeliveryScheduleListMeta["transporter_options"]>([]);
const transporterSelectOptions = computed<SelectOption[]>(() =>
  transporterOptions.value.map((option) => ({ value: String(option.id), label: option.company_name })),
);
const searchQuery = ref(initialSearch);
const dateRange = ref("");
const transporterId = ref("");
const branchOptions = ref<DeliveryScheduleListMeta["branch_options"]>([]);
const branchSelectOptions = computed<SelectOption[]>(() =>
  branchOptions.value.map((option) => ({ value: String(option.id), label: option.name })),
);
const branchId = ref("");
const perPage = ref(25);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(true);
const loadError = ref("");
const selectedIds = ref<number[]>([]);

let fetchSequence = 0;

const dispatchDialog = { isOpen: ref(false), row: ref<DeliveryScheduleListRow | null>(null) };

const cancelDialog = { isOpen: ref(false), row: ref<DeliveryScheduleListRow | null>(null) };

const proofDialog = { isOpen: ref(false), row: ref<DeliveryScheduleListRow | null>(null) };

const verifyDialog = { isOpen: ref(false), row: ref<DeliveryScheduleListRow | null>(null) };

const transportDialog = { isOpen: ref(false), row: ref<DeliveryScheduleListRow | null>(null) };

const allDialogs = [dispatchDialog, cancelDialog, proofDialog, verifyDialog, transportDialog];

const tabs = computed(() => TAB_LABELS.map((tab) => ({ ...tab, count: counts.value?.[tab.value] })));

const showsArrival = computed(() => loadedTab.value === "ready" || loadedTab.value === "all");

const activeFilterCount = computed(
  () => [dateRange.value, transporterId.value, branchId.value].filter((value) => value !== "").length,
);

const hasActiveCriteria = computed(() => searchQuery.value.trim() !== "" || activeFilterCount.value > 0);

const emptyTitle = computed(() =>
  hasActiveCriteria.value ? "Tidak ada yang cocok dengan pencarian atau filter." : EMPTY_TITLE[loadedTab.value],
);

const printableIds = computed(() =>
  rows.value
    .filter((row) => row.abilities.print_delivery_order)
    .map((row) => row.id)
    .slice(0, MAX_PRINT_ORDERS),
);

const isPageSelected = computed(
  () => printableIds.value.length > 0 && printableIds.value.every((id) => selectedIds.value.includes(id)),
);

const isPagePartiallySelected = computed(() => selectedIds.value.length > 0 && !isPageSelected.value);

const transportTarget = computed<TransportTarget | null>(() => {
  const row = transportDialog.row.value;
  const transporter = row?.transport.transporter;
  const transportType = row?.transport.transport_type;

  if (!row || !transporter || !transportType) return null;

  return { deliveryOrder: toTransporterTrip(row), transportType, transporterId: transporter.id };
});

const debouncedSearch = debounce(() => fetchData(1), 300);

watch(searchQuery, () => {
  clearSelection();
  debouncedSearch();
});

watch([activeTab, dateRange, transporterId, branchId, perPage], () => {
  clearSelection();
  void fetchData(1);
});

onMounted(() => fetchData(1));

onBeforeUnmount(() => debouncedSearch.cancel());

async function fetchData(page: number): Promise<void> {
  const sequence = ++fetchSequence;
  const tab = activeTab.value;
  const [dateFrom = "", dateTo = ""] = dateRange.value.split(" - ");

  loading.value = true;
  loadError.value = "";
  currentPage.value = page;

  try {
    const { data } = await axios.get<DeliveryScheduleListResponse>("/api/delivery-schedules", {
      params: {
        tab,
        search: searchQuery.value.trim().slice(0, SEARCH_MAX_LENGTH) || undefined,
        date_from: dateFrom || undefined,
        date_to: dateTo || undefined,
        transporter_id: transporterId.value || undefined,
        branch_id: branchId.value || undefined,
        page,
        per_page: perPage.value,
      },
    });
    if (sequence !== fetchSequence) return;

    if (data.data.length === 0 && page > data.meta.last_page) {
      void fetchData(data.meta.last_page);
      return;
    }

    rows.value = data.data;
    loadedTab.value = tab;
    counts.value = data.meta.counts;
    transporterOptions.value = data.meta.transporter_options;
    branchOptions.value = data.meta.branch_options;
    currentPage.value = data.meta.current_page;
    totalPages.value = data.meta.last_page;
    totalRecords.value = data.meta.total;
    selectedIds.value = selectedIds.value.filter((id) => printableIds.value.includes(id));
    syncDialogRows();
  } catch (e: any) {
    if (sequence !== fetchSequence) return;

    const firstError = Object.values<string[]>(e?.response?.data?.errors ?? {})[0]?.[0];

    rows.value = [];
    loadedTab.value = tab;
    totalRecords.value = 0;
    clearSelection();
    loadError.value = firstError ?? actionErrorMessage(e, "Gagal memuat Delivery Schedule.");
  } finally {
    if (sequence === fetchSequence) loading.value = false;
  }
}

function reload(): void {
  void fetchData(currentPage.value);
}

function syncDialogRows(): void {
  for (const dialog of allDialogs) {
    const previous = dialog.row.value;
    if (!previous) continue;

    const fresh = rows.value.find((row) => row.id === previous.id);

    if (fresh) dialog.row.value = fresh;
    else dialog.isOpen.value = false;
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;

  clearSelection();
  void fetchData(page);
}

function setBranch(value: SelectOptionValue | SelectOptionValue[] | null): void {
  branchId.value = Array.isArray(value) ? String(value[0] ?? "") : String(value ?? "");
}

function setTransporter(value: SelectOptionValue | SelectOptionValue[] | null): void {
  transporterId.value = Array.isArray(value) ? String(value[0] ?? "") : String(value ?? "");
}

function resetFilters(): void {
  dateRange.value = "";
  transporterId.value = "";
  branchId.value = "";
}

function resetCriteria(): void {
  searchQuery.value = "";
  resetFilters();
}

function clearSelection(): void {
  selectedIds.value = [];
}

function isSelectionBlocked(id: number): boolean {
  return selectedIds.value.length >= MAX_PRINT_ORDERS && !selectedIds.value.includes(id);
}

function toggleRow(id: number): void {
  if (selectedIds.value.includes(id)) {
    selectedIds.value = selectedIds.value.filter((selected) => selected !== id);
  } else if (!isSelectionBlocked(id)) {
    selectedIds.value = [...selectedIds.value, id];
  }
}

function togglePage(): void {
  selectedIds.value = isPageSelected.value ? [] : [...printableIds.value];
}

function primaryAction(row: DeliveryScheduleListRow): RowPrimaryAction | undefined {
  if (row.abilities.dispatch) {
    return { label: "Berangkat", icon: "Send", onClick: () => void openDialog(dispatchDialog, row) };
  }

  if (row.abilities.verify_pod) {
    return { label: "Verifikasi", icon: "CheckCircle2", onClick: () => void openDialog(verifyDialog, row) };
  }

  if (row.abilities.record_pod) {
    return { label: proofActionLabel(row), icon: "ClipboardCheck", onClick: () => void openDialog(proofDialog, row) };
  }

  return undefined;
}

function menuActions(row: DeliveryScheduleListRow): RowAction[] {
  const poTransporter = row.transport.po_transporter;

  return [
    {
      key: "edit-transport",
      label: "Ubah jadwal & armada",
      icon: "CalendarClock",
      visible: row.abilities.edit_transport && !!row.transport.transporter && !!row.transport.transport_type,
      onClick: () => void openDialog(transportDialog, row),
    },
    {
      key: "edit-proof",
      label: "Ubah POD",
      icon: "ClipboardCheck",
      visible: row.abilities.verify_pod && row.abilities.record_pod && !row.abilities.dispatch,
      onClick: () => void openDialog(proofDialog, row),
    },
    {
      key: "cancel-dispatch",
      label: "Batal berangkat",
      icon: "Undo2",
      danger: true,
      visible: row.abilities.cancel_dispatch,
      onClick: () => void openDialog(cancelDialog, row),
    },
    {
      key: "view-proof-document",
      label: "Lihat dokumen POD",
      icon: "FileCheck",
      visible: row.pod.has_document,
      onClick: () => viewProofDocument(row),
    },
    {
      key: "view-delivery-plan",
      label: "Lihat Delivery Plan",
      icon: "Route",
      visible: auth.can("logistik.delivery-plan.view"),
      onClick: () => void router.push({ name: "delivery-plans.show", params: { id: row.delivery_plan.id } }),
    },
    {
      key: "view-po-transporter",
      label: "Lihat PO Transporter",
      icon: "ClipboardList",
      visible: !!poTransporter && auth.can("po-transporter.view"),
      onClick: () => void router.push({ name: "po-transporters.show", params: { id: poTransporter?.id ?? 0 } }),
    },
  ];
}

async function openDialog(dialog: typeof dispatchDialog, row: DeliveryScheduleListRow): Promise<void> {
  for (const other of allDialogs) other.isOpen.value = false;

  dialog.row.value = row;
  await nextTick();
  dialog.isOpen.value = true;
}

function printOne(row: DeliveryScheduleListRow): void {
  void openPrivateFile(`/api/delivery-orders/${row.id}/pdf`, "Menyiapkan Surat Jalan...");
}

function printSelected(): void {
  const query = new URLSearchParams(selectedIds.value.map((id) => ["ids[]", String(id)]));

  void openPrivateFile(`/api/delivery-schedules/delivery-orders/pdf?${query}`, "Menyiapkan Surat Jalan...");
}

function viewProofDocument(row: DeliveryScheduleListRow): void {
  void openPrivateFile(`/api/delivery-orders/${row.id}/proof-of-delivery/document`, "Menyiapkan dokumen...");
}

function toTransporterTrip(row: DeliveryScheduleListRow): PoTransporterTrip {
  const supplier = row.stock_allocation?.supplier;

  return {
    id: row.id,
    number: row.number,
    trip_no: row.trip_no,
    product: row.product,
    planned_volume: row.planned_volume,
    status: row.status,
    status_label: row.status_label,
    supplier: supplier ? { ...supplier, address: null } : null,
    unit: row.transport.unit,
    driver: row.transport.driver,
    estimated_loading_at: row.transport.planned_loading_at,
    estimated_arrival_at: row.transport.planned_arrival_at,
  };
}

function proofActionLabel(row: DeliveryScheduleListRow): string {
  return proofState(row) === "none" ? "Catat POD" : "Ubah POD";
}

function momentOf(row: DeliveryScheduleListRow): string | null {
  if (loadedTab.value === "in_transit") return row.loading.loaded_at;
  if (loadedTab.value === "done") return row.pod.received_at;

  return row.transport.planned_loading_at;
}

function destinationLabel(row: DeliveryScheduleListRow): string {
  return [row.customer?.company_name, row.destination?.site_name].filter(Boolean).join(" · ") || "-";
}

function cargoSecondaryLabel(row: DeliveryScheduleListRow): string {
  if (loadedTab.value === "done") {
    return [
      row.pod.received_volume !== null ? `terima ${formatVolume(row.pod.received_volume)}` : "",
      row.pod.shrinkage_volume !== null ? `susut ${formatVolume(row.pod.shrinkage_volume)}` : "",
    ]
      .filter(Boolean)
      .join(" · ");
  }

  return row.stock_allocation?.supplier ? `asal: ${row.stock_allocation.supplier.name}` : "";
}

function fleetSummary(row: DeliveryScheduleListRow): string {
  return [row.transport.transporter?.name ?? "-", fleetCaption(row)].filter(Boolean).join(" · ");
}

function fleetCaption(row: DeliveryScheduleListRow): string {
  const type = row.transport.transport_type;

  return [type ? TRANSPORT_TYPE_LABEL[type].toLowerCase() : null, row.transport.unit?.label, row.transport.driver?.name]
    .filter(Boolean)
    .join(" · ");
}

function isShrinkageOverTolerance(row: DeliveryScheduleListRow): boolean {
  if (row.pod.result !== "accepted" || row.pod.shrinkage_volume === null) return false;

  return isOverTolerance(
    row.loading.loaded_volume ?? row.planned_volume,
    row.pod.shrinkage_volume,
    row.pod.shrinkage_tolerance_percent,
  );
}

function timeLabel(value: string | null): string {
  return splitDateTime(value).time.replace(":", ".");
}
</script>
