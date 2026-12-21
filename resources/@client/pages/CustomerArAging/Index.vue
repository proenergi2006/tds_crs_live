<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader
        variant="index"
        title="Umur Piutang Customer"
        description="Saldo piutang per customer. Dipakai sebagai exposure pada pemeriksaan limit kredit PO Customer."
      />

      <SummaryStrip :items="stripItems" :loading="summary === null && loading" :loading-cells="4" />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :empty="rows.length === 0"
        :min-width="tableMinWidth"
        numbered
        :colspan="visibleColumnCount"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        search-placeholder="Cari nama atau kode customer..."
        loading-text="Memuat data umur piutang..."
        empty-description="Belum ada data customer."
        @page-change="goToPage"
      >
        <template #head-group>
          <Table.Th rowspan="2" class="align-middle">Customer</Table.Th>
          <Table.Th colspan="5" class="col-secondary w-[640px] text-center">Umur Piutang</Table.Th>
          <Table.Th rowspan="2" class="w-44 text-right align-middle">Total piutang</Table.Th>
          <Table.Th rowspan="2" class="w-40 align-middle">Terakhir Diubah</Table.Th>
          <Table.Th rowspan="2" class="table-frozen-edge right-0 z-10 sticky bg-subtle w-28 text-center align-middle">
            Aksi
          </Table.Th>
        </template>

        <template #head>
          <Table.Th v-for="bucket in AR_BUCKETS" :key="bucket.key" class="col-secondary w-32 text-right">
            {{ bucket.label }}
          </Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in rows" :key="row.id_customer" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div v-if="row.customer_code" class="text-caption font-mono text-ink-tertiary">
                {{ row.customer_code }}
              </div>
              <div class="text-body-strong">
                <span class="line-clamp-2" :title="row.company_name || '-'">{{ row.company_name || "-" }}</span>
              </div>
            </Table.Td>

            <Table.Td
              v-for="bucket in AR_BUCKETS"
              :key="bucket.key"
              class="col-secondary text-right whitespace-nowrap num-sm"
            >
              <span v-if="!Number(row.total[bucket.combinedKey])" class="text-body !text-ink-tertiary">–</span>
              <span v-else class="text-body" :class="bucket.tone">{{ formatCurrency(row.total[bucket.combinedKey]) }}</span>
            </Table.Td>

            <Table.Td class="text-right whitespace-nowrap">
              <div class="num-sm text-body-strong">{{ formatCurrency(row.total.total) }}</div>
              <div class="text-caption">
                lama {{ formatNumber(row.legacy.total) }} · invoice {{ formatNumber(row.invoice_buckets.total) }}
              </div>
            </Table.Td>

            <Table.Td>
              <div class="text-body">{{ row.updated_by?.name ?? "-" }}</div>
              <div class="text-caption text-ink-tertiary">{{ formatDateTime(row.updated_at) ?? "-" }}</div>
            </Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface w-28 text-center">
              <RowActions :actions="rowActions(row)" />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="row in rows"
            :key="row.id_customer"
            :title="row.company_name || '-'"
            :subtitle="row.customer_code || undefined"
            :fields="cardFields(row)"
          >
            <div class="flex flex-col gap-2">
              <span class="text-overline">Umur Piutang</span>
              <dl class="gap-x-4 gap-y-2 grid grid-cols-2">
                <div v-for="bucket in AR_BUCKETS" :key="bucket.key" class="min-w-0">
                  <dt class="text-caption">{{ bucket.label }}</dt>
                  <dd class="text-body num-sm break-words" :class="Number(row.total[bucket.combinedKey]) ? bucket.tone : ''">
                    {{ Number(row.total[bucket.combinedKey]) ? formatCurrency(row.total[bucket.combinedKey]) : "–" }}
                  </dd>
                </div>
              </dl>
            </div>

            <template #actions>
              <RowActions :actions="rowActions(row)" />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <FormModal
        :open="editModal.open.value"
        :title="`Ubah piutang lama (di luar sistem) — ${editModal.row.value?.company_name ?? ''}`"
        description="Invoice dari sistem tidak dimasukkan di sini."
        :loading="editModal.submitting.value"
        :error="editModal.error.value"
        size="lg"
        submit-text="Simpan"
        @close="closeEditModal"
        @submit="submitEditModal"
      >
        <div class="gap-4 grid grid-cols-1 sm:grid-cols-2">
          <NumberField
            v-for="bucket in AR_BUCKETS"
            :key="bucket.key"
            v-model="editModal.form.value[bucket.key]"
            format="currency"
            :label="bucket.label"
            :disabled="editModal.submitting.value"
          />
        </div>

        <div class="flex justify-end items-center gap-3 mt-4 pt-3 border-line border-t">
          <span class="text-form-label">Total AR</span>
          <span class="text-body-strong">{{ formatCurrency(editTotal) }}</span>
        </div>
      </FormModal>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from "vue";
import { debounce } from "lodash";
import axios from "axios";

import Table from "@/components/Base/Table";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import RowActions, { type RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { ratioSegments, type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useViewport } from "@/composables/useViewport";
import { formatCurrency, formatDate, formatDateTime, formatNumber } from "@/utils/format";
import { useAuthStore } from "@/stores/auth";
import type { components } from "@/types/generated/invoice-touchpoints";
import type { ApiPaginatedSummaryResponse, ArAgingIndexSummary, ArBucketKey } from "@/types";

type CombinedReceivable = components["schemas"]["CombinedReceivable"];
type CombinedBucketKey = keyof components["schemas"]["Buckets"];

type ArAgingRow = CombinedReceivable & {
  id_customer: number;
  customer_code: string | null;
  company_name: string | null;
  outstanding_current: number;
  overdue_1_30: number;
  overdue_31_60: number;
  overdue_61_90: number;
  overdue_90_plus: number;
  updated_by: { id: number; name: string } | null;
  updated_at: string | null;
};

const TABLE_MIN_WIDTH = "1416px";
const COLUMNS_DESKTOP = 10;
const COLUMNS_TABLET_PORTRAIT = 5;

const { success, error: notifyError } = useNotification();
const { isTabletPortrait } = useViewport();
const auth = useAuthStore();

const AR_BUCKETS: { key: ArBucketKey; combinedKey: CombinedBucketKey; label: string; tone?: string }[] = [
  { key: "outstanding_current", combinedKey: "current", label: "Belum jatuh tempo" },
  { key: "overdue_1_30", combinedKey: "d1_30", label: "1–30 hari", tone: "!text-warning-text" },
  { key: "overdue_31_60", combinedKey: "d31_60", label: "31–60 hari", tone: "!text-warning-text font-semibold" },
  { key: "overdue_61_90", combinedKey: "d61_90", label: "61–90 hari", tone: "!text-danger-text" },
  { key: "overdue_90_plus", combinedKey: "d90_plus", label: "> 90 hari", tone: "!text-danger-text font-semibold" },
];

const rows = ref<ArAgingRow[]>([]);
const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(true);
const summary = ref<ArAgingIndexSummary | null>(null);
const editModal = {
  open: ref(false),
  submitting: ref(false),
  error: ref<string | null>(null),
  row: ref<ArAgingRow | null>(null),
  form: ref<Record<ArBucketKey, number>>({
    outstanding_current: 0,
    overdue_1_30: 0,
    overdue_31_60: 0,
    overdue_61_90: 0,
    overdue_90_plus: 0,
  }),
};

const tableMinWidth = computed(() => (isTabletPortrait.value ? "0px" : TABLE_MIN_WIDTH));
const visibleColumnCount = computed(() => (isTabletPortrait.value ? COLUMNS_TABLET_PORTRAIT : COLUMNS_DESKTOP));

const editTotal = computed<number>(() =>
  AR_BUCKETS.reduce((sum, b) => sum + Number(editModal.form.value[b.key] || 0), 0),
);

const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value;
  if (data === null) return [];

  const updatedCaption = data.last_updated_at
    ? `Diperbarui ${formatDate(data.last_updated_at)}${data.last_updated_by ? ` oleh ${data.last_updated_by}` : ""}`
    : "Belum ada data";

  return [
    {
      key: "ar-total",
      label: "Total piutang",
      value: formatCurrency(data.ar_total, { format: "short", empty: "Rp 0" }),
      tone: "neutral",
      caption: updatedCaption,
    },
    {
      key: "overdue",
      label: "Lewat jatuh tempo",
      value: formatCurrency(data.overdue_total, { format: "short", empty: "Rp 0" }),
      tone: "warning",
      segments: ratioSegments(data.overdue_total, data.ar_total, "warning"),
      legend: false,
    },
    {
      key: "overdue-90",
      label: "Lewat 90 hari",
      value: formatCurrency(data.overdue_90_plus_total, { format: "short", empty: "Rp 0" }),
      tone: "danger",
      segments: ratioSegments(data.overdue_90_plus_total, data.ar_total, "danger"),
      legend: false,
    },
    {
      key: "overdue-90-customers",
      label: "Customer lewat 90 hari",
      value: data.overdue_customers_90_plus,
      tone: "danger",
    },
  ];
});

watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);
watch(perPage, () => fetchData(1));

onMounted(() => fetchData(1, true));

async function fetchData(page = 1, withSummary = false): Promise<void> {
  loading.value = true;
  try {
    const { data } = await axios.get<ApiPaginatedSummaryResponse<ArAgingRow, ArAgingIndexSummary>>("/api/ar-agings", {
      params: {
        page,
        per_page: perPage.value,
        search: searchQuery.value || undefined,
        with_summary: withSummary ? 1 : undefined,
      },
    });
    rows.value = data.data ?? [];
    currentPage.value = data.meta?.current_page ?? 1;
    totalPages.value = data.meta?.last_page ?? 1;
    totalRecords.value = data.meta?.total ?? rows.value.length;
    if (withSummary && data.meta?.summary) summary.value = data.meta.summary;
  } catch (e: any) {
    notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat data AR aging.");
  } finally {
    loading.value = false;
  }
}

function cardFields(row: ArAgingRow): DataCardField[] {
  return [
    { label: "Total piutang", value: formatCurrency(row.total.total), wide: true },
    { label: "Diubah oleh", value: row.updated_by?.name ?? "-" },
    { label: "Terakhir diubah", value: formatDateTime(row.updated_at) ?? "-" },
  ];
}


function rowActions(row: ArAgingRow): RowAction[] {
  return [
    { key: "edit", label: "Ubah piutang lama", icon: "Edit", onClick: () => openEditModal(row) },
    {
      key: "invoices",
      label: "Lihat invoice",
      icon: "FileText",
      to: { name: "invoices.index", query: { customer_id: row.customer_id } },
      visible: auth.can("invoice.view"),
    },
  ];
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;
  fetchData(page);
}

function openEditModal(row: ArAgingRow): void {
  editModal.row.value = row;
  editModal.form.value = {
    outstanding_current: Number(row.legacy.current ?? 0),
    overdue_1_30: Number(row.legacy.d1_30 ?? 0),
    overdue_31_60: Number(row.legacy.d31_60 ?? 0),
    overdue_61_90: Number(row.legacy.d61_90 ?? 0),
    overdue_90_plus: Number(row.legacy.d90_plus ?? 0),
  };
  editModal.error.value = null;
  editModal.open.value = true;
}

function closeEditModal(): void {
  editModal.open.value = false;
  editModal.row.value = null;
}

async function submitEditModal(): Promise<void> {
  if (!editModal.row.value) return;
  editModal.submitting.value = true;
  try {
    const payload: Record<ArBucketKey, number> = {
      outstanding_current: Number(editModal.form.value.outstanding_current) || 0,
      overdue_1_30: Number(editModal.form.value.overdue_1_30) || 0,
      overdue_31_60: Number(editModal.form.value.overdue_31_60) || 0,
      overdue_61_90: Number(editModal.form.value.overdue_61_90) || 0,
      overdue_90_plus: Number(editModal.form.value.overdue_90_plus) || 0,
    };
    await axios.put(`/api/customers/${editModal.row.value.id_customer}/ar-aging`, payload);
    success("Berhasil", "AR aging tersimpan.");
    closeEditModal();
    await fetchData(currentPage.value, true);
  } catch (e: any) {
    const status = e.response?.status;
    if (status === 422) {
      editModal.error.value =
        Object.values(e.response?.data?.errors ?? {})
          .flat()
          .join("\n") ||
        (e.response?.data?.message ?? "Data yang dikirim tidak valid.");
    } else {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal menyimpan AR aging.");
    }
  } finally {
    editModal.submitting.value = false;
  }
}
</script>
