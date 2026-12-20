<template>
  <dl class="gap-x-4 gap-y-1 grid grid-cols-[minmax(0,1fr)_auto] text-body">
    <dt class="!text-ink-secondary">Volume</dt>
    <dd class="num-sm text-right">{{ formatVolume(totals.volume) }}</dd>

    <dt class="!text-ink-secondary">
      Subtotal (DPP)
      <span class="block text-caption">
        material {{ formatCurrency(totals.material) }} · transport {{ formatCurrency(totals.transport) }}
      </span>
    </dt>
    <dd class="num-sm text-right">{{ formatCurrency(totals.dpp) }}</dd>

    <dt class="!text-ink-secondary">PPN {{ formatPercentRate(totals.ppnRate) }}</dt>
    <dd class="num-sm text-right">{{ formatCurrency(totals.ppn) }}</dd>

    <dt class="mt-0.5 pt-1.5 border-line border-t text-body-strong">Total (termasuk PPN)</dt>
    <dd class="mt-0.5 pt-1.5 border-line border-t num-md text-right">{{ formatCurrency(totals.total) }}</dd>
  </dl>
</template>

<script setup lang="ts">
import { formatCurrency, formatPercentRate, formatVolume } from "@/utils/format";

import type { ScTotals } from "../comparison";

defineProps<{ totals: ScTotals }>();
</script>
