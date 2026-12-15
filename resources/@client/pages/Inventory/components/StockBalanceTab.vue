<template>
  <div class="flex flex-col gap-4">
    <DataTable
      :loading="loading"
      min-width="1280px"
      :empty="rows.length === 0"
      :colspan="2 + BALANCE_COLUMNS.length"
      :show-footer="false"
      loading-text="Memuat saldo stok..."
      empty-title="Belum ada saldo stok"
      empty-description="Belum ada saldo stok untuk filter ini."
    >
      <template #toolbar>
        <div class="items-end gap-4 grid grid-cols-1 md:grid-cols-3">
          <div>
            <div class="pb-2 text-overline">Produk</div>
            <TomSelect
              :model-value="String(filters.productId.value)"
              :options="{ placeholder: 'Cari produk...', dropdownParent: 'body' }"
              class="w-full !box"
              @update:model-value="setIdFilter(filters.productId, $event)"
            >
              <option value="">Semua</option>
              <option v-for="product in products" :key="product.id_produk" :value="product.id_produk">
                {{ product.nama_produk }}
              </option>
            </TomSelect>
          </div>

          <div>
            <div class="pb-2 text-overline">Supplier</div>
            <TomSelect
              :model-value="String(filters.supplierId.value)"
              :options="{ placeholder: 'Cari supplier...', dropdownParent: 'body' }"
              class="w-full !box"
              @update:model-value="setIdFilter(filters.supplierId, $event)"
            >
              <option value="">Semua</option>
              <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
                {{ supplier.name }}
              </option>
            </TomSelect>
          </div>

          <div>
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
        <Table.Th class="w-64">Supplier</Table.Th>
        <Table.Th>Produk</Table.Th>
        <Table.Th v-for="column in BALANCE_COLUMNS" :key="column.key" class="w-40 text-right">
          {{ column.label }}
        </Table.Th>
      </template>

      <template #body>
        <template v-for="group in groups" :key="group.key">
          <Table.Tr
            v-for="(row, index) in group.rows"
            :key="`${row.product?.id}-${row.supplier?.id}`"
            :class="index === 0 ? 'border-t border-line-strong' : ''"
          >
            <Table.Td v-if="index === 0" :rowspan="group.rows.length" class="align-top bg-surface border-r border-line">
              <div class="line-clamp-2 text-body-strong" :title="group.supplier?.name">
                {{ group.supplier?.name || "-" }}
              </div>
            </Table.Td>

            <Table.Td>
              <div class="line-clamp-2 text-body-strong" :title="row.product?.name">{{ row.product?.name || "-" }}</div>
              <div v-if="row.product?.size" class="text-caption">{{ row.product.size }}</div>
            </Table.Td>

            <Table.Td
              v-for="column in BALANCE_COLUMNS"
              :key="column.key"
              class="num-sm text-right whitespace-nowrap"
              :class="balanceClass(row[column.key])"
            >
              {{ formatNumber(row[column.key]) }}
            </Table.Td>
          </Table.Tr>
        </template>

        <Table.Tr class="bg-subtle">
          <Table.Td colspan="2" class="text-body-strong">Total</Table.Td>
          <Table.Td v-for="column in BALANCE_COLUMNS" :key="column.key" class="num-md text-right">
            {{ totals[column.key] }}
          </Table.Td>
        </Table.Tr>
      </template>
      <template #cards>
        <DataCard
          v-for="row in rows"
          :key="`${row.product?.id}-${row.supplier?.id}`"
          :title="row.product?.name || '-'"
          :subtitle="[row.product?.size, row.supplier?.name].filter(Boolean).join(' · ') || '-'"
        >
          <dl class="grid grid-cols-2 gap-x-4 gap-y-2">
            <div v-for="column in BALANCE_COLUMNS" :key="column.key" class="min-w-0">
              <dt class="text-caption">{{ column.label }}</dt>
              <dd class="num-sm" :class="balanceClass(row[column.key])">{{ formatNumber(row[column.key]) }}</dd>
            </div>
          </dl>
        </DataCard>

        <DataCard v-if="rows.length > 0" title="Total">
          <dl class="grid grid-cols-2 gap-x-4 gap-y-2">
            <div v-for="column in BALANCE_COLUMNS" :key="column.key" class="min-w-0">
              <dt class="text-caption">{{ column.label }}</dt>
              <dd class="num-sm">{{ totals[column.key] }}</dd>
            </div>
          </dl>
        </DataCard>
      </template>
    </DataTable>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch, type Ref } from "vue";
import axios from "axios";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import TomSelect from "@/components/Base/TomSelect";
import DataCard from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { formatNumber, VOLUME_UNIT } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, StockBalanceRow, SupplierListOption, SupplyProductOption } from "@/types";

const { error: notifyError } = useNotification();

const BALANCE_COLUMNS = [
  { key: "on_order", label: "On Order" },
  { key: "on_hand", label: "On Hand" },
  { key: "allocated", label: "Allocated" },
  { key: "in_transit", label: "In Transit" },
  { key: "blocked", label: "Blocked" },
] as const;

const rows = ref<StockBalanceRow[]>([]);
const loading = ref(true);
const products = ref<SupplyProductOption[]>([]);
const suppliers = ref<SupplierListOption[]>([]);

const filters = { productId: ref<number | "">(""), supplierId: ref<number | "">("") };

const activeFilterCount = computed<number>(() => Object.values(filters).filter((filter) => filter.value !== "").length);

const totals = computed<Record<(typeof BALANCE_COLUMNS)[number]["key"], string>>(() => {
  const result = {} as Record<(typeof BALANCE_COLUMNS)[number]["key"], string>;

  for (const column of BALANCE_COLUMNS) {
    const scaled = rows.value.reduce((sum, row) => sum + Math.round(row[column.key] * 10_000), 0);
    result[column.key] = `${formatNumber(scaled / 10_000)} ${VOLUME_UNIT}`;
  }

  return result;
});

const groups = computed<{ key: string; supplier: StockBalanceRow["supplier"]; rows: StockBalanceRow[] }[]>(() => {
  const byKey = new Map<string, { key: string; supplier: StockBalanceRow["supplier"]; rows: StockBalanceRow[] }>();

  for (const row of rows.value) {
    const key = String(row.supplier?.id ?? "-");
    const group = byKey.get(key);

    if (group) {
      group.rows.push(row);
    } else {
      byKey.set(key, { key, supplier: row.supplier, rows: [row] });
    }
  }

  return [...byKey.values()];
});

watch(Object.values(filters), fetchData);

onMounted(() => {
  fetchOptions();
  fetchData();
});

async function fetchOptions(): Promise<void> {
  try {
    const [productResponse, supplierResponse] = await Promise.all([
      axios.get<SupplyProductOption[]>("/api/produks", { params: { as_list: 1 } }),
      axios.get<ApiResponse<SupplierListOption[]>>("/api/suppliers", { params: { as_list: 1 } }),
    ]);
    products.value = Array.isArray(productResponse.data) ? productResponse.data : [];
    suppliers.value = supplierResponse.data.data ?? [];
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat pilihan filter."));
  }
}

async function fetchData(): Promise<void> {
  loading.value = true;
  try {
    const { data } = await axios.get<ApiResponse<StockBalanceRow[]>>("/api/stock-balances", {
      params: { product_id: filters.productId.value || undefined, supplier_id: filters.supplierId.value || undefined },
    });
    rows.value = data.data ?? [];
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat saldo stok."));
  } finally {
    loading.value = false;
  }
}

function resetFilters(): void {
  filters.productId.value = "";
  filters.supplierId.value = "";
}

function setIdFilter(target: Ref<number | "">, value: string | string[]): void {
  const id = Number(Array.isArray(value) ? value[0] : value);
  target.value = Number.isInteger(id) && id > 0 ? id : "";
}

function balanceClass(value: number): string {
  return value < 0 ? "!text-danger" : "";
}
</script>
