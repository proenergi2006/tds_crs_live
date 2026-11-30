<template>
  <div v-if="legs.length > 0" class="bg-slate-50 border border-slate-200 rounded-xl">
    <button
      type="button"
      class="flex justify-between items-center gap-3 px-4 py-2.5 w-full text-left"
      :aria-expanded="open"
      @click="open = !open"
    >
      <span class="text-overline">Referensi transport di penawaran</span>
      <Lucide icon="ChevronDown" class="w-4 h-4 text-slate-400 transition-transform duration-200 shrink-0" :class="open ? 'rotate-180' : ''" />
    </button>

    <div v-show="open" class="flex flex-col gap-3 px-4 pb-3">
      <div v-for="(leg, index) in legs" :key="index" class="bg-white px-4 py-3 border border-slate-200 rounded-lg">
        <div class="flex justify-between items-baseline gap-3">
          <span class="text-body-strong">{{ transportTypeLabel(leg.transport_type) }}</span>
          <span class="num-sm">
            <span class="text-body-strong">{{ formatCurrency(leg.price) }}</span>
            <span class="text-caption"> / {{ VOLUME_UNIT }}</span>
          </span>
        </div>

        <dl class="gap-x-3 gap-y-1 grid grid-cols-[6.5rem_1fr] mt-2 text-body">
          <dt class="text-caption">Transportir</dt>
          <dd class="min-w-0">{{ leg.transporter_name || "-" }}</dd>
          <dt class="text-caption">Wilayah angkut</dt>
          <dd class="min-w-0">{{ areaLabel ?? "-" }}</dd>
          <dt class="text-caption">Volume</dt>
          <dd class="num-sm">{{ leg.volume_class ? `${formatNumber(leg.volume_class)} ${VOLUME_UNIT}` : "-" }}</dd>
        </dl>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from "vue";

import Lucide from "@/components/Base/Lucide";
import { formatCurrency, formatNumber, VOLUME_UNIT } from "@/utils/format";
import type { PoTransporterQuotationLeg } from "@/types";
import { transportTypeLabel } from "../transportType";

defineProps<{
  legs: PoTransporterQuotationLeg[];
  areaLabel: string | null;
}>();

const open = ref(false);
</script>
