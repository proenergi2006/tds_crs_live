<script setup lang="ts">
import { ref } from "vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type TabValue = "all" | "waiting" | "approved" | "rejected";

const activeTab = ref<TabValue>("all");

const tabs: { value: TabValue; label: string; count?: number }[] = [
  { value: "all", label: "Semua", count: 48 },
  { value: "waiting", label: "Menunggu", count: 7 },
  { value: "approved", label: "Disetujui", count: 38 },
  { value: "rejected", label: "Ditolak" },
];

const propRows = [
  { name: "modelValue", type: "T extends string", description: "Nilai tab aktif (v-model, wajib)" },
  {
    name: "tabs",
    type: "{ value: T; label: string; count?: number }[]",
    description: "Daftar tab; count opsional (wajib)",
  },
];

const emitRows = [{ name: "update:modelValue", description: "Tab dipilih" }];
</script>

<template>
  <ShowcaseSection
    id="data-table-tabs"
    title="DataTableTabs"
    source="components/SystemDesign/Data/DataTableTabs.vue"
    :usage="13"
  >
    <DataTableTabs v-model="activeTab" :tabs="tabs" />
    <p class="mt-2 text-caption">Tab aktif: {{ activeTab }}</p>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
