<script setup lang="ts">
import SegmentedProgress from "@/components/SystemDesign/Data/SegmentedProgress.vue";
import type { SegmentedProgressSegment } from "@/types";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const segments: SegmentedProgressSegment[] = [
  { id: "delivered", label: "terkirim", value: 400, tone: "primary" },
  { id: "planned", label: "terjadwal", value: 200, tone: "primary-soft" },
  { id: "late", label: "terlambat", value: 50, tone: "danger" },
  { id: "hold", label: "tertahan", value: 30, tone: "warning" },
];

const propRows = [
  { name: "total", type: "number", description: "Nilai penuh bar (wajib)" },
  {
    name: "segments",
    type: "SegmentedProgressSegment[]",
    description: "id, label, value, tone: primary, primary-soft, warning, danger, muted (wajib)",
  },
  { name: "showPercent", type: "boolean", default: "false", description: "Persentase di kanan bar" },
  {
    name: "percentOf",
    type: "string",
    description: "id segmen sebagai dasar persentase; kosong = jumlah semua segmen",
  },
  { name: "remainderLabel", type: "string", description: "Menambah legenda sisa dengan label ini" },
  { name: "size", type: '"sm" | "md"', default: '"md"', description: "Tinggi bar" },
];
</script>

<template>
  <ShowcaseSection
    id="data-segmented-progress"
    title="SegmentedProgress"
    source="components/SystemDesign/Data/SegmentedProgress.vue"
    :usage="1"
  >
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Bawaan</h3>
        <SegmentedProgress :total="1000" :segments="segments" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">showPercent, percentOf, remainderLabel</h3>
        <SegmentedProgress
          :total="1000"
          :segments="segments"
          show-percent
          percent-of="delivered"
          remainder-label="sisa"
        />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">size sm</h3>
        <SegmentedProgress :total="1000" :segments="segments.slice(0, 2)" size="sm" show-percent />
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
