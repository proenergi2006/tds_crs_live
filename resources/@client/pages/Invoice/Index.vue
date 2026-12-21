<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Invoice" description="Invoice customer dan status pembayarannya">
        <template v-if="canManageInvoice" #action>
          <Button variant="primary" class="inline-flex items-center gap-2"
            @click="router.push({ name: 'billing-queue.index' })">
            <Lucide icon="Receipt" class="w-4 h-4" />
            Siap Ditagih
          </Button>
        </template>
      </PageHeader>

      <SummaryStrip :items="stripItems" :loading="summary === null && loading" :loading-cells="4" />

      <DataTable v-model:search="searchQuery" v-model:per-page="perPage" :loading="loading" :min-width="TABLE_MIN_WIDTH"
        :empty="invoices.length === 0" numbered :colspan="COLUMN_COUNT" show-footer show-toolbar :total="totalRecords"
        :current-page="currentPage" :total-pages="totalPages" :active-filter-count="activeFilterCount"
        search-placeholder="Cari No. invoice, DO, SJ, atau customer" loading-text="Memuat daftar invoice..."
        :empty-description="emptyDescription" @page-change="goToPage">
        <template #tabs>
          <DataTableTabs v-model="activeTab" :tabs="tabs" />
        </template>

        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Customer</div>
              <Combobox v-model="filterCustomer" :options="customerOptions" placeholder="Semua customer" clearable />
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Cabang</div>
              <Listbox v-model="filterBranch" :options="branchOptions" placeholder="Semua cabang" clearable />
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Tanggal invoice dari</div>
              <DateField v-model="filterInvoiceFrom" clearable />
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Tanggal invoice sampai</div>
              <DateField v-model="filterInvoiceTo" clearable />
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Jatuh tempo dari</div>
              <DateField v-model="filterDueFrom" clearable />
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Jatuh tempo sampai</div>
              <DateField v-model="filterDueTo" clearable />
            </div>

            <div class="pt-3 border-line border-t">
              <Button type="button" variant="outline-secondary" class="w-full" :disabled="activeFilterCount === 0"
                @click="resetFilters">
                Reset filter
              </Button>
            </div>
          </div>
        </template>

        <template #head>
          <DataTableSortTh sort-key="number" label="No. Invoice" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-64" @sort="changeSort" />
          <Table.Th class="min-w-[14rem]">Customer</Table.Th>
          <DataTableSortTh sort-key="invoice_date" label="Tgl invoice" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-40" @sort="changeSort" />
          <DataTableSortTh sort-key="due_date" label="Jatuh tempo" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-40" @sort="changeSort" />
          <Table.Th class="w-40 text-right">Total</Table.Th>
          <DataTableSortTh sort-key="outstanding" label="Sisa" :active-key="sort.sortKey.value"
            :direction="sort.direction.value" class="w-40 text-right" @sort="changeSort" />
          <Table.Th class="table-frozen-edge right-0 z-10 sticky bg-subtle w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(invoice, idx) in invoices" :key="invoice.id" class="group hover:bg-subtle transition"
            :class="invoice.status === 'cancelled' ? 'opacity-60' : ''">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <RouterLink :to="detailRoute(invoice)" class="font-mono text-body-strong hover:underline">
                {{ invoice.number }}
              </RouterLink>
              <RouterLink v-if="invoice.group" :to="{ name: 'invoice-groups.show', params: { id: invoice.group.id } }"
                class="block !text-primary-text text-caption hover:underline">
                Kelompok {{ invoice.group.number }} · {{ invoice.group.member_count }} invoice
              </RouterLink>
              <InvoiceStatusBadge :row="invoice" class="mt-1" />
            </Table.Td>

            <Table.Td>
              <div class="text-body">{{ invoice.customer.name }}</div>
              <div class="text-caption">{{ invoice.po_customer.customer_po_number ?? "-" }}</div>
            </Table.Td>

            <Table.Td class="whitespace-nowrap">{{ formatDate(invoice.invoice_date) }}</Table.Td>

            <Table.Td>
              <InvoiceDueDate :row="invoice" />
            </Table.Td>

            <Table.Td class="text-right num-sm">{{ formatCurrency(invoice.total) }}</Table.Td>

            <Table.Td class="text-right num-sm">{{ formatCurrency(invoice.outstanding) }}</Table.Td>

            <Table.Td class="table-frozen-edge right-0 z-10 sticky bg-surface w-24 text-center">
              <RowActions :primary="primaryAction(invoice)" :actions="menuActions(invoice)" compact />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="invoice in invoices" :key="invoice.id" :to="detailRoute(invoice)">
            <template #title>
              <span class="font-mono">{{ invoice.number }}</span>
            </template>

            <template #status>
              <InvoiceStatusBadge :row="invoice" />
            </template>

            <div class="flex flex-col gap-3">
              <div class="min-w-0">
                <div class="text-body">{{ invoice.customer.name }}</div>
                <div class="text-caption">{{ invoice.po_customer.customer_po_number ?? "-" }}</div>
              </div>

              <div class="flex justify-between items-baseline gap-3">
                <div class="min-w-0">
                  <div class="text-caption">Total</div>
                  <div class="num-sm">{{ formatCurrency(invoice.total) }}</div>
                </div>
                <div class="min-w-0 text-right">
                  <div class="text-caption">Sisa</div>
                  <div class="font-semibold num-sm">{{ formatCurrency(invoice.outstanding) }}</div>
                </div>
              </div>

              <dl class="gap-x-4 gap-y-2 grid grid-cols-2 pt-2 border-line border-t">
                <div class="min-w-0">
                  <dt class="text-caption">Tgl invoice</dt>
                  <dd class="text-body">{{ formatDate(invoice.invoice_date) }}</dd>
                </div>
                <div class="min-w-0">
                  <dt class="text-caption">Jatuh tempo</dt>
                  <dd>
                    <InvoiceDueDate :row="invoice" />
                  </dd>
                </div>
              </dl>
            </div>

            <template #actions>
              <RowActions :primary="primaryAction(invoice)" :actions="menuActions(invoice)" compact />
            </template>
          </DataCard>
        </template>
      </DataTable>
    </div>

    <PayInvoiceModal
      :open="payTarget !== null"
      mode="invoice"
      :target-id="payTarget?.id ?? 0"
      :target-number="payTarget?.number ?? ''"
      :amount="payTarget?.total ?? 0"
      @close="payTarget = null"
      @paid="handlePaid"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import type { RouteLocationRaw } from "vue-router";
import { debounce } from "lodash";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Table from "@/components/Base/Table";
import DataCard from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import DataTableSortTh from "@/components/SystemDesign/Data/DataTableSortTh.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions, { type RowAction, type RowPrimaryAction } from "@/components/SystemDesign/Data/RowActions.vue";
import Combobox from "@/components/SystemDesign/Form/Combobox.vue";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import Listbox from "@/components/SystemDesign/Form/Listbox.vue";
import type { SelectOption } from "@/components/SystemDesign/Form/selectOption";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import { useDataTableSort } from "@/composables/useDataTableSort";
import { useAuthStore } from "@/stores/auth";
import { formatCurrency, formatDate, formatNumber } from "@/utils/format";
import { createResourceApi, http } from "@/utils/resourceApi";
import type { Cabang } from "@/types";
import { useInvoicePdf } from "./components/useInvoicePdf";
import InvoiceDueDate from "./components/InvoiceDueDate.vue";
import InvoiceStatusBadge from "./components/InvoiceStatusBadge.vue";
import PayInvoiceModal from "./components/PayInvoiceModal.vue";
import { buildInvoiceRowActions, type InvoiceActionRecord } from "./rowActions";
import type { InvoiceIndexSummary, InvoiceListItem } from "./types";

type InvoiceTab = "unpaid" | "overdue" | "paid" | "cancelled" | "all";
type InvoiceSortKey = "number" | "invoice_date" | "due_date" | "outstanding";

const TABLE_MIN_WIDTH = "1280px";
const COLUMN_COUNT = 8;
const SEARCH_MAX_LENGTH = 100;

const router = useRouter();
const route = useRoute();
const auth = useAuthStore();
const { success, error: notifyError } = useNotification();
const invoiceApi = createResourceApi("/invoices");
const pdf = useInvoicePdf();
const sort = useDataTableSort<InvoiceSortKey>({ defaultKey: "due_date" });

const invoices = ref<InvoiceListItem[]>([]);
const summary = ref<InvoiceIndexSummary | null>(null);
const customerOptions = ref<SelectOption<number>[]>([]);
const branchOptions = ref<SelectOption<string>[]>([]);
const activeTab = ref<InvoiceTab>("unpaid");
const searchQuery = ref(typeof route.query.search === "string" ? route.query.search : "");
const filterCustomer = ref<number | null>(null);
const filterBranch = ref<string | null>(null);
const filterInvoiceFrom = ref("");
const filterInvoiceTo = ref("");
const filterDueFrom = ref("");
const filterDueTo = ref("");
const perPage = ref(25);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(true);
const payTarget = ref<InvoiceListItem | null>(null);

const canManageInvoice = computed(() => auth.can("invoice.manage"));
const activeFilterCount = computed(
  () =>
    Number(!!filterCustomer.value) +
    Number(!!filterBranch.value) +
    Number(!!filterInvoiceFrom.value) +
    Number(!!filterInvoiceTo.value) +
    Number(!!filterDueFrom.value) +
    Number(!!filterDueTo.value),
);
const emptyDescription = computed(() =>
  activeFilterCount.value > 0 || searchQuery.value !== ""
    ? "Tidak ada invoice untuk filter ini."
    : "Belum ada invoice untuk ditampilkan.",
);

const tabs = computed(() => {
  const counts = summary.value?.counts;

  return [
    { value: "unpaid" as const, label: "Belum Dibayar", count: counts?.unpaid },
    { value: "overdue" as const, label: "Jatuh Tempo", count: counts?.overdue },
    { value: "paid" as const, label: "Lunas", count: counts?.paid },
    { value: "cancelled" as const, label: "Batal", count: counts?.cancelled },
    { value: "all" as const, label: "Semua", count: counts?.all },
  ];
});

const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value;
  if (data === null) return [];

  return [
    {
      key: "outstanding",
      label: "Sisa tagihan",
      value: formatCurrency(data.outstanding_total),
      tone: "primary",
      caption: `${data.counts.unpaid} invoice belum dibayar`,
    },
    {
      key: "overdue",
      label: "Lewat jatuh tempo",
      value: formatCurrency(data.overdue_total),
      tone: "danger",
      caption: `${data.counts.overdue} invoice`,
    },
    {
      key: "received",
      label: "Diterima bulan ini",
      value: formatCurrency(data.received_this_month.amount),
      tone: "neutral",
      caption: `${data.received_this_month.count} pembayaran`,
    },
  ];
});

watch(
  [activeTab, filterCustomer, filterBranch, filterInvoiceFrom, filterInvoiceTo, filterDueFrom, filterDueTo, perPage],
  () => fetchData(1),
);
watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);

onMounted(async () => {
  fetchBranchOptions();
  await fetchCustomerOptions();
  presetCustomerFromQuery();
});

function presetCustomerFromQuery() {
  const customerId = Number(route.query.customer_id) || null;

  if (customerId === null) {
    fetchData(1);
    return;
  }

  filterCustomer.value = customerId;
}

function tabParams(): { payment_status?: string; status?: string } {
  if (activeTab.value === "all") return {};
  if (activeTab.value === "cancelled") return { status: "cancelled" };

  return { payment_status: activeTab.value };
}

function sortParam(): string | undefined {
  const key = sort.sortKey.value;
  if (key === null) return undefined;

  return sort.direction.value === "desc" ? `-${key}` : key;
}

async function fetchData(page = 1) {
  loading.value = true;

  try {
    const response = await invoiceApi.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value.slice(0, SEARCH_MAX_LENGTH) || undefined,
      customer_id: filterCustomer.value || undefined,
      branch_code: filterBranch.value || undefined,
      invoice_date_from: filterInvoiceFrom.value || undefined,
      invoice_date_to: filterInvoiceTo.value || undefined,
      due_date_from: filterDueFrom.value || undefined,
      due_date_to: filterDueTo.value || undefined,
      sort: sortParam(),
      ...tabParams(),
    });

    invoices.value = response.data.data;
    summary.value = response.data.meta.summary;
    currentPage.value = response.data.meta.current_page;
    totalPages.value = response.data.meta.last_page;
    totalRecords.value = response.data.meta.total;
  } catch (e: any) {
    notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat daftar invoice.");
  } finally {
    loading.value = false;
  }
}

async function fetchCustomerOptions() {
  try {
    const response = await http.get("/customers", { params: { as_list: 1 } });
    const customers: { id_customer: number; company_name: string }[] = response.data.data ?? response.data;

    customerOptions.value = customers.map((customer) => ({
      value: customer.id_customer,
      label: customer.company_name,
    }));
  } catch {
    customerOptions.value = [];
  }
}

async function fetchBranchOptions() {
  try {
    const response = await http.get("/cabangs", { params: { as_list: 1 } });
    const branches: Cabang[] = response.data.data ?? response.data;

    branchOptions.value = branches
      .filter((branch) => branch.inisial_cabang)
      .map((branch) => ({ value: branch.inisial_cabang, label: branch.nama_cabang }));
  } catch {
    branchOptions.value = [];
  }
}

function goToPage(page: number) {
  if (page >= 1 && page <= totalPages.value) fetchData(page);
}

function changeSort(key: string) {
  sort.toggle(key as InvoiceSortKey);
  fetchData(1);
}

function resetFilters() {
  filterCustomer.value = null;
  filterBranch.value = null;
  filterInvoiceFrom.value = "";
  filterInvoiceTo.value = "";
  filterDueFrom.value = "";
  filterDueTo.value = "";
}

function detailRoute(invoice: InvoiceListItem): RouteLocationRaw {
  return { name: "invoices.show", params: { id: invoice.id } };
}

function primaryAction(invoice: InvoiceListItem): RowPrimaryAction {
  return { label: "Detail", icon: "Eye", to: detailRoute(invoice) };
}

function menuActions(invoice: InvoiceListItem): RowAction[] {
  return buildInvoiceRowActions(invoice, { downloadPdf, downloadGroupPdf, pay: openPayment });
}

function openPayment(record: InvoiceActionRecord) {
  payTarget.value = invoices.value.find((invoice) => invoice.id === record.id) ?? null;
}

function handlePaid() {
  payTarget.value = null;
  success("Berhasil", "Pembayaran tersimpan.");
  fetchData(currentPage.value);
}

function downloadPdf(record: InvoiceActionRecord) {
  return pdf.downloadInvoicePdf(record.id, record.number);
}

function downloadGroupPdf(record: InvoiceActionRecord) {
  if (record.group === null) return;

  return pdf.downloadGroupPdf(record.group.id, record.group.number);
}
</script>
