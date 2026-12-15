<script setup lang="ts">
import { ref } from "vue";
import RichTextField from "@/components/SystemDesign/Form/RichTextField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const content = ref("<p>Pengiriman dilakukan <strong>bertahap</strong> sesuai jadwal yang disepakati.</p>");
const withError = ref("");
const disabledContent = ref("<p>Syarat dan ketentuan tidak dapat diubah.</p>");

const propRows = [
  { name: "modelValue", type: "string", description: "Isi dalam HTML" },
  { name: "label", type: "string", default: '""' },
  { name: "required", type: "boolean", default: "false" },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "error", type: "string", default: '""' },
  { name: "maxHeight", type: "string", default: '"400px"', description: "Tinggi maksimum area editor" },
];

const emitRows = [{ name: "update:modelValue", description: "Isi HTML baru" }];
</script>

<template>
  <ShowcaseSection
    id="form-rich-text-field"
    title="RichTextField"
    source="components/SystemDesign/Form/RichTextField.vue"
    :usage="2"
  >
    <div class="space-y-5">
      <RichTextField v-model="content" label="Catatan" max-height="240px" required />
      <RichTextField v-model="withError" label="Dengan galat" error="Catatan wajib diisi." max-height="160px" />
      <RichTextField v-model="disabledContent" label="Disabled" disabled max-height="160px" />
    </div>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
