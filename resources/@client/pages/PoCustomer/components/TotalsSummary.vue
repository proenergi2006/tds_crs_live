<template>
  <tr>
    <td :colspan="labelColspan" class="!pt-3 !pb-1 text-right text-body !text-ink-tertiary">Subtotal (DPP)</td>
    <td class="!pt-3 !pb-1 text-right whitespace-nowrap num-sm">
      <Tippy v-if="dppTooltip" :content="dppTooltip" :options="{ allowHTML: true }" as="span" class="!cursor-help">
        {{ formatCurrency(dpp) }}
      </Tippy>
      <template v-else>{{ formatCurrency(dpp) }}</template>
    </td>
  </tr>
  <tr>
    <td :colspan="labelColspan" class="!py-1 text-right text-body !text-ink-tertiary">
      PPN {{ formatPercentRate(ppnRate) }}
    </td>
    <td class="!py-1 text-right whitespace-nowrap num-sm">{{ formatCurrency(ppn) }}</td>
  </tr>
  <tr>
    <td :colspan="labelColspan" class="!pt-2 !pb-3 text-right text-body-strong">Grand total</td>
    <td class="!pt-2 !pb-3 border-line border-t text-right whitespace-nowrap num-lg !text-primary-text">
      {{ formatCurrency(grandTotal) }}
    </td>
  </tr>
</template>

<script setup lang="ts">
import Tippy from "@/components/Base/Tippy";
import { formatCurrency, formatPercentRate } from "@/utils/format";

withDefaults(
  defineProps<{
    dpp: number;
    ppn: number;
    ppnRate: number | string | null;
    grandTotal: number;
    labelColspan: number;
    dppTooltip?: string;
  }>(),
  { dppTooltip: "" },
);
</script>
