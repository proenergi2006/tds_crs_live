<script setup lang="ts">
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import InfoGrid from "@/components/SystemDesign/Page/InfoGrid.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const items = [
  { key: "number", label: "Nomor", value: "PNW-2026-0142", mono: true },
  { key: "customer", label: "Customer", value: "PT Batu Jaya Mandiri", caption: "Jakarta" },
  { key: "period", label: "Periode", value: "1 - 31 Des 2026", nowrap: true },
  { key: "status", label: "Status", value: "Disetujui" },
];

const propRows = [
  { name: "items", type: "InfoGridItem[]", description: "key, label, value, caption, nowrap, mono, captionMono" },
  { name: "direction", type: '"horizontal" | "vertical"', default: '"horizontal"', description: "Susunan sel" },
  { name: "columns", type: "string", description: "Nilai grid-template-columns pada layar md ke atas" },
  { name: "flush", type: "boolean", default: "false", description: "Tanpa bingkai dan radius, untuk ditanam di kartu" },
];

const slotRows = [{ name: "cell-{key}", description: "Mengganti isi sel dengan key tersebut; menerima prop item" }];
</script>

<template>
  <ShowcaseSection id="info-grid" title="InfoGrid" source="components/SystemDesign/Page/InfoGrid.vue" :usage="1">
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Horizontal dengan slot cell-status</h3>
        <InfoGrid :items="items">
          <template #cell-status="{ item }">
            <Badge variant="soft-success">{{ item.value }}</Badge>
          </template>
        </InfoGrid>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Vertikal</h3>
        <InfoGrid :items="items" direction="vertical" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Flush dengan columns kustom</h3>
        <InfoGrid :items="items" flush columns="2fr 1fr 1fr 1fr" />
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
