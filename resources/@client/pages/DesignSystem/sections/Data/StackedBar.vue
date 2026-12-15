<script setup lang="ts">
import { ref } from "vue";
import StackedBar from "@/components/SystemDesign/Data/StackedBar.vue";
import type { ProgressBarSegment } from "@/types";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const sizes = ["sm", "md", "lg"] as const;
const hoveredId = ref<number | string | null>(null);

const segments: ProgressBarSegment[] = [
  { id: "delivered", value: 400, class: "bg-primary", label: "400", title: "Terkirim" },
  { id: "transit", value: 250, class: "bg-info", label: "250", title: "Di perjalanan" },
  { id: "planned", value: 150, class: "bg-warning", label: "150", title: "Terjadwal" },
];

const propRows = [
  { name: "total", type: "number", description: "Nilai penuh bar (wajib)" },
  { name: "segments", type: "ProgressBarSegment[]", description: "id, value, class, label, title (wajib)" },
  { name: "size", type: '"sm" | "md" | "lg"', default: '"md"', description: "Tinggi bar" },
  {
    name: "segmented",
    type: "boolean",
    default: "false",
    description: "Segmen terpisah celah dengan sisa ditampilkan abu-abu",
  },
  { name: "gapLabel", type: "string", description: "Label pada area kosong bergaris" },
  {
    name: "highlightId",
    type: "number | string | null",
    default: "null",
    description: "Segmen yang diberi cincin sorot",
  },
];

const emitRows = [{ name: "hover", description: "id segmen saat kursor masuk; null saat keluar" }];
</script>

<template>
  <ShowcaseSection
    id="data-stacked-bar"
    title="StackedBar"
    source="components/SystemDesign/Data/StackedBar.vue"
    :usage="2"
  >
    <div class="space-y-5">
      <div v-for="size in sizes" :key="size">
        <h3 class="mb-2 text-form-label">size {{ size }}</h3>
        <StackedBar :total="1000" :segments="segments" :size="size" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">segmented dengan sisa</h3>
        <StackedBar :total="1000" :segments="segments" size="lg" segmented />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">gapLabel</h3>
        <StackedBar :total="1000" :segments="segments.slice(0, 2)" size="lg" gap-label="Belum dijadwalkan" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">highlightId dan emit hover</h3>
        <StackedBar
          :total="1000"
          :segments="segments"
          size="lg"
          :highlight-id="hoveredId"
          @hover="hoveredId = $event"
        />
        <p class="mt-2 text-caption">Segmen disorot: {{ hoveredId ?? "tidak ada" }}</p>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
