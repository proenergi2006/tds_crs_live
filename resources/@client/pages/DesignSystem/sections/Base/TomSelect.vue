<script setup lang="ts">
import { ref } from "vue";
import { FormLabel } from "@/components/Base/Form";
import TomSelect from "@/components/Base/TomSelect";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const selectedWithValue = ref("2");
const selectedEmpty = ref("");
const selectedError = ref("");

const branchOptions = [
  { value: "1", label: "Cabang Jakarta" },
  { value: "2", label: "Cabang Surabaya" },
  { value: "3", label: "Cabang Makassar" },
];

const propRows = [
  {
    name: "modelValue",
    type: "string | string[]",
    description: "Nilai v-model; array mengaktifkan mode multi pilihan",
  },
  {
    name: "options",
    type: "RecursivePartial<TomSettings>",
    description: "Pengaturan tom-select, mis. placeholder dan dropdownParent",
  },
  { name: "refKey", type: "string", description: "Kunci untuk mengikat instance lewat provide/inject" },
];

const slotRows = [{ name: "default", description: "Elemen option" }];

const emitRows = [
  { name: "update:modelValue", description: "Nilai terpilih berubah" },
  { name: "optionAdd", description: "Opsi baru dibuat pengguna" },
];
</script>

<template>
  <ShowcaseSection id="base-tom-select" title="TomSelect" source="components/Base/TomSelect/TomSelect.vue" :usage="25">
    <div class="grid gap-x-6 gap-y-5 md:grid-cols-2">
      <div>
        <FormLabel class="text-form-label">Dengan nilai awal</FormLabel>
        <TomSelect
          v-model="selectedWithValue"
          :options="{ placeholder: 'Pilih cabang...', dropdownParent: 'body' as const }"
          class="w-full"
        >
          <option v-for="branch in branchOptions" :key="branch.value" :value="branch.value">{{ branch.label }}</option>
        </TomSelect>
      </div>

      <div>
        <FormLabel class="text-form-label">Nilai kosong</FormLabel>
        <TomSelect
          v-model="selectedEmpty"
          :options="{ placeholder: 'Pilih cabang...', dropdownParent: 'body' as const }"
          class="w-full"
        >
          <option v-for="branch in branchOptions" :key="branch.value" :value="branch.value">{{ branch.label }}</option>
        </TomSelect>
      </div>

      <div>
        <FormLabel class="text-form-label">Status galat</FormLabel>
        <TomSelect
          v-model="selectedError"
          :options="{ placeholder: 'Pilih cabang...', dropdownParent: 'body' as const }"
          class="input-error w-full"
        >
          <option v-for="branch in branchOptions" :key="branch.value" :value="branch.value">{{ branch.label }}</option>
        </TomSelect>
        <small class="input-error-text block">Cabang wajib dipilih.</small>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
