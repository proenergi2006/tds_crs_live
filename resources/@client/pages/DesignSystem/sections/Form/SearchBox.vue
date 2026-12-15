<script setup lang="ts">
import { ref } from "vue";
import SearchBox from "@/components/SystemDesign/Form/SearchBox.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const clearable = ref("Batu split");
const notClearable = ref("Batu split");
const disabledValue = ref("");

const propRows = [
  { name: "modelValue", type: "string", description: "Teks pencarian" },
  { name: "label", type: "string", default: '""' },
  { name: "placeholder", type: "string", default: '"Cari…"' },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "clearable", type: "boolean", default: "true", description: "Tombol bersihkan muncul saat ada teks" },
];

const emitRows = [{ name: "update:modelValue", description: "Teks pencarian baru" }];
</script>

<template>
  <ShowcaseSection
    id="form-search-box"
    title="SearchBox"
    source="components/SystemDesign/Form/SearchBox.vue"
    :usage="1"
  >
    <div class="grid gap-4 md:grid-cols-3">
      <SearchBox v-model="clearable" label="Clearable (bawaan)" />
      <SearchBox v-model="notClearable" label="clearable dimatikan" :clearable="false" />
      <SearchBox v-model="disabledValue" label="Disabled" disabled placeholder="Cari produk" />
    </div>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
