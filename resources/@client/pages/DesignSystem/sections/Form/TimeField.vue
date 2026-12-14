<script setup lang="ts">
import { ref } from "vue";
import { FormLabel } from "@/components/Base/Form";
import TimeField from "@/components/SystemDesign/Form/TimeField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const filled = ref("08:30");
const empty = ref("");
const withError = ref("");
const disabledValue = ref("17:00");

const propRows = [
  { name: "modelValue", type: "string", description: 'Jam dengan format "HH:MM"; kosong bila belum lengkap' },
  { name: "id", type: "string", description: "id untuk input" },
  { name: "placeholder", type: "string", default: '"HH:MM"' },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "error", type: "string", default: '""', description: "Pesan galat; field diberi gaya input-error" },
];

const emitRows = [{ name: "update:modelValue", description: "Jam lengkap, atau string kosong" }];
</script>

<template>
  <ShowcaseSection
    id="form-time-field"
    title="TimeField"
    source="components/SystemDesign/Form/TimeField.vue"
    :usage="4"
  >
    <div class="grid gap-4 md:grid-cols-2">
      <div>
        <FormLabel>Terisi</FormLabel>
        <TimeField v-model="filled" />
      </div>
      <div>
        <FormLabel>Kosong</FormLabel>
        <TimeField v-model="empty" />
      </div>
      <div>
        <FormLabel>Dengan galat</FormLabel>
        <TimeField v-model="withError" error="Jam wajib diisi." />
      </div>
      <div>
        <FormLabel>Disabled</FormLabel>
        <TimeField v-model="disabledValue" disabled />
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
