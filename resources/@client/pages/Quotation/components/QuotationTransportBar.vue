<template>
  <div v-if="visible" class="flex flex-col gap-3 bg-subtle px-4 py-3 border border-line rounded-md">
    <div>
      <div class="text-form-label">Tarif transport</div>
      <p v-if="quotation.transport_basis === 'franco'" class="mt-0.5 text-body">
        Franco: harga transport mengikuti data master, tidak bisa diubah
      </p>
      <p v-else-if="quotation.transport_mode === 'pickup'" class="mt-0.5 text-body">Diambil customer, transport Rp 0</p>
      <p v-else-if="transports.length === 0" class="mt-0.5 text-caption">Tidak ada tarif angkutan.</p>
    </div>

    <ul v-if="showLegs" class="flex flex-col divide-y divide-line">
      <li
        v-for="leg in transports"
        :key="leg.id"
        class="items-start gap-x-4 gap-y-1 grid grid-cols-[auto_minmax(0,1fr)_auto] py-2.5 first:pt-0 last:pb-0"
      >
        <Badge size="sm" variant="soft-secondary">
          <span class="inline-flex items-center gap-1.5">
            <Lucide :icon="leg.transport_type === 'VESSEL' ? 'Ship' : 'Truck'" class="w-3.5 h-3.5" />
            {{ transportLegLabel(leg.transport_type) }}
          </span>
        </Badge>

        <div class="min-w-0">
          <div class="break-words text-body-strong">{{ leg.transporter?.company_name ?? "-" }}</div>
          <div class="break-words text-caption">{{ legDetail(leg) }}</div>
          <div v-if="legInternals(leg)" class="text-caption">{{ legInternals(leg) }}</div>
        </div>

        <div class="text-right whitespace-nowrap num-sm">{{ formatCurrency(leg.price) }}/m³</div>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import { formatCurrency, formatVolume } from "@/utils/format";
import type { QuotationDetail, QuotationTransport } from "@/types";
import { transportLegLabel } from "../status";

const props = defineProps<{ quotation: QuotationDetail }>();

const transports = computed<QuotationTransport[]>(() => props.quotation.transports ?? []);

const visible = computed<boolean>(() => {
  const { transport_basis, transport_mode } = props.quotation;

  return (
    transport_basis === "franco" ||
    transport_basis === "loco" ||
    transport_mode === "pickup" ||
    transports.value.length > 0
  );
});

function legDetail(leg: QuotationTransport): string {
  return `${areaLabel(leg.transport_area)} @ ${leg.volume ? formatVolume(Number(leg.volume.volume)) : "-"}`;
}

const showLegs = computed<boolean>(
  () =>
    props.quotation.transport_basis !== "franco" &&
    props.quotation.transport_mode !== "pickup" &&
    transports.value.length > 0,
);

function legInternals(leg: QuotationTransport): string {
  return [
    "rate" in leg ? `COGS ${formatCurrency(leg.rate)}/m³` : "",
    "margin" in leg ? `Margin ${formatCurrency(leg.margin)}/m³` : "",
  ]
    .filter(Boolean)
    .join(" · ");
}

function areaLabel(area: QuotationTransport["transport_area"]): string {
  if (!area) return "-";

  return (
    [
      area.province?.name || area.provinsi?.nama_provinsi,
      area.regency?.name || area.kabupaten?.nama_kabupaten,
      area.name,
    ]
      .filter(Boolean)
      .join(" - ") || "-"
  );
}
</script>
