<template>
  <div>
    <div class="lg:hidden">
      <div v-if="eligibleDeliveryOrders.length > 0" class="border-b border-line bg-subtle px-4 py-3">
        <LogisticsSelectionRow
          :selected="allSelected"
          label="Pilih semua DO yang layak"
          selected-label="Semua DO layak dipilih"
          :caption="`${eligibleDeliveryOrders.length} DO`"
          aria-label="Pilih semua Delivery Order"
          @toggle="emit('toggle-all', !allSelected)"
        />
      </div>

      <div class="flex flex-col gap-2.5 p-3">
        <LogisticsSelectionRow
          v-for="deliveryOrder in deliveryOrders"
          :key="`mobile:${deliveryOrder.id}`"
          :selected="selectedIds.includes(deliveryOrder.id)"
          :disabled="!deliveryOrder.eligible"
          :aria-label="`Pilih Delivery Order ${deliveryOrder.number}`"
          @toggle="emit('toggle', deliveryOrder.id)"
        >
          <span class="flex items-baseline justify-between gap-2">
            <span class="num-sm font-mono font-semibold" :class="selectedIds.includes(deliveryOrder.id) && deliveryOrder.eligible ? '!text-primary-text' : ''">
              {{ deliveryOrder.number }}
            </span>
            <span class="text-caption">#{{ deliveryOrder.trip_no }}</span>
          </span>

          <span class="mt-0.5 block text-body">
            {{ productLabelOf(deliveryOrder.delivery_plan_item_id) }}
          </span>

          <span class="mt-2.5 grid grid-cols-3 gap-2 border-t border-line pt-2">
            <span class="block min-w-0">
              <span class="block text-caption">Volume</span>
              <span class="block num-sm truncate">{{ formatVolume(deliveryOrder.planned_volume) }}</span>
            </span>
            <span class="block min-w-0">
              <span class="block text-caption">Penawaran</span>
              <span class="block num-sm truncate">{{ quotationText(deliveryOrder.delivery_plan_item_id) }}</span>
            </span>
            <span class="block min-w-0 text-right">
              <span class="block text-caption">Biaya PO</span>
              <span class="block num-sm truncate">{{ rateText(deliveryOrder.delivery_plan_item_id) }}</span>
            </span>
          </span>

          <span v-if="deliveryOrderErrors[deliveryOrder.id]" class="mt-2 block text-caption !text-danger-text">
            {{ deliveryOrderErrors[deliveryOrder.id] }}
          </span>
          <span v-else-if="!deliveryOrder.eligible" class="mt-2 block text-caption !text-ink-secondary">
            {{ reasonOf(deliveryOrder) }}
          </span>
        </LogisticsSelectionRow>
      </div>
    </div>

    <SimpleTable min-width="40rem" class="hidden lg:block !border-0 !rounded-none">
      <template #head>
        <tr>
          <th class="w-10">
            <input
              type="checkbox"
              class="h-4 w-4 cursor-pointer rounded border-line-input text-primary focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60"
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

      <tr v-for="deliveryOrder in deliveryOrders" :key="deliveryOrder.id" :class="deliveryOrder.eligible ? '' : 'bg-subtle'">
        <td>
          <input
            type="checkbox"
            class="h-4 w-4 cursor-pointer rounded border-line-input text-primary focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60"
            :checked="selectedIds.includes(deliveryOrder.id)"
            :disabled="!deliveryOrder.eligible"
            :aria-label="`Pilih Delivery Order ${deliveryOrder.number}`"
            @change="emit('toggle', deliveryOrder.id)"
          />
        </td>
        <td class="whitespace-nowrap">
          <div class="num-sm font-mono">{{ deliveryOrder.number }}</div>
          <div class="text-caption">#{{ deliveryOrder.trip_no }}</div>
          <div v-if="deliveryOrderErrors[deliveryOrder.id]" class="text-caption !text-danger-text whitespace-normal">{{ deliveryOrderErrors[deliveryOrder.id] }}</div>
          <div v-else-if="!deliveryOrder.eligible" class="text-caption whitespace-normal">{{ reasonOf(deliveryOrder) }}</div>
        </td>
        <td class="text-body">{{ productLabelOf(deliveryOrder.delivery_plan_item_id) }}</td>
        <td class="num-sm whitespace-nowrap text-right">{{ formatVolume(deliveryOrder.planned_volume) }}</td>
        <td class="num-sm whitespace-nowrap text-right">{{ quotationText(deliveryOrder.delivery_plan_item_id) }}</td>
        <td class="num-sm whitespace-nowrap text-right">{{ rateText(deliveryOrder.delivery_plan_item_id) }}</td>
      </tr>
    </SimpleTable>

    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line bg-subtle px-4 py-3">
      <span class="text-body-strong">{{ selectedCount }} Delivery Order dipilih</span>
      <span class="num-sm">{{ formatVolume(selectedVolume) }}</span>
    </div>

    <small v-if="error" class="block px-4 pb-3 text-caption !text-danger-text">{{ error }}</small>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import LogisticsSelectionRow from "@/components/Logistics/LogisticsSelectionRow.vue";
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
