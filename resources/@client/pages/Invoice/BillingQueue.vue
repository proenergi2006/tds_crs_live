<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader
        variant="index"
        title="Siap Ditagih"
        description="DO yang sudah diterima customer dan belum punya invoice."
      >
        <template #action>
          <Button
            variant="outline-secondary"
            class="inline-flex items-center gap-2"
            @click="router.push({ name: 'invoices.index' })"
          >
            <Lucide icon="FileText" class="w-4 h-4" />
            Daftar Invoice
          </Button>
        </template>
      </PageHeader>

      <SummaryStrip :items="stripItems" :loading="summary === null && loading" :loading-cells="3" />

      <DataTable
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :min-width="TABLE_MIN_WIDTH"
        :empty="rows.length === 0"
        :colspan="COLUMN_COUNT"
        show-footer
        show-toolbar
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari No. DO, No. SJ, PO customer, atau customer"
        loading-text="Memuat antrian siap ditagih..."
        :empty-description="emptyDescription"
        @page-change="goToPage"
      >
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
              <div class="px-3 pt-1 pb-2 text-overline">Diterima dari</div>
              <DateField v-model="filterReceivedFrom" clearable />
            </div>

            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Diterima sampai</div>
              <DateField v-model="filterReceivedTo" clearable />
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
          <Table.Th class="w-10 text-center">
            <input
              type="checkbox"
              class="h-4 w-4 cursor-pointer rounded border-line-input text-primary focus:ring-primary"
              :checked="allPageSelected"
              :indeterminate="somePageSelected"
              :disabled="rows.length === 0"
              aria-label="Pilih semua DO di halaman ini"
              @change="togglePage(($event.target as HTMLInputElement).checked)"
            />
          </Table.Th>
          <Table.Th class="w-52">No. DO</Table.Th>
          <Table.Th class="w-36">No. SJ</Table.Th>
          <Table.Th class="w-32">Diterima</Table.Th>
          <Table.Th class="w-40">Produk</Table.Th>
          <Table.Th class="w-28 text-right">Volume (m³)</Table.Th>
          <Table.Th class="w-32 text-right">Harga / m³</Table.Th>
          <Table.Th class="w-36 text-right">Perkiraan DPP</Table.Th>
          <Table.Th class="w-52">Sales Order</Table.Th>
        </template>

        <template #body>
          <template v-for="group in groups" :key="group.key">
            <BillingGroupRow
              :group="group"
              :checked="groupState(group).checked"
              :indeterminate="groupState(group).indeterminate"
              :colspan="COLUMN_COUNT - 1"
              @toggle="toggleGroup(group, $event)"
            />

            <Table.Tr
              v-for="row in group.rows"
              :key="row.id"
              class="hover:bg-subtle transition"
              :class="isSelected(row.id) ? 'bg-primary-subtle' : ''"
            >
              <Table.Td class="text-center">
                <input
                  type="checkbox"
                  class="h-4 w-4 cursor-pointer rounded border-line-input text-primary focus:ring-primary"
                  :checked="isSelected(row.id)"
                  :aria-label="`Pilih DO ${row.number}`"
                  @change="toggleRow(row)"
                />
              </Table.Td>
              <Table.Td class="font-mono whitespace-nowrap">{{ row.number }}</Table.Td>
              <Table.Td class="font-mono whitespace-nowrap">{{ row.delivery_note_number ?? "-" }}</Table.Td>
              <Table.Td class="whitespace-nowrap">{{ formatDate(row.received_at) }}</Table.Td>
              <Table.Td>{{ row.product_name }}</Table.Td>
              <Table.Td class="num-sm text-right">{{ formatNumber(row.volume) }}</Table.Td>
              <Table.Td class="num-sm text-right">{{ formatNumber(row.unit_price) }}</Table.Td>
              <Table.Td class="num-sm text-right">{{ formatNumber(row.estimated_dpp) }}</Table.Td>
              <Table.Td class="font-mono text-caption whitespace-nowrap">{{ row.sales_order.number }}</Table.Td>
            </Table.Tr>
          </template>
        </template>
      </DataTable>

      <BillingSelectionBar
        v-if="selectedRows.length > 0"
        :count="selectedRows.length"
        :context="selectionContext"
        :can-issue-group="canIssueGroup"
        :group-blocked-reason="groupBlockedReason"
        @clear="clearSelection"
        @issue="openIssueDialog"
      />

      <IssueInvoiceDialog
        v-if="issueDialog.isOpen.value"
        :delivery-orders="selectedRows"
        :initial-mode="issueDialog.mode.value"
        @close="issueDialog.isOpen.value = false"
        @issued="handleIssued"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { debounce } from "lodash";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Table from "@/components/Base/Table";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import Combobox from "@/components/SystemDesign/Form/Combobox.vue";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import Listbox from "@/components/SystemDesign/Form/Listbox.vue";
import type { SelectOption } from "@/components/SystemDesign/Form/selectOption";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import { formatCurrency, formatDate, formatNumber } from "@/utils/format";
import { createResourceApi, http } from "@/utils/resourceApi";
import type { Cabang } from "@/types";
import BillingGroupRow from "./components/BillingGroupRow.vue";
import BillingSelectionBar from "./components/BillingSelectionBar.vue";
import IssueInvoiceDialog from "./components/IssueInvoiceDialog.vue";
import type { BillableDeliveryOrder, BillingGroup, BillingQueueSummary, IssueMode, IssuedInvoices } from "./types";

const TABLE_MIN_WIDTH = "1180px";
const COLUMN_COUNT = 9;
const GROUP_NEEDS_TWO_REASON = "Pilih minimal 2 DO untuk dijadikan kelompok.";
const GROUP_CROSS_PO_REASON = "Kelompok hanya untuk DO dari satu PO Customer.";

const router = useRouter();
const { success, error: notifyError } = useNotification();
const billingQueueApi = createResourceApi("/billing-queue");

const rows = ref<BillableDeliveryOrder[]>([]);
const selected = ref<Record<number, BillableDeliveryOrder>>({});
const summary = ref<BillingQueueSummary | null>(null);
const customerOptions = ref<SelectOption<number>[]>([]);
const branchOptions = ref<SelectOption<string>[]>([]);
const searchQuery = ref("");
const filterCustomer = ref<number | null>(null);
const filterBranch = ref<string | null>(null);
const filterReceivedFrom = ref("");
const filterReceivedTo = ref("");
const perPage = ref(25);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(true);

const issueDialog = { isOpen: ref(false), mode: ref<IssueMode>("single") };

const groups = computed<BillingGroup[]>(() => {
  const byKey = new Map<string, BillingGroup>();

  for (const row of rows.value) {
    const key = `${row.customer.id}:${row.po_customer.id}`;
    const existing = byKey.get(key);

    if (existing) existing.rows.push(row);
    else byKey.set(key, { key, customer: row.customer, poCustomer: row.po_customer, rows: [row] });
  }

  return [...byKey.values()];
});

const selectedRows = computed(() => Object.values(selected.value));
const allPageSelected = computed(() => rows.value.length > 0 && rows.value.every((row) => isSelected(row.id)));
const somePageSelected = computed(() => !allPageSelected.value && rows.value.some((row) => isSelected(row.id)));
const activeFilterCount = computed(
  () =>
    Number(!!filterCustomer.value) +
    Number(!!filterBranch.value) +
    Number(!!filterReceivedFrom.value) +
    Number(!!filterReceivedTo.value),
);
const hasActiveQuery = computed(() => activeFilterCount.value > 0 || searchQuery.value !== "");
const emptyDescription = computed(() =>
  hasActiveQuery.value ? "Tidak ada DO siap ditagih untuk filter ini." : "Tidak ada DO yang menunggu ditagih.",
);

const selectedPoCount = computed(() => new Set(selectedRows.value.map((row) => row.po_customer.id)).size);
const selectedCustomerNames = computed(() => [...new Set(selectedRows.value.map((row) => row.customer.name))]);
const selectedDpp = computed(() => selectedRows.value.reduce((sum, row) => sum + row.estimated_dpp, 0));
const selectionContext = computed(() => {
  const customerLabel =
    selectedCustomerNames.value.length === 1
      ? selectedCustomerNames.value[0]
      : `${selectedCustomerNames.value.length} customer`;

  return `${selectedPoCount.value} PO Customer · ${customerLabel} · Perkiraan DPP ${formatCurrency(selectedDpp.value)}`;
});
const canIssueGroup = computed(() => selectedRows.value.length >= 2 && selectedPoCount.value === 1);
const groupBlockedReason = computed(() => {
  if (canIssueGroup.value) return "";

  return selectedPoCount.value > 1 ? GROUP_CROSS_PO_REASON : GROUP_NEEDS_TWO_REASON;
});

const stripItems = computed<SummaryStripItem[]>(() => {
  const data = summary.value;
  if (data === null) return [];

  return [
    { key: "count", label: "DO siap ditagih", value: formatNumber(data.delivery_order_count), tone: "neutral" },
    { key: "customers", label: "Customer", value: formatNumber(data.customer_count), tone: "neutral" },
    { key: "dpp", label: "Perkiraan DPP", value: formatCurrency(data.estimated_dpp), tone: "primary" },
  ];
});

watch([filterCustomer, filterBranch, filterReceivedFrom, filterReceivedTo, perPage], () => fetchData(1));
watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);

onMounted(() => {
  fetchData(1);
  fetchBranchOptions();
  fetchCustomerOptions();
});

async function fetchData(page = 1) {
  loading.value = true;

  try {
    const response = await billingQueueApi.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
      customer_id: filterCustomer.value || undefined,
      branch_code: filterBranch.value || undefined,
      received_from: filterReceivedFrom.value || undefined,
      received_to: filterReceivedTo.value || undefined,
    });

    rows.value = response.data.data;
    summary.value = response.data.meta.summary;
    currentPage.value = response.data.meta.current_page;
    totalPages.value = response.data.meta.last_page;
    totalRecords.value = response.data.meta.total;
  } catch (e: any) {
    notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat antrian siap ditagih.");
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

function resetFilters() {
  filterCustomer.value = null;
  filterBranch.value = null;
  filterReceivedFrom.value = "";
  filterReceivedTo.value = "";
}

function isSelected(id: number): boolean {
  return id in selected.value;
}

function setSelected(row: BillableDeliveryOrder, checked: boolean) {
  if (checked) selected.value[row.id] = row;
  else delete selected.value[row.id];
}

function toggleRow(row: BillableDeliveryOrder) {
  setSelected(row, !isSelected(row.id));
}

function toggleGroup(group: BillingGroup, checked: boolean) {
  group.rows.forEach((row) => setSelected(row, checked));
}

function togglePage(checked: boolean) {
  rows.value.forEach((row) => setSelected(row, checked));
}

function groupState(group: BillingGroup): { checked: boolean; indeterminate: boolean } {
  const selectedCount = group.rows.filter((row) => isSelected(row.id)).length;

  return {
    checked: selectedCount === group.rows.length,
    indeterminate: selectedCount > 0 && selectedCount < group.rows.length,
  };
}

function clearSelection() {
  selected.value = {};
}

function openIssueDialog(mode: IssueMode) {
  issueDialog.mode.value = mode;
  issueDialog.isOpen.value = true;
}

function handleIssued(mode: IssueMode, result: IssuedInvoices) {
  const count = result.invoices.length;

  issueDialog.isOpen.value = false;
  clearSelection();
  success("Berhasil", `${count} invoice terbit`);

  if (mode === "group" && result.group !== null) {
    router.push({ name: "invoice-groups.show", params: { id: result.group.id } });
    return;
  }

  const query = count === 1 ? { search: result.invoices[0].number } : undefined;
  router.push({ name: "invoices.index", query });
}
</script>
