<script setup lang="ts">
import Button from "@/components/Base/Button";
import Popover from "@/components/Base/Headless/Popover";
import Lucide from "@/components/Base/Lucide";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const panelProps = [
  {
    name: "placement",
    type: "top-start | top | top-end | right-start | right | right-end | bottom-start | bottom | bottom-end | left-start | left | left-end",
    description: "Posisi panel terhadap tombol (Popover.Panel)",
  },
];

const slotRows = [
  { name: "Popover.Button", description: "Pemicu" },
  { name: "Popover.Panel", description: "Isi yang muncul; slot prop close menutup panel" },
];
</script>

<template>
  <ShowcaseSection id="headless-popover" title="Popover" source="components/Base/Headless/Popover" :usage="2">
    <Popover v-slot="{ close }" class="inline-block">
      <Popover.Button :as="Button" variant="outline-secondary" type="button">
        <Lucide icon="SlidersHorizontal" class="mr-2 h-4 w-4" />
        Filter
        <Lucide icon="ChevronDown" class="ml-2 h-4 w-4" />
      </Popover.Button>
      <Popover.Panel
        placement="bottom-start"
        class="z-50 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-lg dark:border-darkmode-400 dark:bg-darkmode-600"
      >
        <p class="mb-2 text-form-label">Filter</p>
        <p class="mb-3 text-body">Isi panel muncul di bawah tombol.</p>
        <Button type="button" variant="primary" size="sm" @click="close">Tutup</Button>
      </Popover.Panel>
    </Popover>

    <template #props>
      <PropsTable :props="panelProps" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
