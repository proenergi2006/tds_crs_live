<script setup lang="ts">
import { ref } from "vue";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const standard = ref("2026-12-12");
const empty = ref("");
const withError = ref("");
const disabledValue = ref("2026-12-01");
const readonlyValue = ref("2026-11-15");

const propRows = [
  { name: "modelValue", type: "string", description: 'Tanggal dengan format "YYYY-MM-DD"' },
  { name: "label", type: "string", default: '""' },
  { name: "placeholder", type: "string", default: '"Pilih tanggal"' },
  { name: "error", type: "string", default: '""', description: "Pesan galat; field diberi gaya input-error" },
  { name: "required", type: "boolean", default: "false", description: "Menambah RequiredAsterisk pada label" },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "readonly", type: "boolean", default: "false" },
  { name: "options", type: "Partial<ILPConfiguration>", default: "{}", description: "Opsi Litepicker tambahan" },
];

const emitRows = [{ name: "update:modelValue", description: "Tanggal terpilih" }];
</script>

<template>
  <ShowcaseSection
    id="form-date-field"
    title="DateField"
    source="components/SystemDesign/Form/DateField.vue"
    :usage="11"
  >
    <div class="grid gap-4 md:grid-cols-2">
      <DateField v-model="standard" label="Tanggal terisi" required />
      <DateField v-model="empty" label="Tanggal kosong" placeholder="Pilih tanggal kirim" />
      <DateField v-model="withError" label="Dengan galat" error="Tanggal wajib diisi." />
      <DateField v-model="disabledValue" label="Disabled" disabled />
      <DateField v-model="readonlyValue" label="Readonly" readonly />
    </div>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
