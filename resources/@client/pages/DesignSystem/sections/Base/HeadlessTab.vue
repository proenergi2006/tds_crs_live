<script setup lang="ts">
import { ref } from "vue";
import { Tab } from "@/components/Base/Headless";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type TabVariant = "tabs" | "pills" | "boxed-tabs" | "link-tabs";

const variants: TabVariant[] = ["tabs", "pills", "boxed-tabs", "link-tabs"];
const selectedIndex = ref(0);

const tabs = [
  { label: "Umum", content: "Informasi umum customer." },
  { label: "Alamat", content: "Daftar alamat pengiriman." },
  { label: "Dokumen", content: "Dokumen legal yang terunggah." },
];

const listProps = [
  { name: "variant", type: '"tabs" | "pills" | "boxed-tabs" | "link-tabs"', description: "Gaya daftar tab (Tab.List)" },
];

const groupProps = [
  { name: "selectedIndex", type: "number", description: "Tab aktif, terkontrol (Tab.Group)" },
  { name: "defaultIndex", type: "number", description: "Tab aktif awal tanpa kontrol luar (Tab.Group)" },
];

const slotRows = [
  { name: "Tab.Group", description: "Pembungkus seluruh tab" },
  { name: "Tab.List", description: "Daftar tab" },
  { name: "Tab, Tab.Button", description: "Satu tab dan tombolnya" },
  { name: "Tab.Panels, Tab.Panel", description: "Wadah panel dan satu panel isi" },
];

const emitRows = [{ name: "change", description: "Indeks tab aktif berubah (Tab.Group)" }];
</script>

<template>
  <ShowcaseSection id="headless-tab" title="Tab" source="components/Base/Headless/Tab" :usage="5">
    <div class="space-y-6">
      <div>
        <h3 class="mb-2 text-form-label">Terkontrol (pills)</h3>
        <Tab.Group :selected-index="selectedIndex" @change="selectedIndex = $event">
          <Tab.List variant="pills" class="w-fit gap-1 rounded-lg border border-slate-200 bg-white p-1 shadow-sm">
            <Tab v-for="tab in tabs" :key="tab.label">
              <Tab.Button class="px-4">{{ tab.label }}</Tab.Button>
            </Tab>
          </Tab.List>
          <Tab.Panels class="mt-3">
            <Tab.Panel v-for="tab in tabs" :key="tab.label">
              <p class="text-body">{{ tab.content }}</p>
            </Tab.Panel>
          </Tab.Panels>
        </Tab.Group>
      </div>

      <div v-for="variant in variants" :key="variant">
        <h3 class="mb-2 text-form-label">variant {{ variant }}</h3>
        <Tab.Group>
          <Tab.List :variant="variant">
            <Tab v-for="tab in tabs" :key="tab.label">
              <Tab.Button class="w-full">{{ tab.label }}</Tab.Button>
            </Tab>
          </Tab.List>
          <Tab.Panels class="mt-3">
            <Tab.Panel v-for="tab in tabs" :key="tab.label">
              <p class="text-body">{{ tab.content }}</p>
            </Tab.Panel>
          </Tab.Panels>
        </Tab.Group>
      </div>
    </div>

    <template #props>
      <div class="space-y-5">
        <PropsTable :props="groupProps" :slots="slotRows" :emits="emitRows" />
        <PropsTable :props="listProps" />
      </div>
    </template>
  </ShowcaseSection>
</template>
