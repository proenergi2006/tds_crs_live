<script setup lang="ts">
import DocumentNumberField from "@/components/SystemDesign/Form/DocumentNumberField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const propRows = [
  { name: "value", type: "string | null", default: "null", description: "Nomor yang sudah terbit" },
  { name: "pattern", type: "string | null", default: "null", description: "Pola nomor yang tampil bila value kosong" },
  { name: "loading", type: "boolean", default: "false", description: "Menampilkan Memuat… bila value kosong" },
  { name: "hint", type: "string", default: '""', description: "Teks bantu di bawah field" },
  { name: "label", type: "string", default: '"Nomor Dokumen"' },
];
</script>

<template>
  <ShowcaseSection
    id="form-document-number-field"
    title="DocumentNumberField"
    source="components/SystemDesign/Form/DocumentNumberField.vue"
    :usage="2"
  >
    <div class="grid gap-4 md:grid-cols-2">
      <DocumentNumberField value="PNW-2026-0142" hint="Nomor sudah terbit." />
      <DocumentNumberField pattern="PNW-2026-XXXX" hint="Nomor final terbit saat disimpan." />
      <DocumentNumberField loading label="Nomor Penawaran" />
      <DocumentNumberField />
    </div>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
