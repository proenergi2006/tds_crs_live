<template>
  <SimpleTable min-width="560px">
    <template #head>
      <tr>
        <th class="text-left">Produk</th>
        <th class="text-right">Volume</th>
        <th class="text-right">Harga</th>
        <th class="text-center">Kode pajak</th>
        <th class="text-right">Jumlah</th>
      </tr>
    </template>

    <tr v-for="item in items" :key="item.id">
      <td class="text-body-strong">{{ productLabel(item) }}</td>
      <td class="num-sm text-right whitespace-nowrap">{{ volumeLabel(item) }}</td>
      <td class="num-sm text-right whitespace-nowrap">{{ formatCurrency(item.unit_price) }}</td>
      <td class="text-body text-center">{{ item.tax_code ?? "-" }}</td>
      <td class="num-sm text-right whitespace-nowrap">{{ formatCurrency(item.amount) }}</td>
    </tr>

    <tr v-if="!items.length">
      <td colspan="5" class="!py-6 text-body text-center">Belum ada item.</td>
    </tr>

    <template #foot>
      <tr>
        <td colspan="2" />
        <td colspan="2" class="!text-ink-tertiary text-body text-right">Subtotal</td>
        <td class="num-md text-right whitespace-nowrap">{{ formatCurrency(subtotal) }}</td>
      </tr>
      <tr>
        <td colspan="2" />
        <td colspan="2" class="!text-ink-tertiary text-body text-right">PPN {{ formatPercentRate(ppnRate) }}</td>
        <td class="num-md text-right whitespace-nowrap">{{ formatCurrency(ppnAmount) }}</td>
      </tr>
      <tr>
        <td colspan="2" />
        <td colspan="2" class="text-body-strong text-right">Total Order</td>
        <td class="!text-primary num-lg text-right whitespace-nowrap">{{ formatCurrency(total) }}</td>
      </tr>
    </template>
  </SimpleTable>
</template>

<script setup lang="ts">
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import { formatCurrency, formatNumber, formatPercentRate, VOLUME_UNIT } from "@/utils/format";
import type { PoSupplierItem } from "@/types";

defineProps<{ items: PoSupplierItem[]; subtotal: number; ppnRate: number; ppnAmount: number; total: number }>();

function productLabel(item: PoSupplierItem): string {
  return [item.product?.name, item.product?.size].filter(Boolean).join(" ") || "-";
}

function volumeLabel(item: PoSupplierItem): string {
  return `${formatNumber(item.volume)} ${VOLUME_UNIT}`;
}
</script>
