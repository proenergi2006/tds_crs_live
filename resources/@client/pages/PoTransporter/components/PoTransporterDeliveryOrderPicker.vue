<template>
  <div>
    <SimpleTable min-width="40rem" class="!border-0 !rounded-none">
      <template #head>
        <tr>
          <th class="w-10">
            <input
              type="checkbox"
              class="h-4 w-4 cursor-pointer rounded border-slate-300 text-primary focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60"
              :checked="allSelected"
              :indeterminate="someSelected"
              :disabled="eligibleDeliveryOrders.length === 0"
              aria-label="Pilih semua Delivery Order"
              @change="handleToggleAll"
            />
          </th>
          <th class="whitespace-nowrap text-left">No. DO</th>
          <th class="whitespace-nowrap text-left">Produk</th>
          <th class="w-28 whitespace-nowrap text-right">Volume</th>
          <th class="w-44 whitespace-nowrap text-right">Harga penawaran</th>
          <th class="w-44 whitespace-nowrap text-right">Biaya PO</th>
        </tr>
      </template>

      <tr v-for="deliveryOrder in deliveryOrders" :key="deliveryOrder.id" :class="deliveryOrder.eligible ? '' : 'bg-slate-50/60'">
        <td>
          <input
            type="checkbox"
            class="h-4 w-4 cursor-pointer rounded border-slate-300 text-primary focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60"
            :checked="selectedIds.includes(deliveryOrder.id)"
            :disabled="!deliveryOrder.eligible"
            :aria-label="`Pilih Delivery Order ${deliveryOrder.number}`"
            @change="emit('toggle', deliveryOrder.id)"
          />
        </td>
        <td class="whitespace-nowrap">
          <div class="num-sm font-mono">{{ deliveryOrder.number }}</div>
          <div class="text-caption">#{{ deliveryOrder.trip_no }}</div>
          <div v-if="deliveryOrderErrors[deliveryOrder.id]" class="text-caption !text-rose-600 whitespace-normal">{{ deliveryOrderErrors[deliveryOrder.id] }}</div>
          <div v-else-if="!deliveryOrder.eligible" class="text-caption whitespace-normal">{{ reasonOf(deliveryOrder) }}</div>
        </td>
        <td class="text-body">{{ productLabelOf(deliveryOrder.delivery_plan_item_id) }}</td>
        <td class="num-sm whitespace-nowrap text-right">{{ formatVolume(deliveryOrder.planned_volume) }}</td>
        <td class="num-sm whitespace-nowrap text-right">{{ quotationText(deliveryOrder.delivery_plan_item_id) }}</td>
        <td class="num-sm whitespace-nowrap text-right">{{ rateText(deliveryOrder.delivery_plan_item_id) }}</td>
      </tr>
    </SimpleTable>

    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/60 px-4 py-3">
      <span class="text-body-strong">{{ selectedCount }} Delivery Order dipilih</span>
      <span class="num-sm">{{ formatVolume(selectedVolume) }}</span>
    </div>

    <small v-if="error" class="block px-4 pb-3 text-caption !text-rose-600">{{ error }}</small>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import { formatCurrency, formatNumber, formatVolume, VOLUME_UNIT } from "@/utils/format";
import type { PoTransporterOptionTrip } from "@/types";
import type { PriceRange } from "../quotationBaseline";

const props = defineProps<{
  deliveryOrders: PoTransporterOptionTrip[];
  selectedIds: number[];
  productLabelOf: (itemId: number) => string;
  quotationByItem: Record<number, PriceRange | null>;
  rateByItem: Record<number, number | null>;
  deliveryOrderErrors: Record<number, string>;
  error: string;
  selectedVolume: number;
}>();

const emit = defineEmits<{
  (e: "toggle", deliveryOrderId: number): void;
  (e: "toggle-all", checked: boolean): void;
}>();

const eligibleDeliveryOrders = computed(() => props.deliveryOrders.filter((deliveryOrder) => deliveryOrder.eligible));

const selectedCount = computed<number>(() => props.selectedIds.length);

const allSelected = computed<boolean>(
  () => eligibleDeliveryOrders.value.length > 0 && eligibleDeliveryOrders.value.every((deliveryOrder) => props.selectedIds.includes(deliveryOrder.id)),
);

const someSelected = computed<boolean>(() => selectedCount.value > 0 && !allSelected.value);

function reasonOf(deliveryOrder: PoTransporterOptionTrip): string {
  return deliveryOrder.eligible ? "" : (deliveryOrder.reason ?? "Delivery Order tidak dapat dipilih.");
}

function quotationText(itemId: number): string {
  const range = props.quotationByItem[itemId] ?? null;

  if (range === null) return "—";
  if (range.min === range.max) return `${formatCurrency(range.min)}/${VOLUME_UNIT}`;

  return `${formatCurrency(range.min)}–${formatNumber(range.max)}/${VOLUME_UNIT}`;
}

function rateText(itemId: number): string {
  const rate = props.rateByItem[itemId] ?? null;

  return rate === null ? "—" : `${formatCurrency(rate)}/${VOLUME_UNIT}`;
}

function handleToggleAll(event: Event): void {
  emit("toggle-all", (event.target as HTMLInputElement).checked);
}
</script>
