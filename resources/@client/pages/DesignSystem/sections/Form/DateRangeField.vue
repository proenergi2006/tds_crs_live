<script setup lang="ts">
import { ref } from "vue";
import DateRangeField from "@/components/SystemDesign/Form/DateRangeField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const filled = ref("2026-12-01 - 2026-12-31");
const empty = ref("");
const withError = ref("");
const disabledValue = ref("2026-11-01 - 2026-11-30");

const propRows = [
  { name: "modelValue", type: "string", description: 'Rentang dengan format "YYYY-MM-DD - YYYY-MM-DD"' },
  { name: "label", type: "string", default: '""' },
  { name: "placeholder", type: "string", default: '"Pilih rentang tanggal"' },
  { name: "error", type: "string", default: '""', description: "Pesan galat; field diberi gaya input-error" },
  { name: "required", type: "boolean", default: "false", description: "Menambah RequiredAsterisk pada label" },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "readonly", type: "boolean", default: "false" },
  { name: "options", type: "Partial<ILPConfiguration>", default: "{}", description: "Opsi Litepicker tambahan" },
];

const emitRows = [{ name: "update:modelValue", description: "Rentang terpilih" }];
</script>

<template>
  <ShowcaseSection
    id="form-date-range-field"
    title="DateRangeField"
    source="components/SystemDesign/Form/DateRangeField.vue"
    :usage="4"
  >
    <div class="grid gap-4 md:grid-cols-2">
      <DateRangeField v-model="filled" label="Periode terisi" required />
      <DateRangeField v-model="empty" label="Periode kosong" />
      <DateRangeField v-model="withError" label="Dengan galat" error="Periode wajib diisi." />
      <DateRangeField v-model="disabledValue" label="Disabled" disabled />
    </div>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
