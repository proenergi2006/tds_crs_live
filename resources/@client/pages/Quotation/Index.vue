<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Penawaran" description="Kelola data penawaran ke customer">
        <template v-if="canCreateQuotation" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="PlusCircle" class="w-4 h-4" />
            Tambah Penawaran
          </Button>
        </template>
      </PageHeader>

      <SummaryStrip v-if="showStrip" :items="stripItems" :loading="summary === null && loading" :loading-cells="4" />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :min-width="tableMinWidth"
        :empty="quotations.length === 0"
        numbered
        :colspan="visibleColumnCount"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari nomor, customer, atau titik serah terima"
        loading-text="Memuat data penawaran..."
        :empty-description="emptyDescription"
        @page-change="goToPage"
      >
        <template #tabs>
          <DataTableTabs v-model="filterStatus" :tabs="STATUS_TABS" />
        </template>

        <template #filters>
          <div class="space-y-4 p-1">
            <div v-if="showBrandFilter">
              <div class="px-3 pt-1 pb-2 text-overline">Brand</div>

              <FormSelect v-model="filterBrand">
                <option v-for="opt in QUOTATION_BRAND_FILTER_OPTIONS" :key="opt.value" :value="opt.value">
                  {{ opt.label }}
                </option>
              </FormSelect>
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Masa berlaku</div>

              <FormSelect v-model="filterPeriodStatus">
                <option v-for="opt in QUOTATION_PERIOD_STATUS_FILTER_OPTIONS" :key="opt.value" :value="opt.value">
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
          <DataTableSortTh
            sort-key="nomor_penawaran"
            label="Penawaran"
            :active-key="sort.sortKey.value"
            :direction="sort.direction.value"
            class="lg:w-60"
            @sort="changeSort"
          />
          <DataTableSortTh
            sort-key="customer"
            label="Customer · Titik serah terima"
            :active-key="sort.sortKey.value"
            :direction="sort.direction.value"
            class="col-secondary min-w-[16rem]"
            @sort="changeSort"
          />
          <Table.Th class="col-secondary w-60">Produk · Volume</Table.Th>
          <Table.Th class="w-44 text-right">Nilai</Table.Th>
          <DataTableSortTh
            sort-key="created_at"
            label="Dibuat"
            :active-key="sort.sortKey.value"
            :direction="sort.direction.value"
            class="w-40"
            @sort="changeSort"
          />
          <Table.Th class="col-secondary w-28">Periode</Table.Th>
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(pen, idx) in quotations" :key="pen.id" class="group hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div class="font-mono text-body-strong break-words" :title="pen.nomor_penawaran ?? ''">
                {{ pen.nomor_penawaran || "-" }}
              </div>
              <QuotationIndexStatus :row="pen" class="mt-1" />
              <QuotationIndexCustomer :row="pen" class="mt-2 lg:hidden" />
            </Table.Td>

            <Table.Td class="col-secondary">
              <QuotationIndexCustomer :row="pen" />
            </Table.Td>

            <Table.Td class="col-secondary">
              <div class="text-body line-clamp-2" :title="productTitle(pen)">{{ productSummary(pen) }}</div>
              <div class="mt-0.5 text-ink-secondary whitespace-nowrap num-sm">{{ volumeText(pen) }}</div>
            </Table.Td>

            <Table.Td class="text-right">
              <div class="whitespace-nowrap num-sm">{{ formatCurrency(pen.dpp) }}</div>
              <div class="mt-0.5 text-caption whitespace-nowrap lg:hidden">{{ volumeText(pen) }}</div>
            </Table.Td>

            <Table.Td>
              <div class="text-body whitespace-nowrap">{{ formatDate(pen.created_at) }}</div>
              <div
                v-if="pen.marketing?.name"
                class="mt-0.5 flex items-center gap-1.5 text-caption text-ink-secondary"
                :title="pen.marketing.name"
              >
                <Lucide icon="User" class="size-icon-xs shrink-0 text-ink-tertiary" aria-hidden="true" />
                <span class="truncate">{{ pen.marketing.name }}</span>
              </div>
            </Table.Td>

            <Table.Td class="col-secondary">
              <div class="whitespace-nowrap text-body">{{ formatQuotationPeriod(pen.sampai_dengan) }}</div>
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface w-36 text-center">
              <RowActions :primary="primaryAction(pen)" :actions="menuActions(pen)" compact />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="pen in quotations" :key="pen.id" :to="detailRoute(pen)">
            <template #title>
              <span class="font-mono">{{ pen.nomor_penawaran || "-" }}</span>
            </template>

            <template #status>
              <QuotationIndexStatus :row="pen" compact class="justify-end" />
            </template>

            <div class="flex flex-col gap-3">
              <QuotationIndexCustomer :row="pen" />

              <div class="flex items-baseline justify-between gap-3">
                <div class="min-w-0">
                  <div class="text-caption">DPP</div>
                  <div class="num-sm font-semibold">{{ formatCurrency(pen.dpp) }}</div>
                </div>
                <div class="min-w-0 text-right">
                  <div class="text-caption">Volume</div>
                  <div class="num-sm">{{ volumeText(pen) }}</div>
                </div>
              </div>

              <div class="truncate text-caption text-ink-secondary" :title="productTitle(pen)">
                {{ productSummary(pen) }}
              </div>

              <dl class="grid grid-cols-2 gap-x-4 gap-y-2 border-t border-line pt-2">
                <div class="min-w-0">
                  <dt class="text-caption">Dibuat</dt>
                  <dd class="text-body">{{ formatDate(pen.created_at) }}</dd>
                  <dd
                    v-if="pen.marketing?.name"
                    class="mt-0.5 flex items-center gap-1.5 text-caption text-ink-secondary"
                  >
                    <Lucide icon="User" class="size-icon-xs shrink-0 text-ink-tertiary" aria-hidden="true" />
                    <span class="truncate">{{ pen.marketing.name }}</span>
                  </dd>
                </div>
                <div class="min-w-0">
                  <dt class="text-caption">Periode</dt>
                  <dd class="text-body">{{ formatQuotationPeriod(pen.sampai_dengan) }}</dd>
                  <dd v-if="pen.period_status === 'expired'" class="text-caption !text-danger-text">
                    {{ QUOTATION_PERIOD_EXPIRED_LABEL }}
                  </dd>
                </div>
                <div v-if="waitingVerifier(pen)" class="min-w-0">
                  <dt class="text-caption">Menunggu</dt>
                  <dd class="text-body break-words">{{ waitingVerifier(pen) }}</dd>
                </div>
                <div v-if="pen.price_tier" class="min-w-0">
                  <dt class="text-caption">Tier</dt>
                  <dd class="text-body">{{ priceTierLabel(pen.price_tier) }}</dd>
                </div>
              </dl>
            </div>

            <template #actions>
              <RowActions :primary="primaryAction(pen)" :actions="menuActions(pen)" compact />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <DeleteRecordDialog
        :open="deleteDialog.isOpen.value"
        title="Hapus Penawaran"
        :description="deleteDescription"
        :loading="deleteDialog.isLoading.value"
        @close="deleteDialog.isOpen.value = false"
        @confirm="submitDelete"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from "vue";
import { useRouter } from "vue-router";
import type { RouteLocationRaw } from "vue-router";
import { debounce } from "lodash";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import { FormSelect } from "@/components/Base/Form";
import DataCard from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import DataTableSortTh from "@/components/SystemDesign/Data/DataTableSortTh.vue";
import RowActions, { type RowAction, type RowPrimaryAction } from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useDataTableSort } from "@/composables/useDataTableSort";
import { useViewport } from "@/composables/useViewport";
import { useAuthStore } from "@/stores/auth";
import { useApprovalBadgeStore } from "@/stores/approvalBadge";
import { formatCurrency, formatDate } from "@/utils/format";
import { createResourceApi } from "@/utils/resourceApi.js";
import {
  QUOTATION_BRAND_FILTER_OPTIONS,
  manageableBrands,
  quotationPermissionsForAllBrands,
  viewableBrands,
} from "@/utils/quotation-brand";
import type {
  QuotationBrand,
  QuotationDisplayStatus,
  QuotationIndexRow,
  QuotationIndexSummary,
  QuotationPeriodStatus,
} from "@/types";
import QuotationIndexCustomer from "./components/QuotationIndexCustomer.vue";
import QuotationIndexStatus from "./components/QuotationIndexStatus.vue";
import { formatQuotationPeriod, productSummary, productTitle, volumeText } from "./indexRow";
import { buildQuotationRowActions, type QuotationActionRecord } from "./rowActions";
import {
  QUOTATION_DISPLAY_STATUS_FILTER_OPTIONS,
  QUOTATION_PERIOD_EXPIRED_LABEL,
  QUOTATION_PERIOD_STATUS_FILTER_OPTIONS,
  priceTierLabel,
} from "./status";

type QuotationSortKey = "nomor_penawaran" | "customer" | "created_at";

const TABLE_MIN_WIDTH = "1360px";
const COLUMNS_DESKTOP = 8;
const COLUMNS_TABLET_PORTRAIT = 5;

const router = useRouter();
const { success, error } = useNotification();
const auth = useAuthStore();
const approvalBadge = useApprovalBadgeStore();
const { isTabletPortrait } = useViewport();

const quotationApi = createResourceApi("/quotations");
const sort = useDataTableSort<QuotationSortKey>();

const quotations = ref<QuotationIndexRow[]>([]);
const filterBrand = ref<QuotationBrand | "">("");
const filterStatus = ref<QuotationDisplayStatus | "">("");
const filterPeriodStatus = ref<QuotationPeriodStatus | "">("");
const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(true);
const summary = ref<QuotationIndexSummary | null>(null);

const deleteDialog = { isOpen: ref(false), isLoading: ref(false), target: ref<QuotationActionRecord | null>(null) };

const tableMinWidth = computed(() => (isTabletPortrait.value ? "0px" : TABLE_MIN_WIDTH));
const visibleColumnCount = computed(() => (isTabletPortrait.value ? COLUMNS_TABLET_PORTRAIT : COLUMNS_DESKTOP));
const showBrandFilter = computed(() => viewableBrands(auth.can).length > 1);
const activeFilterCount = computed(() => Number(!!filterBrand.value) + Number(!!filterPeriodStatus.value));
const canCreateQuotation = computed(() => manageableBrands(auth.can).length > 0);
const canOpenPoCustomerCreate = computed<boolean>(() =>
  quotationPermissionsForAllBrands("manage").some((permission) => auth.can(permission)),
);
const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value;
  if (data === null) return [];

  const awaitingApproval = approvalBadge.breakdown.penawaran ?? 0;
  const needsMyAction = data.my_draft_active + data.my_rejected;
  const activePeriodCount = data.active_period_approved + data.active_period_pending;

  return [
    {
      key: "my-waiting",
      label: "Perlu tindakan",
      value: needsMyAction,
      tone: "warning",
      segments: [
        { label: "draft perlu diajukan", value: data.my_draft_active, tone: "warning" },
        { label: "ditolak perlu revisi", value: data.my_rejected, tone: "danger" },
      ],
      visible: canCreateQuotation.value && needsMyAction > 0,
    },
    {
      key: "awaiting-approval",
      label: "Menunggu Anda",
      value: awaitingApproval,
      tone: "warning",
      to: { name: "verification.quotations.index" },
      visible: awaitingApproval > 0,
    },
    {
      key: "ready-for-so",
      label: "Siap jadi PO",
      value: data.ready_for_po_customer,
      tone: "primary",
      to: { name: "po-customers.create" },
      visible: data.ready_for_po_customer > 0 && canOpenPoCustomerCreate.value,
    },
    {
      key: "active-period",
      label: "Periode aktif",
      value: activePeriodCount,
      tone: "neutral",
      caption: "penawaran",
      segments: [
        { label: "disetujui", value: data.active_period_approved, tone: "primary" },
        { label: "draft/ditinjau", value: data.active_period_pending, tone: "warning" },
      ],
      visible: activePeriodCount > 0,
    },
  ];
});
const showStrip = computed(
  () => (summary.value === null && loading.value) || stripItems.value.some((item) => item.visible !== false),
);
const STATUS_TABS = QUOTATION_DISPLAY_STATUS_FILTER_OPTIONS.map((opt) => ({ value: opt.value, label: opt.label }));
const emptyDescription = computed(() =>
  filterBrand.value || filterStatus.value || filterPeriodStatus.value
    ? "Tidak ada penawaran untuk filter ini."
    : "Belum ada penawaran untuk ditampilkan.",
);
const deleteDescription = computed(
  () => `Anda yakin ingin menghapus penawaran ${deleteDialog.target.value?.nomor_penawaran ?? "ini"}?`,
);

watch([filterBrand, filterStatus, filterPeriodStatus], () => fetchData(1));
watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);
watch(perPage, () => fetchData(1));

onMounted(() => fetchData(1));

async function fetchData(page = 1) {
  loading.value = true;
  try {
    const res = await quotationApi.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
      brand: filterBrand.value || undefined,
      display_status: filterStatus.value || undefined,
      period_status: filterPeriodStatus.value || undefined,
      ...sort.params.value,
    });

    quotations.value = res.data.data;
    currentPage.value = res.data.meta.current_page;
    totalPages.value = res.data.meta.last_page;
    totalRecords.value = res.data.meta.total;
    if (res.data.meta.summary) summary.value = res.data.meta.summary;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data");
  } finally {
    loading.value = false;
  }
}

function detailRoute(row: QuotationIndexRow): RouteLocationRaw {
  return { name: "quotations.show", params: { id: row.id } };
}

function primaryAction(row: QuotationIndexRow): RowPrimaryAction {
  if (row.can_verify) {
    return {
      label: "Tinjau",
      icon: "ClipboardCheck",
      to: { name: "verification.quotations.show", params: { id: row.id } },
    };
  }

  return { label: "Detail", icon: "Eye", to: detailRoute(row) };
}

function menuActions(row: QuotationIndexRow): RowAction[] {
  const actions = buildQuotationRowActions(row, { remove: requestDelete });

  if (!row.can_verify) return actions;

  return [{ key: "detail", label: "Detail", icon: "Eye", to: detailRoute(row) }, ...actions];
}

function requestDelete(record: QuotationActionRecord) {
  deleteDialog.target.value = record;
  deleteDialog.isOpen.value = true;
}

async function submitDelete() {
  const target = deleteDialog.target.value;
  if (!target) return;

  deleteDialog.isLoading.value = true;
  try {
    await quotationApi.destroy(target.id);
    deleteDialog.isOpen.value = false;
    success("Berhasil", "Penawaran berhasil dihapus.");

    const isLastRowOnPage = quotations.value.length === 1 && currentPage.value > 1;
    fetchData(isLastRowOnPage ? currentPage.value - 1 : currentPage.value);
  } catch (e: any) {
    error("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
    deleteDialog.isOpen.value = false;
  } finally {
    deleteDialog.isLoading.value = false;
    deleteDialog.target.value = null;
  }
}

function waitingVerifier(row: QuotationIndexRow): string | null {
  return row.display_status === "waiting_verification" ? row.verifier_role || null : null;
}

function changeSort(key: string) {
  sort.toggle(key as QuotationSortKey);
  fetchData(1);
}

function goToPage(page: number) {
  fetchData(page);
}

function openCreate() {
  router.push({ name: "quotations.create" });
}

function resetFilters() {
  filterBrand.value = "";
  filterPeriodStatus.value = "";
}
</script>
