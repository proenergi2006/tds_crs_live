<template>
  <div>
    <button
      type="button"
      :aria-expanded="open"
      :aria-controls="panelId"
      class="flex w-full items-center gap-3 px-3 py-2.5 text-left hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus/20"
      @click="open = !open"
    >
      <Lucide icon="ChevronDown" class="h-4 w-4 shrink-0 transition-transform" :class="{ 'rotate-180': open }" />
      <span class="text-body-strong">Rincian nilai</span>
      <span class="text-caption">Subtotal, PPN, total</span>
    </button>

    <dl :id="panelId" v-show="open" class="space-y-1.5 px-3 pb-3 pt-1">
      <div class="flex items-baseline justify-between gap-4 text-body">
        <dt>
          <Tippy
            :content="subtotalBreakdown(totals.material_subtotal, totals.transport_total)"
            :options="{ allowHTML: true }"
            as="span"
            class="!cursor-help"
          >
            Subtotal (DPP)
          </Tippy>
        </dt>
        <dd class="num-sm">{{ formatCurrency(totals.dpp) }}</dd>
      </div>
      <div class="flex items-baseline justify-between gap-4 text-body">
        <dt>PPN {{ formatPercentRate(totals.ppn_rate) }}</dt>
        <dd class="num-sm">{{ formatCurrency(totals.ppn) }}</dd>
      </div>
      <div class="flex items-baseline justify-between gap-4 text-body-strong">
        <dt>Total</dt>
        <dd class="num-md !text-primary-text">{{ formatCurrency(totals.grand_total) }}</dd>
      </div>
    </dl>
  </div>
</template>

<script setup lang="ts">
import { getCurrentInstance, ref } from "vue";
import Lucide from "@/components/Base/Lucide";
import Tippy from "@/components/Base/Tippy";
import { formatCurrency, formatPercentRate } from "@/utils/format";
import type { PoCustomerTotals } from "@/types";

defineProps<{ totals: PoCustomerTotals }>();

const panelId = `po-value-breakdown-${getCurrentInstance()?.uid ?? 0}`;

const open = ref(false);

function subtotalBreakdown(materialSubtotal: number, transportTotal: number): string {
  return `Subtotal Material: ${formatCurrency(materialSubtotal)}<br>Total Transport: ${formatCurrency(transportTotal)}`;
}
</script>
