<script setup lang="ts">
import FieldGrid, { type FieldGridItem } from "@/components/SystemDesign/Data/FieldGrid.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const fields: FieldGridItem[] = [
  { label: "Nama Perusahaan", value: "PT Batu Jaya Mandiri" },
  { label: "NPWP", value: "01.234.567.8-901.000" },
  { label: "Telepon", value: "Belum diisi", missing: true },
  { label: "Alamat", value: "Jl. Industri Raya No. 12\nJakarta Utara", wide: true },
];

const propRows = [
  {
    name: "fields",
    type: "FieldGridItem[]",
    description: "label, value, missing (warna peringatan), wide (satu baris penuh)",
  },
  {
    name: "unfilled",
    type: "string[]",
    default: "[]",
    description: "Label field kosong, ditampilkan sebagai baris Tidak diisi",
  },
];
</script>

<template>
  <ShowcaseSection
    id="data-field-grid"
    title="FieldGrid"
    source="components/SystemDesign/Data/FieldGrid.vue"
    :usage="2"
  >
    <FieldGrid :fields="fields" :unfilled="['Email', 'Website']" />

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
