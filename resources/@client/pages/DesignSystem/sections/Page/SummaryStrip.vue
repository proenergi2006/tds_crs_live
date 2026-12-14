<script setup lang="ts">
import SummaryStrip, { ratioSegments, type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const items: SummaryStripItem[] = [
  { key: "total", label: "Total", value: 48 },
  { key: "waiting", label: "Menunggu", value: 7, tone: "warning", caption: "perlu tindakan" },
  { key: "late", label: "Terlambat", value: 2, tone: "danger", caption: "lewat jadwal", captionTone: "danger" },
  { key: "progress", label: "Terkirim", value: "62%", tone: "primary", segments: ratioSegments(620, 1000, "primary") },
  { key: "link", label: "Dengan tautan", value: 5, tone: "info", to: { hash: "#summary-strip" } },
];

const propRows = [
  { name: "items", type: "SummaryStripItem[]", description: "Sel ringkasan; item dengan visible=false disembunyikan" },
  { name: "loading", type: "boolean", default: "false", description: "Menampilkan kerangka pemuatan" },
  { name: "loadingCells", type: "number", default: "4", description: "Jumlah sel kerangka saat loading" },
];

const itemRows = [
  { name: "key, label, value", type: "string | number", description: "Identitas dan isi sel" },
  { name: "tone", type: '"neutral" | "primary" | "warning" | "danger" | "info"', description: "Warna titik penanda" },
  { name: "caption, captionTone", type: "string", description: "Teks kecil di samping nilai" },
  {
    name: "segments, legend",
    type: "SummaryStripSegment[]",
    description: "Bar segmen; legend=false menyembunyikan legenda",
  },
  { name: "to", type: "RouteLocationRaw", description: "Menjadikan sel tautan" },
];
</script>

<template>
  <ShowcaseSection
    id="summary-strip"
    title="SummaryStrip"
    source="components/SystemDesign/Page/SummaryStrip.vue"
    :usage="5"
  >
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Item dengan caption, bar segmen, dan tautan</h3>
        <SummaryStrip :items="items" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Loading</h3>
        <SummaryStrip :items="[]" loading :loading-cells="3" />
      </div>
    </div>

    <template #props>
      <div class="space-y-4">
        <PropsTable :props="propRows" />
        <div>
          <h3 class="mb-2 text-form-label">SummaryStripItem</h3>
          <PropsTable :props="itemRows" />
        </div>
      </div>
    </template>
  </ShowcaseSection>
</template>
