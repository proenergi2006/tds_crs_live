<template>
  <CardSection title="Biaya angkut">
    <template v-if="ppnApplicable" #action>
      <label class="flex items-center gap-2 text-body !text-slate-500 cursor-pointer select-none">
        <input v-model="withPpn" type="checkbox" class="border-slate-300 rounded focus:ring-primary w-4 h-4 text-primary cursor-pointer" />
        Termasuk PPN
      </label>
    </template>

    <dl class="flex flex-col gap-2.5">
      <div v-if="rateLabel">
        <div class="flex justify-between items-baseline gap-4">
          <dt class="text-body !text-slate-500">Tarif</dt>
          <dd class="num-sm text-right">{{ rateLabel }}</dd>
        </div>
        <dd v-if="rateNote" class="text-caption text-right">{{ rateNote }}</dd>
      </div>

      <div class="flex justify-between items-baseline gap-4">
        <dt class="text-body !text-slate-500">Volume</dt>
        <dd class="num-sm whitespace-nowrap">{{ formatVolume(totalVolume) }}</dd>
      </div>

      <div class="flex justify-between items-baseline gap-4">
        <dt class="text-body !text-slate-500">Sub total</dt>
        <dd class="num-sm whitespace-nowrap">{{ formatCurrency(subtotal) }}</dd>
      </div>

      <div v-if="showPpn" class="flex justify-between items-baseline gap-4">
        <dt class="text-body !text-slate-500">{{ ppnLabel }}</dt>
        <dd class="num-sm whitespace-nowrap">{{ formatCurrency(ppnAmount) }}</dd>
      </div>

      <div class="flex justify-between items-baseline gap-4 pt-2.5 border-slate-200 border-t">
        <dt class="text-body-strong">{{ cancelled ? "Total (dibatalkan)" : "Grand total" }}</dt>
        <dd class="num-lg whitespace-nowrap" :class="cancelled ? '!text-slate-500 line-through' : ''">{{ formatCurrency(grandTotal) }}</dd>
      </div>
    </dl>
  </CardSection>
</template>

<script setup lang="ts">
import { computed, ref } from "vue";

import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatCurrency, formatNumber, formatVolume } from "@/utils/format";

const props = defineProps<{
  totalVolume: number;
  subtotal: number;
  ppnPercent: number | null;
  ppnAmount: number;
  total: number;
  rateLabel: string | null;
  rateNote: string | null;
  cancelled?: boolean;
}>();

const withPpn = ref(true);

const ppnApplicable = computed(() => props.ppnPercent !== null && props.ppnPercent > 0);

const showPpn = computed(() => ppnApplicable.value && withPpn.value);

const ppnLabel = computed(() => `PPN ${formatNumber(props.ppnPercent ?? 0)}%`);

const grandTotal = computed(() => (ppnApplicable.value && !withPpn.value ? props.subtotal : props.total));
</script>
