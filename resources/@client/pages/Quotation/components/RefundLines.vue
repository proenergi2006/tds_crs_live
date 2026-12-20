<template>
  <div v-if="lines.length">
    <div class="text-overline">{{ title }}</div>
    <dl class="flex flex-col gap-2 mt-2">
      <div v-for="(line, index) in lines" :key="index" class="flex justify-between items-start gap-3">
        <dt class="min-w-0">
          <span class="block" :class="compact ? 'text-caption !text-ink-secondary' : 'text-ink-secondary text-body'">
            {{ line.product_name }}
          </span>
          <span class="block text-caption">
            Refund {{ formatCurrency(line.refund) }} + Other cost {{ formatCurrency(line.other_cost) }} /m³ ×
            {{ formatVolume(line.volume) }}
          </span>
        </dt>
        <dd class="text-right whitespace-nowrap num-sm">{{ formatCurrency(line.refund_total) }}</dd>
      </div>
      <div class="flex justify-between items-baseline gap-3 pt-2 border-line border-t">
        <dt class="text-body-strong">{{ totalLabel }}</dt>
        <dd class="text-right whitespace-nowrap" :class="compact ? 'num-sm' : 'num-md'">
          <span :key="animateTotal ? total : 'static'" class="inline-block" :class="{ 'refund-total-pop': animateTotal }">
            {{ formatCurrency(total) }}
          </span>
        </dd>
      </div>
    </dl>
  </div>
</template>

<script setup lang="ts">
import { formatCurrency, formatVolume } from "@/utils/format";
import type { QuotationRefundLine } from "@/types";

withDefaults(
  defineProps<{
    lines: QuotationRefundLine[];
    total: number;
    title?: string;
    compact?: boolean;
    animateTotal?: boolean;
    totalLabel?: string;
  }>(),
  { title: "Refund", compact: false, animateTotal: false, totalLabel: "Total refund" },
);
</script>

<style scoped>
.refund-total-pop {
  animation: refund-total-pop 250ms cubic-bezier(0.22, 1, 0.36, 1);
}

@keyframes refund-total-pop {
  from {
    opacity: 0;
    transform: translateY(8px);
    filter: blur(2px);
  }

  to {
    opacity: 1;
    transform: none;
    filter: blur(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .refund-total-pop {
    animation: none;
  }
}
</style>
